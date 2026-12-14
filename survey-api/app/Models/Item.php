<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function workshopRecords(): HasMany
    {
        return $this->hasMany(WorkshopRecord::class);
    }

    public static function searchSimilar(string $query, int $limit = 10): Collection
    {
        return static::selectRaw('
            items.*,
            workshops.name AS workshop_name,
            workshops.type AS workshop_type,
            workshop_records.rate AS latest_rate,
            workshop_records.quantity,
            workshop_records.quotation_amount,
            workshop_records.assessed_amount,
            workshop_records.bill_type,
            workshop_records.remarks,
            workshop_records.date AS latest_date,
            workshop_records.workshop_id
        ')
        ->leftJoin('workshop_records', function ($join) {
            $join->on('workshop_records.item_id', '=', 'items.id')
                ->whereRaw('workshop_records.id = (
                    SELECT id FROM workshop_records wr
                    WHERE wr.item_id = items.id
                    ORDER BY date DESC, id DESC
                    LIMIT 1
                )');
        })
        ->leftJoin('workshops', 'workshops.id', '=', 'workshop_records.workshop_id')
        ->where('items.name', 'LIKE', "%{$query}%")
        ->whereNotNull('workshops.name')
        // ->where('workshop_records.date', '>=', now()->subYear()->toDateString())
        ->groupBy(
            'items.id',
            'items.name',
            'items.created_at',
            'items.updated_at',
            'workshops.id',
            'workshops.name',
            'workshops.type',
            'workshop_records.rate',
            'workshop_records.quantity',
            'workshop_records.quotation_amount',
            'workshop_records.assessed_amount',
            'workshop_records.bill_type',
            'workshop_records.date',
            'workshop_records.remarks',
            'workshop_records.workshop_id'
        )
        ->limit($limit)
        ->get();
    }
}
