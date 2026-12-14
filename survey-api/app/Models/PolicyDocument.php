<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyDocument extends Model
{
    protected $fillable = [
        'policy_id', 'client_id', 'policy_number', 'document_no', 'document_type',
        'policy_type', 'endorsement_type', 'document_data', 'created_by',
    ];

    protected $casts = ['document_data' => 'array'];
}
