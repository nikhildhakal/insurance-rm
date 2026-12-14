<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeputationQuotation extends Model
{
    use HasFactory;

    protected $table = 'deputation_quotations';

    protected $appends = [
        'quotations',
        'invoices',
    ];

    protected $hidden = [
        'entries',
    ];

    protected $fillable = [
        'claim_id',
        'deputation_date',
        'document_received_date',
        'report_submission_date',
        'bill_date',
        'reason_of_delay',
        'remarks',
    ];

    protected $casts = [
        'deputation_date' => 'date',
        'document_received_date' => 'date',
        'report_submission_date' => 'date',
        'bill_date' => 'date',
    ];

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(DeputationQuotationEntry::class)->orderBy('id');
    }

    public function quotationEntries(): HasMany
    {
        return $this->entries()->where('entry_type', 'quotation');
    }

    public function invoiceEntries(): HasMany
    {
        return $this->entries()->where('entry_type', 'invoice');
    }

    public function getQuotationsAttribute(): array
    {
        return $this->mapEntriesForResponse('quotation');
    }

    public function getInvoicesAttribute(): array
    {
        return $this->mapEntriesForResponse('invoice');
    }

    public function syncComputedTotals(): void
    {
        // Totals are now computed dynamically via accessors or in the controller.
    }

    private function mapEntriesForResponse(string $entryType): array
    {
        $entries = $this->relationLoaded('entries') ? $this->entries : $this->entries()->get();

        return $entries
            ->where('entry_type', $entryType)
            ->values()
            ->map(function (DeputationQuotationEntry $entry) use ($entryType) {
                $workshop = $entry->relationLoaded('workshop') ? $entry->workshop : $entry->workshop()->first();

                return [
                    'id' => $entry->id,
                    'claim_type' => $entry->claim_type,
                    'workshop_id' => $entry->workshop_id,
                    'workshop_name' => $workshop?->name,
                    'workshop_location' => $workshop?->location,
                    $entryType === 'quotation' ? 'quotation_amount' : 'invoice_amount' => (float) $entry->amount,
                    'workshop_type' => $workshop?->type,
                    'tp_vehicle_particular_id' => $entry->tp_vehicle_particular_id,
                    'vat_pan_no' => $workshop?->vat_pan_no,
                    'vat_pan_verified' => (bool) $workshop?->vat_pan_verified,
                ];
            })
            ->all();
    }
}
