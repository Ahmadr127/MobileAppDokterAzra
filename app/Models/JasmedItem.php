<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JasmedItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'doctor_id',
        'period_key',
        'service_date',
        'service_type',
        'patient_label',
        'amount',
        'status',
        'verified_at',
        'disbursed_at',
        'synced_at',
    ];

    protected $casts = [
        'service_date' => 'date',
        'amount' => 'decimal:2',
        'verified_at' => 'datetime',
        'disbursed_at' => 'datetime',
        'synced_at' => 'datetime',
    ];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class)->withTrashed();
    }
}
