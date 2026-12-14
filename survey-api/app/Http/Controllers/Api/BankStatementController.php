<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account\BankAccount;
use App\Models\Account\BankStatement;
use App\Models\Account\BankStatementLine;
use App\Services\Accounting\BankReconciliationService;
use App\Services\Accounting\BankStatementImport;
use App\Services\Accounting\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BankStatementController extends Controller
{
    public function __construct(private BankReconciliationService $service, private BankStatementImport $import) {}

    public function index(Request $request)
    {
        $request->validate(['bank_account_id' => ['required', 'exists:bank_accounts,id']]);

        return BankStatement::where('bank_account_id', $request->bank_account_id)->orderByDesc('period_end')->paginate(50);
    }

    public function show(BankStatement $statement)
    {
        $statement->load(['bankAccount.chartOfAccount', 'lines' => fn ($q) => $q->orderBy('transaction_date')->orderBy('id'),
            'lines.matchGroups' => fn ($q) => $q->where('status', 'active'),
            'matchGroups.statementLines', 'matchGroups.transactions.transactionEntry', 'events.user:id,name']);

        return ['statement' => $statement, 'summary' => $this->service->summary($statement),
            'ledger' => $statement->status === 'closed' ? [] : $this->service->eligibleLedger($statement)->get(),
            'suggestions' => $statement->status === 'closed' ? [] : $this->service->suggestions($statement)];
    }

    public function template()
    {
        return response(implode(',', BankStatementImport::HEADERS)."\r\n", 200, [
            'Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="bank-statement-template.csv"',
        ]);
    }

    public function preview(Request $request)
    {
        $data = $this->periodData($request);
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:5120']]);
        $account = BankAccount::findOrFail($data['bank_account_id']);
        $this->validatePeriod($account, $data);
        $result = $this->import->parse($request->file('file'), $data);
        $this->checkHash($account, $result['file_hash']);

        return $result;
    }

    public function store(Request $request)
    {
        $data = $this->periodData($request);
        $request->validate(['file' => ['nullable', 'file', 'mimes:csv,txt,xlsx', 'max:5120']]);
        $parsed = $request->hasFile('file') ? $this->import->parse($request->file('file'), $data) : null;
        if ($parsed) {
            $this->service->require($parsed['valid'], 'Fix all preview errors before importing the statement.');
        }
        $storedPath = null;
        try {
            $statement = DB::transaction(function () use ($data, $parsed, $request, &$storedPath) {
                $account = $this->service->lockAccount(BankAccount::findOrFail($data['bank_account_id']));
                $this->validatePeriod($account, $data);
                $source = [];
                if ($parsed) {
                    $this->checkHash($account, $parsed['file_hash']);
                    $file = $request->file('file');
                    $storedPath = $file->store('bank-statements/'.$account->id, 'local');
                    $this->service->require((bool) $storedPath, 'The source file could not be stored. Please retry.');
                    $source = ['source_type' => 'upload', 'source_file_name' => $file->getClientOriginalName(),
                        'source_file_path' => $storedPath, 'source_file_mime' => $file->getMimeType(), 'source_file_hash' => $parsed['file_hash']];
                }
                $statement = BankStatement::create($data + $source + ['created_by' => $request->user()->id]);
                foreach ($parsed['lines'] ?? [] as $line) {
                    $statement->lines()->create($line + ['created_by' => $request->user()->id]);
                }
                $this->service->event($account, $statement, 'statement_created', ['source' => collect($source)->except('source_file_path')->all(), 'line_count' => count($parsed['lines'] ?? [])]);

                return $statement;
            });
        } catch (\Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $e;
        }

        return response()->json($statement, 201);
    }

    public function update(Request $request, BankStatement $statement)
    {
        $request->validate(['closing_balance' => ['required']]);
        $amount = (string) Money::value($request->closing_balance);

        return $this->service->mutate($statement, function ($statement, $account) use ($amount) {
            $before = $statement->closing_balance;
            $statement->update(['closing_balance' => $amount]);
            $this->service->event($account, $statement, 'closing_balance_updated', ['before' => $before, 'after' => $amount]);

            return $statement;
        });
    }

    public function destroy(BankStatement $statement)
    {
        $this->service->mutate($statement, function ($statement, $account) {
            $this->service->require(! $statement->matchGroups()->where('status', 'active')->exists(), 'Unmatch all active groups before discarding this draft.');
            $this->service->event($account, $statement, 'draft_discarded', [
                'statement' => $statement->toArray(), 'lines' => $statement->lines()->withTrashed()->get()->toArray(),
                'matches' => $statement->matchGroups()->with('statementLines', 'transactions')->get()->toArray(),
                'source_file_path' => $statement->source_file_path,
            ]);
            // Remove memberships before their statement lines; their complete history is archived above.
            $statement->matchGroups()->delete();
            $statement->forceDelete();
        });

        return response()->noContent();
    }

    public function source(BankStatement $statement)
    {
        abort_unless($statement->source_file_path && Storage::disk('local')->exists($statement->source_file_path), 404);

        return Storage::disk('local')->download($statement->source_file_path, $statement->source_file_name);
    }

    public function storeLine(Request $request, BankStatement $statement)
    {
        $data = $this->lineData($request, $statement);
        $line = $this->service->mutate($statement, function ($statement, $account) use ($data) {
            $line = $statement->lines()->create($data + ['created_by' => auth()->id()]);
            if ($statement->source_type === 'upload') {
                $statement->update(['source_type' => 'mixed']);
            }
            $this->service->event($account, $statement, 'line_created', ['line' => $line->toArray()]);

            return $line;
        });

        return response()->json($line, 201);
    }

    public function updateLine(Request $request, BankStatement $statement, BankStatementLine $line)
    {
        $data = $this->lineData($request, $statement);

        return $this->service->mutate($statement, function ($statement, $account) use ($line, $data) {
            $line = $this->editableLine($statement, $line);
            $this->service->require($line->source_type === 'manual', 'Imported lines are preserved. Exclude an incorrect line with a reason and add a corrected manual line.');
            $before = $line->toArray();
            $line->update($data);
            $this->service->event($account, $statement, 'line_updated', ['before' => $before, 'after' => $line->toArray()]);

            return $line;
        });
    }

    public function destroyLine(BankStatement $statement, BankStatementLine $line)
    {
        $this->service->mutate($statement, function ($statement, $account) use ($line) {
            $line = $this->editableLine($statement, $line);
            $this->service->require($line->source_type === 'manual', 'Exclude imported lines to retain the source audit trail.');
            $this->service->event($account, $statement, 'line_deleted', ['line' => $line->toArray()]);
            $line->delete();
        });

        return response()->noContent();
    }

    public function exclude(Request $request, BankStatement $statement, BankStatementLine $line)
    {
        $data = $request->validate(['excluded' => ['required', 'boolean'], 'reason' => ['required_if:excluded,true', 'nullable', 'string', 'max:2000']]);

        return $this->service->mutate($statement, function ($statement, $account) use ($line, $data) {
            $line = $this->editableLine($statement, $line);
            $line->update(['excluded_at' => $data['excluded'] ? now() : null, 'excluded_by' => $data['excluded'] ? auth()->id() : null,
                'exclusion_reason' => $data['excluded'] ? $data['reason'] : null]);
            $this->service->event($account, $statement, $data['excluded'] ? 'line_excluded' : 'line_restored', ['line_id' => $line->id, 'reason' => $data['reason'] ?? null]);

            return $line;
        });
    }

    private function editableLine(BankStatement $statement, BankStatementLine $line): BankStatementLine
    {
        $line = $statement->lines()->whereKey($line->id)->lockForUpdate()->firstOrFail();
        $this->service->require(! $line->matchGroups()->where('status', 'active')->exists(), 'Unmatch this line before editing it.');

        return $line;
    }

    private function lineData(Request $request, BankStatement $statement): array
    {
        $data = $request->validate(BankStatementImport::rules(['period_start' => $statement->period_start->format('Y-m-d'), 'period_end' => $statement->period_end->format('Y-m-d')]));
        $this->service->require(! Money::value($data['amount'])->isZero(), 'Amount must be non-zero.');

        return $data;
    }

    private function periodData(Request $request): array
    {
        $data = $request->validate([
            'bank_account_id' => ['required', 'integer', 'exists:bank_accounts,id'],
            'period_start' => ['required', 'date_format:Y-m-d'],
            'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start'],
            'opening_balance' => ['required'], 'closing_balance' => ['required'],
        ]);
        $data['opening_balance'] = (string) Money::value($data['opening_balance']);
        $data['closing_balance'] = (string) Money::value($data['closing_balance']);

        return $data;
    }

    private function validatePeriod(BankAccount $account, array $data): void
    {
        $this->service->require($account->is_active, 'Activate this bank account before adding statements.');
        $this->service->assertOpening($account);
        $this->service->require(! $account->statements()->where('status', '!=', 'closed')->exists(), 'Finish the open statement before creating another.');
        $last = $account->statements()->orderByDesc('period_end')->first();
        $start = $last ? $last->period_end->addDay()->format('Y-m-d') : $account->reconciliation_start_date->format('Y-m-d');
        $this->service->require($data['period_start'] === $start, 'The next statement must start on '.$start.'.');
        $this->service->require(Money::value($data['opening_balance'])->isEqualTo($last?->closing_balance ?? $account->opening_balance), 'Opening balance must equal the preceding closing balance.');
    }

    private function checkHash(BankAccount $account, string $hash): void
    {
        $this->service->require(! $account->statements()->withTrashed()->where('source_file_hash', $hash)->exists(), 'This file was already imported for this bank account.');
    }
}
