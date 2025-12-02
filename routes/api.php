<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Public\{
    HospitalController,
    DoctorController,
    PolyclinicController,
    SpecialistController
};

// Public API Routes
Route::prefix('v1/public')->name('api.v1.public.')->group(function () {
    // Hospitals
    Route::get('/hospitals', [HospitalController::class, 'index'])->name('hospitals.index');
    Route::get('/hospitals/{id}', [HospitalController::class, 'show'])->name('hospitals.show');

    // Doctors - Database cached
    Route::get('/doctors', [DoctorController::class, 'index'])->name('doctors.index');
    Route::get('/doctors/{id}', [DoctorController::class, 'show'])->name('doctors.show');
    Route::get('/doctors/hospital/{hospitalId}', [DoctorController::class, 'byHospital'])->name('doctors.byHospital');
    Route::get('/doctors/polyclinic/{polyclinicId}', [DoctorController::class, 'byPolyclinic'])->name('doctors.byPolyclinic');
    Route::get('/doctors/specialist/{specialistId}', [DoctorController::class, 'bySpecialist'])->name('doctors.bySpecialist');
    Route::get('/doctors/search', [DoctorController::class, 'search'])->name('doctors.search');

    // Doctors - Direct from SIMRS API (live calls)
    Route::get('/doctors/from-hospital/{hospitalId}', [DoctorController::class, 'fromHospital'])->name('doctors.fromHospital');
    Route::get('/doctors/from-polyclinic/{polyclinicId}', [DoctorController::class, 'fromPolyclinic'])->name('doctors.fromPolyclinic');
    Route::get('/doctors/from-specialist/{specialistId}', [DoctorController::class, 'fromSpecialist'])->name('doctors.fromSpecialist');
    Route::post('/doctors/sync', [DoctorController::class, 'syncFromSimrs'])->name('doctors.sync');

    // Polyclinics
    Route::get('/polyclinics', [PolyclinicController::class, 'index'])->name('polyclinics.index');
    Route::get('/polyclinics/{id}', [PolyclinicController::class, 'show'])->name('polyclinics.show');

    // Specialists
    Route::get('/specialists', [SpecialistController::class, 'index'])->name('specialists.index');
    Route::get('/specialists/{id}', [SpecialistController::class, 'show'])->name('specialists.show');
});
