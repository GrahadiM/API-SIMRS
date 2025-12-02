<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\Simrs\DoctorResource;
use App\Http\Resources\Simrs\DoctorCollection;
use App\Models\Simrs\SimrsDoctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorController extends ApiController
{
    /**
     * Display a listing of doctors.
     *
     * @OA\Get(
     *     path="/api/v1/public/doctors",
     *     tags={"Public Doctors"},
     *     summary="Get list of doctors",
     *     description="Returns paginated list of doctors with optional filters",
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Parameter(
     *         name="hospital_id",
     *         in="query",
     *         description="Filter by hospital ID",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="polyclinic",
     *         in="query",
     *         description="Filter by polyclinic name",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="specialization",
     *         in="query",
     *         description="Filter by specialization",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search in doctor name",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DoctorResource")),
     *                 @OA\Property(property="meta", type="object"),
     *                 @OA\Property(property="links", type="object")
     *             ),
     *             @OA\Property(property="message", type="string", example="Doctors retrieved successfully")
     *         )
     *     )
     * )
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);

            // Start query
            $query = SimrsDoctor::with(['hospital', 'polyclinicRelation', 'specializationRelation'])
                ->where('is_active', true);

            // Apply filters
            if ($request->has('hospital_id')) {
                $query->where('hospital_id', $request->hospital_id);
            }

            if ($request->has('polyclinic')) {
                $query->where('polyclinic', 'like', '%' . $request->polyclinic . '%');
            }

            if ($request->has('specialization')) {
                $query->where('specialization', 'like', '%' . $request->specialization . '%');
            }

            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%')
                      ->orWhere('specialization', 'like', '%' . $search . '%')
                      ->orWhere('polyclinic', 'like', '%' . $search . '%');
                });
            }

            // Order by
            $query->orderBy('name');

            // Get paginated results
            $doctors = $query->paginate($perPage);

            return $this->success(
                new DoctorCollection($doctors),
                'Doctors retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->error('Failed to retrieve doctors: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified doctor.
     *
     * @OA\Get(
     *     path="/api/v1/public/doctors/{id}",
     *     tags={"Public Doctors"},
     *     summary="Get doctor details",
     *     description="Returns details of a specific doctor",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Doctor ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", ref="#/components/schemas/DoctorResource"),
     *             @OA\Property(property="message", type="string", example="Doctor details retrieved")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Doctor not found"
     *     )
     * )
     */
    public function show(int $id): JsonResponse
    {
        try {
            $doctor = SimrsDoctor::with(['hospital', 'polyclinicRelation', 'specializationRelation'])
                ->where('is_active', true)
                ->find($id);

            if (!$doctor) {
                return $this->error('Doctor not found', 404);
            }

            return $this->success(
                new DoctorResource($doctor),
                'Doctor details retrieved'
            );

        } catch (\Exception $e) {
            return $this->error('Failed to retrieve doctor details: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get doctors by hospital.
     */
    public function byHospital(int $hospitalId): JsonResponse
    {
        try {
            $doctors = SimrsDoctor::with(['hospital', 'polyclinicRelation', 'specializationRelation'])
                ->where('hospital_id', $hospitalId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            return $this->success(
                DoctorResource::collection($doctors),
                'Doctors by hospital retrieved'
            );

        } catch (\Exception $e) {
            return $this->error('Failed to retrieve doctors by hospital: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get doctors by polyclinic.
     */
    public function byPolyclinic(int $polyclinicId): JsonResponse
    {
        try {
            $doctors = SimrsDoctor::with(['hospital', 'polyclinicRelation', 'specializationRelation'])
                ->whereHas('polyclinicRelation', function ($query) use ($polyclinicId) {
                    $query->where('id', $polyclinicId);
                })
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            return $this->success(
                DoctorResource::collection($doctors),
                'Doctors by polyclinic retrieved'
            );

        } catch (\Exception $e) {
            return $this->error('Failed to retrieve doctors by polyclinic: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get doctors by specialist.
     */
    public function bySpecialist(int $specialistId): JsonResponse
    {
        try {
            $doctors = SimrsDoctor::with(['hospital', 'polyclinicRelation', 'specializationRelation'])
                ->whereHas('specializationRelation', function ($query) use ($specialistId) {
                    $query->where('id', $specialistId);
                })
                ->where('is_active', true)
                ->orderBy('name')
                ->get();

            return $this->success(
                DoctorResource::collection($doctors),
                'Doctors by specialist retrieved'
            );

        } catch (\Exception $e) {
            return $this->error('Failed to retrieve doctors by specialist: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Search doctors by name or specialization.
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'query' => 'required|string|min:2',
            ]);

            $query = $request->input('query');

            $doctors = SimrsDoctor::with(['hospital', 'polyclinicRelation', 'specializationRelation'])
                ->where('is_active', true)
                ->where(function ($q) use ($query) {
                    $q->where('name', 'like', '%' . $query . '%')
                      ->orWhere('specialization', 'like', '%' . $query . '%')
                      ->orWhere('polyclinic', 'like', '%' . $query . '%');
                })
                ->orderBy('name')
                ->limit(20)
                ->get();

            return $this->success(
                DoctorResource::collection($doctors),
                'Search results retrieved'
            );

        } catch (\Exception $e) {
            return $this->error('Failed to search doctors: ' . $e->getMessage(), 500);
        }
    }
}
