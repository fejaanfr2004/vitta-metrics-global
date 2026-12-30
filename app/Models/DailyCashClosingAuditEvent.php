<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyCashClosingAuditEvent extends Model
{
    protected $fillable = [
        'unit_id',
        'daily_cash_closing_id',
        'recorded_by',
        'action',
        'changed_fields',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'changed_fields' => 'array',
            'occurred_at' => 'immutable_datetime',
        ];
    }

    public function closing(): BelongsTo
    {
        return $this->belongsTo(
            DailyCashClosing::class,
            'daily_cash_closing_id'
        );
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
