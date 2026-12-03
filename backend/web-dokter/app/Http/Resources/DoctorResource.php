<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DoctorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'doctor_code' => $this->doctor_code,
            'full_name' => $this->full_name,
            'specialty' => $this->specialty,
            'annual_leave_quota' => $this->annual_leave_quota,
            'is_active' => $this->is_active,
        ];
    }
}
