<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankStatementTransaction extends Model
{
    protected $fillable = [
        'unit_id',
        'bank_account_id',
        'bank_statement_import_id',
        'transaction_date',
        'description',
        'reference',
        'amount',
        'transaction_type',
        'fingerprint',
        'match_status',
        'matched_payment_id',
        'matched_by',
        'matched_at',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'immutable_date',
            'amount' => 'decimal:2',
            'matched_at' => 'immutable_datetime',
        ];
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function matchedPayment(): BelongsTo
    {
        return $this->belongsTo(FinancialPayment::class, 'matched_payment_id');
    }

    public function matcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'matched_by');
    }

    public function reconciliationEvents(): HasMany
    {
        return $this->hasMany(
            BankStatementReconciliationEvent::class,
            'bank_statement_transaction_id'
        )->orderBy('occurred_at');
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(BankStatementImport::class, 'bank_statement_import_id');
    }
}
