@extends('tata-letak.dasbor')

@section('title', 'Manajemen Role')
@section('page_title', 'Manajemen Role & Permission Sistem')

@section('content')
<div class="space-y-4 sm:space-y-6">
    <!-- Sticky Stat Summary -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-bold text-slate-700">Ringkasan RBAC</span>
                <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-full bg-azra-mint text-azra-pine font-bold">Total Role: {{ $totalRoles }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Permission Sistem: {{ $totalPermissions }}</span>
                </div>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_roles_stats_collapsed')"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>
        <div id="dashboardSummaryCards" class="grid grid-cols-2 gap-2.5 sm:gap-4">
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Role Terdaftar</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Role sistem & custom</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-azra-pine sm:mt-1">{{ $totalRoles }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">4 role inti sistem + role tambahan sesuai kebutuhan RS</p>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Permission Sistem</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Dikelola otomatis via Seeder</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-emerald-600 sm:mt-1">{{ $totalPermissions }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Sinkron otomatis dengan fitur sistem (code-driven)</p>
            </div>
        </div>
    </div>

    <!-- Form Tambah Role Baru -->
    <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="font-bold text-sm text-slate-800">Buat Role Baru</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Pilih izin (permission) fitur sistem yang boleh diakses oleh role ini.</p>
            </div>
        </div>
        <form action="{{ route('dashboard.roles.store') }}" method="POST" class="space-y-4"
            data-confirm="Apakah Anda yakin ingin menambahkan role baru ini?"
            data-confirm-title="Konfirmasi Tambah Role"
            data-confirm-btn="Ya, Simpan Role"
            data-confirm-cancel="Tidak">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Slug Role (huruf kecil, tanpa spasi)</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: keuangan"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Tampilan</label>
                    <input type="text" name="display_name" value="{{ old('display_name') }}" required placeholder="Contoh: Staf Keuangan"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Singkat</label>
                    <input type="text" name="description" value="{{ old('description') }}" placeholder="Contoh: Mengelola verifikasi & pencairan jasmed"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-2">Hak Akses (Permission Fitur Sistem)</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($permissionsByGroup as $group => $perms)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-azra-pine border-b border-slate-200 pb-1">
                            {{ strtoupper($group) }}
                        </div>
                        @foreach($perms as $perm)
                        <label class="flex items-start space-x-2 cursor-pointer text-xs">
                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                class="mt-0.5 rounded border-slate-300 text-azra-pine focus:ring-azra-pine">
                            <span class="leading-snug">
                                <span class="font-semibold text-slate-700 font-mono text-[11px]">{{ $perm->name }}</span>
                                <span class="block text-[10px] text-slate-500">{{ $perm->description }}</span>
                            </span>
                        </label>
                        @endforeach
                    </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="bg-azra-pine hover:bg-azra-dark text-white font-bold px-4 py-2.5 rounded-xl text-xs shadow cursor-pointer inline-flex items-center space-x-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Simpan Role Baru</span>
            </button>
        </form>
    </div>

    <!-- Daftar Role -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/50">
            <h3 class="font-bold text-sm text-slate-800">Daftar Role & Hak Akses</h3>
        </div>

        <!-- Mobile / Tablet Card View -->
        <div class="lg:hidden divide-y divide-slate-100">
            @foreach($roles as $role)
            @php($isSystem = in_array($role->name, $systemRoles, true))
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-bold text-sm text-slate-800">{{ $role->display_name }}</div>
                        <div class="text-[11px] font-mono text-slate-500">{{ $role->name }} · {{ $role->users_count }} user</div>
                    </div>
                    @if($isSystem)
                        <span class="px-2 py-0.5 rounded-full bg-azra-mint text-azra-pine text-[10px] font-bold uppercase">Sistem</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold uppercase">Custom</span>
                    @endif
                </div>
                @if($role->description)
                    <p class="text-xs text-slate-500">{{ $role->description }}</p>
                @endif
                <div class="flex flex-wrap gap-1.5">
                    @forelse($role->permissions as $perm)
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-[10px] font-semibold">{{ $perm->name }}</span>
                    @empty
                        <span class="text-[11px] italic text-slate-400">Belum ada permission</span>
                    @endforelse
                </div>
                <div class="flex items-center gap-2 pt-1">
                    <button type="button"
                        onclick='openEditRoleModal(@json($role->id), @json($role->name), @json($role->display_name), @json($role->description ?? ""), @json($role->permissions->pluck("id")->values()), @json($isSystem))'
                        class="flex-1 py-2 px-3 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-xl text-xs cursor-pointer transition">
                        Ubah
                    </button>
                    @if(!$isSystem)
                    <form action="{{ route('dashboard.roles.destroy', $role->id) }}" method="POST" class="flex-1"
                        data-confirm="Hapus role {{ $role->display_name }}?"
                        data-confirm-title="Konfirmasi Hapus Role"
                        data-confirm-btn="Ya, Hapus"
                        data-confirm-cancel="Tidak"
                        data-confirm-danger="true">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full py-2 px-3 border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold rounded-xl text-xs cursor-pointer transition">
                            Hapus
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        <!-- Desktop Table View -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Deskripsi</th>
                        <th class="py-3.5 px-4">Permission Aktif</th>
                        <th class="py-3.5 px-4 text-center">User</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($roles as $role)
                    @php($isSystem = in_array($role->name, $systemRoles, true))
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3.5 px-4 align-top whitespace-nowrap">
                            <div class="font-bold text-slate-800">{{ $role->display_name }}</div>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="font-mono text-[11px] text-slate-500">{{ $role->name }}</span>
                                @if($isSystem)
                                    <span class="px-1.5 py-0.5 rounded bg-azra-mint text-azra-pine text-[9px] font-bold uppercase">Sistem</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3.5 px-4 align-top text-slate-600 max-w-xs">{{ $role->description ?? '-' }}</td>
                        <td class="py-3.5 px-4 align-top">
                            <div class="flex flex-wrap gap-1">
                                @forelse($role->permissions as $perm)
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-[10px] font-semibold">{{ $perm->name }}</span>
                                @empty
                                    <span class="text-[11px] italic text-slate-400">Belum ada permission</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="py-3.5 px-4 align-top text-center font-bold text-slate-700">{{ $role->users_count }}</td>
                        <td class="py-3.5 px-4 align-top text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                    onclick='openEditRoleModal(@json($role->id), @json($role->name), @json($role->display_name), @json($role->description ?? ""), @json($role->permissions->pluck("id")->values()), @json($isSystem))'
                                    class="px-2.5 py-1.5 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-lg text-[11px] cursor-pointer transition">
                                    Ubah
                                </button>
                                @if(!$isSystem)
                                <form action="{{ route('dashboard.roles.destroy', $role->id) }}" method="POST"
                                    data-confirm="Hapus role {{ $role->display_name }}?"
                                    data-confirm-title="Konfirmasi Hapus Role"
                                    data-confirm-btn="Ya, Hapus"
                                    data-confirm-cancel="Tidak"
                                    data-confirm-danger="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold rounded-lg text-[11px] cursor-pointer transition">
                                        Hapus
                                    </button>
                                </form>
                                @else
                                    <span class="text-[10px] text-slate-400 italic px-1">Terkunci</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Edit Role -->
