<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Doctor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'doctor_code',
        'full_name',
        'specialty',
        'ksm_name',
        'is_ksm_chair',
        'annual_leave_quota',
        'is_active',
    ];

    protected $casts = [
        'annual_leave_quota' => 'integer',
        'is_ksm_chair' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function visits()
    {
        return $this->hasMany(PatientVisit::class);
    }

    public function jasmedItems()
    {
        return $this->hasMany(JasmedItem::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function usedLeaveDays(): int
    {
        return (int) $this->leaveRequests()
            ->where('status', 'disetujui')
            ->sum('duration_days');
    }
}
