<?php

namespace App\Services\Accounting;

use App\Models\Account\BankAccount;
use App\Models\Account\BankReconciliationEvent;
use App\Models\Account\BankReconciliationMatchGroup;
use App\Models\Account\BankStatement;
use App\Models\Account\ChartOfAccount;
use App\Models\Account\Transaction;
use App\Models\Account\TransactionEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BankReconciliationService
{
    public function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['reconciliation' => $message]);
        }
    }

    // All voucher writers and reconciliation actions acquire the COA lock first.
    public function lockAccount(BankAccount $account): BankAccount
    {
        ChartOfAccount::withTrashed()->whereKey($account->chart_of_account_id)->lockForUpdate()->firstOrFail();

        $current = BankAccount::whereKey($account->id)->lockForUpdate()->firstOrFail();
        $this->require($current->chart_of_account_id === $account->chart_of_account_id, 'The bank mapping changed. Refresh and retry.');

        return $current;
    }

    public function mutate(BankStatement $statement, callable $callback, bool $allowClosed = false): mixed
    {
        return DB::transaction(function () use ($statement, $callback, $allowClosed) {
            $account = $this->lockAccount($statement->bankAccount);
            $statement = BankStatement::whereKey($statement->id)->lockForUpdate()->firstOrFail();
            if (! $allowClosed) {
                $this->require($statement->status !== 'closed', 'Reopen this statement before changing it.');
                $this->require($account->is_active, 'Activate the bank account before changing statements.');
            }

            return $callback($statement, $account);
        }, 3);
    }

    public function event(BankAccount $account, ?BankStatement $statement, string $type, array $payload = []): void
    {
        BankReconciliationEvent::create([
            'bank_account_id' => $account->id, 'bank_statement_id' => $statement?->id,
            'user_id' => auth()->id(), 'event_type' => $type, 'payload' => $payload,
        ]);
    }

    public function bookBalance(BankAccount $account, string $date, bool $before = false): string
    {
        return (string) Money::sum(Transaction::where('chart_of_account_id', $account->chart_of_account_id)
            ->whereHas('transactionEntry', fn ($q) => $q->where('transaction_date', $before ? '<' : '<=', $date))
            ->get()->map(fn ($line) => Money::signed($line)));
    }

    public function assertOpening(BankAccount $account): void
    {
        $this->require(Money::value($account->opening_balance)->isEqualTo(
            $this->bookBalance($account, $account->reconciliation_start_date->format('Y-m-d'), true)
        ), 'The opening balance must equal the linked ledger balance before the reconciliation start date.');
    }

    public function eligibleLedger(BankStatement $statement)
    {
        return Transaction::where('chart_of_account_id', $statement->bankAccount->chart_of_account_id)
            ->whereHas('transactionEntry', fn ($q) => $q
                ->where('transaction_date', '>=', $statement->bankAccount->reconciliation_start_date->format('Y-m-d'))
                ->where('transaction_date', '<=', $statement->period_end->format('Y-m-d')))
            ->whereDoesntHave('reconciliationMatchGroups', fn ($q) => $q->where('status', 'active'))
            ->with('transactionEntry')->orderBy('id');
    }

    public function summary(BankStatement $statement): array
    {
        if ($statement->status === 'closed') {
            return [
                'book_balance' => $statement->book_balance_at_close,
                'outstanding_total' => $statement->outstanding_total_at_close,
                'adjusted_statement_balance' => $statement->adjusted_statement_balance_at_close,
                'difference' => $statement->difference_at_close,
                'outstanding' => $statement->outstandingItems()->with('transaction.transactionEntry')->get(),
            ];
        }
        $outstanding = $this->eligibleLedger($statement)->get();
        $total = Money::sum($outstanding->map(fn ($t) => Money::signed($t)));
        $adjusted = Money::value($statement->closing_balance)->plus($total);
        $book = $this->bookBalance($statement->bankAccount, $statement->period_end->format('Y-m-d'));
        $statementTotal = Money::sum($statement->lines()->whereNull('excluded_at')->pluck('amount'));

        return [
            'book_balance' => $book, 'outstanding_total' => (string) $total,
            'adjusted_statement_balance' => (string) $adjusted,
            'difference' => (string) $adjusted->minus($book),
            'statement_difference' => (string) Money::value($statement->opening_balance)->plus($statementTotal)->minus($statement->closing_balance),
            'outstanding' => $outstanding,
        ];
    }

    public function match(BankStatement $statement, array $lineIds, array $transactionIds, string $method = 'manual'): BankReconciliationMatchGroup
    {
        return $this->mutate($statement, function ($statement, $account) use ($lineIds, $transactionIds, $method) {
            $lines = $statement->lines()->whereIn('id', $lineIds)->whereNull('excluded_at')
                ->whereDoesntHave('matchGroups', fn ($q) => $q->where('status', 'active'))->lockForUpdate()->get();
            $transactions = $this->eligibleLedger($statement)->whereIn('id', $transactionIds)->lockForUpdate()->get();
            $this->require(count($lineIds) > 0 && count($transactionIds) > 0
                && $lines->count() === count($lineIds) && $transactions->count() === count($transactionIds),
                'Select available statement and bank ledger lines from this account. A line may only be matched once.');
            $amounts = $lines->map(fn ($l) => Money::value($l->amount))->concat($transactions->map(fn ($t) => Money::signed($t)));
            $positive = $amounts->first()->isPositive();
            $this->require($amounts->every(fn ($a) => ! $a->isZero() && $a->isPositive() === $positive), 'All selected lines must have the same cash direction.');
            $this->require(Money::equal(Money::sum($lines->pluck('amount')), Money::sum($transactions->map(fn ($t) => Money::signed($t)))), 'Selected statement and ledger totals must match within NPR 0.01.');
            $group = $statement->matchGroups()->create(['match_method' => $method, 'matched_by' => auth()->id(), 'matched_at' => now()]);
            $group->statementLines()->attach($lineIds);
            $group->transactions()->attach($transactionIds);
            $statement->update(['status' => 'reconciling']);
            $this->event($account, $statement, 'matched', ['group_id' => $group->id, 'line_ids' => $lineIds, 'transaction_ids' => $transactionIds]);

            return $group->load('statementLines', 'transactions.transactionEntry');
        });
    }

    public function close(BankStatement $statement): BankStatement
    {
        return $this->mutate($statement, function ($statement, $account) {
            $this->assertOpening($account);
            $this->require(! $statement->lines()->whereNull('excluded_at')->whereDoesntHave('matchGroups', fn ($q) => $q->where('status', 'active'))->exists(), 'Match every included statement line before closing.');
            $this->require(! $statement->lines()->whereNotNull('excluded_at')->where(fn ($q) => $q->whereNull('exclusion_reason')->orWhere('exclusion_reason', ''))->exists(), 'Excluded lines need a reason.');
            $summary = $this->summary($statement);
            $running = Money::value($statement->opening_balance);
            foreach ($statement->lines()->whereNull('excluded_at')->orderBy('transaction_date')->orderBy('id')->get() as $line) {
                $running = $running->plus($line->amount);
                if ($line->source_type === 'manual' && $line->running_balance !== null) {
                    $this->require(Money::equal($running, $line->running_balance), 'A manual running balance does not agree with the statement lines in date order.');
                }
            }
            $this->require(Money::equal($summary['statement_difference'], 0), 'Statement lines do not tie to the opening and closing balances.');
            $this->require(Money::equal($summary['difference'], 0), 'The reconciliation difference must be within NPR 0.01.');
            $statement->outstandingItems()->delete();
            foreach ($summary['outstanding'] as $transaction) {
                $statement->outstandingItems()->create(['transaction_id' => $transaction->id, 'signed_amount' => (string) Money::signed($transaction)]);
            }
            $statement->update([
                'status' => 'closed', 'closed_at' => now(), 'closed_by' => auth()->id(),
                'book_balance_at_close' => $summary['book_balance'], 'outstanding_total_at_close' => $summary['outstanding_total'],
                'adjusted_statement_balance_at_close' => $summary['adjusted_statement_balance'], 'difference_at_close' => $summary['difference'],
            ]);
            $this->event($account, $statement, 'closed', collect($summary)->except('outstanding')->all() + ['outstanding' => $summary['outstanding']->map(fn ($t) => ['transaction_id' => $t->id, 'amount' => (string) Money::signed($t)])->all()]);

            return $statement;
        });
    }

    public function reopen(BankStatement $statement, string $reason): BankStatement
    {
        return $this->mutate($statement, function ($statement, $account) use ($reason) {
            $this->require($statement->status === 'closed', 'Only closed statements can be reopened.');
            $this->require(! $account->statements()->where('period_end', '>', $statement->period_end)->exists(), 'Only the latest statement can be reopened. Remove a later draft first.');
            $statement->update(['status' => 'reconciling', 'reopened_by' => auth()->id(), 'reopened_at' => now()]);
            $this->event($account, $statement, 'reopened', ['reason' => $reason]);

            return $statement;
        }, true);
    }

    public function suggestions(BankStatement $statement): array
    {
        $ledger = $this->eligibleLedger($statement)->get();
        $suggestions = [];
        foreach ($statement->lines()->whereNull('excluded_at')->whereDoesntHave('matchGroups', fn ($q) => $q->where('status', 'active'))->get() as $line) {
            $normalize = fn ($v) => preg_replace('/[^\pL\pN]/u', '', mb_strtolower((string) $v));
            $candidates = $ledger->filter(fn ($t) => Money::equal($line->amount, Money::signed($t))
                && Money::value($line->amount)->isPositive() === Money::signed($t)->isPositive()
                && abs($line->transaction_date->diffInDays($t->transactionEntry->transaction_date)) <= 7)
                ->map(fn ($t) => [
                    'transaction_id' => $t->id,
                    'reference_match' => $normalize($line->reference) !== '' && in_array($normalize($line->reference), [$normalize($t->general_ledger), $normalize($t->transactionEntry->voucher_no)], true),
                    'days_apart' => abs($line->transaction_date->diffInDays($t->transactionEntry->transaction_date)),
                ])->sortBy([['reference_match', 'desc'], ['days_apart', 'asc'], ['transaction_id', 'asc']])->values()->all();
            $suggestions[] = ['statement_line_id' => $line->id, 'candidates' => $candidates];
        }

        return $suggestions;
    }

    public function lockReason(TransactionEntry $entry): ?string
    {
        if ($entry->transactions()->whereHas('reconciliationMatchGroups', fn ($q) => $q->where('status', 'active'))->exists()) {
            return 'This voucher has matched bank lines. Reopen the statement if closed, then unmatch the voucher.';
        }
        $accounts = BankAccount::whereIn('chart_of_account_id', $entry->transactions()->pluck('chart_of_account_id'))->get();
        foreach ($accounts as $account) {
            if ($this->dateLocked($account, $entry->transaction_date)) {
                return 'This voucher affects a closed period or the bank opening balance. Reopen the affected statements first.';
            }
        }

        return null;
    }

    private function dateLocked(BankAccount $account, string $date): bool
    {
        return $account->statements()->where('status', 'closed')->where('period_end', '>=', $date)->exists()
            || ($date < $account->reconciliation_start_date->format('Y-m-d') && $account->hasStatementHistory());
    }

    public function guardVoucher(?TransactionEntry $entry, array $rows, string $date): void
    {
        $ids = collect($rows)->pluck('chart_of_account_id')->merge($entry ? $entry->transactions()->pluck('chart_of_account_id') : [])->unique()->sort()->values();
        ChartOfAccount::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
        if ($entry) {
            $reason = $this->lockReason($entry);
            $this->require($reason === null, $reason ?? 'Voucher locked.');
        }
        foreach (BankAccount::whereIn('chart_of_account_id', collect($rows)->pluck('chart_of_account_id'))->get() as $account) {
            $this->require(! $this->dateLocked($account, $date), 'This posting would change a closed bank period or its opening balance.');
        }
    }
}
