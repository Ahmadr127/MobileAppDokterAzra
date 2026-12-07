@extends('tata-letak.dasbor')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Utama Operasional RS Azra')

@section('content')
@php
    $canViewLeaves = $user->hasPermission(\App\Enums\PermissionName::LeaveView);
    $canApproveL1 = $user->hasPermission(\App\Enums\PermissionName::LeaveApproveManager);
    $canApproveL2 = $user->hasPermission(\App\Enums\PermissionName::LeaveApproveDirector);
    $canViewUsers = $user->hasPermission(\App\Enums\PermissionName::UserView);
    $canViewRoles = $user->hasPermission(\App\Enums\PermissionName::RoleView);
    $canViewDoctors = $user->hasPermission(\App\Enums\PermissionName::DoctorView);
    $canViewJasmed = $user->hasPermission(\App\Enums\PermissionName::JasmedView);
    $canViewPatients = $user->hasPermission(\App\Enums\PermissionName::PatientView);
    $canViewVisits = $user->hasPermission(\App\Enums\PermissionName::VisitView);
    $hasOperationalStats = $canViewUsers || $canViewRoles || $canViewDoctors || $canViewJasmed || $canViewPatients || $canViewVisits;
@endphp

<div class="space-y-5">
    <!-- Baris KPI Ringkas (Langsung Data, Tanpa Banner Sambutan) -->
    @if($canViewLeaves)
    <div class="space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                @if($canApproveL1 || !$canApproveL2)
                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">Proses (L1): {{ $stats['pending_l1'] }}</span>
                @endif
                @if($canApproveL2 || !$canApproveL1)
                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">Proses (L2): {{ $stats['pending_l2'] }}</span>
                @endif
                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Disetujui: {{ $stats['approved_leaves'] }}</span>
                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold">Ditolak: {{ $stats['rejected_leaves'] }}</span>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_home_stats_collapsed')"
                class="ml-auto inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>

        <div id="dashboardSummaryCards" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @if($canApproveL1 || !$canApproveL2)
        <a href="{{ route('dashboard.leaves.index') }}" class="group bg-white rounded-xl border border-slate-200 hover:border-azra-pine/40 p-4 transition">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold text-slate-500">Antrean Manajer (L1)</span>
                <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['pending_l1'] }}</span>
                <span class="text-[11px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md">Proses</span>
            </div>
        </a>
        @endif

        @if($canApproveL2 || !$canApproveL1)
        <a href="{{ route('dashboard.leaves.index') }}" class="group bg-white rounded-xl border border-slate-200 hover:border-azra-pine/40 p-4 transition">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold text-slate-500">Antrean Direktur (L2)</span>
                <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['pending_l2'] }}</span>
                <span class="text-[11px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md">Proses</span>
            </div>
        </a>
        @endif

        <a href="{{ route('dashboard.leaves.index') }}" class="group bg-white rounded-xl border border-slate-200 hover:border-azra-pine/40 p-4 transition">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold text-slate-500">Cuti Disetujui</span>
                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['approved_leaves'] }}</span>
                <span class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">Disetujui</span>
            </div>
        </a>

        <a href="{{ route('dashboard.leaves.index') }}" class="group bg-white rounded-xl border border-slate-200 hover:border-azra-pine/40 p-4 transition">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-semibold text-slate-500">Cuti Ditolak</span>
                <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
            </div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-slate-900 tabular-nums">{{ $stats['rejected_leaves'] }}</span>
                <span class="text-[11px] font-semibold text-rose-700 bg-rose-50 px-2 py-0.5 rounded-md">Ditolak</span>
            </div>
        </a>
        </div>
    </div>
    @endif

    <!-- Workspace Utama 2 Kolom -->
    <div class="grid grid-cols-1 {{ $canViewLeaves && $hasOperationalStats ? 'xl:grid-cols-3' : '' }} gap-5 items-start">
        <!-- Kolom Kiri: Pengajuan Cuti Terbaru -->
        @if($canViewLeaves)
        <div class="{{ $hasOperationalStats ? 'xl:col-span-2' : '' }} bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-3.5 border-b border-slate-200 flex items-center justify-between gap-2">
                <div class="flex items-center space-x-2">
                    <h2 class="text-sm font-bold text-slate-800">Pengajuan Cuti Terbaru</h2>
                    <span class="text-[11px] font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md tabular-nums">{{ $recentLeaves->count() }}</span>
                </div>
            </div>

            <!-- Mobile List -->
            <div class="md:hidden divide-y divide-slate-100">
                @forelse($recentLeaves as $item)
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-xs text-slate-800 truncate">{{ $item->doctor->full_name ?? 'Dokter' }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                {{ $item->start_date->translatedFormat('d M') }} – {{ $item->end_date->translatedFormat('d M Y') }} · {{ $item->duration_days }} hari
                            </div>
                        </div>
                        <a href="{{ route('dashboard.leaves.show', $item->id) }}" class="text-[11px] font-bold text-azra-pine hover:underline shrink-0">Detail →</a>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @if($item->level_1_approved_at)
                            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-bold">Manajer: Disetujui</span>
                        @elseif($item->status === 'ditolak')
                            <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200/70 text-[10px] font-bold">Manajer: Ditolak</span>
                        @else
                            <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold">Manajer: Proses</span>
                        @endif

                        @if($item->level_2_approved_at)
                            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-bold">Direktur: Disetujui</span>
                        @elseif($item->status === 'ditolak' && $item->level_1_approved_at)
                            <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200/70 text-[10px] font-bold">Direktur: Ditolak</span>
                        @elseif($item->status === 'pending' && $item->approval_stage === 'level_2_review')
                            <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold">Direktur: Proses</span>
                        @else
                            <span class="px-2 py-0.5 rounded bg-slate-50 text-slate-500 border border-slate-200 text-[10px] font-bold">Direktur: -</span>
                        @endif
                    </div>
                    @can('approveL1', $item)
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <form action="{{ route('dashboard.leaves.approve-l1', $item->id) }}" method="POST"
                                data-confirm="Apakah Anda yakin ingin menyetujui pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                data-confirm-title="Konfirmasi Persetujuan Manajer"
                                data-confirm-btn="Ya, Setuju"
                                data-confirm-cancel="Tidak">
                                @csrf
                                <button type="submit" class="w-full py-2 px-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs cursor-pointer transition">Setuju</button>
                            </form>
                            <button type="button" onclick="openDashboardRejectModal('{{ $item->id }}', '1')" class="w-full py-2 px-3 border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold rounded-xl text-xs cursor-pointer transition">Tolak</button>
                        </div>
                    @endcan
                    @can('approveL2', $item)
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <form action="{{ route('dashboard.leaves.approve-l2', $item->id) }}" method="POST"
                                data-confirm="Apakah Anda yakin ingin menyetujui final pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                data-confirm-title="Konfirmasi Persetujuan Direktur"
                                data-confirm-btn="Ya, Setuju"
                                data-confirm-cancel="Tidak">
                                @csrf
                                <button type="submit" class="w-full py-2 px-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs cursor-pointer transition">Setuju</button>
                            </form>
                            <button type="button" onclick="openDashboardRejectModal('{{ $item->id }}', '2')" class="w-full py-2 px-3 border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold rounded-xl text-xs cursor-pointer transition">Tolak</button>
                        </div>
                    @elseif(Auth::user()?->isApproverL2() && !Auth::user()?->isApproverL1() && $item->status === 'pending' && $item->approval_stage === 'level_1_review')
                        <div class="py-1.5 px-2.5 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-700 text-[10px] font-semibold text-center">
                            Menunggu persetujuan Manajer terlebih dahulu
                        </div>
                    @endcan
                </div>
                @empty
                <div class="p-6 text-center text-xs text-slate-400">Belum ada pengajuan cuti dokter.</div>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="py-2.5 px-4">Dokter</th>
                            <th class="py-2.5 px-4">Periode</th>
                            <th class="py-2.5 px-4">Status Approval</th>
                            <th class="py-2.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentLeaves as $item)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-800">{{ $item->doctor->full_name ?? 'Dokter' }}</div>
                                <div class="text-[11px] text-slate-500 uppercase">{{ $item->leave_reason_category }}</div>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-semibold text-slate-700">{{ $item->start_date->translatedFormat('d M') }} – {{ $item->end_date->translatedFormat('d M Y') }}</div>
                                <div class="text-[11px] text-slate-500 tabular-nums">{{ $item->duration_days }} hari kerja</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($item->level_1_approved_at)
                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-bold">Manajer: Disetujui</span>
                                    @elseif($item->status === 'ditolak')
                                        <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200/70 text-[10px] font-bold">Manajer: Ditolak</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold">Manajer: Proses</span>
                                    @endif

                                    @if($item->level_2_approved_at)
                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[10px] font-bold">Direktur: Disetujui</span>
                                    @elseif($item->status === 'ditolak' && $item->level_1_approved_at)
                                        <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200/70 text-[10px] font-bold">Direktur: Ditolak</span>
                                    @elseif($item->status === 'pending' && $item->approval_stage === 'level_2_review')
                                        <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200/70 text-[10px] font-bold">Direktur: Proses</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-slate-50 text-slate-500 border border-slate-200 text-[10px] font-bold">Direktur: -</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @can('approveL1', $item)
                                        <form action="{{ route('dashboard.leaves.approve-l1', $item->id) }}" method="POST"
                                            data-confirm="Apakah Anda yakin ingin menyetujui pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                            data-confirm-title="Konfirmasi Persetujuan Manajer"
                                            data-confirm-btn="Ya, Setuju"
                                            data-confirm-cancel="Tidak">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] cursor-pointer transition">
                                                Setuju
                                            </button>
                                        </form>
                                        <button type="button" onclick="openDashboardRejectModal('{{ $item->id }}', '1')" class="px-2.5 py-1.5 rounded-lg bg-white border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold text-[11px] cursor-pointer transition">
                                            Tolak
                                        </button>
                                    @endcan
                                    @can('approveL2', $item)
                                        <form action="{{ route('dashboard.leaves.approve-l2', $item->id) }}" method="POST"
                                            data-confirm="Apakah Anda yakin ingin menyetujui final pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                            data-confirm-title="Konfirmasi Persetujuan Direktur"
                                            data-confirm-btn="Ya, Setuju"
                                            data-confirm-cancel="Tidak">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] cursor-pointer transition">
                                                Setuju
                                            </button>
                                        </form>
                                        <button type="button" onclick="openDashboardRejectModal('{{ $item->id }}', '2')" class="px-2.5 py-1.5 rounded-lg bg-white border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold text-[11px] cursor-pointer transition">
                                            Tolak
                                        </button>
                                    @elseif(Auth::user()?->isApproverL2() && !Auth::user()?->isApproverL1() && $item->status === 'pending' && $item->approval_stage === 'level_1_review')
                                        <span class="px-2 py-1 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-700 text-[10px] font-semibold">
                                            Menunggu Manajer
                                        </span>
                                    @endcan
                                    <a href="{{ route('dashboard.leaves.show', $item->id) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold text-[11px] transition">
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-xs text-slate-400">Belum ada pengajuan cuti dokter.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Kolom Kanan: Ringkasan Modul Operasional & Akses -->
        @if($hasOperationalStats)
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-bold text-slate-800">Data Operasional & Akses</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @if($canViewUsers)
                <a href="{{ route('dashboard.users.index') }}" class="px-4 py-3 flex items-center justify-between hover:bg-slate-50 transition">
                    <div>
                        <div class="font-semibold text-slate-800">Akun User</div>
                        <div class="text-[11px] text-slate-400">Dokter, Admin, Manajer, Direktur</div>
                    </div>
                    <span class="text-base font-extrabold text-slate-900 tabular-nums">{{ $stats['total_users'] }}</span>
                </a>
                @endif

                @if($canViewRoles)
                <a href="{{ route('dashboard.roles.index') }}" class="px-4 py-3 flex items-center justify-between hover:bg-slate-50 transition">
                    <div>
                        <div class="font-semibold text-slate-800">Role RBAC</div>
                        <div class="text-[11px] text-slate-400">Role sistem & kustom</div>
                    </div>
                    <span class="text-base font-extrabold text-slate-900 tabular-nums">{{ $stats['total_roles'] }}</span>
                </a>
                @endif

                @if($canViewDoctors)
                <a href="{{ route('dashboard.doctors.index') }}" class="px-4 py-3 flex items-center justify-between hover:bg-slate-50 transition">
                    <div>
                        <div class="font-semibold text-slate-800">Dokter Aktif</div>
                        <div class="text-[11px] text-slate-400">Profil klinis & pengganti</div>
                    </div>
                    <span class="text-base font-extrabold text-slate-900 tabular-nums">{{ $stats['total_doctors'] }}</span>
                </a>
                @endif

                @if($canViewJasmed)
                <a href="{{ route('dashboard.jasmed.index') }}" class="px-4 py-3 flex items-center justify-between hover:bg-slate-50 transition">
                    <div>
                        <div class="font-semibold text-slate-800">Jasmed Menunggu</div>
                        <div class="text-[11px] text-slate-400">Perlu verifikasi & pencairan</div>
                    </div>
                    <span class="text-base font-extrabold {{ $stats['pending_jasmed'] > 0 ? 'text-amber-600' : 'text-slate-900' }} tabular-nums">{{ $stats['pending_jasmed'] }}</span>
                </a>
                @endif

                @if($canViewPatients)
                <a href="{{ route('dashboard.patients.master.index') }}" class="px-4 py-3 flex items-center justify-between hover:bg-slate-50 transition">
                    <div>
                        <div class="font-semibold text-slate-800">Master Pasien</div>
                        <div class="text-[11px] text-slate-400">Pasien terdaftar RS Azra</div>
                    </div>
                    <span class="text-base font-extrabold text-slate-900 tabular-nums">{{ $stats['total_patients'] }}</span>
                </a>
                @endif

                @if($canViewVisits)
                <a href="{{ route('dashboard.patients.index') }}" class="px-4 py-3 flex items-center justify-between hover:bg-slate-50 transition">
                    <div>
                        <div class="font-semibold text-slate-800">Jadwal Visite Hari Ini</div>
                        <div class="text-[11px] text-slate-400">Poli, Rawat Inap & IGD</div>
                    </div>
                    <span class="text-base font-extrabold text-slate-900 tabular-nums">{{ $stats['visits_today'] }}</span>
                </a>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Modal Penolakan Cuti dari Dashboard -->
