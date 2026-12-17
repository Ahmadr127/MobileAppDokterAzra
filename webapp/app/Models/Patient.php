<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    use HasFactory;

    protected $fillable = [
        'medical_record_no',
        'full_name',
        'age_years',
        'care_type',
        'location_label',
        'clinical_note',
    ];

    public function visits()
    {
        return $this->hasMany(PatientVisit::class);
    }
}
