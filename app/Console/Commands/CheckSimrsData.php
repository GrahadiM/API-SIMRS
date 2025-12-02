<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Simrs\SimrsHospital;
use App\Models\Simrs\SimrsPolyclinic;
use App\Models\Simrs\SimrsSpecialist;
use App\Models\Simrs\SimrsDoctor;

class CheckSimrsData extends Command
{
    protected $signature = 'simrs:check';
    protected $description = 'Check SIMRS data in database';

    public function handle()
    {
        $this->info('Checking SIMRS data in database...');

        // Hospitals
        $hospitalCount = SimrsHospital::count();
        $this->info("Hospitals in database: {$hospitalCount}");

        if ($hospitalCount > 0) {
            $hospitals = SimrsHospital::limit(3)->get();
            foreach ($hospitals as $hospital) {
                $this->info("  - ID: {$hospital->id}, External ID: {$hospital->external_id}, Name: {$hospital->name}");
            }
        }

        // Polyclinics
        $polyclinicCount = SimrsPolyclinic::count();
        $this->info("Polyclinics in database: {$polyclinicCount}");

        if ($polyclinicCount > 0) {
            $polyclinics = SimrsPolyclinic::limit(3)->get();
            foreach ($polyclinics as $polyclinic) {
                $this->info("  - ID: {$polyclinic->id}, External ID: {$polyclinic->external_id}, Name: {$polyclinic->name}");
            }
        }

        // Specialists
        $specialistCount = SimrsSpecialist::count();
        $this->info("Specialists in database: {$specialistCount}");

        if ($specialistCount > 0) {
            $specialists = SimrsSpecialist::limit(3)->get();
            foreach ($specialists as $specialist) {
                $this->info("  - ID: {$specialist->id}, External ID: {$specialist->external_id}, Name: {$specialist->name}");
            }
        }

        // Doctors
        $doctorCount = SimrsDoctor::count();
        $this->info("Doctors in database: {$doctorCount}");

        if ($doctorCount > 0) {
            $doctors = SimrsDoctor::with(['hospital', 'polyclinicRelation', 'specializationRelation'])
                ->limit(5)
                ->get();

            foreach ($doctors as $doctor) {
                $hospitalName = $doctor->hospital ? $doctor->hospital->name : 'N/A';
                $polyclinicName = $doctor->polyclinicRelation ? $doctor->polyclinicRelation->name : 'N/A';
                $specialistName = $doctor->specializationRelation ? $doctor->specializationRelation->name : 'N/A';

                $this->info("  - Doctor: {$doctor->name}");
                $this->info("    External ID: {$doctor->external_id}");
                $this->info("    Hospital: {$hospitalName}");
                $this->info("    Polyclinic: {$polyclinicName}");
                $this->info("    Specialist: {$specialistName}");
                $this->info("    Source: " . ($doctor->metadata['source'] ?? 'unknown'));
            }
        }

        $this->info('Data check completed.');

        return 0;
    }
}
