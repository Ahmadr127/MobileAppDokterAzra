@extends('tata-letak.dasbor')

@section('title', 'Manajemen Role')
@section('page_title', 'Manajemen Role & Permission Sistem')

@section('content')
@php
    $canCreateRole = Auth::user()?->hasPermission(\App\Enums\PermissionName::RoleCreate) ?? false;
    $canEditRole = Auth::user()?->hasPermission(\App\Enums\PermissionName::RoleEdit) ?? false;
    $canDeleteRole = Auth::user()?->hasPermission(\App\Enums\PermissionName::RoleDelete) ?? false;
@endphp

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
                <div class="text-xl sm:text-2xl font-extrabold text-azra-pine sm:mt-1 tabular-nums">{{ $totalRoles }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">4 role inti sistem + role tambahan sesuai kebutuhan RS</p>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Permission Sistem</span>
                    <p class="text-[10px] text-slate-400 sm:hidden">Dikelola otomatis via Seeder</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-emerald-600 sm:mt-1 tabular-nums">{{ $totalPermissions }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1">Sinkron otomatis dengan fitur sistem (code-driven)</p>
            </div>
        </div>
    </div>

    <!-- Daftar Role (Tabel Bersih, Form Dipisah ke Halaman Penuh) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/50 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-sm text-slate-800">Daftar Role & Hak Akses</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Kelola peran dan izin granular akses fitur RS Azra.</p>
            </div>
            @if($canCreateRole)
                <a href="{{ route('dashboard.roles.create') }}"
                    class="bg-azra-pine hover:bg-azra-dark text-white font-bold px-3.5 py-2 rounded-xl text-xs shadow-xs inline-flex items-center space-x-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>Buat Role</span>
                </a>
            @endif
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
                @if($canEditRole || ($canDeleteRole && !$isSystem))
                <div class="flex items-center gap-2 pt-1">
                    @if($canEditRole)
                    <a href="{{ route('dashboard.roles.edit', $role->id) }}"
                        class="flex-1 py-2 px-3 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-xl text-xs text-center transition">
                        Ubah
                    </a>
                    @endif
                    @if($canDeleteRole && !$isSystem)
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
                @endif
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
                        @if($canEditRole || $canDeleteRole)
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Aksi</th>
                        @endif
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
                        <td class="py-3.5 px-4 align-top text-center font-bold text-slate-700 tabular-nums">{{ $role->users_count }}</td>
                        @if($canEditRole || $canDeleteRole)
                        <td class="py-3.5 px-4 align-top text-center whitespace-nowrap">
                            <div class="inline-flex items-center justify-center gap-1.5 flex-nowrap">
                                @if($canEditRole)
                                <a href="{{ route('dashboard.roles.edit', $role->id) }}"
                                    title="Ubah Role & Permission"
                                    aria-label="Ubah Role {{ $role->display_name }}"
                                    class="h-8 w-8 bg-slate-100 hover:bg-azra-mint text-slate-700 hover:text-azra-pine rounded-lg inline-flex items-center justify-center transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </a>
                                @endif
                                @if($canDeleteRole && !$isSystem)
                                <form action="{{ route('dashboard.roles.destroy', $role->id) }}" method="POST"
                                    data-confirm="Hapus role {{ $role->display_name }}?"
                                    data-confirm-title="Konfirmasi Hapus Role"
                                    data-confirm-btn="Ya, Hapus"
                                    data-confirm-cancel="Tidak"
                                    data-confirm-danger="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        title="Hapus Role"
                                        aria-label="Hapus Role {{ $role->display_name }}"
                                        class="h-8 w-8 bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 rounded-lg inline-flex items-center justify-center cursor-pointer transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
