<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use App\Services\Simrs\SimrsApiService;
use App\Models\Simrs\SimrsHospital;
use App\Models\Simrs\SimrsPolyclinic;
use App\Models\Simrs\SimrsSpecialist;
use App\Models\Simrs\SimrsDoctor;
use App\Models\Simrs\SimrsSchedule;

class SimrsDataSeeder extends Seeder
{
    private SimrsApiService $simrsService;
    private int $totalHospitals = 0;
    private int $totalPolyclinics = 0;
    private int $totalSpecialists = 0;
    private int $totalDoctors = 0;
    private int $totalSchedules = 0;

    public function __construct()
    {
        $this->simrsService = App::make(SimrsApiService::class);
    }

    public function run(): void
    {
        $this->command->info('🚀 ===========================================');
        $this->command->info('🚀 STARTING SIMRS API DATA SEEDER');
        $this->command->info('🚀 Fetching REAL data from SIMRS API');
        $this->command->info('🚀 ===========================================');

        // Option untuk skip konfirmasi (gunakan --force)
        // if (!$this->command->confirm('This will fetch REAL data from SIMRS API. Continue?', true)) {
        //     $this->command->info('Seeder cancelled.');
        //     return;
        // }

        try {
            // Step 1: Clear existing data (optional)
            // if ($this->command->confirm('Clear existing SIMRS data before seeding?', false)) {
                $this->clearExistingData();
            // }

            // Step 2: Sync hospitals
            $this->seedHospitals();

            // Step 3: Sync polyclinics
            $this->seedPolyclinics();

            // Step 4: Sync specialists
            $this->seedSpecialists();

            // Step 5: Sync doctors
            $this->seedDoctors();

            // Step 6: Sync schedules (optional)
            // if ($this->command->confirm('Fetch doctor schedules? This may take a while.', false)) {
            //     $this->seedSchedules();
            // }

            // Step 7: Display summary
            $this->displaySummary();

        } catch (\Exception $e) {
            $this->command->error('❌ Seeder failed: ' . $e->getMessage());
            Log::error('SimrsDataSeeder failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Clear existing SIMRS data
     */
    private function clearExistingData(): void
    {
        $this->command->info('🧹 Clearing existing SIMRS data...');

        $tables = [
            'schedules' => SimrsSchedule::class,
            'doctors' => SimrsDoctor::class,
            'specialists' => SimrsSpecialist::class,
            'polyclinics' => SimrsPolyclinic::class,
            'hospitals' => SimrsHospital::class,
        ];

        foreach ($tables as $name => $modelClass) {
            if (class_exists($modelClass)) {
                $count = $modelClass::count();
                if ($count > 0) {
                    $modelClass::truncate();
                    $this->command->info("   Cleared {$count} records from {$name}");
                }
            }
        }

        $this->command->info('✅ Data cleared successfully');
    }

    /**
     * Seed hospitals data
     */
    private function seedHospitals(): void
    {
        $this->command->info('🏥 Fetching hospitals from SIMRS API...');

        try {
            $hospitalsData = $this->simrsService->getHospitals();

            if (empty($hospitalsData['data'])) {
                $this->command->warn('⚠️ No hospital data returned from API');
                return;
            }

            $progressBar = $this->command->getOutput()->createProgressBar(count($hospitalsData['data']));
            $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');

            foreach ($hospitalsData['data'] as $index => $hospitalData) {
                $progressBar->setMessage("Processing hospital #" . ($index + 1));

                try {
                    // Extract hospital ID
                    $externalId = $hospitalData['id'] ??
                                 $hospitalData['rsid'] ??
                                 $hospitalData['hospital_id'] ??
                                 null;

                    if (!$externalId) {
                        continue;
                    }

                    // Extract name
                    $name = $hospitalData['name'] ??
                           $hospitalData['nama'] ??
                           $hospitalData['hospital_name'] ??
                           $hospitalData['nama_rs'] ??
                           'Hospital ' . $externalId;

                    // Save to database
                    SimrsHospital::updateOrCreate(
                        ['external_id' => $externalId],
                        [
                            'name' => $name,
                            'code' => $hospitalData['code'] ?? $hospitalData['kode'] ?? null,
                            'address' => $hospitalData['address'] ?? $hospitalData['alamat'] ?? null,
                            'phone' => $hospitalData['phone'] ?? $hospitalData['telepon'] ?? null,
                            'email' => $hospitalData['email'] ?? null,
                            'metadata' => $hospitalData,
                            'last_synced_at' => now(),
                            'is_active' => true,
                        ]
                    );

                    $this->totalHospitals++;

                } catch (\Exception $e) {
                    Log::error("Failed to save hospital #{$index}: " . $e->getMessage());
                }

                $progressBar->advance();
            }

            $progressBar->finish();
            $this->command->newLine();
            $this->command->info("✅ Hospitals seeded: {$this->totalHospitals} hospitals");

        } catch (\Exception $e) {
            $this->command->error('❌ Failed to seed hospitals: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Seed polyclinics data
     */
    private function seedPolyclinics(): void
    {
        $this->command->info('🏥 Fetching polyclinics from SIMRS API...');

        try {
            $polyclinicsData = $this->simrsService->getPolyclinics();

            if (empty($polyclinicsData['data'])) {
                $this->command->warn('⚠️ No polyclinic data returned from API');
                return;
            }

            $progressBar = $this->command->getOutput()->createProgressBar(count($polyclinicsData['data']));
            $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');

            foreach ($polyclinicsData['data'] as $index => $poliData) {
                $progressBar->setMessage("Processing polyclinic #" . ($index + 1));

                try {
                    $externalId = $poliData['id'] ?? $poliData['poli_id'] ?? null;

                    if (!$externalId) {
                        continue;
                    }

                    $name = $poliData['name'] ??
                           $poliData['nama'] ??
                           $poliData['poli_name'] ??
                           $poliData['nama_poli'] ??
                           'Polyclinic ' . $externalId;

                    SimrsPolyclinic::updateOrCreate(
                        ['external_id' => $externalId],
                        [
                            'name' => $name,
                            'code' => $poliData['code'] ?? $poliData['kode'] ?? null,
                            'description' => $poliData['description'] ?? $poliData['deskripsi'] ?? null,
                            'metadata' => $poliData,
                            'last_synced_at' => now(),
                            'is_active' => true,
                        ]
                    );

                    $this->totalPolyclinics++;

                } catch (\Exception $e) {
                    Log::error("Failed to save polyclinic #{$index}: " . $e->getMessage());
                }

                $progressBar->advance();
            }

            $progressBar->finish();
            $this->command->newLine();
            $this->command->info("✅ Polyclinics seeded: {$this->totalPolyclinics} polyclinics");

        } catch (\Exception $e) {
            $this->command->error('❌ Failed to seed polyclinics: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Seed specialists data
     */
    private function seedSpecialists(): void
    {
        $this->command->info('🏥 Fetching specialists from SIMRS API...');

        try {
            $specialistsData = $this->simrsService->getSpecialists();

            if (empty($specialistsData['data'])) {
                $this->command->warn('⚠️ No specialist data returned from API');
                return;
            }

            $progressBar = $this->command->getOutput()->createProgressBar(count($specialistsData['data']));
            $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %message%');

            foreach ($specialistsData['data'] as $index => $specData) {
                $progressBar->setMessage("Processing specialist #" . ($index + 1));

                try {
                    $externalId = $specData['id'] ?? $specData['specialist_id'] ?? null;

                    if (!$externalId) {
                        continue;
                    }

                    $name = $specData['name'] ??
                           $specData['nama'] ??
                           $specData['specialist_name'] ??
                           $specData['nama_spesialis'] ??
                           'Specialist ' . $externalId;

                    SimrsSpecialist::updateOrCreate(
                        ['external_id' => $externalId],
                        [
                            'name' => $name,
                            'code' => $specData['code'] ?? $specData['kode'] ?? null,
                            'description' => $specData['description'] ?? $specData['deskripsi'] ?? null,
                            'metadata' => $specData,
                            'last_synced_at' => now(),
                            'is_active' => true,
                        ]
                    );

                    $this->totalSpecialists++;

                } catch (\Exception $e) {
                    Log::error("Failed to save specialist #{$index}: " . $e->getMessage());
                }

                $progressBar->advance();
            }

            $progressBar->finish();
            $this->command->newLine();
            $this->command->info("✅ Specialists seeded: {$this->totalSpecialists} specialists");

        } catch (\Exception $e) {
            $this->command->error('❌ Failed to seed specialists: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Seed doctors data from 3 sources
     */
    private function seedDoctors(): void
    {
        $this->command->info('👨‍⚕️ Fetching doctors from SIMRS API (3 sources)...');

        // Source 1: From hospitals
        $this->seedDoctorsFromHospitals();

        // Source 2: From polyclinics
        $this->seedDoctorsFromPolyclinics();

        // Source 3: From specialists
        $this->seedDoctorsFromSpecialists();

        $this->command->info("✅ Total doctors seeded: {$this->totalDoctors}");
    }

    /**
     * Seed doctors from hospital source
     */
    private function seedDoctorsFromHospitals(): void
    {
        $this->command->info('   🏥 Source: Hospitals...');

        $hospitals = SimrsHospital::where('is_active', true)->get();

        if ($hospitals->isEmpty()) {
            $this->command->warn('   ⚠️ No hospitals found for doctors sync');
            return;
        }

        $hospitalProgress = $this->command->getOutput()->createProgressBar($hospitals->count());
        $hospitalProgress->setFormat('   %current%/%max% hospitals [%bar%] %percent:3s%% %message%');

        foreach ($hospitals as $hospital) {
            $hospitalProgress->setMessage("Hospital: {$hospital->name}");

            try {
                $page = 1;
                $hasMore = true;
                $hospitalDoctors = 0;

                while ($hasMore && $page <= 10) { // Max 10 pages per hospital
                    $doctorsData = $this->simrsService->getDoctorsByHospital($hospital->external_id, $page);

                    if (empty($doctorsData['data'])) {
                        break;
                    }

                    foreach ($doctorsData['data'] as $doctorData) {
                        $this->saveDoctor($doctorData, $hospital, 'hospital');
                        $hospitalDoctors++;
                        $this->totalDoctors++;
                    }

                    // Check pagination
                    if (isset($doctorsData['meta']['last_page']) && $page < $doctorsData['meta']['last_page']) {
                        $page++;
                        usleep(500000); // 0.5 second delay
                    } else {
                        $hasMore = false;
                    }
                }

                if ($hospitalDoctors > 0) {
                    $this->command->line("   → {$hospital->name}: {$hospitalDoctors} doctors");
                }

            } catch (\Exception $e) {
                Log::error("Failed to fetch doctors for hospital {$hospital->id}: " . $e->getMessage());
            }

            $hospitalProgress->advance();
            usleep(1000000); // 1 second delay between hospitals
        }

        $hospitalProgress->finish();
        $this->command->newLine();
    }

    /**
     * Seed doctors from polyclinic source
     */
    private function seedDoctorsFromPolyclinics(): void
    {
        $this->command->info('   🏥 Source: Polyclinics...');

        $polyclinics = SimrsPolyclinic::where('is_active', true)->get();

        if ($polyclinics->isEmpty()) {
            $this->command->warn('   ⚠️ No polyclinics found for doctors sync');
            return;
        }

        $polyProgress = $this->command->getOutput()->createProgressBar($polyclinics->count());
        $polyProgress->setFormat('   %current%/%max% polyclinics [%bar%] %percent:3s%% %message%');

        foreach ($polyclinics as $polyclinic) {
            $polyProgress->setMessage("Polyclinic: {$polyclinic->name}");

            try {
                $doctorsData = $this->simrsService->getDoctorsByPolyclinic($polyclinic->external_id);

                if (!empty($doctorsData['data'])) {
                    foreach ($doctorsData['data'] as $doctorData) {
                        $this->saveDoctor($doctorData, null, 'polyclinic', $polyclinic);
                        $this->totalDoctors++;
                    }

                    $this->command->line("   → {$polyclinic->name}: " . count($doctorsData['data']) . " doctors");
                }

            } catch (\Exception $e) {
                Log::error("Failed to fetch doctors for polyclinic {$polyclinic->id}: " . $e->getMessage());
            }

            $polyProgress->advance();
            usleep(500000); // 0.5 second delay
        }

        $polyProgress->finish();
        $this->command->newLine();
    }

    /**
     * Seed doctors from specialist source
     */
    private function seedDoctorsFromSpecialists(): void
    {
        $this->command->info('   🏥 Source: Specialists...');

        $specialists = SimrsSpecialist::where('is_active', true)->get();

        if ($specialists->isEmpty()) {
            $this->command->warn('   ⚠️ No specialists found for doctors sync');
            return;
        }

        $specProgress = $this->command->getOutput()->createProgressBar($specialists->count());
        $specProgress->setFormat('   %current%/%max% specialists [%bar%] %percent:3s%% %message%');

        foreach ($specialists as $specialist) {
            $specProgress->setMessage("Specialist: {$specialist->name}");

            try {
                $doctorsData = $this->simrsService->getDoctorsBySpecialist($specialist->external_id);

                if (!empty($doctorsData['data'])) {
                    foreach ($doctorsData['data'] as $doctorData) {
                        $this->saveDoctor($doctorData, null, 'specialist', null, $specialist);
                        $this->totalDoctors++;
                    }

                    $this->command->line("   → {$specialist->name}: " . count($doctorsData['data']) . " doctors");
                }

            } catch (\Exception $e) {
                Log::error("Failed to fetch doctors for specialist {$specialist->id}: " . $e->getMessage());
            }

            $specProgress->advance();
            usleep(500000); // 0.5 second delay
        }

        $specProgress->finish();
        $this->command->newLine();
    }

    /**
     * Save doctor to database
     */
    private function saveDoctor($doctorData, $hospital = null, $source = 'unknown', $polyclinic = null, $specialist = null): bool
    {
        try {
            // Extract doctor ID
            $externalId = $doctorData['id'] ??
                         $doctorData['pid'] ??
                         $doctorData['doctor_id'] ??
                         null;

            if (!$externalId) {
                return false;
            }

            // Extract name
            $name = $doctorData['name'] ??
                   $doctorData['nama'] ??
                   $doctorData['doctor_name'] ??
                   'Doctor ' . $externalId;

            // Extract specialization
            $specialization = $doctorData['specialization'] ??
                            $doctorData['spesialis'] ??
                            $doctorData['specialist'] ??
                            null;

            // Extract polyclinic
            $polyclinicName = $doctorData['poli'] ??
                             $doctorData['polyclinic'] ??
                             $doctorData['department'] ??
                             null;

            // Find hospital from data if not provided
            if (!$hospital && isset($doctorData['rsid'])) {
                $hospital = SimrsHospital::where('external_id', $doctorData['rsid'])->first();
            }

            // Find or create polyclinic
            $polyclinicId = null;
            if ($polyclinic) {
                $polyclinicId = $polyclinic->id;
            } elseif (isset($doctorData['poli_id'])) {
                $poli = SimrsPolyclinic::where('external_id', $doctorData['poli_id'])->first();
                if ($poli) {
                    $polyclinicId = $poli->id;
                }
            }

            // Find or create specialist
            $specializationId = null;
            if ($specialist) {
                $specializationId = $specialist->id;
            } elseif (isset($doctorData['specialist_id'])) {
                $spec = SimrsSpecialist::where('external_id', $doctorData['specialist_id'])->first();
                if ($spec) {
                    $specializationId = $spec->id;
                }
            }

            // Prepare data
            $doctorAttributes = [
                'external_id' => $externalId,
                'name' => $name,
                'specialization' => $specialization,
                'polyclinic' => $polyclinicName,
                'hospital_id' => $hospital ? $hospital->id : null,
                'polyclinic_id' => $polyclinicId,
                'specialization_id' => $specializationId,
                'metadata' => array_merge($doctorData, [
                    'source' => $source,
                    'synced_at' => now()->toDateTimeString()
                ]),
                'last_synced_at' => now(),
                'is_active' => true,
            ];

            // Save to database
            if ($hospital) {
                SimrsDoctor::updateOrCreate(
                    [
                        'external_id' => $externalId,
                        'hospital_id' => $hospital->id,
                    ],
                    $doctorAttributes
                );
            } else {
                SimrsDoctor::updateOrCreate(
                    ['external_id' => $externalId],
                    $doctorAttributes
                );
            }

            return true;

        } catch (\Exception $e) {
            Log::error("Failed to save doctor: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Seed schedules data (optional)
     */
    private function seedSchedules(): void
    {
        $this->command->info('📅 Fetching doctor schedules (this may take a while)...');

        $doctors = SimrsDoctor::where('is_active', true)
            ->whereNotNull('hospital_id')
            ->limit(50) // Limit untuk testing
            ->get();

        if ($doctors->isEmpty()) {
            $this->command->warn('⚠️ No doctors found for schedule sync');
            return;
        }

        $progressBar = $this->command->getOutput()->createProgressBar($doctors->count());
        $progressBar->setFormat(' %current%/%max% doctors [%bar%] %percent:3s%% %message%');

        foreach ($doctors as $doctor) {
            $progressBar->setMessage("Doctor: {$doctor->name}");

            try {
                // Get schedules for doctor
                $schedulesData = $this->simrsService->getSchedulesByDoctor($doctor->external_id);

                if (!empty($schedulesData['data'])) {
                    foreach ($schedulesData['data'] as $scheduleData) {
                        $this->saveSchedule($scheduleData, $doctor);
                        $this->totalSchedules++;
                    }
                }

            } catch (\Exception $e) {
                Log::error("Failed to fetch schedules for doctor {$doctor->id}: " . $e->getMessage());
            }

            $progressBar->advance();
            usleep(1000000); // 1 second delay
        }

        $progressBar->finish();
        $this->command->newLine();
        $this->command->info("✅ Schedules seeded: {$this->totalSchedules} schedules");
    }

    /**
     * Save schedule to database
     */
    private function saveSchedule($scheduleData, $doctor): void
    {
        try {
            $externalId = $scheduleData['id'] ?? $scheduleData['dsid'] ?? null;

            if (!$externalId) {
                return;
            }

            SimrsSchedule::updateOrCreate(
                [
                    'external_id' => $externalId,
                    'doctor_id' => $doctor->id,
                ],
                [
                    'date' => $scheduleData['date'] ?? now()->format('Y-m-d'),
                    'start_time' => $scheduleData['start_time'] ?? '08:00:00',
                    'end_time' => $scheduleData['end_time'] ?? '16:00:00',
                    'quota' => $scheduleData['quota'] ?? $scheduleData['kuota'] ?? 20,
                    'booked' => $scheduleData['booked'] ?? $scheduleData['terisi'] ?? 0,
                    'metadata' => $scheduleData,
                    'last_synced_at' => now(),
                    'is_available' => ($scheduleData['is_available'] ?? true) &&
                                     (($scheduleData['quota'] ?? 0) > ($scheduleData['booked'] ?? 0)),
                ]
            );

        } catch (\Exception $e) {
            Log::error("Failed to save schedule: " . $e->getMessage());
        }
    }

    /**
     * Display summary
     */
    private function displaySummary(): void
    {
        $this->command->info('');
        $this->command->info('📊 ===========================================');
        $this->command->info('📊 SIMRS DATA SEEDER - SUMMARY');
        $this->command->info('📊 ===========================================');
        $this->command->info("🏥 Hospitals:      " . SimrsHospital::count());
        $this->command->info("🏥 Polyclinics:    " . SimrsPolyclinic::count());
        $this->command->info("🏥 Specialists:    " . SimrsSpecialist::count());
        $this->command->info("👨‍⚕️ Doctors:        " . SimrsDoctor::count());
        $this->command->info("📅 Schedules:      " . SimrsSchedule::count());
        $this->command->info('📊 ===========================================');
        $this->command->info('✅ Seeder completed successfully!');
        $this->command->info('');
        $this->command->info('💡 Next steps:');
        $this->command->info('   1. Run: php artisan db:seed --class=SimrsDataSeeder --force');
        $this->command->info('   2. Test API: php artisan serve');
        $this->command->info('   3. Visit: http://localhost:8000/api/v1/public/hospitals');
        $this->command->info('');
    }
}
