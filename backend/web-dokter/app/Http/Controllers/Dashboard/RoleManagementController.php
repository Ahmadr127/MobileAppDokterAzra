<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleManagementController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')
            ->withCount('users')
            ->orderBy('id')
            ->get();

        $systemRoles = UserRole::values();
        $totalRoles = $roles->count();
        $totalPermissions = Permission::count();

        return view('dasbor.roles.index', compact(
            'roles',
            'systemRoles',
            'totalRoles',
            'totalPermissions'
        ));
    }

    public function options(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $perPage = min(max((int) $request->query('per_page', 15), 1), 50);

        $query = Role::query()
            ->select(['id', 'name', 'display_name', 'description'])
            ->orderBy('display_name');

        if ($search !== '') {
            $needle = '%' . Str::lower($search) . '%';
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(display_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$needle]);
            });
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'has_more' => $paginator->hasMorePages(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function create()
    {
        $permissionsByGroup = Permission::orderBy('group')
            ->orderBy('name')
            ->get()
            ->groupBy('group');

        return view('dasbor.roles.create', compact('permissionsByGroup'));
    }

    public function edit(int $id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        $isSystemRole = in_array($role->name, UserRole::values(), true);
        $selectedPermissionIds = $role->permissions->pluck('id')->all();

        $permissionsByGroup = Permission::orderBy('group')
            ->orderBy('name')
            ->get()
            ->groupBy('group');

        return view('dasbor.roles.edit', compact(
            'role',
            'isSystemRole',
            'selectedPermissionIds',
            'permissionsByGroup'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $slug = $this->generateUniqueSlug($validated['display_name']);

        DB::transaction(function () use ($validated, $slug) {
            $role = Role::create([
                'name' => $slug,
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

        return redirect()->route('dashboard.roles.index')
            ->with('success', "Role \"{$validated['display_name']}\" berhasil ditambahkan (slug: {$slug}).");
    }

    public function update(Request $request, int $id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        $isSystemRole = in_array($role->name, UserRole::values(), true);

        $validated = $request->validate([
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $permissionIds = array_map('intval', $validated['permissions'] ?? []);

        // Proteksi anti-lockout: role admin wajib mempertahankan permission inti RBAC
        if ($role->name === UserRole::Admin->value) {
            $lockedPermIds = Permission::whereIn('name', [
                PermissionName::DashboardView->value,
                PermissionName::UserView->value,
                PermissionName::UserEdit->value,
                PermissionName::RoleView->value,
                PermissionName::RoleEdit->value,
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

            if (!$isSystemRole) {
                $updateData['name'] = $this->generateUniqueSlug($validated['display_name'], $role->id);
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

        return redirect()->route('dashboard.roles.index')
            ->with('success', "Role \"{$validated['display_name']}\" berhasil diperbarui.");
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

    private function generateUniqueSlug(string $displayName, ?int $ignoreId = null): string
    {
        $base = Str::slug($displayName, '_');
        if ($base === '') {
            $base = 'role';
        }
        $base = Str::substr($base, 0, 45);

        $slug = $base;
        $suffix = 2;

        while (
            Role::where('name', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = Str::substr($base, 0, 45 - strlen((string) $suffix) - 1) . '_' . $suffix;
            $suffix++;
        }

        return $slug;
    }
}
