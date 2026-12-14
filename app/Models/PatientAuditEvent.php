<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientAuditEvent extends Model
{
    protected $fillable = [
        'unit_id',
        'patient_id',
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

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
