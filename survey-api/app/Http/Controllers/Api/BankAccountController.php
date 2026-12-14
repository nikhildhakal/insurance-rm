<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account\BankAccount;
use App\Models\Account\ChartOfAccount;
use App\Models\Account\TransactionType;
use App\Models\Account\Vendor;
use App\Services\Accounting\BankReconciliationService;
use App\Services\Accounting\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BankAccountController extends Controller
{
    public function __construct(private BankReconciliationService $service) {}

    public function index()
    {
        return BankAccount::with('chartOfAccount')->withCount('statements')
            ->withExists(['events as mapping_locked' => fn ($q) => $q->where('event_type', 'statement_created')])
            ->orderBy('nickname')->get();
    }

    public function options()
    {
        return [
            'accounts' => ChartOfAccount::with('accountSubType.accountType')->orderBy('account_name')->get(),
            'eligible_accounts' => ChartOfAccount::whereHas('accountSubType.accountType', fn ($q) => $q->where('slug', 'assets')->where('status', 1))
                ->whereDoesntHave('bankAccount', fn ($q) => $q->withTrashed())->orderBy('account_name')->get(),
            'vendors' => Vendor::orderBy('name')->get(['id', 'name']),
            'transaction_types' => TransactionType::manual()->orderBy('name')->get(['id', 'name', 'slug', 'code']),
        ];
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $account = DB::transaction(function () use ($data, $request) {
            $this->asset($data['chart_of_account_id']);
            $this->service->require(! BankAccount::withTrashed()->where('chart_of_account_id', $data['chart_of_account_id'])->exists(), 'This chart of account already has a bank account.');
            $account = BankAccount::create($data + ['currency' => 'NPR', 'created_by' => $request->user()->id]);
            if ($account->is_active) {
                $this->service->assertOpening($account);
            }
            $this->service->event($account, null, 'account_created');

            return $account;
        });

        return response()->json($account->load('chartOfAccount'), 201);
    }

    public function update(Request $request, BankAccount $bankAccount)
    {
        $data = $this->validated($request);

        return DB::transaction(function () use ($data, $bankAccount, $request) {
            // Lock both old and new ledgers in a stable order when a draft mapping changes.
            ChartOfAccount::whereIn('id', [$bankAccount->chart_of_account_id, $data['chart_of_account_id']])->orderBy('id')->lockForUpdate()->get();
            $account = $this->service->lockAccount($bankAccount);
            $this->asset($data['chart_of_account_id']);
            $this->service->require(! BankAccount::withTrashed()->where('chart_of_account_id', $data['chart_of_account_id'])->where('id', '!=', $account->id)->exists(), 'This chart of account already has a bank account.');
            if ($account->hasStatementHistory()) {
                foreach (['chart_of_account_id', 'account_number', 'reconciliation_start_date', 'opening_balance'] as $key) {
                    $original = $key === 'reconciliation_start_date' ? $account->$key->format('Y-m-d') : (string) $account->$key;
                    $this->service->require($original === (string) $data[$key], 'Account number, ledger mapping and opening baseline cannot change after a statement exists.');
                }
            }
            if (! $data['is_active']) {
                $this->service->require(! $account->statements()->where('status', '!=', 'closed')->exists(), 'Close the open statement before deactivating this bank account.');
            }
            $account->update($data + ['updated_by' => $request->user()->id]);
            if ($account->is_active) {
                $this->service->assertOpening($account);
            }
            $this->service->event($account, null, 'account_updated', ['is_active' => $account->is_active]);

            return $account->load('chartOfAccount');
        });
    }

    private function asset(int $id): void
    {
        $coa = ChartOfAccount::whereKey($id)->lockForUpdate()->firstOrFail();
        $this->service->require($coa->accountSubType?->accountType?->slug === 'assets' && (bool) $coa->accountSubType?->accountType?->status, 'Select an active asset chart of account.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'chart_of_account_id' => ['required', 'integer', Rule::exists('chart_of_accounts', 'id')->whereNull('deleted_at')],
            'bank_name' => ['required', 'string', 'max:255'],
            'nickname' => ['required', 'string', 'max:255'],
            'account_number' => ['required', 'string', 'max:255'],
            'currency' => ['sometimes', Rule::in(['NPR'])],
            'reconciliation_start_date' => ['required', 'date_format:Y-m-d'],
            'opening_balance' => ['required'], 'is_active' => ['required', 'boolean'],
        ]);
        $data['opening_balance'] = (string) Money::value($data['opening_balance']);

        return $data;
    }
}
