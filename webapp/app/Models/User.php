<?php

namespace App\Models;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /** @var list<int>|null */
    protected ?array $cachedRoleIds = null;

    /** @var list<string>|null */
    protected ?array $cachedRoleNames = null;

    /** @var list<string>|null */
    protected ?array $cachedPermissionNames = null;

    protected $fillable = [
        'name',
        'nik',
        'email',
        'username',
        'password',
        'sso_id',
        'sso_sync_version',
        'sso_synced_at',
        'organization_unit_code',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'sso_sync_version' => 'integer',
            'sso_synced_at' => 'datetime',
        ];
    }

    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class);
    }

    public function requireDoctor(): Doctor
    {
        $doctor = $this->doctor;
        if (!$doctor) {
            abort(403, 'Profil dokter belum terhubung ke akun Anda.');
        }

        return $doctor;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function flushRbacCache(): void
    {
        $this->cachedRoleIds = null;
        $this->cachedRoleNames = null;
        $this->cachedPermissionNames = null;
        $this->unsetRelation('roles');
    }

    /**
     * @return list<int>
     */
    public function roleIds(): array
    {
        if ($this->cachedRoleIds === null) {
            $this->cachedRoleIds = array_map('intval', $this->roles()->pluck('roles.id')->all());
        }

        return $this->cachedRoleIds;
    }

    /**
     * @return list<string>
     */
    public function roleNames(): array
    {
        if ($this->cachedRoleNames === null) {
            $this->cachedRoleNames = $this->roles()->pluck('name')->all();
        }

        return $this->cachedRoleNames;
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        if ($this->cachedPermissionNames === null) {
            $this->cachedPermissionNames = Permission::query()
                ->whereHas('roles', fn ($q) => $q->whereIn('roles.name', $this->roleNames()))
                ->pluck('name')
                ->unique()
                ->values()
                ->all();
        }

        return $this->cachedPermissionNames;
    }

    public function hasRole(UserRole|string $role): bool
    {
        $name = $role instanceof UserRole ? $role->value : $role;

        return in_array($name, $this->roleNames(), true);
    }

    /**
     * @param  array<int, UserRole|string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function hasPermission(PermissionName|string $permission): bool
    {
        $name = $permission instanceof PermissionName ? $permission->value : $permission;

        return in_array($name, $this->permissionNames(), true);
    }

    public function assignRole(UserRole|string $role): void
    {
        $name = $role instanceof UserRole ? $role->value : $role;
        $roleModel = Role::where('name', $name)->firstOrFail();

        $this->roles()->syncWithoutDetaching([$roleModel->id]);
        $this->flushRbacCache();
    }

    /**
     * @param  array<int, UserRole|string>  $roles
     */
    public function syncRoles(array $roles): void
    {
        $names = array_map(
            fn (UserRole|string $r) => $r instanceof UserRole ? $r->value : $r,
            $roles
        );

        $roleIds = Role::whereIn('name', $names)->pluck('id')->all();
        $this->roles()->sync($roleIds);
        $this->flushRbacCache();
    }

    public function primaryRoleDisplayName(): string
    {
        return $this->roles()->value('display_name') ?? 'Staf';
    }

    public function isDoctor(): bool
    {
        return $this->hasRole(UserRole::Doctor) || $this->hasRole(UserRole::KetuaKsm);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    public function isManajer(): bool
    {
        return $this->hasRole(UserRole::Manajer);
    }

    public function isDirektur(): bool
    {
        return $this->hasRole(UserRole::Direktur);
    }

    public function isDashboardStaff(): bool
    {
        return $this->hasPermission(PermissionName::DashboardView);
    }

    public function canApproveLeaves(): bool
    {
        return $this->hasPermission(PermissionName::LeaveApprove);
    }

    public function canAccessWorkflows(): bool
    {
        return $this->hasPermission(PermissionName::WorkflowView);
    }

    public function isKeuangan(): bool
    {
        return $this->hasPermission(PermissionName::JasmedView)
            || $this->hasPermission(PermissionName::JasmedVerify);
    }

    public function canAccessLeaves(): bool
    {
        return $this->hasPermission(PermissionName::LeaveView);
    }

    public function canAccessLeaveReport(): bool
    {
        return $this->hasPermission(PermissionName::LeaveReportView);
    }

    public function canAccessJasmed(): bool
    {
        return $this->hasPermission(PermissionName::JasmedView);
    }

    public function canAccessPatientSchedule(): bool
    {
        return $this->hasPermission(PermissionName::PatientView)
            || $this->hasPermission(PermissionName::VisitView);
    }

    public function defaultHomeRoute(): string
    {
        if ($this->hasPermission(PermissionName::DashboardView)) {
            return 'dashboard.home';
        }

        return 'home';
    }
}
