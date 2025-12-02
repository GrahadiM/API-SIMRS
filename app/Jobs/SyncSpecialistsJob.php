<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;

class SyncSpecialistsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [60, 180, 300];

    public function handle(): void
    {
        try {
            Log::info('Starting specialists sync job');

            $simrsService = App::make('App\Services\Simrs\SimrsApiService');
            $specialistsData = $simrsService->getSpecialists();

            Log::info('Fetched specialists from SIMRS API', [
                'has_data' => isset($specialistsData['data']),
                'data_count' => isset($specialistsData['data']) ? count($specialistsData['data']) : 0,
            ]);

            if (empty($specialistsData['data'])) {
                Log::warning('No specialists data returned', [
                    'response' => $specialistsData
                ]);
                return;
            }

            $syncedCount = 0;
            foreach ($specialistsData['data'] as $specData) {
                try {
                    // Extract specialist ID
                    $externalId = $specData['id'] ??
                                 $specData['specialist_id'] ??
                                 $specData['spesialis_id'] ??
                                 null;

                    if (!$externalId) {
                        Log::warning('Specialist data missing ID', [
                            'data' => $specData,
                            'available_keys' => array_keys($specData)
                        ]);
                        continue;
                    }

                    // Extract name
                    $name = $specData['name'] ??
                           $specData['nama'] ??
                           $specData['specialist_name'] ??
                           $specData['nama_spesialis'] ??
                           'Unknown Specialist';

                    // Extract other fields
                    $code = $specData['code'] ??
                           $specData['kode'] ??
                           $specData['specialist_code'] ??
                           null;

                    $description = $specData['description'] ??
                                  $specData['deskripsi'] ??
                                  $specData['specialist_description'] ??
                                  null;

                    // Save to database
                    \App\Models\Simrs\SimrsSpecialist::updateOrCreate(
                        ['external_id' => $externalId],
                        [
                            'name' => $name,
                            'code' => $code,
                            'description' => $description,
                            'metadata' => $specData,
                            'last_synced_at' => now(),
                            'is_active' => true,
                        ]
                    );

                    $syncedCount++;
                    Log::debug("Synced specialist: {$name} (ID: {$externalId})");

                } catch (\Exception $e) {
                    Log::error("Failed to sync specialist: " . $e->getMessage(), [
                        'specialist_data' => $specData
                    ]);
                }
            }

            Log::info('Specialists sync completed', [
                'synced' => $syncedCount,
                'total_in_response' => count($specialistsData['data'])
            ]);

            // Clear cache
            cache()->forget('specialists');

        } catch (\Exception $e) {
            Log::error('Failed to sync specialists: ' . $e->getMessage());
            throw $e;
        }
    }
}
