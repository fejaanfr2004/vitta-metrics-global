<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmCampaignRecipient extends Model
{
    protected $fillable = [
        'unit_id',
        'crm_campaign_id',
        'patient_id',
        'delivery_status',
        'delivered_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'delivered_at' => 'immutable_datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(CrmCampaign::class, 'crm_campaign_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
