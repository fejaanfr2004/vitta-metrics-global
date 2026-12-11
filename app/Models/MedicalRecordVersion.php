<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalRecordVersion extends Model
{
    protected $fillable = [
        'medical_record_id',
        'changed_by',
        'version_number',
        'action',
        'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'encrypted:array',
        ];
    }

    public function medicalRecord(): BelongsTo
    {
        return $this->belongsTo(MedicalRecord::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