<div id="editRoleModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-200 pb-3">
            <h3 class="font-bold text-sm text-slate-800">Ubah Role & Permission</h3>
            <button type="button" onclick="closeEditRoleModal()" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <form id="editRoleForm" method="POST" class="space-y-4">
            @csrf
            @method('PATCH')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Slug Role</label>
                    <input type="text" id="editRoleName" name="name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs font-mono">
                    <p id="editRoleSystemNote" class="hidden text-[10px] text-amber-600 mt-1">Slug role sistem tidak dapat diubah.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Tampilan</label>
                    <input type="text" id="editRoleDisplayName" name="display_name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi</label>
                <input type="text" id="editRoleDescription" name="description" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-2">Permission Aktif</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($permissionsByGroup as $group => $perms)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-azra-pine border-b border-slate-200 pb-1">
                            {{ strtoupper($group) }}
                        </div>
                        @foreach($perms as $perm)
                        <label class="flex items-start space-x-2 cursor-pointer text-xs">
                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" class="edit-role-perm mt-0.5 rounded border-slate-300 text-azra-pine focus:ring-azra-pine">
                            <span class="font-mono text-[11px] text-slate-700">{{ $perm->name }}</span>
                        </label>
                        @endforeach
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeEditRoleModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold text-xs cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditRoleModal(id, name, displayName, description, permIds, isSystem) {
        const form = document.getElementById('editRoleForm');
        form.action = `/dasbor/roles/${id}`;
        const nameInput = document.getElementById('editRoleName');
        nameInput.value = name;
        nameInput.readOnly = isSystem;
        nameInput.classList.toggle('bg-slate-200/70', isSystem);
        document.getElementById('editRoleSystemNote').classList.toggle('hidden', !isSystem);
        document.getElementById('editRoleDisplayName').value = displayName;
        document.getElementById('editRoleDescription').value = description;

        const idSet = new Set(permIds.map(Number));
        document.querySelectorAll('.edit-role-perm').forEach((cb) => {
            cb.checked = idSet.has(Number(cb.value));
        });

        document.getElementById('editRoleModal').classList.remove('hidden');
    }

    function closeEditRoleModal() {
        document.getElementById('editRoleModal').classList.add('hidden');
    }
</script>
@endsection
