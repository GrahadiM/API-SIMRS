<?php

use App\Models\Simrs\SimrsDoctor;
use Illuminate\Support\Facades\DB;
use App\Models\Simrs\SimrsHospital;

use App\Models\Simrs\SimrsPolyclinic;
use App\Models\Simrs\SimrsSpecialist;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

if (!function_exists('convert_value')) {
    function convert_value($value)
    {
        // 1. Jika JSON
        $json = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $json;
        }

        // 2. Jika serialized PHP
        if (is_string($value) && preg_match('/^a:\d+:/', $value)) {
            try {
                return unserialize($value);
            } catch (\Exception $e) {
                return $value;
            }
        }

        return $value;
    }
}

function is_serialized_php($value)
{
    return is_string($value) && preg_match('/^(a|s|i|b|d)\:/', $value);
}

function convert_value($value)
{
    if (is_serialized_php($value)) {
        $unserialized = @unserialize($value);

        // Jika unserialize gagal, kembalikan original
        if ($unserialized === false && $value !== 'b:0;') {
            return $value;
        }

        return $unserialized;
    }

    return $value;
}

Route::get('/', function () {
    return view('welcome');
});

Route::get('/export-cache', function () {

    /*
    |--------------------------------------------------------------------------
    | STEP 1: RESET DATABASE & SEED DASAR
    |--------------------------------------------------------------------------
    */
    Artisan::call('migrate:fresh', ['--seed' => false, '--force' => true]);
    Artisan::call('simrs:sync hospitals');
    Artisan::call('simrs:sync polyclinics');
    Artisan::call('simrs:sync specialists');
    Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\SimrsDataSeeder', '--force' => true]);


    /*
    |--------------------------------------------------------------------------
    | STEP 2: LOAD CACHE SEKALI SAJA
    |--------------------------------------------------------------------------
    */
    $cache = DB::table('cache')->get();


    /*
    |--------------------------------------------------------------------------
    | STEP 3: PROCESS HOSPITALS, POLYCLINICS, SPECIALISTS
    |--------------------------------------------------------------------------
    */
    foreach ($cache as $row) {

        $parsed = convert_value($row->value);

        if (!is_array($parsed)) continue;

        // === Insert Hospitals ===
        if (str_contains($row->key, 'hospital')) {
            foreach ($parsed as $item) {
                SimrsHospital::updateOrCreate(
                    ['external_id' => $item['id'] ?? $item['rsid'] ?? null],
                    [
                        'name'          => $item['name'] ?? $item['nama'] ?? null,
                        'latitude'      => $item['lat'] ?? null,
                        'longitude'     => $item['long'] ?? null,
                        'address'       => $item['alamat'] ?? null,
                        'description'   => $item['deskripsi'] ?? null,
                        'metadata'      => $item,
                        'last_synced_at'=> now(),
                        'is_active'     => true,
                    ]
                );
            }
        }

        // === Insert Polyclinics ===
        if (str_contains($row->key, 'polyclinic')) {
            foreach ($parsed as $item) {
                SimrsPolyclinic::updateOrCreate(
                    ['external_id' => $item['id'] ?? $item['did'] ?? null],
                    [
                        'name'          => $item['name'] ?? $item['name_short'] ?? null,
                        'metadata'      => $item,
                        'last_synced_at'=> now(),
                        'is_vip'        => $item['is_vip'] ?? false,
                        'is_active'     => true,
                    ]
                );
            }
        }

        // === Insert Specialists ===
        if (str_contains($row->key, 'specialist')) {
            foreach ($parsed as $item) {
                SimrsSpecialist::updateOrCreate(
                    ['external_id' => $item['id'] ?? $item['tmid'] ?? null],
                    [
                        'name'          => $item['name'] ?? $item['spesialis'] ?? null,
                        'metadata'      => $item,
                        'last_synced_at'=> now(),
                        'is_active'     => true,
                    ]
                );
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | STEP 4: PROCESS DOCTORS
    |--------------------------------------------------------------------------
    */
    Artisan::call('simrs:sync doctors');
    $cache = DB::table('cache')->where('key', 'like', '%doctors%')->get();

    foreach ($cache as $row) {

        $parsed = convert_value($row->value);

        // Perbaikan: jika data berada dalam indeks "data", ambil dari sana
        if (is_array($parsed) && isset($parsed['data']) && is_array($parsed['data'])) {
            $parsed = $parsed['data'];
        }

        if (!is_array($parsed) || empty($parsed)) continue;

        /*
        |--------------------------------------------------------------------------
        | DETEKSI SUMBER DOCTOR
        |--------------------------------------------------------------------------
        */

        $isDoctor           = str_contains($row->key, 'doctors');
        $isHospitalDoctor   = str_contains($row->key, 'doctors_hospital');
        $isSpecialistDoctor = str_contains($row->key, 'doctors_specialist');
        $isPolyclinicDoctor = str_contains($row->key, 'doctors_polyclinic');
        // dd($row->key, $isDoctor, $isHospitalDoctor, $isSpecialistDoctor, $isPolyclinicDoctor);

        if (!$isHospitalDoctor && !$isSpecialistDoctor && !$isPolyclinicDoctor) {
            continue;
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL EXTERNAL ID DARI KEY
        |--------------------------------------------------------------------------
        | Contoh key:
        |   smhg-api-cache-doctors_hospital_216_page_1
        |   smhg-api-cache-doctors_specialist_9
        |   smhg-api-cache-doctors_polyclinic_10
        |--------------------------------------------------------------------------
        */

        $segments = explode('_', $row->key);
        $extId = intval($segments[count($segments) - 1]); // ambil angka terakhir

        foreach ($parsed as $doctorData) {

            /*
            |--------------------------------------------------------------------------
            | EXTERNAL ID DOCTOR
            |--------------------------------------------------------------------------
            */
            $externalId = $doctorData['id']
                ?? $doctorData['pid']
                ?? $doctorData['doctor_id']
                ?? $doctorData['dokter_id']
                ?? null;

            if (!$externalId) continue;

            /*
            |--------------------------------------------------------------------------
            | NAMA DOKTER
            |--------------------------------------------------------------------------
            */
            $name = $doctorData['name']
                ?? $doctorData['nama']
                ?? $doctorData['name_real']
                ?? $doctorData['nama_dokter']
                ?? "Unknown Doctor";

            /*
            |--------------------------------------------------------------------------
            | SPECIALISATION
            |--------------------------------------------------------------------------
            */
            $specialization = $doctorData['spesialis']
                ?? $doctorData['specialist']
                ?? $doctorData['specialization']
                ?? null;

            /*
            |--------------------------------------------------------------------------
            | POLYCLINIC NAME
            |--------------------------------------------------------------------------
            */
            $polyclinicName = $doctorData['poli']
                ?? $doctorData['polyclinic']
                ?? $doctorData['department']
                ?? null;

            /*
            |--------------------------------------------------------------------------
            | PHOTO PROFILE
            |--------------------------------------------------------------------------
            */
            $fotoProfile = $doctorData['foto_profile']
                ?? $doctorData['photo']
                ?? $doctorData['foto']
                ?? null;

            /*
            |--------------------------------------------------------------------------
            | GENDER
            |--------------------------------------------------------------------------
            */
            $sex = $doctorData['sex']
                ?? $doctorData['gender']
                ?? null;

            /*
            |--------------------------------------------------------------------------
            | RELASI KE RS / POLI / SPECIALIST BERDASARKAN JENIS DOCTOR
            |--------------------------------------------------------------------------
            */

            $hospital = null;
            $polyclinic = null;
            $specialist = null;

            if ($isHospitalDoctor) {

                // doctors_hospital_216 -> extId = 216
                $hospital = SimrsHospital::where('external_id', $extId)->first();

            } elseif ($isSpecialistDoctor) {

                // doctors_specialist_9 -> extId = 9
                $specialist = SimrsSpecialist::where('external_id', $extId)->first();

            } elseif ($isPolyclinicDoctor) {

                // doctors_polyclinic_10 -> extId = 10
                $polyclinic = SimrsPolyclinic::where('external_id', $extId)->first();
            }

            // Jika semua gagal → skip
            if (!$hospital && !$polyclinic && !$specialist) continue;

            /*
            |--------------------------------------------------------------------------
            | Insert/Update Doctor
            |--------------------------------------------------------------------------
            */
            SimrsDoctor::updateOrCreate(
                ['external_id' => $externalId],
                [
                    'name' => $name,
                    'foto_profile' => $fotoProfile,
                    'sex' => $sex,

                    'hospital' => $hospital?->name,
                    'specialization' => $specialization,
                    'polyclinic' => $polyclinicName,

                    'hospital_id' => $hospital?->id,
                    'polyclinic_id' => $polyclinic?->id,
                    'specialization_id' => $specialist?->id,

                    'metadata' => array_merge($doctorData, [
                        'source' => 'export-cache',
                        'parent_key' => $row->key,
                        'parent_external_id' => $extId,
                        'synced_at' => now()->toDateTimeString(),
                    ]),

                    'last_synced_at' => now(),
                    'is_active'      => true,
                ]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | STEP 5: EXPORT CACHE DALAM BENTUK JSON
    |--------------------------------------------------------------------------
    */
    $result = [];

    foreach ($cache as $row) {
        $result[] = [
            'key'        => $row->key,
            'value'      => convert_value($row->value),
            'expiration' => $row->expiration,
        ];
    }

    return response()->json($result, 200, [], JSON_PRETTY_PRINT);
});

Route::get('/download-cache', function () {
    $cache = DB::table('cache')->get();
    $result = [];

    foreach ($cache as $row) {
        $result[] = [
            'key'        => $row->key,
            'value'      => convert_value($row->value),
            'expiration' => $row->expiration,
        ];
    }

    $json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    return response($json)
        ->header('Content-Type', 'application/json')
        ->header('Content-Disposition', 'attachment; filename="cache.json"');
});
