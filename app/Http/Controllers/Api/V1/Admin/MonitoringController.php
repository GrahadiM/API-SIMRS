<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Models\ApiLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MonitoringController extends ApiController
{
    public function stats(): JsonResponse
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        $stats = [
            'today' => [
                'total_requests' => ApiLog::whereDate('created_at', $today)->count(),
                'success_rate' => $this->calculateSuccessRate($today),
                'avg_response_time' => ApiLog::whereDate('created_at', $today)->avg('response_time'),
                'error_count' => ApiLog::whereDate('created_at', $today)->where('status_code', '>=', 400)->count(),
            ],
            'yesterday' => [
                'total_requests' => ApiLog::whereDate('created_at', $yesterday)->count(),
                'success_rate' => $this->calculateSuccessRate($yesterday),
                'avg_response_time' => ApiLog::whereDate('created_at', $yesterday)->avg('response_time'),
                'error_count' => ApiLog::whereDate('created_at', $yesterday)->where('status_code', '>=', 400)->count(),
            ],
            'top_endpoints' => $this->getTopEndpoints($today),
            'recent_errors' => ApiLog::with('user')
                ->where('status_code', '>=', 400)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get(),
        ];

        return $this->success($stats, 'Monitoring stats retrieved');
    }

    private function calculateSuccessRate(Carbon $date): float
    {
        $total = ApiLog::whereDate('created_at', $date)->count();
        $success = ApiLog::whereDate('created_at', $date)->where('status_code', '<', 400)->count();

        return $total > 0 ? ($success / $total) * 100 : 0;
    }

    private function getTopEndpoints(Carbon $date): array
    {
        return ApiLog::whereDate('created_at', $date)
            ->select('endpoint', DB::raw('count(*) as request_count'))
            ->groupBy('endpoint')
            ->orderBy('request_count', 'desc')
            ->limit(10)
            ->get()
            ->toArray();
    }
}
