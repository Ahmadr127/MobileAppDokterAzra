<?php

namespace App\Http\Requests;

use App\Enums\PermissionName;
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
            'start_date' => 'required|date|after:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'leave_reason_category' => 'required|in:ibadah,liburan,seminar,keluarga,sakit,pendidikan,lainnya',
            'custom_leave_reason' => 'required_if:leave_reason_category,lainnya|nullable|string|min:3|max:500',
            'poli_replacement_doctor_id' => 'required|exists:doctors,id',
            'igd_visite_replacement_doctor_id' => 'required|exists:doctors,id',
            'attachment' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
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

            if (
                (int) $this->input('poli_replacement_doctor_id') === $doctor->id
                || (int) $this->input('igd_visite_replacement_doctor_id') === $doctor->id
            ) {
                $validator->errors()->add(
                    'poli_replacement_doctor_id',
                    'Dokter pengganti tidak boleh diri sendiri.'
                );
            }
        });
    }
}
