<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Api\ApiController;
use App\Models\Simrs\SimrsPolyclinic;
use Illuminate\Http\JsonResponse;

class PolyclinicController extends ApiController
{
    public function index(): JsonResponse
    {
        try {
            $polyclinics = SimrsPolyclinic::where('is_active', true)
                ->orderBy('name')
                ->get();

            return $this->success($polyclinics, 'Polyclinics retrieved successfully');
        } catch (\Exception $e) {
            return $this->error('Failed to retrieve polyclinics: ' . $e->getMessage(), 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $polyclinic = SimrsPolyclinic::where('is_active', true)->find($id);

            if (!$polyclinic) {
                return $this->error('Polyclinic not found', 404);
            }

            return $this->success($polyclinic, 'Polyclinic details retrieved');
        } catch (\Exception $e) {
            return $this->error('Failed to retrieve polyclinic details: ' . $e->getMessage(), 500);
        }
    }
}
