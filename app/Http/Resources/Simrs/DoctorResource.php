<?php

namespace App\Http\Resources\Simrs;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DoctorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'name' => $this->name,
            'specialization' => $this->specialization,
            'polyclinic' => $this->polyclinic,
            'is_active' => $this->is_active,
            'last_synced_at' => $this->last_synced_at,

            // Relationships
            'hospital' => $this->whenLoaded('hospital', function () {
                return [
                    'id' => $this->hospital->id,
                    'name' => $this->hospital->name,
                    'code' => $this->hospital->code,
                ];
            }),

            'polyclinic_detail' => $this->whenLoaded('polyclinicRelation', function () {
                return [
                    'id' => $this->polyclinicRelation->id,
                    'name' => $this->polyclinicRelation->name,
                    'code' => $this->polyclinicRelation->code,
                ];
            }),

            'specialist_detail' => $this->whenLoaded('specializationRelation', function () {
                return [
                    'id' => $this->specializationRelation->id,
                    'name' => $this->specializationRelation->name,
                    'code' => $this->specializationRelation->code,
                ];
            }),

            // Metadata (optional, bisa di-hidden untuk public API)
            'metadata' => $this->when($request->user(), $this->metadata),

            // Links
            'links' => [
                'self' => route('api.v1.public.doctors.show', $this->id),
                'schedules' => route('api.v1.public.doctors.schedules', $this->id),
            ],
        ];
    }
}
