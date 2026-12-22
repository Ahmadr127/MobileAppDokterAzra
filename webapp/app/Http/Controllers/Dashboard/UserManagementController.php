<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $roleFilter = trim((string) $request->query('role', ''));
        $search = mb_substr(trim((string) $request->query('search', '')), 0, 80);

        $usersQuery = $roleFilter === 'trashed'
            ? User::onlyTrashed()->with(['roles', 'doctor' => fn ($q) => $q->withTrashed()])->orderByDesc('deleted_at')
            : User::with('roles')->orderBy('id');

        if ($roleFilter !== '' && $roleFilter !== 'trashed') {
            if ($roleFilter === UserRole::Doctor->value) {
                $usersQuery->whereHas('roles', fn ($q) => $q->whereIn('name', [UserRole::Doctor->value, UserRole::KetuaKsm->value]));
            } else {
                $usersQuery->whereHas('roles', fn ($q) => $q->where('name', $roleFilter));
            }
        }

        if (mb_strlen($search) >= 2) {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $usersQuery->where(function ($q) use ($escaped) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('LOWER(username) LIKE ?', ["%{$escaped}%"]);
            });
        }

        $rolePriority = [
            UserRole::Admin->value => 1,
            UserRole::Direktur->value => 2,
            UserRole::Manajer->value => 3,
            UserRole::KetuaKsm->value => 4,
            UserRole::Doctor->value => 5,
        ];

        $users = $usersQuery->get()
            ->sortBy(function (User $user) use ($rolePriority) {
                $minPriority = $user->roles
                    ->map(fn (Role $r) => $rolePriority[$r->name] ?? 50)
                    ->min() ?? 99;

                return [$minPriority, $user->id];
            })
            ->values();
        $allDoctorCount = User::whereHas('roles', fn ($q) => $q->whereIn('name', [UserRole::Doctor->value, UserRole::KetuaKsm->value]))->count();
        $roles = Role::withCount('users')->orderBy('id')->get()->map(function (Role $role) use ($allDoctorCount) {
            if ($role->name === UserRole::Doctor->value) {
                $role->users_count = $allDoctorCount;
            }

            return $role;
        });
        $totalUsers = User::count();
        $totalDoctors = User::whereHas('doctor')->count();
        $trashedCount = User::onlyTrashed()->count();

        return view('dasbor.pengguna.index', compact(
            'users',
            'roles',
            'roleFilter',
            'search',
            'totalUsers',
            'totalDoctors',
            'trashedCount'
        ));
    }

    public function create()
    {
        $selectedRoles = $this->resolveSelectedRoles(old('roles', []));
        $doctorRoleSlug = UserRole::Doctor->value;
        $ksmOptions = $this->registeredKsmOptions();

        return view('dasbor.pengguna.buat', compact('selectedRoles', 'doctorRoleSlug', 'ksmOptions'));
    }

    public function edit(int $id)
    {
        $user = User::with(['roles', 'doctor'])->findOrFail($id);
        $selectedRoles = old('roles') !== null
            ? $this->resolveSelectedRoles((array) old('roles'))
            : $user->roles->map(fn (Role $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'display_name' => $r->display_name,
            ])->values()->all();

        $doctorRoleSlug = UserRole::Doctor->value;
        $ksmOptions = $this->registeredKsmOptions();

        return view('dasbor.pengguna.ubah', compact('user', 'selectedRoles', 'doctorRoleSlug', 'ksmOptions'));
    }

    /**
     * @return list<string>
     */
    private function registeredKsmOptions(): array
    {
        return Doctor::query()
            ->whereNotNull('ksm_name')
            ->where('ksm_name', '!=', '')
            ->distinct()
            ->orderBy('ksm_name')
            ->pluck('ksm_name')
            ->values()
            ->all();
    }

    /**
     * @param  array<int, mixed>  $roleIds
     * @return list<array{id: int, name: string, display_name: string}>
     */
    private function resolveSelectedRoles(array $roleIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $roleIds)));
        if (empty($ids)) {
            return [];
        }

        return Role::whereIn('id', $ids)
            ->orderBy('display_name')
            ->get(['id', 'name', 'display_name'])
            ->map(fn (Role $r) => [
                'id' => $r->id,
                'name' => $r->name,
                'display_name' => $r->display_name,
            ])
            ->values()
            ->all();
    }

    public function store(Request $request)
    {
        $doctorRoleIds = Role::whereIn('name', [UserRole::Doctor->value, UserRole::KetuaKsm->value])->pluck('id')->all();
        $ketuaKsmRoleId = Role::where('name', UserRole::KetuaKsm->value)->value('id');
        $selectedRoleIds = array_map('intval', (array) $request->input('roles', []));
        $hasDoctorRole = !empty(array_intersect($doctorRoleIds, $selectedRoleIds));
        $isKetuaKsm = $ketuaKsmRoleId && in_array((int) $ketuaKsmRoleId, $selectedRoleIds, true);

        // Pola Gotcha #8: cek user soft-deleted sebelum validasi unique agar akun lama di-restore (tidak duplikat)
        $trashedUser = $this->findTrashedUserByIdentity(
            $request->input('username'),
            $request->input('email'),
            $request->input('nik')
        );

        $rules = [
            'name' => 'required|string|max:150',
            'nik' => ['required', 'string', 'max:32', Rule::unique('users', 'nik')->ignore($trashedUser?->id)],
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($trashedUser?->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($trashedUser?->id)],
            'password' => 'required|string|min:6',
            'roles' => 'required|array|size:1',
            'roles.*' => 'integer|exists:roles,id',
        ];

        if ($hasDoctorRole) {
            $existingDoctorId = $trashedUser ? Doctor::withTrashed()->where('user_id', $trashedUser->id)->value('id') : null;
            $rules['doctor_code'] = ['required', 'string', 'max:30', Rule::unique('doctors', 'doctor_code')->ignore($existingDoctorId)];
            $rules['ksm_name'] = 'required_without:specialty|nullable|string|max:120';
            $rules['specialty'] = 'required_without:ksm_name|nullable|string|max:100';
            $rules['annual_leave_quota'] = 'nullable|integer|min:0|max:60';
            $rules['is_active'] = 'nullable|boolean';
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($validated, $selectedRoleIds, $hasDoctorRole, $isKetuaKsm, $trashedUser) {
            if ($trashedUser) {
                $trashedUser->restore();
                $trashedUser->update([
                    'name' => $validated['name'],
                    'nik' => $validated['nik'] ?? $trashedUser->nik,
                    'username' => $validated['username'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                ]);
                $user = $trashedUser;
            } else {
                $user = User::create([
                    'name' => $validated['name'],
                    'nik' => $validated['nik'] ?? null,
                    'username' => $validated['username'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                ]);
            }

            $user->roles()->sync($selectedRoleIds);

            if ($hasDoctorRole) {
                $ksmName = $validated['ksm_name'] ?? $validated['specialty'] ?? null;
                $specialty = $validated['specialty'] ?? $ksmName ?? '-';
                $existingDoctor = Doctor::withTrashed()->where('user_id', $user->id)->first();
                if ($existingDoctor) {
                    if ($existingDoctor->trashed()) {
                        $existingDoctor->restore();
                    }
                    $existingDoctor->update([
                        'doctor_code' => $validated['doctor_code'],
                        'full_name' => $validated['name'],
                        'specialty' => $specialty,
                        'ksm_name' => $ksmName,
                        'is_ksm_chair' => (bool) $isKetuaKsm,
                        'annual_leave_quota' => $validated['annual_leave_quota'] ?? $existingDoctor->annual_leave_quota,
                        'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
                    ]);
                } else {
                    Doctor::create([
                        'user_id' => $user->id,
                        'doctor_code' => $validated['doctor_code'],
                        'full_name' => $validated['name'],
                        'specialty' => $specialty,
                        'ksm_name' => $ksmName,
                        'is_ksm_chair' => (bool) $isKetuaKsm,
                        'annual_leave_quota' => $validated['annual_leave_quota'] ?? 12,
                        'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
                    ]);
                }
            }

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => $trashedUser ? 'USER_RESTORED' : 'USER_CREATED',
                'target_type' => 'User',
                'target_id' => $user->id,
                'new_values' => [
                    'username' => $user->username,
                    'email' => $user->email,
                    'roles' => $user->roles()->pluck('name')->all(),
                ],
            ]);
        });

        $message = $trashedUser
            ? "Akun user \"{$validated['name']}\" yang sebelumnya dihapus berhasil dipulihkan dan diperbarui."
            : "Akun user \"{$validated['name']}\" berhasil dibuat.";

        return redirect()->route('dashboard.users.index')->with('success', $message);
    }

    private function findTrashedUserByIdentity(mixed $username, mixed $email, mixed $nik): ?User
    {
        if (is_string($username) && trim($username) !== '') {
            $found = User::onlyTrashed()->where('username', trim($username))->first();
            if ($found) {
                return $found;
            }
        }

        if (is_string($email) && trim($email) !== '') {
            $found = User::onlyTrashed()->where('email', trim($email))->first();
            if ($found) {
                return $found;
            }
        }

        if (is_string($nik) && trim($nik) !== '') {
            $found = User::onlyTrashed()->where('nik', trim($nik))->first();
            if ($found) {
                return $found;
            }
        }

        return null;
    }

    public function update(Request $request, int $id)
    {
        $user = User::with(['roles', 'doctor'])->findOrFail($id);
        $doctorRoleIds = Role::whereIn('name', [UserRole::Doctor->value, UserRole::KetuaKsm->value])->pluck('id')->all();
        $ketuaKsmRoleId = Role::where('name', UserRole::KetuaKsm->value)->value('id');
        $adminRoleId = Role::where('name', UserRole::Admin->value)->value('id');
        $selectedRoleIds = array_map('intval', (array) $request->input('roles', []));
        $hasDoctorRole = !empty(array_intersect($doctorRoleIds, $selectedRoleIds));
        $isKetuaKsm = $ketuaKsmRoleId && in_array((int) $ketuaKsmRoleId, $selectedRoleIds, true);

        // Proteksi anti-lockout: admin tidak boleh mencabut role admin dari dirinya sendiri
        if ($user->id === Auth::id() && $adminRoleId && !in_array((int) $adminRoleId, $selectedRoleIds, true)) {
            return back()->withErrors(['roles' => 'Anda tidak dapat mencabut role Admin dari akun Anda sendiri.']);
        }

        $rules = [
            'name' => 'required|string|max:150',
            'nik' => ['required', 'string', 'max:32', Rule::unique('users', 'nik')->ignore($user->id)],
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:6',
            'roles' => 'required|array|size:1',
            'roles.*' => 'integer|exists:roles,id',
        ];

        if ($hasDoctorRole) {
            $existingDoctorId = $user->doctor?->id;
            $rules['doctor_code'] = ['required', 'string', 'max:30', Rule::unique('doctors', 'doctor_code')->ignore($existingDoctorId)];
            $rules['ksm_name'] = 'required_without:specialty|nullable|string|max:120';
            $rules['specialty'] = 'required_without:ksm_name|nullable|string|max:100';
            $rules['annual_leave_quota'] = 'nullable|integer|min:0|max:60';
            $rules['is_active'] = 'nullable|boolean';
        }

        $validated = $request->validate($rules);

        $oldValues = [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'roles' => $user->roles->pluck('name')->all(),
        ];

        DB::transaction(function () use ($user, $validated, $selectedRoleIds, $hasDoctorRole, $isKetuaKsm, $oldValues) {
            $updateData = [
                'name' => $validated['name'],
                'nik' => array_key_exists('nik', $validated) ? ($validated['nik'] ?: null) : $user->nik,
                'username' => $validated['username'],
                'email' => $validated['email'],
            ];

            if (!empty($validated['password'])) {
                $updateData['password'] = Hash::make($validated['password']);
            }

            $user->update($updateData);
            $user->roles()->sync($selectedRoleIds);

            if ($hasDoctorRole) {
                $existingDoctor = Doctor::withTrashed()->where('user_id', $user->id)->first();
                $ksmName = $validated['ksm_name'] ?? $validated['specialty'] ?? $existingDoctor?->ksm_name;
                $specialty = $validated['specialty'] ?? $ksmName ?? $existingDoctor?->specialty ?? '-';
                if ($existingDoctor) {
                    if ($existingDoctor->trashed()) {
                        $existingDoctor->restore();
                    }
                    $existingDoctor->update([
                        'doctor_code' => $validated['doctor_code'],
                        'full_name' => $validated['name'],
                        'specialty' => $specialty,
                        'ksm_name' => $ksmName,
                        'is_ksm_chair' => (bool) $isKetuaKsm,
                        'annual_leave_quota' => $validated['annual_leave_quota'] ?? $existingDoctor->annual_leave_quota,
                        'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $existingDoctor->is_active,
                    ]);
                } else {
                    Doctor::create([
                        'user_id' => $user->id,
                        'doctor_code' => $validated['doctor_code'],
                        'full_name' => $validated['name'],
                        'specialty' => $specialty,
                        'ksm_name' => $ksmName,
                        'is_ksm_chair' => (bool) $isKetuaKsm,
                        'annual_leave_quota' => $validated['annual_leave_quota'] ?? 12,
                        'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
                    ]);
                }
            }

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => 'USER_UPDATED',
                'target_type' => 'User',
                'target_id' => $user->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'roles' => $user->roles()->pluck('name')->all(),
                ],
            ]);
        });

        return redirect()->route('dashboard.users.index')
            ->with('success', "Data user \"{$validated['name']}\" berhasil diperbarui.");
    }

    public function destroy(int $id)
    {
        $user = User::with(['roles', 'doctor'])->findOrFail($id);

        if ($user->id === Auth::id()) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $oldValues = [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'roles' => $user->roles->pluck('name')->all(),
            'doctor_id' => $user->doctor?->id,
        ];

        DB::transaction(function () use ($user, $oldValues) {
            $userId = $user->id;

            if ($user->doctor) {
                $user->doctor->update(['is_active' => false]);
                $user->doctor->delete();
            }

            $user->delete();

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => 'USER_DELETED',
                'target_type' => 'User',
                'target_id' => $userId,
                'old_values' => $oldValues,
            ]);
        });

        return back()->with('success', "Akun user \"{$user->name}\" berhasil dihapus.");
    }

    public function restore(int $id)
    {
        $user = User::onlyTrashed()
            ->with(['roles', 'doctor' => fn ($q) => $q->withTrashed()])
            ->findOrFail($id);

        DB::transaction(function () use ($user) {
            $user->restore();

            if ($user->doctor) {
                $user->doctor->restore();
                $user->doctor->update(['is_active' => true]);
            }

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => 'USER_RESTORED',
                'target_type' => 'User',
                'target_id' => $user->id,
                'new_values' => [
                    'name' => $user->name,
                    'username' => $user->username,
                    'doctor_id' => $user->doctor?->id,
                ],
            ]);
        });

        return back()->with('success', "Akun user \"{$user->name}\" berhasil dipulihkan.");
    }
}
