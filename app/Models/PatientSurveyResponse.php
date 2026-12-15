<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientSurveyResponse extends Model
{
    protected $fillable = [
        'unit_id',
        'invitation_id',
        'patient_id',
        'nps_score',
        'satisfaction_score',
        'feedback',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'feedback' => 'encrypted',
            'submitted_at' => 'immutable_datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(
            PatientSurveyInvitation::class,
            'invitation_id'
        );
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
