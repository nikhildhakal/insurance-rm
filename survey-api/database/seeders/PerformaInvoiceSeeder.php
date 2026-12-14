<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\PerformaInvoice;
use Illuminate\Database\Seeder;

class PerformaInvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $claims = Claim::with('client.surveyor')->get();

        if ($claims->isEmpty()) {
            $this->command->warn('No claims found. Please seed claims before performa invoices.');
            return;
        }

        foreach ($claims as $claim) {
            $registrationType = $claim->client?->surveyor?->registration_type ?: 'pan';
            $invoiceType = $claim->id % 2 === 0 ? 'outstation' : 'local';

            $items = $invoiceType === 'outstation'
                ? [
                    $this->makeItem('Professional Fee (Outstation)', true, 1, 8500, 'Final survey fee'),
                    $this->makeItem('With Outstation (50%)', true, 1, 4250, 'Additional outstation loading'),
                    $this->makeItem('Flight (KTM-SIMARA-KTM)', true, 1, 6800, 'Round trip airfare', 'KTM-SIMARA-KTM', [
                        ['name' => 'flight-ticket.pdf', 'type' => 'application/pdf', 'data' => 'seed-flight-bill'],
                    ]),
                    $this->makeItem('By Road Travel', false, 1, 2200, 'Airport transfer', 'Kathmandu to Birgunj', [
                        ['name' => 'road-travel-receipt.jpg', 'type' => 'image/jpeg', 'data' => 'seed-road-bill'],
                    ]),
                    $this->makeItem('Photographs', false, 12, 75, 'Site and damage photos'),
                    $this->makeItem('Hotel Cost', false, 1, 3200, 'One night stay', '', [
                        ['name' => 'hotel-invoice.pdf', 'type' => 'application/pdf', 'data' => 'seed-hotel-bill'],
                    ]),
                    $this->makeItem('DSA', false, 2, 1500, 'Field visit allowance'),
                ]
                : [
                    $this->makeItem('Professional Fee (Location)', true, 1, 6000, 'Local survey fee'),
                    $this->makeItem('By Road Travel', false, 1, 1400, 'Within valley travel', 'Kathmandu to Bhaktapur', [
                        ['name' => 'local-travel-bill.jpg', 'type' => 'image/jpeg', 'data' => 'seed-local-road-bill'],
                    ]),
                    $this->makeItem('Photographs', false, 8, 75, 'Damage photo prints'),
                    $this->makeItem('DSA', false, 1, 900, 'Single day allowance'),
                ];

            $subtotal = collect($items)->sum(fn($item) => (float) ($item['amount'] ?? 0));
            $vatAmount = $registrationType === 'vat' ? round($subtotal * 0.13, 2) : 0;
            $total = $subtotal + $vatAmount;

            PerformaInvoice::updateOrCreate(
                ['claim_id' => $claim->id],
                [
                    'invoice_type' => $invoiceType,
                    'report_no' => sprintf('PI-%04d', $claim->id),
                    'subtotal' => $subtotal,
                    'vat_amount' => $vatAmount,
                    'total' => $total,
                    'items' => $items,
                    'remarks' => 'Seeded performa invoice for report and PDF verification.',
                ]
            );
        }

        $this->command->info('Performa invoices seeded for ' . PerformaInvoice::count() . ' claims.');
    }

    private function makeItem(
        string $particular,
        bool $lockedParticular,
        int|float $qty,
        int|float $rate,
        string $remarks = '',
        string $detail = '',
        array $bills = []
    ): array {
        $amount = round((float) $qty * (float) $rate, 2);

        return [
            'particular' => $particular,
            'locked_particular' => $lockedParticular,
            'qty' => $qty,
            'rate' => $rate,
            'amount' => $amount,
            'remarks' => $remarks,
            'detail' => $detail,
            'bill_name' => $bills[0]['name'] ?? '',
            'bill_data' => $bills[0]['data'] ?? '',
            'bills' => $bills,
        ];
    }
}
