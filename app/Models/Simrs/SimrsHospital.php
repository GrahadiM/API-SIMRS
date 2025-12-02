<?php

namespace App\Models\Simrs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimrsHospital extends Model
{
    protected $table = 'simrs_hospitals';

    protected $fillable = [
        'external_id',
        'name',
        'code',
        'address',
        'phone',
        'email',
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
        return $this->hasMany(SimrsDoctor::class, 'hospital_id');
    }

    // Scope untuk query yang sering digunakan
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRecentlySynced($query, $hours = 1)
    {
        return $query->where('last_synced_at', '>=', now()->subHours($hours));
    }
}
