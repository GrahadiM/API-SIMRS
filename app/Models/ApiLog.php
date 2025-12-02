<?php

namespace App\Models;

class ApiLog extends Model
{
    protected $casts = [
        'request' => 'array',
        'response' => 'array',
        'created_at' => 'datetime:Y-m-d H:i:s',
    ];

    // Scope untuk performance
    public function scopeRecentErrors($query, int $hours = 24)
    {
        return $query->where('status_code', '>=', 400)
                    ->where('created_at', '>=', now()->subHours($hours));
    }

    public function scopeSlowRequests($query, int $threshold = 1000)
    {
        return $query->where('response_time', '>', $threshold);
    }
}
