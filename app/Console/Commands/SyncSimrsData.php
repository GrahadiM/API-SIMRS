<?php

namespace App\Console\Commands;

use App\Jobs\SyncHospitalsJob;
use App\Jobs\SyncDoctorsJob;
use App\Jobs\SyncPolyclinicsJob;
use App\Jobs\SyncSpecialistsJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\App;

class SyncSimrsData extends Command
{
    protected $signature = 'simrs:sync
                            {resource? : Resource to sync (hospitals|polyclinics|specialists|doctors|all)}
                            {--queue : Dispatch to queue instead of running immediately}';

    protected $description = 'Sync data from SIMRS API';

    public function handle()
    {
        $resource = $this->argument('resource') ?? 'all';
        $useQueue = $this->option('queue');

        $this->info("Starting SIMRS data sync for: {$resource}");
        if ($useQueue) {
            $this->info('Jobs will be dispatched to queue');
        }

        try {
            $jobs = $this->getJobsToRun($resource);

            foreach ($jobs as $jobClass => $description) {
                $this->info("Processing: {$description}");

                if ($useQueue) {
                    $jobClass::dispatch();
                    $this->info("✓ {$description} job dispatched to queue");
                } else {
                    // Pastikan dependencies sudah di-sync terlebih dahulu
                    if ($description === 'Doctors') {
                        $this->info("Checking dependencies for doctors sync...");

                        // Check if hospitals exist
                        $hospitalCount = \App\Models\Simrs\SimrsHospital::count();
                        if ($hospitalCount === 0) {
                            $this->warn("No hospitals found. Running hospitals sync first...");
                            $hospitalJob = App::make(SyncHospitalsJob::class);
                            $hospitalJob->handle();
                            $this->info("✓ Hospitals synced");
                        }

                        // Check if polyclinics exist
                        if (class_exists('\App\Models\Simrs\SimrsPolyclinic')) {
                            $polyclinicCount = \App\Models\Simrs\SimrsPolyclinic::count();
                            if ($polyclinicCount === 0) {
                                $this->warn("No polyclinics found. Running polyclinics sync...");
                                $polyJob = App::make(SyncPolyclinicsJob::class);
                                $polyJob->handle();
                                $this->info("✓ Polyclinics synced");
                            }
                        }

                        // Check if specialists exist
                        if (class_exists('\App\Models\Simrs\SimrsSpecialist')) {
                            $specialistCount = \App\Models\Simrs\SimrsSpecialist::count();
                            if ($specialistCount === 0) {
                                $this->warn("No specialists found. Running specialists sync...");
                                $specJob = App::make(SyncSpecialistsJob::class);
                                $specJob->handle();
                                $this->info("✓ Specialists synced");
                            }
                        }
                    }

                    // Run the job
                    $job = App::make($jobClass);
                    $job->handle();
                    $this->info("✓ {$description} completed");
                }

                sleep(1);
            }

            $this->newLine();
            $this->info('✅ Sync completed successfully');

            if ($useQueue) {
                $this->info('Note: Jobs are running in background. Check logs for progress.');
            }

            return 0;

        } catch (\Exception $e) {
            $this->error("❌ Sync failed: " . $e->getMessage());
            $this->error("File: " . $e->getFile() . ":" . $e->getLine());
            return 1;
        }
    }

    private function getJobsToRun($resource)
    {
        $jobs = array(
            SyncHospitalsJob::class => 'Hospitals',
            SyncDoctorsJob::class => 'Doctors',
            SyncPolyclinicsJob::class => 'Polyclinics',
            SyncSpecialistsJob::class => 'Specialists',
        );

        if ($resource === 'all') {
            return $jobs;
        }

        // Map resource ke job class
        $resourceMap = array(
            'hospitals' => SyncHospitalsJob::class,
            'doctors' => SyncDoctorsJob::class,
            'polyclinics' => SyncPolyclinicsJob::class,
            'specialists' => SyncSpecialistsJob::class,
        );

        if (!isset($resourceMap[$resource])) {
            throw new \InvalidArgumentException("Invalid resource: {$resource}");
        }

        return array($resourceMap[$resource] => ucfirst($resource));
    }
}
