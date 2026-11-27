<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'doctor_code',
        'full_name',
        'specialty',
        'annual_leave_quota',
        'is_active',
    ];

    protected $casts = [
        'annual_leave_quota' => 'integer',
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function settings()
    {
        return $this->hasOne(DoctorSetting::class);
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

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }
}
