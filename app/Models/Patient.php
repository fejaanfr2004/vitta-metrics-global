<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    protected $fillable = [
        'first_name',
        'last_name',
        'date_of_birth',
        'sex',
        'email',
        'phone',
        'address',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    public function network(): BelongsTo
    {
        return $this->belongsTo(Network::class);
    }

    public function ownerUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'owner_unit_id');
    }

    public function units(): BelongsToMany
    {
        return $this->belongsToMany(
            Unit::class,
            'unit_patient',
            'patient_id',
            'unit_id'
        )->withPivot(['status'])->withTimestamps();
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }

    public function consentEvents(): HasMany
    {
        return $this->hasMany(PatientConsentEvent::class)
            ->orderBy('occurred_at')
            ->orderBy('id');
    }

    public function auditEvents(): HasMany
    {
        return $this->hasMany(PatientAuditEvent::class)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id');
    }

    // CRM enquiries converted into this registered patient.
    public function crmLeads(): HasMany
    {
        return $this->hasMany(CrmLead::class, 'converted_patient_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function recallEvents(): HasMany
    {
        return $this->hasMany(PatientRecallEvent::class);
    }
}
