<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class SyncHospitalsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [60, 180, 300];

    public function handle(): void
    {
        try {
            Log::info('Starting hospitals sync job');

            $simrsService = App::make('App\Services\Simrs\SimrsApiService');
            $hospitalsData = $simrsService->getHospitals();

            Log::info('Fetched hospitals from SIMRS API', [
                'has_data' => isset($hospitalsData['data']),
                'data_count' => isset($hospitalsData['data']) ? count($hospitalsData['data']) : 0,
                'full_response' => json_encode($hospitalsData, JSON_PRETTY_PRINT)
            ]);

            if (empty($hospitalsData['data'])) {
                Log::warning('No hospital data returned from SIMRS API', [
                    'response' => $hospitalsData
                ]);
                return;
            }

            $syncedCount = 0;
            foreach ($hospitalsData['data'] as $hospitalData) {
                try {
                    // Extract hospital ID - coba berbagai kemungkinan field
                    $externalId = $hospitalData['id'] ??
                                 $hospitalData['rsid'] ??
                                 $hospitalData['hospital_id'] ??
                                 null;

                    if (!$externalId) {
                        Log::warning('Hospital data missing ID', [
                            'data' => $hospitalData,
                            'available_keys' => array_keys($hospitalData)
                        ]);
                        continue;
                    }

                    // Extract name - coba berbagai kemungkinan field
                    $name = $hospitalData['name'] ??
                           $hospitalData['nama'] ??
                           $hospitalData['hospital_name'] ??
                           $hospitalData['nama_rs'] ??
                           'Unknown Hospital';

                    // Extract other fields
                    $code = $hospitalData['code'] ??
                           $hospitalData['kode'] ??
                           $hospitalData['hospital_code'] ??
                           null;

                    $address = $hospitalData['address'] ??
                              $hospitalData['alamat'] ??
                              $hospitalData['hospital_address'] ??
                              null;

                    $phone = $hospitalData['phone'] ??
                            $hospitalData['telepon'] ??
                            $hospitalData['telp'] ??
                            $hospitalData['no_telp'] ??
                            null;

                    $email = $hospitalData['email'] ?? null;

                    // Save to database
                    \App\Models\Simrs\SimrsHospital::updateOrCreate(
                        ['external_id' => $externalId],
                        [
                            'name' => $name,
                            'code' => $code,
                            'address' => $address,
                            'phone' => $phone,
                            'email' => $email,
                            'metadata' => $hospitalData,
                            'last_synced_at' => now(),
                            'is_active' => true,
                        ]
                    );

                    $syncedCount++;
                    Log::debug("Synced hospital: {$name} (ID: {$externalId})");

                } catch (\Exception $e) {
                    Log::error("Failed to sync hospital: " . $e->getMessage(), [
                        'hospital_data' => $hospitalData,
                        'error' => $e->getTraceAsString()
                    ]);
                }
            }

            Log::info('Hospitals sync completed', [
                'synced' => $syncedCount,
                'total_in_response' => count($hospitalsData['data'])
            ]);

            // Clear related cache
            cache()->forget('hospitals_*');

        } catch (\Exception $e) {
            Log::error('Failed to sync hospitals: ' . $e->getMessage(), [
                'error' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('Hospital sync job failed: ' . $exception->getMessage());
    }
}
