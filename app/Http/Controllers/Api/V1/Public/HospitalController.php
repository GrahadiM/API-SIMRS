<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Api\ApiController;
use App\Models\Simrs\SimrsHospital;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HospitalController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        try {
            $hospitals = SimrsHospital::where('is_active', true)
                ->orderBy('name')
                ->get();

            return $this->success($hospitals, 'Hospitals retrieved successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to retrieve hospitals: ' . $e->getMessage(), 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $hospital = SimrsHospital::where('is_active', true)->find($id);

            if (!$hospital) {
                return $this->error('Hospital not found', 404);
            }

            return $this->success($hospital, 'Hospital details retrieved');
        } catch (\Exception $e) {
            return $this->error('Failed to retrieve hospital details: ' . $e->getMessage(), 500);
        }
    }
}
