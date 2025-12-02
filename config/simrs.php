<?php

return [
    'base_url' => env('SIMRS_BASE_URL', 'https://v3-api-webservice-dev.teramobile.app'),
    'api_version' => env('SIMRS_API_VERSION', 'v1'),
    'credentials' => [
        'username' => env('SIMRS_USERNAME'),
        'password' => env('SIMRS_PASSWORD'),
    ],
    'timeout' => env('SIMRS_TIMEOUT', 30),
    'retry' => [
        'attempts' => env('SIMRS_RETRY_ATTEMPTS', 3),
        'delay' => env('SIMRS_RETRY_DELAY', 100),
    ],
    'cache' => [
        'enabled' => env('SIMRS_CACHE_ENABLED', true),
        'ttl' => env('SIMRS_CACHE_TTL', 300),
    ],
    'endpoints' => [
        'auth' => '/api/v1/login',
        'hospitals' => '/api/v1/rs',
        'doctors' => '/api/v1/doctors',
        'polyclinics' => '/api/v1/poli',
        'specialists' => '/api/v1/specialist',
        'doctors_by_poli' => '/api/v1/doctorsbypoli',
        'doctors_by_specialist' => '/api/v1/doctorsbyspecialist',
        'schedules' => '/api/v1/schedulebyDsid',
        'schedule_by_doctor' => '/api/v1/schedulebyPid',
        'schedule_by_dept_doctor' => '/api/v1/schedulebyDP',
        'appointments' => '/api/v1/appointment',
        'cancel_appointment' => '/api/v1/cancelappointment_bycode',
        'list_appointments' => '/api/v1/listappointment',
        'list_appointments_rs' => '/api/v1/listappointmentRS',
        'validate_mr' => '/api/v1/passing',
        'specialist_doctors_schedule' => '/api/v1/SpecialistDoctorsSchedule',
        'specialist_and_doctors' => '/api/v1/SpecialistAndDoctors',
        'specialist_doctors_schedule_poli' => '/api/v1/SpecialistDoctorsSchedulePoli',
        'quota_schedule' => '/api/v1/quotaSchedulebyDsid',
        'data_barang' => '/api/v1/getDataBarang',
        'poli_by_doctor' => '/api/v1/polibydoctor',
    ],

    'sync' => [
        'interval' => [
            'hospitals' => 3600, // 1 jam
            'doctors' => 1800,   // 30 menit
            'polyclinics' => 7200, // 2 jam
            'specialists' => 7200, // 2 jam
            'schedules' => 900,   // 15 menit
        ],
        'batch_size' => [
            'doctors' => 50,
            'schedules' => 100,
        ],
    ],
];
