<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    public function networks(): BelongsToMany
    {
        return $this->belongsToMany(Network::class, 'network_user', 'user_id', 'network_id')
            ->withPivot(['status', 'joined_at'])
            ->withTimestamps();
    }

    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'unit_user', 'user_id', 'unit_id')
            ->withPivot(['status', 'joined_at'])
            ->withTimestamps();
    }

    public function platformAdministratorGrants(): HasMany
    {
        return $this->hasMany(PlatformAdministrator::class);
    }

    public function platformGrantsGiven(): HasMany
    {
        return $this->hasMany(PlatformAdministrator::class, 'granted_by');
    }

    public function platformGrantsRevoked(): HasMany
    {
        return $this->hasMany(PlatformAdministrator::class, 'revoked_by');
    }

    // Medical records authored by this doctor.
    public function medicalRecordsAsDoctor(): HasMany
    {
        return $this->hasMany(MedicalRecord::class, 'doctor_id');
    }

    public function isPlatformAdministrator(): bool
    {
        return $this->platformAdministratorGrants()
            ->where('status', 'active')
            ->exists();
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // CRM leads created by this staff member.
    public function createdCrmLeads(): HasMany
    {
        return $this->hasMany(CrmLead::class, 'created_by');
    }

    // CRM leads assigned to this staff member.
    public function assignedCrmLeads(): HasMany
    {
        return $this->hasMany(CrmLead::class, 'assigned_to');
    }

    // CRM activities recorded by this staff member.
    public function crmLeadActivities(): HasMany
    {
        return $this->hasMany(CrmLeadActivity::class, 'created_by');
    }

    // CRM stage changes made by this staff member.
    public function crmLeadStageChanges(): HasMany
    {
        return $this->hasMany(CrmLeadStageHistory::class, 'changed_by');
    }

    // CRM tags created by this staff member.
    public function createdCrmTags(): HasMany
    {
        return $this->hasMany(CrmTag::class, 'created_by');
    }
}
