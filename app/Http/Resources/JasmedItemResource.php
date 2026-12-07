<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JasmedItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'period_key' => $this->period_key,
            'service_date' => $this->service_date?->toDateString(),
            'service_type' => $this->service_type,
            'patient_label' => $this->patient_label,
            'amount' => (float) $this->amount,
            'status' => $this->status,
            'verified_at' => $this->verified_at?->toIso8601String(),
            'disbursed_at' => $this->disbursed_at?->toIso8601String(),
        ];
    }
}
