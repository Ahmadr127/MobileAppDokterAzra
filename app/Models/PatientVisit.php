<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatientVisit extends Model
{
    use HasFactory;

    protected $fillable = [
        'doctor_id',
        'patient_id',
        'visit_date',
        'scheduled_at',
        'visit_status',
        'visited_at',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'scheduled_at' => 'datetime',
        'visited_at' => 'datetime',
    ];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class)->withTrashed();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function isCompleted(): bool
    {
        return $this->visit_status === 'sudah_visit';
    }
}
