<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unit extends Model
{
    protected $fillable = [
        'network_id',
        'name',
        'slug',
        'status',
        'timezone',
    ];

    public function network(): BelongsTo
    {
        return $this->belongsTo(Network::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'unit_user', 'unit_id', 'user_id')
            ->withPivot(['status', 'joined_at'])
            ->withTimestamps();
    }

    // Patients associated with this clinic.
    public function patients(): BelongsToMany
    {
        return $this->belongsToMany(
            Patient::class,
            'unit_patient',
            'unit_id',
            'patient_id'
        )->withPivot(['status'])->withTimestamps();
    }

    // Patients whose identity is owned by this independent clinic.
    public function ownerPatients(): HasMany
    {
        return $this->hasMany(Patient::class, 'owner_unit_id');
    }

    // Medical records created and stored by this clinic.
    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }

    // Appointments belonging to this clinic.
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    // Consent events recorded by this clinic.
    public function patientConsentEvents(): HasMany
    {
        return $this->hasMany(PatientConsentEvent::class);
    }

    // Patient audit events recorded by this clinic.
    public function patientAuditEvents(): HasMany
    {
        return $this->hasMany(PatientAuditEvent::class);
    }

    // CRM leads belonging to this clinic.
    public function crmLeads(): HasMany
    {
        return $this->hasMany(CrmLead::class);
    }

    // CRM segmentation tags belonging to this clinic.
    public function crmTags(): HasMany
    {
        return $this->hasMany(CrmTag::class);
    }

    // CRM activities belonging to this clinic.
    public function crmLeadActivities(): HasMany
    {
        return $this->hasMany(CrmLeadActivity::class);
    }

    // CRM lead stage history belonging to this clinic.
    public function crmLeadStageHistories(): HasMany
    {
        return $this->hasMany(CrmLeadStageHistory::class);
    }

    public function patientRecallEvents(): HasMany
    {
        return $this->hasMany(PatientRecallEvent::class);
    }

    public function crmCampaigns(): HasMany
    {
        return $this->hasMany(CrmCampaign::class);
    }

    public function patientSurveyInvitations(): HasMany
    {
        return $this->hasMany(PatientSurveyInvitation::class);
    }

    public function patientSurveyResponses(): HasMany
    {
        return $this->hasMany(PatientSurveyResponse::class);
    }

    // Financial categories belonging to this clinic.
    public function financialCategories(): HasMany
    {
        return $this->hasMany(FinancialCategory::class);
    }

    // Financial income and expense entries belonging to this clinic.
    public function financialEntries(): HasMany
    {
        return $this->hasMany(FinancialEntry::class);
    }

    // Financial payments recorded by this clinic.
    public function financialPayments(): HasMany
    {
        return $this->hasMany(FinancialPayment::class);
    }

    // Financial audit events belonging to this clinic.
    public function financialAuditEvents(): HasMany
    {
        return $this->hasMany(FinancialAuditEvent::class);
    }

    // Daily physical cash closings belonging to this clinic.
    public function dailyCashClosings(): HasMany
    {
        return $this->hasMany(DailyCashClosing::class);
    }

    // Bank accounts belonging to this clinic.
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    // Bank account audit events belonging to this clinic.
    public function bankAccountAuditEvents(): HasMany
    {
        return $this->hasMany(BankAccountAuditEvent::class);
    }
}
