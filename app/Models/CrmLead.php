<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmLead extends Model
{
    use SoftDeletes;

    public const STAGE_NEW = 'new_lead';
    public const STAGE_CONTACTED = 'contacted';
    public const STAGE_INTERESTED = 'interested';
    public const STAGE_APPOINTMENT_BOOKED = 'appointment_booked';
    public const STAGE_CONVERTED = 'converted';
    public const STAGE_LOST = 'lost';

    public const STAGES = [
        self::STAGE_NEW,
        self::STAGE_CONTACTED,
        self::STAGE_INTERESTED,
        self::STAGE_APPOINTMENT_BOOKED,
        self::STAGE_CONVERTED,
        self::STAGE_LOST,
    ];

    protected $fillable = [
        'unit_id',
        'crm_campaign_id',
        'created_by',
        'assigned_to',
        'converted_patient_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'source',
        'source_details',
        'stage',
        'notes',
        'lost_reason',
        'last_contacted_at',
        'converted_at',
    ];

    protected function casts(): array
    {
        return [
            'last_contacted_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(CrmCampaign::class, 'crm_campaign_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function convertedPatient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'converted_patient_id');
    }

    public function stageHistories(): HasMany
    {
        return $this->hasMany(CrmLeadStageHistory::class)
            ->orderBy('changed_at')
            ->orderBy('id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmLeadActivity::class)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(CrmTag::class, 'crm_lead_tag')
            ->withPivot('unit_id')
            ->wherePivot('unit_id', $this->unit_id)
            ->withTimestamps();
    }
}
