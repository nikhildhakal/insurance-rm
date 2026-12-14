<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account\BankReconciliationMatchGroup;
use App\Models\Account\BankStatement;
use App\Models\Account\BankStatementLine;
use App\Models\Account\ChartOfAccount;
use App\Services\Accounting\BankReconciliationService;
use App\Services\Accounting\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BankReconciliationController extends Controller
{
    public function __construct(private BankReconciliationService $service) {}

    public function match(Request $request, BankStatement $statement)
    {
        $data = $request->validate([
            'statement_line_ids' => ['required', 'array', 'min:1', 'max:1000'], 'statement_line_ids.*' => ['integer', 'distinct'],
            'transaction_ids' => ['required', 'array', 'min:1', 'max:1000'], 'transaction_ids.*' => ['integer', 'distinct'],
            'method' => ['sometimes', Rule::in(['manual', 'suggested'])],
        ]);

        return response()->json($this->service->match($statement, $data['statement_line_ids'], $data['transaction_ids'], $data['method'] ?? 'manual'), 201);
    }

    public function unmatch(Request $request, BankStatement $statement, BankReconciliationMatchGroup $group)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        return $this->service->mutate($statement, function ($statement, $account) use ($group, $data) {
            $group = $statement->matchGroups()->whereKey($group->id)->lockForUpdate()->firstOrFail();
            $this->service->require($group->status === 'active', 'This match has already been voided.');
            $group->update(['status' => 'voided', 'voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => $data['reason']]);
            $this->service->event($account, $statement, 'unmatched', ['group_id' => $group->id, 'reason' => $data['reason']]);

            return $group;
        });
    }

    public function close(BankStatement $statement)
    {
        return $this->service->close($statement);
    }

    public function reopen(Request $request, BankStatement $statement)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);

        return $this->service->reopen($statement, $data['reason']);
    }

    public function voucher(Request $request, BankStatement $statement, BankStatementLine $line)
    {
        $data = $request->validate([
            // Payee is optional, as on the voucher forms.
            'vendor_id' => ['nullable', 'integer', Rule::exists('vendors', 'id')->whereNull('deleted_at')],
            'transaction_type_id' => ['required', 'integer', Rule::exists('transaction_types', 'id')->whereNull('deleted_at')],
            'counterparts' => ['required', 'array', 'min:1', 'max:100'],
            'counterparts.*.chart_of_account_id' => ['required', 'integer', Rule::exists('chart_of_accounts', 'id')->whereNull('deleted_at')],
            'counterparts.*.amount' => ['required'],
        ]);

        // Acquire every affected COA in ID order, including another bank in a transfer.
        return DB::transaction(function () use ($request, $statement, $line, $data) {
            ChartOfAccount::whereIn('id', array_merge(array_column($data['counterparts'], 'chart_of_account_id'), [$statement->bankAccount->chart_of_account_id]))->orderBy('id')->lockForUpdate()->get();

            return $this->service->mutate($statement, function ($statement, $account) use ($request, $line, $data) {
                $line = $statement->lines()->whereKey($line->id)->lockForUpdate()->firstOrFail();
                $this->service->require(! $line->excluded_at && ! $line->matchGroups()->where('status', 'active')->exists(), 'Select an unmatched, included statement line.');
                $amount = Money::value($line->amount);
                $rows = [['chart_of_account_id' => $account->chart_of_account_id, 'general_ledger' => $line->reference,
                    'debit_amount' => $amount->isPositive() ? (string) $amount : null, 'credit_amount' => $amount->isNegative() ? (string) $amount->abs() : null]];
                $sum = Money::value('0');
                foreach ($data['counterparts'] as $counterpart) {
                    $value = Money::value($counterpart['amount']);
                    $this->service->require($value->isPositive() && (int) $counterpart['chart_of_account_id'] !== $account->chart_of_account_id, 'Counterparts must have positive amounts and a different chart of account.');
                    $sum = $sum->plus($value);
                    $rows[] = ['chart_of_account_id' => $counterpart['chart_of_account_id'], 'general_ledger' => $line->reference,
                        'debit_amount' => $amount->isNegative() ? (string) $value : null, 'credit_amount' => $amount->isPositive() ? (string) $value : null];
                }
                $this->service->require($sum->isEqualTo($amount->abs()), 'Counterparts must exactly balance the bank amount.');
                $voucherRequest = Request::create('/api/transaction-entries', 'POST', [
                    'vendor_id' => $data['vendor_id'] ?? null, 'transaction_type_id' => $data['transaction_type_id'],
                    'transaction_date' => $line->transaction_date->format('Y-m-d'), 'description' => $line->description, 'transactions' => $rows,
                ]);
                $voucherRequest->setUserResolver(fn () => $request->user());
                $response = app(TransactionEntryController::class)->store($voucherRequest);
                $entry = $response->getOriginalContent();
                $group = $this->service->match($statement, [$line->id], [$entry->transactions->first()->id], 'voucher');
                $this->service->event($account, $statement, 'voucher_created', ['transaction_entry_id' => $entry->id, 'group_id' => $group->id]);

                return response()->json(['voucher' => $entry, 'match' => $group], 201);
            });
        }, 3);
    }
}
