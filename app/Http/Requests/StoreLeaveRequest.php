<?php

namespace App\Http\Requests;

use App\Enums\PermissionName;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->hasPermission(PermissionName::LeaveCreate);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'leave_reason_category' => 'required|in:ibadah,liburan,seminar,keluarga,sakit,pendidikan,lainnya',
            'custom_leave_reason' => 'required_if:leave_reason_category,lainnya|nullable|string|min:3|max:500',
            'poli_replacement_doctor_id' => 'nullable|exists:doctors,id',
            'igd_replacement_doctor_id' => 'nullable|exists:doctors,id',
            'visite_replacement_doctor_id' => 'nullable|exists:doctors,id',
            'igd_visite_replacement_doctor_id' => 'nullable|exists:doctors,id',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $doctor = $this->user()?->doctor;
            if (!$doctor) {
                return;
            }

            $replacementIds = array_filter([
                $this->input('poli_replacement_doctor_id'),
                $this->input('igd_replacement_doctor_id'),
                $this->input('visite_replacement_doctor_id'),
                $this->input('igd_visite_replacement_doctor_id'),
            ], fn ($v) => $v !== null && $v !== '');

            foreach ($replacementIds as $repId) {
                if ((int) $repId === $doctor->id) {
                    $validator->errors()->add(
                        'poli_replacement_doctor_id',
                        'Dokter pengganti tidak boleh diri sendiri.'
                    );
                    break;
                }
            }

            if (!empty($doctor->ksm_name) && !empty($replacementIds)) {
                $hasDifferentKsm = Doctor::query()
                    ->whereIn('id', array_map('intval', $replacementIds))
                    ->where(function ($q) use ($doctor) {
                        $q->whereNull('ksm_name')
                            ->orWhere('ksm_name', '!=', $doctor->ksm_name);
                    })
                    ->exists();

                if ($hasDifferentKsm) {
                    $validator->errors()->add(
                        'poli_replacement_doctor_id',
                        "Dokter pengganti harus berasal dari {$doctor->ksm_name}."
                    );
                }
            }

            $startDate = Carbon::parse($this->input('start_date'))->toDateString();
            $endDate = Carbon::parse($this->input('end_date'))->toDateString();

            $overlapping = LeaveRequest::query()
                ->where('doctor_id', $doctor->id)
                ->whereIn('status', ['pending', 'disetujui'])
                ->whereDate('start_date', '<=', $endDate)
                ->whereDate('end_date', '>=', $startDate)
                ->orderBy('start_date')
                ->first();

            if ($overlapping) {
                $validator->errors()->add(
                    'start_date',
                    "Tanggal cuti bertabrakan dengan pengajuan cuti yang sudah ada ({$overlapping->start_date->format('d M Y')} - {$overlapping->end_date->format('d M Y')})."
                );
            }

            $replacementConflict = LeaveRequest::with('doctor:id,full_name')
                ->where('status', 'disetujui')
                ->where('doctor_id', '!=', $doctor->id)
                ->where(function ($q) use ($doctor) {
                    $q->where('poli_replacement_doctor_id', $doctor->id)
                        ->orWhere('igd_replacement_doctor_id', $doctor->id)
                        ->orWhere('visite_replacement_doctor_id', $doctor->id)
                        ->orWhere('igd_visite_replacement_doctor_id', $doctor->id);
                })
                ->whereDate('start_date', '<=', $endDate)
                ->whereDate('end_date', '>=', $startDate)
                ->orderBy('start_date')
                ->first();

            if ($replacementConflict) {
                $repFor = $replacementConflict->doctor?->full_name ?? 'dokter lain';
                $validator->errors()->add(
                    'start_date',
                    "Anda tidak dapat mengajukan cuti pada tanggal {$replacementConflict->start_date->format('d M Y')} - {$replacementConflict->end_date->format('d M Y')} karena sudah disetujui sebagai dokter pengganti {$repFor}."
                );
            }
        });
    }
}
