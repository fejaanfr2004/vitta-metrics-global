<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformAdministrator extends Model
{
    protected $fillable = [
        'user_id',
        'granted_by',
        'revoked_by',
        'status',
        'granted_at',
        'revoked_at',
        'grant_reason',
        'revocation_reason',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    // User receiving administrator access.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Administrator who granted access.
    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    // Administrator who revoked access.
    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }
}
