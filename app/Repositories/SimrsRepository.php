<?php

namespace App\Repositories;

use App\Services\SimrsApiService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SimrsRepository
{
    protected SimrsApiService $simrsService;

    public function __construct(SimrsApiService $simrsService)
    {
        $this->simrsService = $simrsService;
    }

    /**
     * Get doctors dengan caching dan transformasi data
     */
    public function getDoctorsWithCache(int $page = 1, bool $forceRefresh = false): array
    {
        $cacheKey = "doctors_page_{$page}";

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($page) {
            $data = $this->simrsService->getDoctors($page);

            // Transform data jika diperlukan
            return $this->transformDoctorsData($data);
        });
    }

    /**
     * Get schedule dengan validasi
     */
    public function getValidatedSchedule(int $doctorId, string $date): array
    {
        $schedule = $this->simrsService->getScheduleByDoctor($doctorId);

        // Validasi schedule
        return $this->validateAndFilterSchedule($schedule, $date);
    }

    /**
     * Create appointment dengan validasi business logic
     */
    public function createAppointmentWithValidation(array $appointmentData): array
    {
        // 1. Validasi data
        $this->validateAppointmentData($appointmentData);

        // 2. Check quota availability
        $this->checkQuotaAvailability(
            $appointmentData['dsid'],
            $appointmentData['tanggal']
        );

        // 3. Create appointment
        $result = $this->simrsService->createAppointment($appointmentData);

        // 4. Log activity
        $this->logAppointmentCreation($appointmentData, $result);

        return $result;
    }

    /**
     * Transform doctors data
     */
    protected function transformDoctorsData(array $data): array
    {
        if (!isset($data['data'])) {
            return $data;
        }

        // Contoh transformasi data
        $transformed = [];
        foreach ($data['data'] as $doctor) {
            $transformed[] = [
                'id' => $doctor['id'] ?? null,
                'code' => $doctor['kode'] ?? null,
                'name' => $this->formatDoctorName($doctor),
                'specialization' => $doctor['spesialisasi'] ?? null,
                'polyclinic' => $doctor['poli'] ?? null,
                'is_active' => ($doctor['status'] ?? '') === 'Aktif',
                'raw_data' => $doctor, // Keep original data
            ];
        }

        $data['data'] = $transformed;
        return $data;
    }

    protected function formatDoctorName(array $doctor): string
    {
        $title = $doctor['gelar_depan'] ?? '';
        $name = $doctor['nama'] ?? '';
        $degree = $doctor['gelar_belakang'] ?? '';

        return trim("{$title} {$name} {$degree}");
    }

    protected function validateAppointmentData(array $data): void
    {
        $required = ['dsid', 'birthdate', 'tanggal', 'rsid', 'name', 'sex', 'alamat', 'asuransi', 'birthplace', 'pid'];

        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new \InvalidArgumentException("Field {$field} is required");
            }
        }

        // Validate date format
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['birthdate'])) {
            throw new \InvalidArgumentException("Invalid birthdate format");
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['tanggal'])) {
            throw new \InvalidArgumentException("Invalid appointment date format");
        }

        // Validate gender
        if (!in_array(strtoupper($data['sex']), ['M', 'F', 'L', 'P'])) {
            throw new \InvalidArgumentException("Invalid gender value");
        }
    }

    protected function checkQuotaAvailability(int $scheduleId, string $date): void
    {
        $quota = $this->simrsService->getQuotaSchedule($scheduleId, $date, [
            'group' => false,
            'rsid' => 216, // Default, bisa diambil dari data appointment
        ]);

        // Logic untuk check quota
        if (isset($quota['available_slots']) && $quota['available_slots'] <= 0) {
            throw new \RuntimeException("No available slots for this schedule");
        }
    }

    protected function logAppointmentCreation(array $requestData, array $response): void
    {
        Log::channel('simrs_appointment')->info('Appointment created', [
            'request' => $this->maskSensitiveData($requestData),
            'response' => $response,
            'timestamp' => now()->toISOString(),
        ]);
    }

    protected function maskSensitiveData(array $data): array
    {
        $sensitive = ['hp', 'nobpjs', 'norujukan'];

        foreach ($sensitive as $field) {
            if (isset($data[$field])) {
                $data[$field] = '***' . substr($data[$field], -4);
            }
        }

        return $data;
    }

    /**
     * Bulk operations
     */
    public function syncAllMasterData(): array
    {
        $results = [];

        try {
            // Sync hospitals
            $results['hospitals'] = $this->syncHospitals();

            // Sync polyclinics
            $results['polyclinics'] = $this->syncPolyclinics();

            // Sync specialists
            $results['specialists'] = $this->syncSpecialists();

            // Sync doctors (first page)
            $results['doctors'] = $this->syncDoctors();

            return [
                'success' => true,
                'results' => $results,
                'message' => 'Master data synced successfully',
            ];

        } catch (\Exception $e) {
            Log::error('Failed to sync master data', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'partial_results' => $results,
            ];
        }
    }

    protected function syncHospitals(): array
    {
        $hospitals = $this->simrsService->getHospitals();

        // Simpan ke database lokal
        // Hospital::truncate(); // Hati-hati di production!
        // foreach ($hospitals['data'] ?? [] as $hospital) {
        //     Hospital::create([
        //         'simrs_id' => $hospital['id'],
        //         'name' => $hospital['nama'],
        //         'code' => $hospital['kode'],
        //         'data' => json_encode($hospital),
        //     ]);
        // }

        return [
            'count' => count($hospitals['data'] ?? []),
            'data' => $hospitals,
        ];
    }

    protected function syncPolyclinics(): array
    {
        $polyclinics = $this->simrsService->getPolyclinics();

        return [
            'count' => count($polyclinics['data'] ?? []),
            'data' => $polyclinics,
        ];
    }

    protected function syncSpecialists(): array
    {
        $specialists = $this->simrsService->getSpecialists();

        return [
            'count' => count($specialists['data'] ?? []),
            'data' => $specialists,
        ];
    }

    protected function syncDoctors(): array
    {
        $doctors = $this->simrsService->getDoctors(1);

        return [
            'count' => count($doctors['data'] ?? []),
            'has_more' => isset($doctors['next_page_url']),
            'data' => $doctors,
        ];
    }
}
