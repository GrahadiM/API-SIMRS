<?php

namespace Tests\Feature\Api\V1\Public;

use Tests\TestCase;
use App\Models\Simrs\SimrsHospital;
use App\Models\Simrs\SimrsPolyclinic;
use App\Models\Simrs\SimrsSpecialist;
use App\Models\Simrs\SimrsDoctor;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DoctorApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test data
        $hospital = SimrsHospital::create([
            'external_id' => 1,
            'name' => 'RS Test',
            'is_active' => true,
        ]);

        $polyclinic = SimrsPolyclinic::create([
            'external_id' => 1,
            'name' => 'Poli Umum',
            'is_active' => true,
        ]);

        $specialist = SimrsSpecialist::create([
            'external_id' => 1,
            'name' => 'Spesialis Bedah',
            'is_active' => true,
        ]);

        SimrsDoctor::create([
            'external_id' => 101,
            'name' => 'Dr. John Doe',
            'hospital_id' => $hospital->id,
            'polyclinic_id' => $polyclinic->id,
            'specialization_id' => $specialist->id,
            'specialization' => 'Spesialis Bedah',
            'polyclinic' => 'Poli Umum',
            'is_active' => true,
        ]);

        SimrsDoctor::create([
            'external_id' => 102,
            'name' => 'Dr. Jane Smith',
            'hospital_id' => $hospital->id,
            'specialization' => 'Spesialis Jantung',
            'polyclinic' => 'Poli Jantung',
            'is_active' => true,
        ]);
    }

    /** @test */
    public function can_get_list_of_doctors()
    {
        $response = $this->getJson('/api/v1/public/doctors');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'specialization',
                            'polyclinic',
                            'hospital',
                        ]
                    ],
                    'meta',
                    'links'
                ],
                'message'
            ]);
    }

    /** @test */
    public function can_get_specific_doctor()
    {
        $doctor = SimrsDoctor::first();

        $response = $this->getJson("/api/v1/public/doctors/{$doctor->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $doctor->id,
                    'name' => $doctor->name,
                ]
            ]);
    }

    /** @test */
    public function can_get_doctors_by_hospital()
    {
        $hospital = SimrsHospital::first();

        $response = $this->getJson("/api/v1/public/doctors/hospital/{$hospital->id}");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJson([
                'success' => true,
                'message' => 'Doctors by hospital retrieved'
            ]);
    }

    /** @test */
    public function can_search_doctors()
    {
        $response = $this->getJson('/api/v1/public/doctors/search?query=john');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Search results retrieved'
            ]);
    }

    /** @test */
    public function returns_404_for_nonexistent_doctor()
    {
        $response = $this->getJson('/api/v1/public/doctors/8104');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Doctor not found'
            ]);
    }
}
