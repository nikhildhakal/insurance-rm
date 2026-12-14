<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicket extends Model
{
    protected $fillable = [
        'user_id',
        'ticket_number',
        'issue_type',
        'subject',
        'description',
        'screenshot_path',
        'browser_info',
        'page_url',
        'status',
        'resolved_at',
        'resolved_message',
        'external_response',
    ];

    protected $casts = [
        'browser_info' => 'array',
        'external_response' => 'array',
        'resolved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
