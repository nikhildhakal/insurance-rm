<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReportForward extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_id',
        'client_id',
        'forwarded_by',
        'remarks',
        'date',
        'assigned_to',
        'status',
    ];

    protected $casts = [
        'date' => 'datetime', 
        'deleted_at' => 'datetime',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function forwardedByUser()
    {
        return $this->belongsTo(User::class, 'forwarded_by');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
