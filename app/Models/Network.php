<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Network extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'status',
    ];

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'network_user',
            'network_id',
            'user_id'
        )->withPivot(['status', 'joined_at'])->withTimestamps();
    }

    // Patient identities owned by this healthcare network.
    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }
}
