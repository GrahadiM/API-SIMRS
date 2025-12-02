<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Jobs\SyncHospitalsJob;
use App\Jobs\SyncDoctorsJob;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Http;

class SimrsSyncTest extends TestCase
{
    /** @test */
    public function can_dispatch_sync_jobs()
    {
        Queue::fake();

        Http::fake([
            config('simrs.base_url') . '/api/v1/*' => Http::response(['data' => []]),
        ]);

        $this->artisan('simrs:sync hospitals --queue')
            ->assertExitCode(0);

        Queue::assertPushed(SyncHospitalsJob::class);
    }

    /** @test */
    public function sync_all_dispatches_all_jobs()
    {
        Queue::fake();

        Http::fake([
            config('simrs.base_url') . '/api/v1/*' => Http::response(['data' => []]),
        ]);

        $this->artisan('simrs:sync all --queue')
            ->assertExitCode(0);

        Queue::assertPushed(SyncHospitalsJob::class);
        Queue::assertPushed(SyncDoctorsJob::class);
        Queue::assertPushed(SyncPolyclinicsJob::class);
        Queue::assertPushed(SyncSpecialistsJob::class);
    }
}
