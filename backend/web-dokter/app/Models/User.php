<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function doctor()
    {
        return $this->hasOne(Doctor::class);
    }

    public function isDoctor(): bool
    {
        return $this->role === 'doctor';
    }

    public function isMenejer(): bool
    {
        return $this->role === 'menejer';
    }

    public function isDirektur(): bool
    {
        return $this->role === 'direktur';
    }

    public function isDashboardStaff(): bool
    {
        return $this->isMenejer() || $this->isDirektur();
    }

    public function isApproverL1(): bool
    {
        return $this->isMenejer();
    }

    public function isApproverL2(): bool
    {
        return $this->isDirektur();
    }

    public function isKeuangan(): bool
    {
        return $this->isDashboardStaff();
    }

    public function canAccessLeaves(): bool
    {
        return $this->isDashboardStaff();
    }

    public function canAccessJasmed(): bool
    {
        return $this->isDashboardStaff();
    }

    public function canAccessAnnouncements(): bool
    {
        return $this->isDashboardStaff();
    }

    public function canAccessPatientSchedule(): bool
    {
        return $this->isDashboardStaff();
    }

    public function defaultHomeRoute(): string
    {
        return $this->isDoctor() ? 'home' : 'dashboard.leaves.index';
    }
}
