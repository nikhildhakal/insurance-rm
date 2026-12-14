<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enclosure extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_id',
        'final_survey_report',
        'concerned_submitted_documents',
        'photographs',
        'professional_fee_expenses_bill',
        'performance_service_fee_bill',
        'police_report',
        'estimates_of_repair_od',
        'final_bill_of_repair_od',
        'copy_of_bill_book_od',
        'copy_of_license_od',
        'estimates_of_repair_tp',
        'final_bill_of_repair_tp',
        'copy_of_bill_book_tp',
        'copy_of_license_tp',
        'claim_form',
        'drivers_letter',
        'number_of_pictures',
        'remarks',
        'incident_video',
        'incident_video_original_name',
        'incident_video_file_type',
        'incident_video_file_size',
        'incident_video_uploaded_at',
    ];

    protected $casts = [
        'number_of_pictures' => 'integer',
        'incident_video' => 'integer',
        'incident_video_file_size' => 'integer',
        'incident_video_uploaded_at' => 'datetime',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }
}
