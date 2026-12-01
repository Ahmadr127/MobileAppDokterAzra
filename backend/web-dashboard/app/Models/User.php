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

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isApproverL1(): bool
    {
        return in_array($this->role, ['approver_l1', 'admin_sdm', 'super_admin']);
    }

    public function isApproverL2(): bool
    {
        return in_array($this->role, ['approver_l2', 'manajemen_rs', 'super_admin']);
    }

    public function isKeuangan(): bool
    {
        return in_array($this->role, ['admin_keuangan', 'super_admin']);
    }

    public function canAccessLeaves(): bool
    {
        return $this->isApproverL1() || $this->isApproverL2();
    }

    public function canAccessAnnouncements(): bool
    {
        return $this->isApproverL2();
    }

    public function canAccessPatientSchedule(): bool
    {
        return $this->isApproverL2();
    }

    public function canAccessJasmed(): bool
    {
        return $this->isKeuangan();
    }

    public function canAccessAudit(): bool
    {
        return $this->isSuperAdmin();
    }

    public function defaultDashboardRoute(): string
    {
        if ($this->isKeuangan() && !$this->isSuperAdmin()) {
            return 'dashboard.jasmed.index';
        }

        return 'dashboard.leaves.index';
    }
}
