<?php

namespace Tests\Feature\Api\V1\Public;

use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class HospitalApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Mock SIMRS API response
        Http::fake([
            config('simrs.base_url') . '/api/v1/rs' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'name' => 'RS Test 1',
                        'address' => 'Jl. Test 123',
                        'phone' => '021-123456',
                    ],
                    [
                        'id' => 2,
                        'name' => 'RS Test 2',
                        'address' => 'Jl. Test 456',
                        'phone' => '021-789012',
                    ],
                ],
            ]),

            config('simrs.base_url') . '/api/v1/login' => Http::response([
                'token' => 'fake-jwt-token',
            ]),
        ]);
    }

    /** @test */
    public function can_get_list_of_hospitals()
    {
        $response = $this->getJson('/api/v1/public/hospitals');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'hospitals',
                    'pagination',
                ],
                'message',
            ])
            ->assertJsonPath('data.hospitals.0.name', 'RS Test 1');
    }

    /** @test */
    public function can_get_specific_hospital()
    {
        $response = $this->getJson('/api/v1/public/hospitals/1');

        $response->assertStatus(200)
            ->assertJsonPath('data.id', 1);
    }

    /** @test */
    public function returns_404_for_nonexistent_hospital()
    {
        $response = $this->getJson('/api/v1/public/hospitals/999');

        $response->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    /** @test */
    public function uses_cache_for_hospitals()
    {
        // First request should call API
        $firstResponse = $this->getJson('/api/v1/public/hospitals');
        $firstResponse->assertStatus(200);

        // Second request should use cache
        Cache::shouldReceive('remember')
            ->once()
            ->withSomeOfArgs('hospitals_page_1_per_15')
            ->andReturn(['data' => []]);

        $secondResponse = $this->getJson('/api/v1/public/hospitals');
        $secondResponse->assertStatus(200);
    }
}
