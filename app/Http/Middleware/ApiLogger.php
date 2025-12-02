<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\ApiLog;
use Symfony\Component\HttpFoundation\Response;

class ApiLogger
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        $response = $next($request);

        $endTime = microtime(true);
        $responseTime = ($endTime - $startTime) * 1000; // Convert to milliseconds

        // Log API request
        ApiLog::create([
            'endpoint' => $request->path(),
            'method' => $request->method(),
            'request' => $this->getRequestData($request),
            'response' => $this->getResponseData($response),
            'status_code' => $response->getStatusCode(),
            'response_time' => $responseTime,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => auth()->id(),
        ]);

        return $response;
    }

    private function getRequestData(Request $request): array
    {
        return [
            'parameters' => $request->except(['password', 'token', 'authorization']),
            'headers' => $request->headers->all(),
        ];
    }

    private function getResponseData(Response $response): ?array
    {
        $content = $response->getContent();

        try {
            return json_decode($content, true) ?: ['content' => $content];
        } catch (\Exception $e) {
            return ['raw_content' => substr($content, 0, 1000)]; // Truncate if too long
        }
    }
}