<div id="dashboardRejectModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <h3 class="font-bold text-base text-slate-800">Alasan Penolakan Pengajuan Cuti</h3>
        <p class="text-xs text-slate-500 mt-1">Catatan penolakan wajib diisi untuk menginformasikan alasan ke dokter pemohon.</p>

        <form id="dashboardRejectForm" method="POST" class="mt-4 space-y-4"
            data-confirm="Apakah Anda yakin ingin menolak pengajuan cuti ini dengan catatan alasan tersebut?"
            data-confirm-title="Konfirmasi Penolakan Cuti"
            data-confirm-btn="Ya, Tolak Cuti"
            data-confirm-cancel="Tidak"
            data-confirm-danger="true">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Penolakan (Wajib)</label>
                <textarea name="reviewer_note" required rows="3" placeholder="Tuliskan alasan penolakan cuti..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeDashboardRejectModal()" class="px-4 py-2 border rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow cursor-pointer">
                    Konfirmasi Tolak Cuti
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openDashboardRejectModal(leaveId, level) {
        const form = document.getElementById('dashboardRejectForm');
        form.action = `/dashboard/cuti/${leaveId}/tolak-l${level}`;
        document.getElementById('dashboardRejectModal').classList.remove('hidden');
    }
    function closeDashboardRejectModal() {
        document.getElementById('dashboardRejectModal').classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof initDashboardSummary === 'function') {
            initDashboardSummary('azra_home_stats_collapsed');
        }
    });
</script>
@endsection
