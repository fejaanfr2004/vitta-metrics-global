<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankAccount extends Model
{
    protected $fillable = [
        'unit_id',
        'created_by',
        'account_name',
        'bank_name',
        'account_holder_name',
        'account_number_encrypted',
        'account_number_last4',
        'account_type',
        'currency',
        'opening_balance',
        'is_active',
    ];

    protected $hidden = [
        'account_number_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'account_number_encrypted' => 'encrypted',
            'opening_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function getMaskedAccountNumberAttribute(): string
    {
        if (! $this->account_number_last4) {
            return 'Not provided';
        }

        return '•••• ' . $this->account_number_last4;
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function auditEvents(): HasMany
    {
        return $this->hasMany(BankAccountAuditEvent::class);
    }

    public function statementImports(): HasMany
    {
        return $this->hasMany(BankStatementImport::class);
    }

    public function statementTransactions(): HasMany
    {
        return $this->hasMany(BankStatementTransaction::class);
    }
}
