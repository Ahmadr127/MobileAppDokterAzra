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
            'date_mode' => 'nullable|in:range,dates',
            'start_date' => 'required_unless:date_mode,dates|nullable|date|after_or_equal:today',
            'end_date' => 'required_unless:date_mode,dates|nullable|date|after_or_equal:start_date',
            'selected_dates' => 'required_if:date_mode,dates|array|min:1',
            'selected_dates.*' => 'required|date|after_or_equal:today',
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

            $dateMode = $this->input('date_mode', 'range');
            if ($dateMode === 'dates') {
                $requestedDates = array_values(array_unique(array_map(
                    fn ($d) => Carbon::parse((string) $d)->toDateString(),
                    (array) $this->input('selected_dates', [])
                )));
                sort($requestedDates);
                $startDate = $requestedDates[0];
                $endDate = $requestedDates[count($requestedDates) - 1];
            } else {
                $startDate = Carbon::parse($this->input('start_date'))->toDateString();
                $endDate = Carbon::parse($this->input('end_date'))->toDateString();
                $requestedDates = [];
                $cursor = Carbon::parse($startDate);
                $endCursor = Carbon::parse($endDate);
                while ($cursor->lte($endCursor)) {
                    $requestedDates[] = $cursor->toDateString();
                    $cursor->addDay();
                }
            }

            $overlapping = LeaveRequest::query()
                ->where('doctor_id', $doctor->id)
                ->whereIn('status', ['pending', 'disetujui'])
                ->whereDate('start_date', '<=', $endDate)
                ->whereDate('end_date', '>=', $startDate)
                ->orderBy('start_date')
                ->get()
                ->first(fn (LeaveRequest $existing) => count(array_intersect($requestedDates, $existing->effectiveDates())) > 0);

            if ($overlapping) {
                $validator->errors()->add(
                    'start_date',
                    "Tanggal cuti bertabrakan dengan pengajuan cuti yang sudah ada ({$overlapping->formattedDateLabel()})."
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
                ->get()
                ->first(fn (LeaveRequest $existing) => count(array_intersect($requestedDates, $existing->effectiveDates())) > 0);

            if ($replacementConflict) {
                $repFor = $replacementConflict->doctor?->full_name ?? 'dokter lain';
                $validator->errors()->add(
                    'start_date',
                    "Anda tidak dapat mengajukan cuti pada tanggal {$replacementConflict->formattedDateLabel()} karena sudah disetujui sebagai dokter pengganti {$repFor}."
                );
            }
        });
    }
}
