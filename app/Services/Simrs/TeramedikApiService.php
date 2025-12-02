<?php

namespace App\Services\Simrs;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Exceptions\SimrsApiException;

class TeramedikApiService implements SimrsApiService
{
    private Client $client;
    private array $config;
    private ?string $token = null;

    public function __construct()
    {
        $this->config = config('simrs');

        if (empty($this->config['base_url'])) {
            throw new \RuntimeException('SIMRS base URL is not configured');
        }

        $this->client = new Client([
            'base_uri' => rtrim($this->config['base_url'], '/') . '/',
            'timeout' => $this->config['timeout'] ?? 30,
            'headers' => [
                'Accept' => 'application/json',
            ],
        ]);
    }

    public function authenticate(): string
    {
        return Cache::remember('simrs_auth_token', 3600, function () {
            try {
                $response = $this->client->post('api/v1/login', [
                    'form_params' => [
                        'username' => $this->config['credentials']['username'],
                        'password' => $this->config['credentials']['password'],
                    ],
                ]);

                $data = json_decode($response->getBody()->getContents(), true);

                if (!isset($data['token'])) {
                    Log::error('SIMRS Auth failed: No token in response', ['response' => $data]);
                    throw new SimrsApiException('Invalid authentication response');
                }

                return $data['token'];
            } catch (RequestException $e) {
                Log::error('SIMRS Auth failed: ' . $e->getMessage());
                throw new SimrsApiException('Authentication failed: ' . $e->getMessage());
            }
        });
    }

    private function getToken(): string
    {
        if (!$this->token) {
            $this->token = $this->authenticate();
        }
        return $this->token;
    }

    private function request(string $method, string $endpoint, array $options = [])
    {
        $token = $this->getToken();

        $defaultOptions = [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
            ],
        ];

        $options = array_merge_recursive($defaultOptions, $options);

