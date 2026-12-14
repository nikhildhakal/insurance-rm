<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyorWorkshopRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_no',
        'client_name',
        'client_remarks',
        'client_rating',
        'workshop_name',
        'workshop_remarks',
        'workshop_fairness',
        'surveyor_name',
        'surveyor_remarks',
        'surveyor_rating',
        'claim_id',
        'client_id',
        'surveyor_id',
        'workshop_id',
    ];

    protected $casts = [
        'workshop_fairness' => 'integer',
        'surveyor_rating' => 'integer',
    ];

    /**
     * Get the claim that owns the rating.
     */
    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    /**
     * Get the client that owns the rating.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Get the surveyor that owns the rating.
     */
    public function surveyor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'surveyor_id');
    }

    /**
     * Get the workshop that owns the rating.
     */
    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    /**
     * Get the formatted workshop fairness rating.
     */
    public function getWorkshopFairnessFormattedAttribute(): string
    {
        return $this->workshop_fairness . '/100';
    }

    /**
     * Get the formatted client rating.
     */
    public function getClientRatingFormattedAttribute(): string
    {
        return $this->client_rating . '/100';
    }

    /**
     * Get the formatted surveyor rating.
     */
    public function getSurveyorRatingFormattedAttribute(): string
    {
        return $this->surveyor_rating . '/100';
    }
}
