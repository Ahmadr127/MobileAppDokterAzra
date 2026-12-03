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
        'duration_days',
        'poli_replacement_doctor_id',
        'igd_visite_replacement_doctor_id',
        'status',
        'approval_stage',
        'level_1_approved_by',
        'level_1_approved_at',
        'level_2_approved_by',
        'level_2_approved_at',
        'rejected_by',
        'reviewer_note',
        'submitted_at',
        'reviewed_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'duration_days' => 'integer',
        'level_1_approved_at' => 'datetime',
        'level_2_approved_at' => 'datetime',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function poliReplacementDoctor()
    {
        return $this->belongsTo(Doctor::class, 'poli_replacement_doctor_id');
    }

    public function igdVisiteReplacementDoctor()
    {
        return $this->belongsTo(Doctor::class, 'igd_visite_replacement_doctor_id');
    }

    public function level1Approver()
    {
        return $this->belongsTo(User::class, 'level_1_approved_by');
    }

    public function level2Approver()
    {
        return $this->belongsTo(User::class, 'level_2_approved_by');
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
     * - Admin & Manajer (L1): melihat semua tahap (termasuk yang sudah diteruskan ke L2).
     * - Direktur (L2 murni): hanya melihat pengajuan yang sudah lolos L1 atau selesai.
     */
    public function scopeVisibleForDashboardUser(Builder $query, ?User $user): Builder
    {
        if (!$user) {
            return $query;
        }

        $canDelete = $user->hasPermission(PermissionName::LeaveDelete);
        if (!$canDelete && $user->isApproverL2() && !$user->isApproverL1()) {
            $query->where('approval_stage', '!=', 'level_1_review');
        }

        return $query;
    }
}
