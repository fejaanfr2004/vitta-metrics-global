<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmCampaign extends Model
{
    protected $fillable = [
        'unit_id',
        'created_by',
        'name',
        'audience',
        'channel',
        'subject',
        'message',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'message' => 'encrypted',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(CrmCampaignRecipient::class, 'crm_campaign_id');
    }
}
