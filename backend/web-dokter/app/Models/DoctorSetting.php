<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DoctorSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'doctor_id',
        'notifications_enabled',
        'font_scale',
        'reminder_lead_minutes',
        'hide_jasmed_amount',
        'reminder_sound_enabled',
    ];

    protected $casts = [
        'notifications_enabled' => 'boolean',
        'reminder_lead_minutes' => 'integer',
        'hide_jasmed_amount' => 'boolean',
        'reminder_sound_enabled' => 'boolean',
    ];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }
}
