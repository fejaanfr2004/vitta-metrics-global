<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientRecallEvent extends Model
{
    protected $fillable = [
        'unit_id',
        'patient_id',
        'recorded_by',
        'contact_method',
        'outcome',
        'notes',
        'contacted_at',
        'follow_up_at',
    ];

    protected function casts(): array
    {
        return [
            'notes' => 'encrypted',
            'contacted_at' => 'datetime',
            'follow_up_at' => 'datetime',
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

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