        try {
            return $this->client->request($method, $endpoint, $options);
        } catch (RequestException $e) {
            // Jika token expired, clear cache dan coba sekali lagi
            if ($e->getCode() === 401) {
                Cache::forget('simrs_auth_token');
                $this->token = null;

                // Retry dengan token baru
                $token = $this->getToken();
                $options['headers']['Authorization'] = 'Bearer ' . $token;

                return $this->client->request($method, $endpoint, $options);
            }

            throw new SimrsApiException('API request failed: ' . $e->getMessage(), $e->getCode(), $e);
        }
    }

    /**
     * Get doctors by hospital (sesuai Postman collection)
     * Endpoint: GET /api/v1/doctors?page={page}
     * Body: {"group": true, "rsid": hospitalId}
     */
    public function getDoctorsByHospital(int $hospitalId, int $page = 1, bool $group = true): array
    {
        $cacheKey = "doctors_hospital_{$hospitalId}_page_{$page}";

        return Cache::remember($cacheKey, 300, function () use ($hospitalId, $page, $group) {
            try {
                $response = $this->request('GET', 'api/v1/doctors', [
                    'query' => ['page' => $page],
                    'json' => [
                        'group' => $group,
                        'rsid' => $hospitalId,
                    ],
                ]);

                $responseBody = $response->getBody()->getContents();
                Log::info("Doctors by Hospital API Response (Hospital: {$hospitalId}, Page: {$page}):",
                    ['response' => $responseBody]);

                $data = json_decode($responseBody, true);

                // Debug: Lihat struktur response
                if (isset($data['data'])) {
                    Log::info('Found doctors data', ['count' => count($data['data'])]);
                    if (!empty($data['data'])) {
                        Log::info('First doctor:', $data['data'][0]);
                    }
                }

                return $data;
            } catch (\Exception $e) {
                Log::error("Failed to get doctors by hospital {$hospitalId}: " . $e->getMessage());
                return ['data' => [], 'success' => false, 'message' => $e->getMessage()];
            }
        });
    }

    /**
     * Get all doctors by hospital (multiple pages)
     */
    public function getAllDoctorsByHospital(int $hospitalId): array
    {
        $allDoctors = [];
        $page = 1;
        $hasMore = true;

        while ($hasMore) {
            $result = $this->getDoctorsByHospital($hospitalId, $page);

            if (empty($result['data'])) {
                break;
            }

            $allDoctors = array_merge($allDoctors, $result['data']);

            // Check pagination
            if (isset($result['meta']['last_page']) && $page < $result['meta']['last_page']) {
                $page++;
                sleep(1); // Delay untuk hindari rate limiting
            } else {
                $hasMore = false;
            }
        }

        return ['data' => $allDoctors, 'success' => true];
    }

    /**
     * Get doctors by polyclinic (sesuai Postman collection)
     * Endpoint: GET /api/v1/doctorsbypoli/{polyclinicId}
     */
    public function getDoctorsByPolyclinic(int $polyclinicId): array
    {
        $cacheKey = "doctors_polyclinic_{$polyclinicId}";

        return Cache::remember($cacheKey, 300, function () use ($polyclinicId) {
            try {
                $response = $this->request('GET', "api/v1/doctorsbypoli/{$polyclinicId}");

                return json_decode($response->getBody()->getContents(), true);
            } catch (\Exception $e) {
                Log::error("Failed to get doctors by polyclinic {$polyclinicId}: " . $e->getMessage());
                return ['data' => [], 'success' => false, 'message' => $e->getMessage()];
            }
        });
    }

    /**
     * Get doctors by specialist (sesuai Postman collection)
     * Endpoint: GET /api/v1/doctorsbyspecialist/{specialistId}
     */
    public function getDoctorsBySpecialist(string $specialistId): array
    {
        $cacheKey = "doctors_specialist_{$specialistId}";

        return Cache::remember($cacheKey, 300, function () use ($specialistId) {
            try {
                $response = $this->request('GET', "api/v1/doctorsbyspecialist/{$specialistId}");

                return json_decode($response->getBody()->getContents(), true);
            } catch (\Exception $e) {
                Log::error("Failed to get doctors by specialist {$specialistId}: " . $e->getMessage());
                return ['data' => [], 'success' => false, 'message' => $e->getMessage()];
            }
        });
    }

    /**
     * Get hospitals
     */
    public function getHospitals(array $params = []): array
    {
        $cacheKey = 'hospitals_' . md5(json_encode($params));

        return Cache::remember($cacheKey, 300, function () use ($params) {
            try {
                $response = $this->request('GET', 'api/v1/rs', [
                    'query' => $params,
                ]);

                $responseBody = $response->getBody()->getContents();
                Log::info('Hospitals API Response:', ['response' => $responseBody]);

                $data = json_decode($responseBody, true);

                // Debug: Lihat struktur response
                if (isset($data['data'])) {
                    Log::info('Found hospitals data', ['count' => count($data['data'])]);
                    if (!empty($data['data'])) {
                        Log::info('First hospital:', $data['data'][0]);
                    }
                }

                return $data;
            } catch (\Exception $e) {
                Log::error('Failed to get hospitals: ' . $e->getMessage());
                return ['data' => [], 'success' => false, 'message' => $e->getMessage()];
            }
        });
    }

    /**
     * Get polyclinics
     */
    public function getPolyclinics(): array
    {
        $cacheKey = 'polyclinics';

        return Cache::remember($cacheKey, 300, function () {
            try {
                $response = $this->request('GET', 'api/v1/poli');

                $responseBody = $response->getBody()->getContents();
                Log::info('Polyclinics API Response:', ['response' => $responseBody]);

                $data = json_decode($responseBody, true);

                // Debug: Lihat struktur response
                if (isset($data['data'])) {
                    Log::info('Found polyclinics data', ['count' => count($data['data'])]);
                    if (!empty($data['data'])) {
                        Log::info('First polyclinic:', $data['data'][0]);
                    }
                }

                return $data;
            } catch (\Exception $e) {
                Log::error('Failed to get polyclinics: ' . $e->getMessage());
                return ['data' => [], 'success' => false, 'message' => $e->getMessage()];
            }
        });
    }

    /**
     * Get specialists
     */
    public function getSpecialists(): array
    {
        $cacheKey = 'specialists';

        return Cache::remember($cacheKey, 300, function () {
            try {
                $response = $this->request('GET', 'api/v1/specialist');

                $responseBody = $response->getBody()->getContents();
                Log::info('Specialists API Response:', ['response' => $responseBody]);

                $data = json_decode($responseBody, true);

                // Debug: Lihat struktur response
                if (isset($data['data'])) {
                    Log::info('Found specialists data', ['count' => count($data['data'])]);
                    if (!empty($data['data'])) {
                        Log::info('First specialist:', $data['data'][0]);
                    }
                }

                return $data;
            } catch (\Exception $e) {
                Log::error('Failed to get specialists: ' . $e->getMessage());
                return ['data' => [], 'success' => false, 'message' => $e->getMessage()];
            }
        });
    }

    // Implementasi method lainnya (dummy untuk sekarang)
    public function getSchedulesByDoctor(int $doctorId): array {
        return ['data' => [], 'success' => true];
    }

    public function getScheduleDetail(int $scheduleId, array $params): array {
        return ['data' => [], 'success' => true];
    }

    public function getQuotaSchedule(int $scheduleId, string $date, array $params): array {
        return ['data' => [], 'success' => true];
    }

    public function validateMedicalRecord(string $mrNumber, string $birthDate): array {
        return ['data' => [], 'success' => true];
    }

    public function createAppointment($appointmentDto): array {
        return ['data' => [], 'success' => true];
    }

    public function cancelAppointment(string $bookingCode, array $params): array {
        return ['data' => [], 'success' => true];
    }

    public function getAppointmentsByPatient(string $mrNumber, string $birthDate): array {
        return ['data' => [], 'success' => true];
    }
}
