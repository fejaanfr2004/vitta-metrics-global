<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyCashClosing extends Model
{
    protected $fillable = [
        'unit_id',
        'closed_by',
        'closing_date',
        'currency',
        'opening_cash',
        'cash_received',
        'cash_paid_out',
        'expected_closing_cash',
        'counted_closing_cash',
        'variance',
        'notes',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'closing_date' => 'immutable_date',
            'opening_cash' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'cash_paid_out' => 'decimal:2',
            'expected_closing_cash' => 'decimal:2',
            'counted_closing_cash' => 'decimal:2',
            'variance' => 'decimal:2',
            'notes' => 'encrypted',
            'closed_at' => 'immutable_datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function auditEvents(): HasMany
    {
        return $this->hasMany(DailyCashClosingAuditEvent::class);
    }
}
