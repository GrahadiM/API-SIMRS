<?php

namespace App\Models\Simrs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimrsDoctor extends Model
{
    protected $table = 'simrs_doctors';

    protected $fillable = [
        'external_id',
        'name',
        'hospital',
        'polyclinic',
        'specialist',
        'hospital_id',
        'polyclinic_id',
        'specialist_id',
        'metadata',
        'last_synced_at',
        'is_active',
    ];

    protected $casts = [
        'metadata' => 'array',
        'last_synced_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(SimrsHospital::class, 'hospital_id');
    }

    public function polyclinicRelation(): BelongsTo
    {
        return $this->belongsTo(SimrsPolyclinic::class, 'polyclinic_id');
    }

    public function specializationRelation(): BelongsTo
    {
        return $this->belongsTo(SimrsSpecialist::class, 'specialization_id');
    }

    // Scope untuk query yang sering digunakan
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByHospital($query, $hospitalId)
    {
        return $query->where('hospital_id', $hospitalId);
    }

    public function scopeBySpecialization($query, $specialization)
    {
        return $query->where('specialization', 'like', "%{$specialization}%");
    }

    public function scopeByPolyclinic($query, $polyclinic)
    {
        return $query->where('polyclinic', 'like', "%{$polyclinic}%");
    }
}
