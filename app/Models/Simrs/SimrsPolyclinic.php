<?php

namespace App\Models\Simrs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimrsPolyclinic extends Model
{
    protected $table = 'simrs_polyclinics';

    protected $fillable = [
        'external_id',
        'name',
        'code',
        'description',
        'metadata',
        'last_synced_at',
        'is_active',
    ];

    protected $casts = [
        'metadata' => 'array',
        'last_synced_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function doctors(): HasMany
    {
        return $this->hasMany(SimrsDoctor::class, 'polyclinic_id', 'external_id');
    }
}
