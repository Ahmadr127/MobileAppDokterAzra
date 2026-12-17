<?php

namespace App\Models;

use App\Enums\PermissionName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'doctor_id',
        'leave_reason_category',
        'custom_leave_reason',
        'start_date',
        'end_date',
        'leave_dates',
        'duration_days',
        'poli_replacement_doctor_id',
        'igd_replacement_doctor_id',
        'visite_replacement_doctor_id',
        'igd_visite_replacement_doctor_id',
        'workflow_id',
        'status',
        'current_step_order',
        'rejected_by',
        'reviewer_note',
        'submitted_at',
        'reviewed_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'leave_dates' => 'array',
        'duration_days' => 'integer',
        'current_step_order' => 'integer',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class)->withTrashed();
    }

    /**
     * @return list<string>
     */
    public function effectiveDates(): array
    {
        if (is_array($this->leave_dates) && count($this->leave_dates) > 0) {
            $dates = array_values(array_unique(array_map(
                fn ($d) => \Carbon\Carbon::parse((string) $d)->toDateString(),
                $this->leave_dates
            )));
            sort($dates);

            return $dates;
        }

        $dates = [];
        $cursor = $this->start_date->copy();
        while ($cursor->lte($this->end_date)) {
            $dates[] = $cursor->toDateString();
            $cursor->addDay();
        }

        return $dates;
    }

    public function formattedDateLabel(): string
    {
        if (is_array($this->leave_dates) && count($this->leave_dates) > 0) {
            $dates = $this->effectiveDates();
            if (count($dates) === 1) {
                return \Carbon\Carbon::parse($dates[0])->translatedFormat('d M Y');
            }

            $parts = array_map(
                fn (string $d) => \Carbon\Carbon::parse($d)->translatedFormat('d M'),
                $dates
            );

            return implode(', ', $parts) . ' ' . \Carbon\Carbon::parse($dates[count($dates) - 1])->format('Y');
        }

        if ($this->start_date->toDateString() === $this->end_date->toDateString()) {
            return $this->start_date->translatedFormat('d M Y');
        }

        return $this->start_date->translatedFormat('d M') . ' – ' . $this->end_date->translatedFormat('d M Y');
    }

    public function poliReplacementDoctor()
    {
        return $this->belongsTo(Doctor::class, 'poli_replacement_doctor_id')->withTrashed();
    }

    public function igdReplacementDoctor()
    {
        return $this->belongsTo(Doctor::class, 'igd_replacement_doctor_id')->withTrashed();
    }

    public function visiteReplacementDoctor()
    {
        return $this->belongsTo(Doctor::class, 'visite_replacement_doctor_id')->withTrashed();
    }

    public function igdVisiteReplacementDoctor()
    {
        return $this->belongsTo(Doctor::class, 'igd_visite_replacement_doctor_id')->withTrashed();
    }

    public function effectiveIgdReplacementDoctor(): ?Doctor
    {
        if ($this->igdReplacementDoctor) {
            return $this->igdReplacementDoctor;
        }

        return $this->visite_replacement_doctor_id ? null : $this->igdVisiteReplacementDoctor;
    }

    public function effectiveVisiteReplacementDoctor(): ?Doctor
    {
        if ($this->visiteReplacementDoctor) {
            return $this->visiteReplacementDoctor;
        }

        return $this->igd_replacement_doctor_id ? null : $this->igdVisiteReplacementDoctor;
    }

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'workflow_id');
    }

    public function approvals()
    {
        return $this->hasMany(LeaveRequestApproval::class, 'leave_request_id')
            ->orderBy('step_order');
    }

    public function activeApprovalStep(): ?LeaveRequestApproval
    {
        if ($this->status !== 'pending' || $this->current_step_order === null) {
            return null;
        }

        if ($this->relationLoaded('approvals')) {
            return $this->approvals->first(
                fn (LeaveRequestApproval $step) => $step->step_order === $this->current_step_order
                    && $step->status === LeaveRequestApproval::STATUS_PENDING
            );
        }

        return $this->approvals()
            ->where('step_order', $this->current_step_order)
            ->where('status', LeaveRequestApproval::STATUS_PENDING)
            ->first();
    }

    public function rejector()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function attachments()
    {
        return $this->hasMany(LeaveAttachment::class);
    }

    /**
     * Scope daftar cuti yang tampil di Dashboard sesuai peran user.
     * Semua staf dengan izin leave:view dapat melihat daftar cuti;
     * hak eksekusi Setuju/Tolak dibatasi oleh LeaveRequestPolicy sesuai step aktif.
     */
    public function scopeVisibleForDashboardUser(Builder $query, ?User $user): Builder
    {
        return $query;
    }

    public function canBeCancelledByDoctor(): bool
    {
        if ($this->status !== 'pending') {
            return false;
        }

        if ($this->relationLoaded('approvals')) {
            return !$this->approvals->contains('status', LeaveRequestApproval::STATUS_APPROVED);
        }

        return !$this->approvals()
            ->where('status', LeaveRequestApproval::STATUS_APPROVED)
            ->exists();
    }
}
