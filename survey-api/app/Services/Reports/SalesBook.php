<?php

namespace App\Services\Reports;

use Illuminate\Support\Collection;

/**
 * VAT sales book (बिक्री खाता) under VAT Rule 23(1)(ja), built from the IRD sales register rows.
 * Credit notes arrive negative from the register, so totals are net of returns.
 * A bill with no VAT is an exempt sale; stamp duty is not a sale and stays out of total_sales.
 * An insurer makes no exports, so the export columns are always empty.
 */
class SalesBook
{
    public const COLUMNS = [
        'sn', 'date', 'invoice_no', 'buyer_name', 'buyer_pan', 'total_sales', 'exempt_sales',
        'taxable_value', 'tax', 'export_value', 'export_country', 'export_declaration_no', 'export_declaration_date',
    ];

    public const TOTAL_COLUMNS = ['total_sales', 'exempt_sales', 'taxable_value', 'tax', 'export_value'];

    public function __construct(private IrdSalesRegister $register) {}

    /** Filters: fiscal_year_id (required), branch_id, from, to (Y-m-d, inclusive). */
    public function rows(array $filters): Collection
    {
        $registerFilters = array_intersect_key($filters, array_flip(['fiscal_year_id', 'branch_id', 'from', 'to']))
            + ['vat_bill' => 'both', 'policy_type' => 'both'];

        return $this->register->rows($registerFilters)
            ->values()
            ->map(fn (array $row, int $index) => ['sn' => $index + 1] + self::fromRegisterRow($row));
    }

    public static function fromRegisterRow(array $row): array
    {
        $tax = round((float) ($row['tax_amount'] ?? 0), 2);
        $exempt = $tax == 0 ? round((float) ($row['amount'] ?? 0), 2) : 0.0;
        $taxable = $tax == 0 ? 0.0 : round((float) ($row['taxable_amount'] ?? 0), 2);
        $export = 0.0;

        return [
            'date' => $row['nep_bill_date'] ?? null,
            'invoice_no' => $row['bill_no'] ?? null,
            'buyer_name' => $row['customer_name'] ?? null,
            'buyer_pan' => $row['customer_pan'] ?? null,
            'total_sales' => round($exempt + $taxable + $tax + $export, 2),
            'exempt_sales' => $exempt,
            'taxable_value' => $taxable,
            'tax' => $tax,
            'export_value' => $export,
            'export_country' => null,
            'export_declaration_no' => null,
            'export_declaration_date' => null,
        ];
    }

    public function totals(Collection $rows): array
    {
        return collect(self::TOTAL_COLUMNS)
            ->mapWithKeys(fn (string $key) => [$key => round((float) $rows->sum($key), 2)])
            ->all();
    }
}
