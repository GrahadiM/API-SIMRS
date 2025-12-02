<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;

class SyncPolyclinicsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [60, 180, 300];

    public function handle(): void
    {
        try {
            Log::info('Starting polyclinics sync job');

            $simrsService = App::make('App\Services\Simrs\SimrsApiService');
            $polyclinicsData = $simrsService->getPolyclinics();

            Log::info('Fetched polyclinics from SIMRS API', [
                'has_data' => isset($polyclinicsData['data']),
                'data_count' => isset($polyclinicsData['data']) ? count($polyclinicsData['data']) : 0,
            ]);

            if (empty($polyclinicsData['data'])) {
                Log::warning('No polyclinics data returned', [
                    'response' => $polyclinicsData
                ]);
                return;
            }

            $syncedCount = 0;
            foreach ($polyclinicsData['data'] as $poliData) {
                try {
                    // Extract polyclinic ID
                    $externalId = $poliData['id'] ??
                                 $poliData['poli_id'] ??
                                 $poliData['poliid'] ??
                                 null;

                    if (!$externalId) {
                        Log::warning('Polyclinic data missing ID', [
                            'data' => $poliData,
                            'available_keys' => array_keys($poliData)
                        ]);
                        continue;
                    }

                    // Extract name
                    $name = $poliData['name'] ??
                           $poliData['nama'] ??
                           $poliData['poli_name'] ??
                           $poliData['nama_poli'] ??
                           'Unknown Polyclinic';

                    // Extract other fields
                    $code = $poliData['code'] ??
                           $poliData['kode'] ??
                           $poliData['poli_code'] ??
                           null;

                    $description = $poliData['description'] ??
                                  $poliData['deskripsi'] ??
                                  $poliData['poli_description'] ??
                                  null;

                    // Save to database
                    \App\Models\Simrs\SimrsPolyclinic::updateOrCreate(
                        ['external_id' => $externalId],
                        [
                            'name' => $name,
                            'code' => $code,
                            'description' => $description,
                            'metadata' => $poliData,
                            'last_synced_at' => now(),
                            'is_active' => true,
                        ]
                    );

                    $syncedCount++;
                    Log::debug("Synced polyclinic: {$name} (ID: {$externalId})");

                } catch (\Exception $e) {
                    Log::error("Failed to sync polyclinic: " . $e->getMessage(), [
                        'polyclinic_data' => $poliData
                    ]);
                }
            }

            Log::info('Polyclinics sync completed', [
                'synced' => $syncedCount,
                'total_in_response' => count($polyclinicsData['data'])
            ]);

            // Clear cache
            cache()->forget('polyclinics');

        } catch (\Exception $e) {
            Log::error('Failed to sync polyclinics: ' . $e->getMessage());
            throw $e;
        }
    }
}
