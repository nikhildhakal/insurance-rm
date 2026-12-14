<?php

namespace App\Services\Accounting;

use App\Models\Account\AccountHeadMapping;
use App\Models\Account\TransactionEntry;
use App\Models\Account\TransactionType;
use App\Models\Client;
use App\Models\FiscalYear;
use Illuminate\Support\Facades\DB;

/**
 * Vouchers for client deposits (advances taken before any policy):
 *
 *  - deposit taken:    RV  Dr deposit bank ledger, Cr Client Deposit (tagged to the client)
 *  - deposit refunded: PV  Dr Client Deposit (tagged to the client), Cr the deposit's bank ledger
 *
 * Using a deposit against a premium is part of the premium receipt voucher. The Client
 * Deposit head is the Receipt Voucher mapping's "Customer Deposit" (all classes). Posted in
 * the caller's transaction; linked to the deposit via source_type / source_id.
 */
class DepositVoucherPoster
{
    public const SOURCE_DEPOSIT = 'deposit_collection';

    public const SOURCE_REFUND = 'deposit_refund';

    public function __construct(
        private readonly VoucherNumber $voucherNumber,
        private readonly BankReconciliationService $reconciliation,
    ) {}

    /**
     * Pure: no database.
     *
     * @param  iterable<AccountHeadMapping>  $mappings  active collection rows
     * @return list<VoucherLine>
     */
    public static function lines(bool $refund, float $amount, ?int $bankLedgerId, int $clientId, iterable $mappings, string $bankNarration): array
    {
        $amount = round($amount, 2);
        $problems = [];
        $deposit = PremiumVoucherBuilder::resolveHeads($mappings, AccountHeadMapping::VOUCHER_COLLECTION, null)['client_deposit'] ?? null;
        if (!$deposit) {
            $problems[] = 'No ledger head for Customer Deposit (Accounting → Voucher Head Mapping, Receipt Voucher, All classes).';
        }
        if (!$bankLedgerId) {
            $problems[] = 'The deposit bank account has no ledger head.';
        }
        if ($amount <= 0) {
            $problems[] = 'The amount must be greater than zero.';
        }
        if ($problems) {
            throw new PolicyVoucherException($problems);
        }

        $bank = new VoucherLine(
            component: ReceiptVoucherBuilder::COMPONENT_BANK,
            chartOfAccountId: $bankLedgerId,
            debit: $refund ? 0.0 : $amount,
            credit: $refund ? $amount : 0.0,
            narration: $bankNarration,
        );
        $client = new VoucherLine(
            component: 'client_deposit',
            chartOfAccountId: (int) $deposit->chart_of_account_id,
            debit: $refund ? $amount : 0.0,
            credit: $refund ? 0.0 : $amount,
            narration: $refund ? 'Customer Deposit (refunded)' : 'Customer Deposit (received)',
            partyType: Client::class,
            partyId: $clientId,
        );

        return $refund ? [$client, $bank] : [$bank, $client];
    }

    /** RV for a deposit just taken. */
    public function postReceived(int $depositId, ?int $userId): TransactionEntry
    {
        $deposit = $this->deposit($depositId);
        $existing = TransactionEntry::query()->where('source_type', self::SOURCE_DEPOSIT)->where('source_id', $deposit->id)->first();
        if ($existing) {
            return $existing;
        }

        $narration = implode(' ', array_filter([
            $deposit->payment_mode,
            $deposit->cheque_number ? "no. {$deposit->cheque_number}" : null,
            ($deposit->bank || $deposit->bank_account_number) ? '('.trim("{$deposit->bank} {$deposit->bank_account_number}").')' : null,
        ]));

        return $this->post(
            slug: TransactionType::RECEIPT_VOUCHER,
            source: [self::SOURCE_DEPOSIT, $deposit->id],
            deposit: $deposit,
            lines: self::lines(false, (float) $deposit->amount, $this->bankLedger($deposit), (int) $deposit->client_id, $this->mappings(), mb_substr($narration, 0, 255)),
            date: substr((string) $deposit->deposit_date, 0, 10),
            description: "Customer deposit {$deposit->receipt_no}",
            userId: $userId ?? $deposit->created_by,
        );
    }

    /** PV for a refund of the deposit's unused balance, paid from the deposit's bank. A deposit can have several. */
    public function postRefund(int $depositId, float $amount, ?int $userId, string $date): TransactionEntry
    {
        $deposit = $this->deposit($depositId);

        return $this->post(
            slug: TransactionType::PAYMENT_VOUCHER,
            source: [self::SOURCE_REFUND, $deposit->id],
            deposit: $deposit,
            lines: self::lines(true, $amount, $this->bankLedger($deposit), (int) $deposit->client_id, $this->mappings(), 'Deposit refund'),
            date: $date,
            description: "Refund of customer deposit {$deposit->receipt_no}",
            userId: $userId,
        );
    }

    /** @param  list<VoucherLine>  $lines */
    private function post(string $slug, array $source, object $deposit, array $lines, string $date, string $description, ?int $userId): TransactionEntry
    {
        $type = TransactionType::query()->findOrFail(TransactionType::idForSlug($slug));
        $rows = array_map(fn (VoucherLine $l) => $l->toTransactionAttributes(), $lines);
        $this->reconciliation->guardVoucher(null, $rows, $date);

        $entry = TransactionEntry::create([
            'user_id' => $userId ?? $deposit->created_by,
            'vendor_id' => null,
            'client_id' => $deposit->client_id,
            'source_type' => $source[0],
            'source_id' => $source[1],
            'transaction_type_id' => $type->id,
            'fiscal_year_id' => FiscalYear::idForDate($date) ?? $deposit->fiscal_year_id,
            'voucher_no' => $this->voucherNumber->reserve($type->voucherPrefix(), $date),
            'transaction_date' => $date,
            'description' => $description,
        ]);
        foreach ($rows as $row) {
            $entry->transactions()->create($row);
        }

        return $entry;
    }

    private function deposit(int $id): object
    {
        return DB::table('deposit_collections')->where('id', $id)->first()
            ?? throw new PolicyVoucherException(['Customer deposit not found.']);
    }

    private function bankLedger(object $deposit): ?int
    {
        $id = DB::table('bank_accounts')->where('id', $deposit->bank_account_id)->value('chart_of_account_id');

        return $id ? (int) $id : null;
    }

    private function mappings(): iterable
    {
        return AccountHeadMapping::forVoucher(AccountHeadMapping::VOUCHER_COLLECTION, null)->get();
    }
}
