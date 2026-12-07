<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientVisitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'doctor_id' => $this->doctor_id,
            'visit_date' => $this->visit_date?->toDateString(),
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'visit_status' => $this->visit_status,
            'visited_at' => $this->visited_at?->toIso8601String(),
            'patient' => $this->whenLoaded('patient', fn () => [
                'id' => $this->patient->id,
                'medical_record_no' => $this->patient->medical_record_no,
                'full_name' => $this->patient->full_name,
                'age_years' => $this->patient->age_years,
                'care_type' => $this->patient->care_type,
                'location_label' => $this->patient->location_label,
                'clinical_note' => $this->patient->clinical_note,
            ]),
        ];
    }
}
