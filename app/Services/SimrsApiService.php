<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Exceptions\SimrsApiException;

class SimrsApiService
{
    private $baseUrl;
    private $username;
    private $password;
    private $token;

    public function __construct(string $baseUrl, string $username, string $password)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->username = $username;
        $this->password = $password;
    }

    /**
     * Authenticate dengan SIMRS API
     */
    public function authenticate(): string
    {
        $cacheKey = 'simrs_token_' . md5($this->username);

        return Cache::remember($cacheKey, 3500, function () { // 58 menit
            $response = Http::asForm()->post($this->baseUrl . '/api/v1/login', [
                'username' => $this->username,
                'password' => $this->password,
            ]);

            if (!$response->successful()) {
                throw new SimrsApiException(
                    'Authentication failed: ' . $response->body(),
                    $response->status()
                );
            }

            $data = $response->json();

            if (!isset($data['token'])) {
                throw new SimrsApiException('Token not found in response');
            }

            return $data['token'];
        });
    }

    /**
     * Get authenticated HTTP client
     */
    private function client(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withToken($this->authenticate())
            ->withOptions([
                'base_uri' => $this->baseUrl,
                'timeout' => 30,
            ])
            ->retry(
                config('simrs.retry.attempts', 3),
                config('simrs.retry.delay', 100)
            );
    }

    /**
     * Generic GET request dengan cache
     */
    public function get(string $endpoint, array $params = [], bool $useCache = true): array
    {
        $cacheKey = config('simrs.cache.prefix', 'simrs_') . md5($endpoint . serialize($params));

        if ($useCache && config('simrs.cache.enabled', true)) {
            return Cache::remember(
                $cacheKey,
                config('simrs.cache.ttl', 300),
                fn() => $this->executeGet($endpoint, $params)
            );
        }

        return $this->executeGet($endpoint, $params);
    }

    private function executeGet(string $endpoint, array $params): array
    {
        $response = $this->client()->get($endpoint, $params);

        return $this->handleResponse($response);
    }

    /**
     * Generic POST request
     */
    public function post(string $endpoint, array $data = [], string $contentType = 'json'): array
    {
        $client = $this->client();

        // Handle different content types
        if ($contentType === 'form') {
            $client->asForm();
        } elseif ($contentType === 'multipart') {
            $client->asMultipart();
        }

        $response = $client->post($endpoint, $data);

        return $this->handleResponse($response);
    }

    /**
     * Handle API response
     */
    private function handleResponse($response): array
    {
        if ($response->successful()) {
            return $response->json() ?? [];
        }

        Log::error('SIMRS API Error', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        throw new SimrsApiException(
            'API Request failed: ' . $response->body(),
            $response->status()
        );
    }

    /**
     * Clear cache for specific endpoint
     */
    public function clearCache(string $endpoint, array $params = []): void
    {
        $cacheKey = config('simrs.cache.prefix', 'simrs_') . md5($endpoint . serialize($params));
        Cache::forget($cacheKey);
    }

    /**
     * Specific API methods berdasarkan Postman collection
     */

    // Master Data
    public function getDoctors(int $page = 1): array
    {
        return $this->get(config('simrs.endpoints.doctors'), ['page' => $page]);
    }

    public function getPolyclinics(): array
    {
        return $this->get(config('simrs.endpoints.poli'));
    }

    public function getSpecialists(): array
    {
        return $this->get(config('simrs.endpoints.specialist'));
    }

    public function getHospitals(): array
    {
        return $this->get(config('simrs.endpoints.hospitals'));
    }

    // Relational Data
    public function getDoctorsByPolyclinic(int $poliId): array
    {
        return $this->get(config('simrs.endpoints.doctors_by_poli') . '/' . $poliId);
    }

    public function getDoctorsBySpecialist(string $specialistId): array
    {
        return $this->get(config('simrs.endpoints.doctors_by_specialist') . '/' . $specialistId);
    }

    public function getPolyclinicsByDoctor(int $doctorId): array
    {
        return $this->get(config('simrs.endpoints.poli_by_doctor') . '/' . $doctorId);
    }

    // Schedule Management
    public function getScheduleByDepartmentAndDoctor(int $departmentId, int $doctorId): array
    {
        return $this->get(config('simrs.endpoints.schedule.by_department_doctor') . "/{$departmentId}/{$doctorId}");
    }

    public function getScheduleByDoctor(int $doctorId): array
    {
        return $this->get(config('simrs.endpoints.schedule.by_doctor') . '/' . $doctorId);
    }

    public function getScheduleDetail(int $scheduleId, array $options = []): array
    {
        // Note: Original API menggunakan GET dengan body (tidak standard)
        // Kita akan implementasi sesuai kebutuhan
        return $this->post(
            config('simrs.endpoints.schedule.detail') . '/' . $scheduleId,
            $options
        );
    }

    public function getQuotaSchedule(int $scheduleId, string $date, array $options = []): array
    {
        return $this->post(
            config('simrs.endpoints.schedule.quota') . "/{$scheduleId}/{$date}",
            $options
        );
    }

    // Appointment
    public function createAppointment(array $data): array
    {
        return $this->post(
            config('simrs.endpoints.appointment.create'),
            $data,
            'form' // Sesuai dengan Postman collection
        );
    }

    public function cancelAppointment(array $data): array
    {
        return $this->post(
            config('simrs.endpoints.appointment.cancel'),
            $data
        );
    }

    public function listAppointmentsByPatient(array $data, int $page = 1): array
    {
        return $this->post(
            config('simrs.endpoints.appointment.list_by_patient') . "?page={$page}",
            $data
        );
    }

    public function listAppointmentsByHospital(array $data, int $page = 1): array
    {
        return $this->post(
            config('simrs.endpoints.appointment.list_by_hospital') . "?page={$page}",
            $data
        );
    }

    // Validation
    public function validateMedicalRecord(array $data): array
    {
        return $this->post(
            config('simrs.endpoints.validation.mr'),
            $data
        );
    }

    // Inventory
    public function getInventoryItem(int $itemId): array
    {
        return $this->get(config('simrs.endpoints.inventory.items') . '/' . $itemId);
    }

    // Group Endpoints
    public function getSpecialistAndDoctors(): array
    {
        return $this->get(config('simrs.endpoints.group.specialist_doctors'));
    }

    public function getSpecialistDoctorsSchedule(array $options = []): array
    {
        return $this->post(
            config('simrs.endpoints.group.specialist_doctors_schedule'),
            $options
        );
    }

    public function getSpecialistDoctorsSchedulePolyclinic(): array
    {
        return $this->get(config('simrs.endpoints.group.specialist_doctors_schedule_poli'));
    }
}
