<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankStatementReconciliationEvent extends Model
{
    protected $fillable = [
        'unit_id',
        'bank_statement_transaction_id',
        'financial_payment_id',
        'recorded_by',
        'action',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(
            BankStatementTransaction::class,
            'bank_statement_transaction_id'
        );
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(FinancialPayment::class, 'financial_payment_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
