<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaveRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'doctor_id' => $this->doctor_id,
            'leave_reason_category' => $this->leave_reason_category,
            'custom_leave_reason' => $this->custom_leave_reason,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'duration_days' => $this->duration_days,
            'status' => $this->status,
            'approval_stage' => $this->approval_stage,
            'level_1_approved_at' => $this->level_1_approved_at?->toIso8601String(),
            'level_2_approved_at' => $this->level_2_approved_at?->toIso8601String(),
            'reviewer_note' => $this->reviewer_note,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'poli_replacement_doctor' => $this->whenLoaded('poliReplacementDoctor', fn () => [
                'id' => $this->poliReplacementDoctor->id,
                'full_name' => $this->poliReplacementDoctor->full_name,
            ]),
            'igd_visite_replacement_doctor' => $this->whenLoaded('igdVisiteReplacementDoctor', fn () => [
                'id' => $this->igdVisiteReplacementDoctor->id,
                'full_name' => $this->igdVisiteReplacementDoctor->full_name,
            ]),
        ];
    }
}
