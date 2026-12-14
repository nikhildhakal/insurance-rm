<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account\TransactionEntry;
use App\Models\Account\TransactionType;
use App\Models\FiscalYear;
use App\Services\Accounting\BankReconciliationService;
use App\Services\Accounting\Money;
use App\Services\Accounting\VoucherNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionEntryController extends Controller
{
    public function index(Request $request)
    {
        $perPage = max(1, min((int) $request->query('per_page', 20), 500));
        $search = trim((string) $request->query('search', ''));
        $fiscalYearId = $request->integer('fiscal_year_id') ?: null;

        $entries = TransactionEntry::with([
            'user:id,name',
            'vendor:id,vendor_id,name',
            ...self::policyRelations(),
            'transactionType:id,name,slug,code',
            'fiscalYear:id,fiscal_year',
            'transactions.chartOfAccount.accountSubType.accountType',
        ])
            ->when($fiscalYearId, fn ($query) => $query->where('fiscal_year_id', $fiscalYearId))
            ->listFilters([
                'transaction_type_id' => $request->integer('transaction_type_id') ?: null,
                'date_from' => $request->date('date_from')?->toDateString(),
                'date_to' => $request->date('date_to')?->toDateString(),
                'entry' => $request->query('entry'),
            ])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.mb_strtolower($search).'%';

                $query->where(function ($q) use ($like) {
                    $q->whereRaw('LOWER(voucher_no) like ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(transaction_date, \'\')) like ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) like ?', [$like])
                        ->orWhereHas('vendor', function ($vendorQuery) use ($like) {
                            $vendorQuery->whereRaw('LOWER(COALESCE(vendor_id, \'\')) like ?', [$like])
                                ->orWhereRaw('LOWER(name) like ?', [$like]);
                        })
                        ->orWhereHas('policy', function ($policyQuery) use ($like) {
                            $policyQuery->whereRaw('LOWER(COALESCE(policy_number, \'\')) like ?', [$like])
                                ->orWhereHas('client', function ($clientQuery) use ($like) {
                                    $clientQuery->whereRaw('LOWER(COALESCE(c_name, \'\')) like ?', [$like]);
                                });
                        })
                        ->orWhereHas('transactionType', function ($typeQuery) use ($like) {
                            $typeQuery->whereRaw('LOWER(name) like ?', [$like]);
                        })
                        ->orWhereHas('transactions', function ($transactionQuery) use ($like) {
                            $transactionQuery->whereRaw('LOWER(COALESCE(general_ledger, \'\')) like ?', [$like])
                                ->orWhereRaw('LOWER(COALESCE(description, \'\')) like ?', [$like])
                                ->orWhereRaw('LOWER(COALESCE(cheque_number, \'\')) like ?', [$like])
                                ->orWhereHas('chartOfAccount', function ($accountQuery) use ($like) {
                                    $accountQuery->whereRaw('LOWER(COALESCE(account_name, \'\')) like ?', [$like])
                                        ->orWhereRaw('LOWER(COALESCE(code, \'\')) like ?', [$like])
                                        ->orWhereRaw('LOWER(COALESCE(budget_code, \'\')) like ?', [$like])
                                        ->orWhereHas('accountSubType', function ($subTypeQuery) use ($like) {
                                            $subTypeQuery->whereRaw('LOWER(COALESCE(name, \'\')) like ?', [$like])
                                                ->orWhereRaw('LOWER(COALESCE(code, \'\')) like ?', [$like])
                                                ->orWhereHas('accountType', function ($typeQuery) use ($like) {
                                                    $typeQuery->whereRaw('LOWER(COALESCE(name, \'\')) like ?', [$like]);
                                                });
                                        });
                                });
                        });
                });
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->through(fn ($entry) => self::withoutClientAppends($entry)->setAppends(['reconciliation_locked', 'reconciliation_lock_reason', 'posting_locked', 'posting_lock_reason']))
            ->withQueryString();

        return response()->json($entries);
    }

    public function show(TransactionEntry $transactionEntry)
    {
        return response()->json($this->loadRelations($transactionEntry));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $type = $this->manualType($data['transaction_type_id']);
        $transactions = $this->validatedTransactions($data['transactions']);
        $this->assertBalanced($transactions);
        $fiscalYearId = $this->fiscalYearFor($data['transaction_date']);

        $entry = DB::transaction(function () use ($request, $data, $transactions, $type, $fiscalYearId) {
            app(BankReconciliationService::class)->guardVoucher(null, $transactions, $data['transaction_date']);
            $voucherNo = app(VoucherNumber::class)->reserve($type->voucherPrefix(), $data['transaction_date']);

            $entry = TransactionEntry::create([
                'user_id' => $request->user()?->id,
                'vendor_id' => $data['vendor_id'] ?? null,
                'transaction_type_id' => $data['transaction_type_id'],
                'fiscal_year_id' => $fiscalYearId,
                'voucher_no' => $voucherNo,
                'transaction_date' => $data['transaction_date'],
                'description' => $data['description'] ?? null,
            ]);

            $this->syncTransactions($entry, $transactions);

            return $entry;
        });

        return response()->json($this->loadRelations($entry), 201);
    }

    public function update(Request $request, TransactionEntry $transactionEntry)
    {
        $this->assertNotPostingLocked($transactionEntry);
        $data = $this->validatedData($request);

        // The voucher number carries the type code, so the type is fixed once numbered.
        if ((int) $data['transaction_type_id'] !== (int) $transactionEntry->transaction_type_id) {
            throw ValidationException::withMessages([
                'transaction_type_id' => 'The voucher type cannot be changed after the voucher is numbered. Delete it and create a new voucher instead.',
            ]);
        }

        $transactions = $this->validatedTransactions($data['transactions']);
        $this->assertBalanced($transactions);
        $fiscalYearId = $this->fiscalYearFor($data['transaction_date']);

        DB::transaction(function () use ($request, $transactionEntry, $data, $transactions, $fiscalYearId) {
            app(BankReconciliationService::class)->guardVoucher($transactionEntry, $transactions, $data['transaction_date']);
            $transactionEntry->update([
                'user_id' => $request->user()?->id,
                'vendor_id' => $data['vendor_id'] ?? null,
                'transaction_type_id' => $data['transaction_type_id'],
                'fiscal_year_id' => $fiscalYearId,
                'transaction_date' => $data['transaction_date'],
                'description' => $data['description'] ?? null,
            ]);

            $transactionEntry->transactions()->delete();
            $this->syncTransactions($transactionEntry, $transactions);
        });

        return response()->json($this->loadRelations($transactionEntry->fresh()));
    }

    public function destroy(TransactionEntry $transactionEntry)
    {
        $this->assertNotPostingLocked($transactionEntry);

        DB::transaction(function () use ($transactionEntry) {
            app(BankReconciliationService::class)->guardVoucher($transactionEntry, [], $transactionEntry->transaction_date);
            $transactionEntry->transactions()->delete();
            $transactionEntry->delete();
        });

        return response()->noContent();
    }

    public function nextVoucherNo(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'transaction_type_id' => ['nullable', 'integer', Rule::exists('transaction_types', 'id')->whereNull('deleted_at')],
        ]);

        $date = $request->query('date') ?: now()->toDateString();
        $type = $request->query('transaction_type_id') ? TransactionType::find($request->query('transaction_type_id')) : null;

        $fiscalYearId = FiscalYear::idForDate($date);

        return response()->json([
            // No type chosen yet: there is no prefix to number with.
            'voucher_no' => $type ? app(VoucherNumber::class)->preview($type->voucherPrefix(), $date) : null,
            'fiscal_year' => $fiscalYearId ? FiscalYear::query()->find($fiscalYearId, ['id', 'fiscal_year']) : null,
        ]);
    }

    /** Fiscal years for voucher filters; needs only accounting access. */
    public function fiscalYears()
    {
        return response()->json(
            FiscalYear::query()->orderByDesc('start_date')->get(['id', 'fiscal_year', 'start_date', 'end_date', 'is_default'])
        );
    }

    private function assertNotPostingLocked(TransactionEntry $entry): void
    {
        if ($reason = $entry->posting_lock_reason) {
            throw ValidationException::withMessages(['transaction_entry' => $reason]);
        }
    }

    /** A voucher belongs to the fiscal year its date falls in. */
    private function fiscalYearFor(string $date): int
    {
        return FiscalYear::idForDate($date) ?? throw ValidationException::withMessages([
            'transaction_date' => "No fiscal year covers {$date}. Add it under Fiscal Years first.",
        ]);
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            // Payee is optional; the voucher forms no longer ask for it.
            'vendor_id' => ['nullable', 'integer', Rule::exists('vendors', 'id')->whereNull('deleted_at')],
            'transaction_type_id' => ['required', 'integer', Rule::exists('transaction_types', 'id')->whereNull('deleted_at')],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string'],
            'transactions' => ['required', 'array', 'min:1'],
            'transactions.*.chart_of_account_id' => ['required', 'integer', Rule::exists('chart_of_accounts', 'id')->whereNull('deleted_at')],
            'transactions.*.general_ledger' => ['nullable', 'string', 'max:255'],
            'transactions.*.description' => ['nullable', 'string', 'max:255'],
            'transactions.*.cheque_number' => ['nullable', 'string', 'max:50'],
            'transactions.*.debit_amount' => ['nullable', 'numeric', 'min:0'],
            'transactions.*.credit_amount' => ['nullable', 'numeric', 'min:0'],
        ]);
    }

    private function validatedTransactions(array $transactions): array
    {
        $normalized = [];

        foreach ($transactions as $index => $transaction) {
            $debit = isset($transaction['debit_amount']) && $transaction['debit_amount'] !== ''
                ? Money::value($transaction['debit_amount'])
                : Money::value('0');
            $credit = isset($transaction['credit_amount']) && $transaction['credit_amount'] !== ''
                ? Money::value($transaction['credit_amount'])
                : Money::value('0');

            if (! $debit->isPositive() && ! $credit->isPositive()) {
                throw ValidationException::withMessages([
                    "transactions.$index.debit_amount" => 'Either debit or credit amount is required.',
                ]);
            }

            if ($debit->isPositive() && $credit->isPositive()) {
                throw ValidationException::withMessages([
                    "transactions.$index.debit_amount" => 'Only one of debit or credit can be greater than zero.',
                ]);
            }

            $normalized[] = [
                'chart_of_account_id' => (int) $transaction['chart_of_account_id'],
                'general_ledger' => trim((string) ($transaction['general_ledger'] ?? '')) ?: null,
                'description' => trim((string) ($transaction['description'] ?? '')) ?: null,
                'cheque_number' => trim((string) ($transaction['cheque_number'] ?? '')) ?: null,
                'debit_amount' => $debit->isPositive() ? (string) $debit : null,
                'credit_amount' => $credit->isPositive() ? (string) $credit : null,
            ];
        }

        return $normalized;
    }

    private function assertBalanced(array $transactions): void
    {
        $debitTotal = Money::sum(array_map(fn ($t) => Money::value($t['debit_amount']), $transactions));
        $creditTotal = Money::sum(array_map(fn ($t) => Money::value($t['credit_amount']), $transactions));

        if (! $debitTotal->isEqualTo($creditTotal)) {
            throw ValidationException::withMessages([
                'transactions' => 'Total debit and credit amounts must match.',
            ]);
        }
    }

    private function syncTransactions(TransactionEntry $entry, array $transactions): void
    {
        foreach ($transactions as $transaction) {
            $entry->transactions()->create($transaction);
        }
    }

    private function loadRelations(TransactionEntry $transactionEntry): TransactionEntry
    {
        $transactionEntry->setAppends(['reconciliation_locked', 'reconciliation_lock_reason', 'posting_locked', 'posting_lock_reason'])->load([
            'user:id,name',
            'vendor:id,vendor_id,name',
            ...self::policyRelations(),
            'transactionType:id,name,slug,code',
            'fiscalYear:id,fiscal_year',
            'transactions.chartOfAccount.accountSubType.accountType',
        ]);

        return self::withoutClientAppends($transactionEntry);
    }

    /** Policy and deposit vouchers have no vendor; their client names who the voucher is for. */
    private static function policyRelations(): array
    {
        return [
            'policy' => fn ($query) => $query->withTrashed()->select('id', 'policy_number', 'client_id'),
            'policy.client' => fn ($query) => $query->withTrashed()->select('id', 'c_name', 'code'),
            'client' => fn ($query) => $query->select('id', 'c_name', 'code'),
        ];
    }

    /** Client appends run extra queries per row; the voucher only needs the name. */
    private static function withoutClientAppends(TransactionEntry $entry): TransactionEntry
    {
        $entry->policy?->client?->setAppends([]);
        $entry->client?->setAppends([]);

        return $entry;
    }

    /** Staff enter only the manual types (Journal, Payment, Bank Receipt); the others are posted by the system. */
    private function manualType(int $typeId): TransactionType
    {
        $type = TransactionType::findOrFail($typeId);

        if (! $type->isManual()) {
            throw ValidationException::withMessages([
                'transaction_type_id' => 'Choose a Journal, Payment or Bank Receipt voucher. Other voucher types are posted automatically.',
            ]);
        }

        return $type;
    }
}
