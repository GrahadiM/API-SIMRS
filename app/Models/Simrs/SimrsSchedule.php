<?php

namespace App\Models\Simrs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SimrsSchedule extends Model
{
    protected $table = 'simrs_schedules';

    protected $fillable = [
        'external_id',
        'doctor_id',
        'date',
        'start_time',
        'end_time',
        'quota',
        'booked',
        'metadata',
        'last_synced_at',
        'is_available',
    ];

    protected $casts = [
        'metadata' => 'array',
        'date' => 'date',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'last_synced_at' => 'datetime',
        'is_available' => 'boolean',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(SimrsDoctor::class, 'doctor_id');
    }

    // Scope untuk query
    public function scopeAvailable($query)
    {
        return $query->where('is_available', true)
                    ->whereColumn('booked', '<', 'quota');
    }

    public function scopeByDate($query, $date)
    {
        return $query->where('date', $date);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('date', '>=', now()->format('Y-m-d'));
    }

    public function getAvailableSlotsAttribute(): int
    {
        return max(0, $this->quota - $this->booked);
    }

    public function getIsFullAttribute(): bool
    {
        return $this->booked >= $this->quota;
    }
}
