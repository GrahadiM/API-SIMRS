<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;

class SyncDoctorsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [60, 180, 300];
    public $timeout = 600;

    public function handle()
    {
        try {
            Log::info('🚀 Starting doctors sync job from 3 sources');

            $simrsService = App::make('App\Services\Simrs\SimrsApiService');

            // 1. First, ensure we have hospitals, polyclinics, specialists
            $this->ensureMasterDataExists();

            // 2. Sync doctors from hospitals
            $this->syncDoctorsFromHospitals($simrsService);

            // 3. Sync doctors from polyclinics
            $this->syncDoctorsFromPolyclinics($simrsService);

            // 4. Sync doctors from specialists
            $this->syncDoctorsFromSpecialists($simrsService);

            Log::info('✅ Doctors sync completed successfully');

        } catch (\Exception $e) {
            Log::error('❌ Failed to sync doctors: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            throw $e;
        }
    }

    /**
     * Ensure master data exists before syncing doctors
     */
    private function ensureMasterDataExists()
    {
        try {
            Log::info('Checking master data...');

            // Check hospitals
            $hospitalCount = \App\Models\Simrs\SimrsHospital::count();
            Log::info("Hospitals in database: {$hospitalCount}");

            if ($hospitalCount === 0) {
                Log::warning('No hospitals found! Please run: php artisan simrs:sync hospitals');
                // Optionally run hospital sync here
                // $hospitalJob = new SyncHospitalsJob();
                // $hospitalJob->handle();
            }

            // Check polyclinics
            if (class_exists('App\Models\Simrs\SimrsPolyclinic')) {
                $polyclinicCount = \App\Models\Simrs\SimrsPolyclinic::count();
                Log::info("Polyclinics in database: {$polyclinicCount}");
            }

            // Check specialists
            if (class_exists('App\Models\Simrs\SimrsSpecialist')) {
                $specialistCount = \App\Models\Simrs\SimrsSpecialist::count();
                Log::info("Specialists in database: {$specialistCount}");
            }

        } catch (\Exception $e) {
            Log::error('Failed to check master data: ' . $e->getMessage());
        }
    }

    /**
     * Sync doctors from hospital endpoint
     */
    private function syncDoctorsFromHospitals($simrsService)
    {
        try {
            Log::info('🏥 Syncing doctors from hospitals endpoint');

            // GET DATA FROM DATABASE - BUKAN CACHE
            $hospitals = \App\Models\Simrs\SimrsHospital::where('is_active', true)->get();

            Log::info("Found {$hospitals->count()} active hospitals in database");

            if ($hospitals->isEmpty()) {
                Log::warning('❌ No hospitals found in database. Please sync hospitals first!');
                return;
            }

            $totalSynced = 0;
            foreach ($hospitals as $hospital) {
                $synced = $this->syncDoctorsForHospital($simrsService, $hospital);
                $totalSynced += $synced;
            }

            Log::info("✅ Synced {$totalSynced} doctors from hospitals endpoint");

        } catch (\Exception $e) {
            Log::error('❌ Failed to sync doctors from hospitals: ' . $e->getMessage());
        }
    }

    /**
     * Sync doctors for specific hospital
     */
    private function syncDoctorsForHospital($simrsService, $hospital)
    {
        try {
            Log::info("Processing hospital: {$hospital->name} (ID: {$hospital->id}, External ID: {$hospital->external_id})");

            $page = 1;
            $hasMore = true;
            $doctorsSynced = 0;

            while ($hasMore) {
                Log::info("📄 Fetching doctors page {$page} for hospital {$hospital->external_id}");

                // Get doctors from API
                $doctorsData = $simrsService->getDoctorsByHospital($hospital->external_id, $page);

                if (empty($doctorsData['data'])) {
                    Log::warning("No doctors data on page {$page} for hospital {$hospital->external_id}");

                    // Debug: show response structure
                    if (isset($doctorsData)) {
                        Log::debug('API Response structure:', array_keys($doctorsData));
                    }

                    break;
                }

                Log::info("Found " . count($doctorsData['data']) . " doctors on page {$page}");

                // Process each doctor
                foreach ($doctorsData['data'] as $doctorData) {
                    $this->saveDoctorToDatabase($doctorData, $hospital, 'hospital');
                    $doctorsSynced++;
                }

                // Check pagination
                if (isset($doctorsData['meta']['last_page']) && $page < $doctorsData['meta']['last_page']) {
                    $page++;
                    sleep(1); // Delay to avoid rate limiting
                } else {
                    $hasMore = false;
                }
            }

            Log::info("✅ Synced {$doctorsSynced} doctors for hospital: {$hospital->name}");
            return $doctorsSynced;

        } catch (\Exception $e) {
            Log::error("❌ Failed to sync doctors for hospital {$hospital->id}: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Save doctor data to database
     */
    private function saveDoctorToDatabase($doctorData, $hospital, $source)
    {
        try {
            // Extract doctor ID
            $externalId = $this->extractValue($doctorData, ['id', 'pid', 'doctor_id', 'dokter_id']);

            if (!$externalId) {
                Log::warning('⚠️ Doctor data missing ID', [
                    'source' => $source,
                    'available_keys' => array_keys($doctorData)
                ]);
                return false;
            }

            // Extract doctor name
            $name = $this->extractValue($doctorData, ['name', 'nama', 'doctor_name', 'nama_dokter'], 'Unknown Doctor');

            // Extract specialization
            $specialization = $this->extractValue($doctorData, ['specialization', 'spesialis', 'specialist', 'spesialisasi']);

            // Extract polyclinic
            $polyclinic = $this->extractValue($doctorData, ['poli', 'polyclinic', 'department', 'poli_name']);

            // Find or create polyclinic in database
            $polyclinicId = null;
            $poliExternalId = $this->extractValue($doctorData, ['poli_id', 'poliid']);

            if ($poliExternalId) {
                $polyclinicName = $this->extractValue($doctorData, ['poli_name', 'poli'], $polyclinic ?? 'Unknown Polyclinic');
                $polyclinicId = $this->findOrCreatePolyclinic($poliExternalId, $polyclinicName, $doctorData);
            }

            // Find or create specialist in database
            $specializationId = null;
            $specExternalId = $this->extractValue($doctorData, ['specialist_id', 'spesialisid']);

            if ($specExternalId) {
                $specialistName = $this->extractValue($doctorData, ['specialist_name', 'specialist'], $specialization ?? 'Unknown Specialist');
                $specializationId = $this->findOrCreateSpecialist($specExternalId, $specialistName, $doctorData);
            }

            // Prepare doctor data for database
            $doctorDataForDb = [
                'external_id' => $externalId,
                'name' => $name,
                'specialization' => $specialization,
                'polyclinic' => $polyclinic,
                'hospital_id' => $hospital->id,
                'polyclinic_id' => $polyclinicId,
                'specialization_id' => $specializationId,
                'metadata' => array_merge($doctorData, [
                    'source' => $source,
                    'synced_at' => now()->toDateTimeString(),
                    'hospital_external_id' => $hospital->external_id
                ]),
                'last_synced_at' => now(),
                'is_active' => true,
            ];

            // SAVE TO DATABASE - menggunakan model
            $doctor = \App\Models\Simrs\SimrsDoctor::updateOrCreate(
                [
                    'external_id' => $externalId,
                    'hospital_id' => $hospital->id,
                ],
                $doctorDataForDb
            );

            Log::debug("💾 Saved doctor to database: {$name} (ID: {$doctor->id}, External ID: {$externalId})");

            return true;

        } catch (\Exception $e) {
            Log::error("❌ Failed to save doctor to database: " . $e->getMessage(), [
                'doctor_data' => $doctorData,
                'error' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    /**
     * Helper: Extract value from array with multiple possible keys
     */
    private function extractValue($array, $keys, $default = null)
    {
        foreach ($keys as $key) {
            if (isset($array[$key]) && !empty($array[$key])) {
                return $array[$key];
            }
        }
        return $default;
    }

    /**
     * Find or create polyclinic in database
     */
    private function findOrCreatePolyclinic($externalId, $name, $sourceData = [])
    {
        try {
            // Cek apakah model polyclinic ada
            if (!class_exists('App\Models\Simrs\SimrsPolyclinic')) {
                Log::warning('SimrsPolyclinic model not found');
                return null;
            }

            $polyclinic = \App\Models\Simrs\SimrsPolyclinic::firstOrCreate(
                ['external_id' => $externalId],
                [
                    'name' => $name,
                    'code' => $this->extractValue($sourceData, ['code', 'kode']),
                    'description' => $this->extractValue($sourceData, ['description', 'deskripsi']),
                    'metadata' => array_merge($sourceData, ['created_from' => 'doctor_sync']),
                    'last_synced_at' => now(),
                    'is_active' => true,
                ]
            );

            return $polyclinic->id;

        } catch (\Exception $e) {
            Log::error("Failed to find/create polyclinic {$externalId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Find or create specialist in database
     */
    private function findOrCreateSpecialist($externalId, $name, $sourceData = [])
    {
        try {
            // Cek apakah model specialist ada
            if (!class_exists('App\Models\Simrs\SimrsSpecialist')) {
                Log::warning('SimrsSpecialist model not found');
                return null;
            }

            $specialist = \App\Models\Simrs\SimrsSpecialist::firstOrCreate(
                ['external_id' => $externalId],
                [
                    'name' => $name,
                    'code' => $this->extractValue($sourceData, ['code', 'kode']),
                    'description' => $this->extractValue($sourceData, ['description', 'deskripsi']),
                    'metadata' => array_merge($sourceData, ['created_from' => 'doctor_sync']),
                    'last_synced_at' => now(),
                    'is_active' => true,
                ]
            );

            return $specialist->id;

        } catch (\Exception $e) {
            Log::error("Failed to find/create specialist {$externalId}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Sync doctors from polyclinics endpoint
     */
    private function syncDoctorsFromPolyclinics($simrsService)
    {
        try {
            Log::info('🏥 Syncing doctors from polyclinics endpoint');

            // Check if polyclinic model exists
            if (!class_exists('App\Models\Simrs\SimrsPolyclinic')) {
                Log::warning('Polyclinic model not found, skipping polyclinic sync');
                return;
            }

            // GET DATA FROM DATABASE - BUKAN CACHE
            $polyclinics = \App\Models\Simrs\SimrsPolyclinic::where('is_active', true)->get();

            Log::info("Found {$polyclinics->count()} active polyclinics in database");

            if ($polyclinics->isEmpty()) {
                Log::warning('No polyclinics found in database');
                return;
            }

            $totalSynced = 0;
            foreach ($polyclinics as $polyclinic) {
                $synced = $this->syncDoctorsForPolyclinic($simrsService, $polyclinic);
                $totalSynced += $synced;
            }

            Log::info("✅ Synced {$totalSynced} doctors from polyclinics endpoint");

        } catch (\Exception $e) {
            Log::error('❌ Failed to sync doctors from polyclinics: ' . $e->getMessage());
        }
    }

    /**
     * Sync doctors for specific polyclinic
     */
    private function syncDoctorsForPolyclinic($simrsService, $polyclinic)
    {
        try {
            Log::info("Processing polyclinic: {$polyclinic->name} (ID: {$polyclinic->id}, External ID: {$polyclinic->external_id})");

            // Get doctors from API
            $doctorsData = $simrsService->getDoctorsByPolyclinic($polyclinic->external_id);

            if (empty($doctorsData['data'])) {
                Log::warning("No doctors found for polyclinic {$polyclinic->external_id}");
                return 0;
            }

            Log::info("Found " . count($doctorsData['data']) . " doctors for polyclinic");

            $doctorsSynced = 0;
            foreach ($doctorsData['data'] as $doctorData) {
                // Find hospital from doctor data
                $hospital = $this->findHospitalForDoctor($doctorData);

                if ($hospital) {
                    $this->saveDoctorToDatabase($doctorData, $hospital, 'polyclinic');
                    $doctorsSynced++;
                }
            }

            Log::info("✅ Synced {$doctorsSynced} doctors for polyclinic: {$polyclinic->name}");
            return $doctorsSynced;

        } catch (\Exception $e) {
            Log::error("❌ Failed to sync doctors for polyclinic {$polyclinic->id}: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Find hospital for doctor
     */
    private function findHospitalForDoctor($doctorData)
    {
        $hospitalExternalId = $this->extractValue($doctorData, ['rsid', 'hospital_id', 'rs_id']);

        if ($hospitalExternalId) {
            $hospital = \App\Models\Simrs\SimrsHospital::where('external_id', $hospitalExternalId)->first();

            if ($hospital) {
                return $hospital;
            } else {
                Log::warning("Hospital with external ID {$hospitalExternalId} not found in database");
            }
        }

        return null;
    }

    /**
     * Sync doctors from specialists endpoint
     */
    private function syncDoctorsFromSpecialists($simrsService)
    {
        try {
            Log::info('🏥 Syncing doctors from specialists endpoint');

            // Check if specialist model exists
            if (!class_exists('App\Models\Simrs\SimrsSpecialist')) {
                Log::warning('Specialist model not found, skipping specialist sync');
                return;
            }

            // GET DATA FROM DATABASE - BUKAN CACHE
            $specialists = \App\Models\Simrs\SimrsSpecialist::where('is_active', true)->get();

            Log::info("Found {$specialists->count()} active specialists in database");

            if ($specialists->isEmpty()) {
                Log::warning('No specialists found in database');
                return;
            }

            $totalSynced = 0;
            foreach ($specialists as $specialist) {
                $synced = $this->syncDoctorsForSpecialist($simrsService, $specialist);
                $totalSynced += $synced;
            }

            Log::info("✅ Synced {$totalSynced} doctors from specialists endpoint");

        } catch (\Exception $e) {
            Log::error('❌ Failed to sync doctors from specialists: ' . $e->getMessage());
        }
    }

    /**
     * Sync doctors for specific specialist
     */
    private function syncDoctorsForSpecialist($simrsService, $specialist)
    {
        try {
            Log::info("Processing specialist: {$specialist->name} (ID: {$specialist->id}, External ID: {$specialist->external_id})");

            // Get doctors from API
            $doctorsData = $simrsService->getDoctorsBySpecialist($specialist->external_id);

            if (empty($doctorsData['data'])) {
                Log::warning("No doctors found for specialist {$specialist->external_id}");
                return 0;
            }

            Log::info("Found " . count($doctorsData['data']) . " doctors for specialist");

            $doctorsSynced = 0;
            foreach ($doctorsData['data'] as $doctorData) {
                // Find hospital from doctor data
                $hospital = $this->findHospitalForDoctor($doctorData);

                if ($hospital) {
                    // Add specialist name to doctor data
                    $doctorData['specialization'] = $specialist->name;
                    $this->saveDoctorToDatabase($doctorData, $hospital, 'specialist');
                    $doctorsSynced++;
                }
            }

            Log::info("✅ Synced {$doctorsSynced} doctors for specialist: {$specialist->name}");
            return $doctorsSynced;

        } catch (\Exception $e) {
            Log::error("❌ Failed to sync doctors for specialist {$specialist->id}: " . $e->getMessage());
            return 0;
        }
    }

    public function failed($exception)
    {
        Log::critical('❌ Doctors sync job failed: ' . $exception->getMessage());
    }
}
