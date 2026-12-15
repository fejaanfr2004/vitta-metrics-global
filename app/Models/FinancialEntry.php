<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialEntry extends Model
{
    protected $fillable = [
        'unit_id',
        'category_id',
        'created_by',
        'entry_type',
        'description',
        'counterparty',
        'reference',
        'amount',
        'currency',
        'entry_date',
        'due_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'entry_date' => 'immutable_date',
            'due_date' => 'immutable_date',
            'notes' => 'encrypted',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinancialCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FinancialPayment::class);
    }

    public function auditEvents(): HasMany
    {
        return $this->hasMany(FinancialAuditEvent::class);
    }
}
