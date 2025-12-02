<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Jobs\SyncHospitalsJob;
use App\Jobs\SyncDoctorsJob;
use App\Jobs\SyncPolyclinicsJob;
use App\Jobs\SyncSpecialistsJob;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Sync hospitals setiap jam
        $schedule->job(new \App\Jobs\SyncHospitalsJob())
            ->hourly()
            ->name('sync-hospitals')
            ->onOneServer();

        // Sync polyclinics dan specialists setiap 2 jam
        $schedule->job(new \App\Jobs\SyncPolyclinicsJob())
            ->everyTwoHours()
            ->name('sync-polyclinics')
            ->onOneServer();

        $schedule->job(new \App\Jobs\SyncSpecialistsJob())
            ->everyTwoHours()
            ->name('sync-specialists')
            ->onOneServer();

        // Sync doctors setiap 30 menit
        $schedule->job(new \App\Jobs\SyncDoctorsJob())
            ->everyThirtyMinutes()
            ->name('sync-doctors')
            ->onOneServer();

        // Prune old data
        $schedule->command('model:prune')->daily();

        // Monitor queue
        $schedule->command('queue:monitor')->everyFiveMinutes();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
