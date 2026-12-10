@extends('tata-letak.dasbor')

@section('title', 'Manajemen User')
@section('page_title', 'Manajemen Akun User & Penetapan Role')

@section('content')
@php
    $canCreateUser = Auth::user()?->hasPermission(\App\Enums\PermissionName::UserCreate) ?? false;
    $canEditUser = Auth::user()?->hasPermission(\App\Enums\PermissionName::UserEdit) ?? false;
    $canDeleteUser = Auth::user()?->hasPermission(\App\Enums\PermissionName::UserDelete) ?? false;
    $canRestoreUser = Auth::user()?->hasPermission(\App\Enums\PermissionName::UserRestore) ?? false;
    $roleOrder = ['admin' => 1, 'direktur' => 2, 'manajer' => 3, 'doctor' => 4, 'dokter' => 4];
    $shortRoleLabels = [
        'admin' => 'Admin',
        'direktur' => 'Direktur',
        'manajer' => 'Manajer',
        'doctor' => 'Dokter',
        'dokter' => 'Dokter',
    ];
    $orderedRoles = $roles->sortBy(fn ($r) => $roleOrder[$r->name] ?? (100 + $r->id));
@endphp

<div class="space-y-4 sm:space-y-6">
    <!-- Sticky Stat Summary -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    @foreach($orderedRoles as $role)
                        <span class="px-2 py-0.5 rounded-full bg-slate-200/80 text-slate-700 font-bold">{{ $shortRoleLabels[$role->name] ?? $role->display_name }}: {{ $role->users_count }}</span>
                    @endforeach
                </div>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_users_stats_collapsed')"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>
        <div id="dashboardSummaryCards" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3.5">
            @foreach($orderedRoles as $role)
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div class="min-w-0">
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider block truncate">{{ $shortRoleLabels[$role->name] ?? $role->display_name }}</span>
                    <p class="text-[10px] text-slate-400 sm:hidden font-mono truncate">{{ $role->name }}</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-slate-800 sm:mt-1 tabular-nums">{{ $role->users_count }}</div>
                <p class="hidden sm:block text-[11px] text-slate-400 mt-1 font-mono truncate">Role: {{ $role->name }}</p>
            </div>
            @endforeach
        </div>
    </div>

    <!-- Tabel Daftar User (Bersih, Form Dipisah ke Halaman Penuh) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/50 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3 min-w-0">
                <div>
                    <h3 class="font-bold text-sm text-slate-800">Daftar Akun User Terdaftar</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Kelola akun pengguna dan penetapan role RS Azra.</p>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <a href="{{ route('dashboard.users.index', array_filter(['search' => $search ?? null])) }}"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap {{ empty($roleFilter) ? 'bg-azra-dark text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                        Semua ({{ $totalUsers ?? 0 }})
                    </a>
                    @foreach($orderedRoles as $role)
                        <a href="{{ route('dashboard.users.index', array_filter(['role' => $role->name, 'search' => $search ?? null])) }}"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap {{ ($roleFilter ?? '') === $role->name ? 'bg-azra-dark text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                            {{ $shortRoleLabels[$role->name] ?? $role->display_name }} ({{ $role->users_count }})
                        </a>
                    @endforeach
                    <a href="{{ route('dashboard.users.index', array_filter(['role' => 'trashed', 'search' => $search ?? null])) }}"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap {{ ($roleFilter ?? '') === 'trashed' ? 'bg-rose-600 text-white' : 'bg-white border border-rose-200 text-rose-600 hover:bg-rose-50' }}">
                        Terhapus ({{ $trashedCount ?? 0 }})
                    </a>
                </div>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <x-dashboard.live-search
                    :action="route('dashboard.users.index')"
                    :search="$search ?? ''"
                    placeholder="Cari nama / username..."
                    container-id="usersListContainer"
                    prefix="userSearch"
                    :hidden-params="['role' => $roleFilter ?? null]" />
                @if($canCreateUser)
                    <a href="{{ route('dashboard.users.create') }}"
                        class="bg-azra-pine hover:bg-azra-dark text-white font-bold px-3.5 py-2 rounded-xl text-xs shadow-xs inline-flex items-center space-x-1.5 transition shrink-0 whitespace-nowrap">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Tambah User</span>
                    </a>
                @endif
            </div>
        </div>

        <div id="usersListContainer" class="transition-opacity duration-150 max-h-[65vh] overflow-y-auto">
        <!-- Mobile / Tablet Card View -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse($users as $u)
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-slate-800 truncate">{{ $u->name }}</div>
                        <div class="text-[11px] font-mono text-slate-500">{{ $u->username }} · {{ $u->email }}</div>
                    </div>
                    @if($u->id === Auth::id())
                        <span class="px-2 py-0.5 rounded-full bg-azra-mint text-azra-pine text-[10px] font-bold shrink-0">Anda</span>
                    @endif
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @forelse($u->roles as $r)
                        <span class="px-2 py-0.5 rounded-md bg-azra-mint/70 text-azra-pine text-[10px] font-bold">{{ $shortRoleLabels[$r->name] ?? $r->display_name }}</span>
                    @empty
                        <span class="text-[11px] italic text-slate-400">Tanpa role</span>
                    @endforelse
                </div>
                @if($u->trashed() && $canRestoreUser)
                <div class="flex items-center gap-2 pt-1">
                    <form action="{{ route('dashboard.users.restore', $u->id) }}" method="POST" class="flex-1"
                        data-confirm="Pulihkan akun user {{ $u->name }}?"
                        data-confirm-title="Konfirmasi Pulihkan User"
                        data-confirm-btn="Ya, Pulihkan"
                        data-confirm-cancel="Tidak">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full py-2 px-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs cursor-pointer transition">
                            Pulihkan Akun
                        </button>
                    </form>
                </div>
                @elseif($canEditUser || ($canDeleteUser && $u->id !== Auth::id()))
                <div class="flex items-center gap-2 pt-1">
                    @if($canEditUser)
                    <a href="{{ route('dashboard.users.edit', $u->id) }}"
                        class="flex-1 py-2 px-3 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-xl text-xs text-center transition">
                        Ubah
                    </a>
                    @endif
                    @if($canDeleteUser && $u->id !== Auth::id())
                    <form action="{{ route('dashboard.users.destroy', $u->id) }}" method="POST" class="flex-1"
                        data-confirm="Hapus akun user {{ $u->name }}?"
                        data-confirm-title="Konfirmasi Hapus User"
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
            @empty
            <div class="p-8 text-center text-xs text-slate-400">Belum ada akun user untuk filter role ini.</div>
            @endforelse
        </div>

        <!-- Desktop Table View -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4">Nama & Email</th>
                        <th class="py-3.5 px-4">Username</th>
                        <th class="py-3.5 px-4">Role Aktif</th>
                        @if($canEditUser || $canDeleteUser || $canRestoreUser)
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $u)
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-800 flex items-center gap-1.5">
                                <span>{{ $u->name }}</span>
                                @if($u->id === Auth::id())
                                    <span class="px-1.5 py-0.5 rounded bg-azra-mint text-azra-pine text-[9px] font-bold uppercase">Anda</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-500">{{ $u->email }}</div>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-700">{{ $u->username }}</td>
                        <td class="py-3.5 px-4">
                            <div class="flex flex-wrap gap-1">
                                @forelse($u->roles as $r)
                                    <span class="px-2 py-0.5 rounded-md bg-azra-mint/70 text-azra-pine text-[10px] font-bold">{{ $shortRoleLabels[$r->name] ?? $r->display_name }}</span>
                                @empty
                                    <span class="text-[11px] italic text-slate-400">Tanpa role</span>
                                @endforelse
                            </div>
                        </td>
                        @if($canEditUser || $canDeleteUser || $canRestoreUser)
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <div class="inline-flex items-center justify-center gap-1.5 flex-nowrap">
                                @if($u->trashed())
                                    @if($canRestoreUser)
                                    <form action="{{ route('dashboard.users.restore', $u->id) }}" method="POST"
                                        data-confirm="Pulihkan akun user {{ $u->name }}?"
                                        data-confirm-title="Konfirmasi Pulihkan User"
                                        data-confirm-btn="Ya, Pulihkan"
                                        data-confirm-cancel="Tidak">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                            <span>Pulihkan</span>
                                        </button>
                                    </form>
                                    @endif
                                @else
                                @if($canEditUser)
                                <a href="{{ route('dashboard.users.edit', $u->id) }}"
                                    title="Ubah Akun User"
                                    aria-label="Ubah Akun {{ $u->name }}"
                                    class="h-8 w-8 bg-slate-100 hover:bg-azra-mint text-slate-700 hover:text-azra-pine rounded-lg inline-flex items-center justify-center transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </a>
                                @endif
                                @if($canDeleteUser && $u->id !== Auth::id())
                                <form action="{{ route('dashboard.users.destroy', $u->id) }}" method="POST"
                                    data-confirm="Hapus akun user {{ $u->name }}?"
                                    data-confirm-title="Konfirmasi Hapus User"
                                    data-confirm-btn="Ya, Hapus"
                                    data-confirm-cancel="Tidak"
                                    data-confirm-danger="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        title="Hapus Akun User"
                                        aria-label="Hapus Akun {{ $u->name }}"
                                        class="h-8 w-8 bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 rounded-lg inline-flex items-center justify-center cursor-pointer transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                                @endif
                                @endif
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ ($canEditUser || $canDeleteUser || $canRestoreUser) ? 4 : 3 }}" class="py-10 text-center text-slate-400">
                            Belum ada akun user untuk filter role ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>
    </div>
</div>
@endsection
