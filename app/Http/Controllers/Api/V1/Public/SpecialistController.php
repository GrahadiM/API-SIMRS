<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Api\ApiController;
use App\Models\Simrs\SimrsSpecialist;
use Illuminate\Http\JsonResponse;

class SpecialistController extends ApiController
{
    public function index(): JsonResponse
    {
        try {
            $specialists = SimrsSpecialist::where('is_active', true)
                ->orderBy('name')
                ->get();

            return $this->success($specialists, 'Specialists retrieved successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to retrieve specialists: ' . $e->getMessage(), 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $specialist = SimrsSpecialist::where('is_active', true)->find($id);

            if (!$specialist) {
                return $this->error('Specialist not found', 404);
            }

            return $this->success($specialist, 'Specialist details retrieved');
        } catch (\Exception $e) {
            return $this->error('Failed to retrieve specialist details: ' . $e->getMessage(), 500);
        }
    }
}
