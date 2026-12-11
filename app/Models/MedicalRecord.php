<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicalRecord extends Model
{
    protected $fillable = [
        'record_date',
        'diagnosis',
        'symptoms',
        'clinical_notes',
        'treatment_plan',
        'follow_up_date',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'follow_up_date' => 'date',
            'diagnosis' => 'encrypted',
            'symptoms' => 'encrypted',
            'clinical_notes' => 'encrypted',
            'treatment_plan' => 'encrypted',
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

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(MedicalRecordVersion::class);
    }
}
