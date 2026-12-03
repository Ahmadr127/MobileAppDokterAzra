<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleManagementController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')
            ->withCount('users')
            ->orderBy('id')
            ->get();

        $permissionsByGroup = Permission::orderBy('group')
            ->orderBy('name')
            ->get()
            ->groupBy('group');

        $systemRoles = UserRole::values();
        $totalRoles = $roles->count();
        $totalPermissions = Permission::count();

        return view('dasbor.roles.index', compact(
            'roles',
            'permissionsByGroup',
            'systemRoles',
            'totalRoles',
            'totalPermissions'
        ));
    }

    public function store(Request $request)
    {
        $request->merge([
            'name' => Str::lower(trim((string) $request->input('name'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_-]+$/', 'unique:roles,name'],
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        DB::transaction(function () use ($validated) {
            $role = Role::create([
                'name' => $validated['name'],
                'display_name' => $validated['display_name'],
                'description' => $validated['description'] ?? null,
            ]);

            $permissionIds = $validated['permissions'] ?? [];
            $role->permissions()->sync($permissionIds);

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => 'ROLE_CREATED',
                'target_type' => 'Role',
                'target_id' => $role->id,
                'new_values' => [
                    'role' => $role->toArray(),
                    'permissions' => $role->permissions()->pluck('name')->all(),
                ],
            ]);
        });

        return back()->with('success', "Role \"{$validated['display_name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, int $id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        $isSystemRole = in_array($role->name, UserRole::values(), true);

        if (!$isSystemRole && $request->filled('name')) {
            $request->merge([
                'name' => Str::lower(trim((string) $request->input('name'))),
            ]);
        }

        $rules = [
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ];

        if (!$isSystemRole) {
            $rules['name'] = [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('roles', 'name')->ignore($role->id),
            ];
        }

        $validated = $request->validate($rules);
        $permissionIds = array_map('intval', $validated['permissions'] ?? []);

        // Proteksi anti-lockout: role admin wajib mempertahankan permission inti RBAC
        if ($role->name === UserRole::Admin->value) {
            $lockedPermIds = Permission::whereIn('name', [
                PermissionName::DashboardAccess->value,
                PermissionName::UsersManage->value,
                PermissionName::RolesManage->value,
            ])->pluck('id')->all();

            $permissionIds = array_values(array_unique(array_merge($permissionIds, $lockedPermIds)));
        }

        $oldValues = [
            'role' => $role->toArray(),
            'permissions' => $role->permissions->pluck('name')->all(),
        ];

        DB::transaction(function () use ($role, $isSystemRole, $validated, $permissionIds, $oldValues) {
            $updateData = [
                'display_name' => $validated['display_name'],
                'description' => $validated['description'] ?? null,
            ];

            if (!$isSystemRole && isset($validated['name'])) {
                $updateData['name'] = $validated['name'];
            }

            $role->update($updateData);
            $role->permissions()->sync($permissionIds);

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => 'ROLE_UPDATED',
                'target_type' => 'Role',
                'target_id' => $role->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'role' => $role->fresh()->toArray(),
                    'permissions' => $role->permissions()->pluck('name')->all(),
                ],
            ]);
        });

        return back()->with('success', "Role \"{$validated['display_name']}\" berhasil diperbarui.");
    }

    public function destroy(int $id)
    {
        $role = Role::withCount('users')->findOrFail($id);

        if (in_array($role->name, UserRole::values(), true)) {
            return back()->withErrors(['role' => "Role sistem \"{$role->name}\" tidak dapat dihapus."]);
        }

        if ($role->users_count > 0) {
            return back()->withErrors(['role' => "Role \"{$role->display_name}\" masih digunakan oleh {$role->users_count} akun. Pindahkan role user terkait terlebih dahulu."]);
        }

        $oldValues = [
            'role' => $role->toArray(),
            'permissions' => $role->permissions()->pluck('name')->all(),
        ];

        DB::transaction(function () use ($role, $oldValues) {
            $roleId = $role->id;
            $role->permissions()->detach();
            $role->delete();

            AuditLog::create([
                'actor_user_id' => Auth::id(),
                'action' => 'ROLE_DELETED',
                'target_type' => 'Role',
                'target_id' => $roleId,
                'old_values' => $oldValues,
            ]);
        });

        return back()->with('success', "Role \"{$role->display_name}\" berhasil dihapus.");
    }
}
