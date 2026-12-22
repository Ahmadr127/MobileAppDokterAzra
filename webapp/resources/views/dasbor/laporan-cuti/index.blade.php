@extends('tata-letak.dasbor')

@section('title', 'Laporan Cuti Dokter')
@section('page_title', 'Laporan Cuti Dokter Per Periode')

@section('content')
<div class="space-y-4 sm:space-y-6">
    <!-- Kop & Judul Khusus Cetak PDF -->
    <div class="hidden print:block border-b-2 border-slate-800 pb-3 mb-4">
        <div class="flex items-start justify-between gap-4">
            <div class="flex items-center gap-3">
                @if(file_exists(public_path('images/logo.png')))
                    <img src="{{ asset('images/logo.png') }}" alt="Logo RS Azra" class="w-11 h-11 object-contain">
                @endif
                <div>
                    <div class="text-sm font-extrabold tracking-wide text-slate-900 uppercase">Rumah Sakit Azra Bogor</div>
                    <div class="text-[11px] text-slate-600">Jl. Raya Pajajaran No. 219, Bogor · Telp. (0251) 8318456</div>
                </div>
            </div>
            <div class="text-right text-[10px] text-slate-600">
                <div class="font-bold text-slate-800 uppercase">Laporan Resmi Cuti Dokter</div>
                <div>Dicetak: {{ now()->translatedFormat('d M Y, H:i') }} WIB</div>
            </div>
        </div>
        <div class="mt-3 pt-2 border-t border-slate-300 flex items-center justify-between text-xs">
            <span class="font-bold text-slate-900 uppercase">Laporan Cuti Dokter Per Periode</span>
            <span class="text-slate-700">
                Periode: <strong>{{ $periodLabel }}</strong>
                @if($statusFilter)
                    · Status: <strong>{{ $statusFilter === 'pending' ? 'Proses' : ucfirst($statusFilter) }}</strong>
                @endif
                @if($search)
                    · Filter Nama: <strong>"{{ $search }}"</strong>
                @endif
            </span>
        </div>
    </div>

    <div id="leaveReportSummary">
    <!-- Sticky Stat Summary -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70 print:static print:bg-transparent print:mx-0 print:px-0 print:border-0">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5 print:hidden">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-full bg-azra-mint text-azra-pine font-bold">Total: {{ $totalRequests }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Disetujui: {{ $approvedRequests }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 font-bold">Hari Terpakai: {{ $totalApprovedDays }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">Diproses: {{ $pendingRequests }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold">Ditolak: {{ $rejectedRequests }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 font-bold">Dibatalkan: {{ $cancelledRequests }}</span>
                </div>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_leave_reports_stats_collapsed')"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>
    <!-- Kartu Ringkasan Periode -->
    <div id="dashboardSummaryCards" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4 print:grid print:gap-2">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm print:shadow-none print:rounded-lg print:p-3 print:border-slate-300">
            <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Pengajuan</span>
            <div class="text-xl sm:text-2xl font-extrabold text-azra-pine print:text-slate-900 mt-1 tabular-nums">{{ $totalRequests }}</div>
            <p class="text-[11px] text-slate-400 mt-0.5 print:hidden">Periode: {{ $periodLabel }}</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm print:shadow-none print:rounded-lg print:p-3 print:border-slate-300">
            <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Disetujui</span>
            <div class="text-xl sm:text-2xl font-extrabold text-emerald-600 print:text-slate-900 mt-1 tabular-nums">{{ $approvedRequests }}</div>
            <p class="text-[11px] text-slate-400 mt-0.5 print:hidden">Pengajuan selesai disetujui</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm print:shadow-none print:rounded-lg print:p-3 print:border-slate-300">
            <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Hari Terpakai</span>
            <div class="text-xl sm:text-2xl font-extrabold text-sky-600 print:text-slate-900 mt-1 tabular-nums">{{ $totalApprovedDays }} Hari</div>
            <p class="text-[11px] text-slate-400 mt-0.5 print:hidden">Akumulasi cuti disetujui</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm print:shadow-none print:rounded-lg print:p-3 print:border-slate-300">
            <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Diproses</span>
            <div class="text-xl sm:text-2xl font-extrabold text-amber-600 print:text-slate-900 mt-1 tabular-nums">{{ $pendingRequests }}</div>
            <p class="text-[11px] text-slate-400 mt-0.5 print:hidden">Menunggu persetujuan</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm print:shadow-none print:rounded-lg print:p-3 print:border-slate-300">
            <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Ditolak</span>
            <div class="text-xl sm:text-2xl font-extrabold text-rose-600 print:text-slate-900 mt-1 tabular-nums">{{ $rejectedRequests }}</div>
            <p class="text-[11px] text-slate-400 mt-0.5 print:hidden">Tidak disetujui</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm print:shadow-none print:rounded-lg print:p-3 print:border-slate-300">
            <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Cuti Dibatalkan</span>
            <div class="text-xl sm:text-2xl font-extrabold text-slate-600 print:text-slate-900 mt-1 tabular-nums">{{ $cancelledRequests }}</div>
            <p class="text-[11px] text-slate-400 mt-0.5 print:hidden">Dibatalkan oleh dokter</p>
        </div>
    </div>
    </div>
    </div>

    <!-- Filter Periode & Pencarian -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm print:hidden">
        <form id="leaveReportFilterForm" action="{{ route('dashboard.leave-reports.index') }}" method="GET" class="flex flex-col xl:flex-row xl:items-end justify-between gap-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 flex-1">
                <div>
                    <label for="reportPeriodInput" class="block text-[11px] font-bold text-slate-600 mb-1">Periode Bulan</label>
                    <div class="flex items-center gap-1.5">
                        <input type="month" id="reportPeriodInput" name="period"
                            value="{{ $period !== 'all' ? $period : '' }}"
                            class="w-full min-w-0 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-azra-pine transition">
                        <button type="button" id="reportAllPeriodBtn"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap border cursor-pointer transition {{ $period === 'all' ? 'bg-[#007774] hover:bg-[#094745] text-white border-[#007774] shadow-2xs' : 'bg-white border-slate-200 hover:border-azra-pine/40 text-slate-700' }}">
                            Semua
                        </button>
                    </div>
                </div>
                <div>
                    <label for="reportStatusInput" class="block text-[11px] font-bold text-slate-600 mb-1">Status Pengajuan</label>
                    <select id="reportStatusInput" name="status"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-azra-pine transition cursor-pointer">
                        <option value="">Semua Status</option>
                        <option value="disetujui" {{ $statusFilter === 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                        <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Proses</option>
                        <option value="ditolak" {{ $statusFilter === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        <option value="dibatalkan" {{ $statusFilter === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
                <div>
                    <label for="reportKsmInput" class="block text-[11px] font-bold text-slate-600 mb-1">KSM</label>
                    <select id="reportKsmInput" name="ksm"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-azra-pine transition cursor-pointer">
                        <option value="">Semua KSM</option>
                        @foreach($ksmOptions as $ksmOpt)
                            <option value="{{ $ksmOpt }}" {{ ($ksmFilter ?? '') === $ksmOpt ? 'selected' : '' }}>{{ $ksmOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="reportSearchInput" class="block text-[11px] font-bold text-slate-600 mb-1">Cari Nama Dokter</label>
                    <div class="relative">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input type="text" id="reportSearchInput" name="search" value="{{ $search }}" maxlength="80" autocomplete="off"
                            placeholder="Ketik nama dokter..."
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-8 pr-8 py-2 text-xs text-slate-700 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-azra-pine transition">
                        <button type="button" id="reportSearchClearBtn" title="Hapus pencarian"
                            class="{{ $search !== '' ? '' : 'hidden' }} absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="submit" class="px-4 py-2 bg-[#007774] hover:bg-[#094745] text-white font-bold rounded-xl text-xs shadow-2xs cursor-pointer transition">
                    Tampilkan
                </button>
                <a id="leaveReportPdfBtn" href="{{ route('dashboard.leave-reports.pdf', array_filter(['period' => $period, 'status' => $statusFilter ?: null, 'ksm' => ($ksmFilter ?? '') ?: null, 'search' => $search ?: null])) }}"
                    target="_blank" rel="noopener"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:border-azra-pine/40 text-slate-700 font-bold rounded-xl text-xs inline-flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span>Cetak PDF</span>
                </a>
                <a id="leaveReportExcelBtn" href="{{ route('dashboard.leave-reports.excel', array_filter(['period' => $period, 'status' => $statusFilter ?: null, 'ksm' => ($ksmFilter ?? '') ?: null, 'search' => $search ?: null])) }}"
                    class="px-3.5 py-2 bg-[#007774] hover:bg-[#094745] text-white font-bold rounded-xl text-xs inline-flex items-center gap-1.5 shadow-2xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Export Excel</span>
                </a>
            </div>
        </form>
    </div>

    <div id="leaveReportResults" class="space-y-4 sm:space-y-6 transition-opacity duration-150">
    <!-- Rekapitulasi Per Dokter -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden print:shadow-none print:rounded-lg print:border-slate-300">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/50 print:p-3 print:bg-slate-100 print:border-slate-300">
            <h3 class="font-bold text-sm text-slate-800 print:text-xs print:uppercase">Rekapitulasi Cuti Per Dokter ({{ $periodLabel }})</h3>
            <p class="text-[11px] text-slate-500 mt-0.5 print:hidden">Jumlah pengajuan dan akumulasi hari cuti disetujui per dokter.</p>
        </div>
        <!-- Mobile / Tablet Card View (Rekapitulasi) -->
        <div class="lg:hidden print:hidden divide-y divide-slate-100 max-h-[55vh] overflow-y-auto">
            @forelse($doctorSummaries as $row)
            <div class="p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-slate-800 truncate">{{ $row['doctor_name'] }}</div>
                        <div class="text-[11px] text-slate-500 truncate">{{ $row['specialty'] }}</div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-azra-mint text-azra-pine text-[11px] font-extrabold tabular-nums shrink-0">
                        {{ $row['approved_days'] }} Hari
                    </span>
                </div>
                <div class="grid grid-cols-5 gap-1.5 text-center text-[10px]">
                    <div class="bg-slate-50 rounded-lg py-1.5 px-1">
                        <div class="text-slate-400 font-semibold">Total</div>
                        <div class="font-bold text-slate-800 tabular-nums">{{ $row['total_requests'] }}</div>
                    </div>
                    <div class="bg-emerald-50 rounded-lg py-1.5 px-1">
                        <div class="text-emerald-600 font-semibold">Setuju</div>
                        <div class="font-bold text-emerald-700 tabular-nums">{{ $row['approved_count'] }}</div>
                    </div>
                    <div class="bg-amber-50 rounded-lg py-1.5 px-1">
                        <div class="text-amber-600 font-semibold">Proses</div>
                        <div class="font-bold text-amber-700 tabular-nums">{{ $row['pending_count'] }}</div>
                    </div>
                    <div class="bg-rose-50 rounded-lg py-1.5 px-1">
                        <div class="text-rose-600 font-semibold">Tolak</div>
                        <div class="font-bold text-rose-700 tabular-nums">{{ $row['rejected_count'] }}</div>
                    </div>
                    <div class="bg-slate-100 rounded-lg py-1.5 px-1">
                        <div class="text-slate-500 font-semibold">Batal</div>
                        <div class="font-bold text-slate-700 tabular-nums">{{ $row['cancelled_count'] ?? 0 }}</div>
                    </div>
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-xs text-slate-400">Tidak ada data cuti pada periode ini.</div>
            @endforelse
        </div>

        <div class="hidden lg:block print:block overflow-x-auto max-h-[55vh] overflow-y-auto print:max-h-none print:overflow-visible">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">Dokter</th>
                        <th class="py-3 px-4 text-center">Total Pengajuan</th>
                        <th class="py-3 px-4 text-center">Disetujui</th>
                        <th class="py-3 px-4 text-center">Proses</th>
                        <th class="py-3 px-4 text-center">Ditolak</th>
                        <th class="py-3 px-4 text-center">Dibatalkan</th>
                        <th class="py-3 px-4 text-right">Total Hari Cuti Disetujui</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($doctorSummaries as $row)
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3 px-4">
                            <div class="font-bold text-slate-800">{{ $row['doctor_name'] }}</div>
                            <div class="text-[11px] text-slate-500">{{ $row['specialty'] }}</div>
                        </td>
                        <td class="py-3 px-4 text-center font-bold tabular-nums">{{ $row['total_requests'] }}</td>
                        <td class="py-3 px-4 text-center text-emerald-700 font-bold tabular-nums">{{ $row['approved_count'] }}</td>
                        <td class="py-3 px-4 text-center text-amber-700 font-bold tabular-nums">{{ $row['pending_count'] }}</td>
                        <td class="py-3 px-4 text-center text-rose-700 font-bold tabular-nums">{{ $row['rejected_count'] }}</td>
                        <td class="py-3 px-4 text-center text-slate-600 font-bold tabular-nums">{{ $row['cancelled_count'] ?? 0 }}</td>
                        <td class="py-3 px-4 text-right font-extrabold text-azra-pine tabular-nums">{{ $row['approved_days'] }} Hari</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada data cuti pada periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Rincian Pengajuan Cuti -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden print:shadow-none print:rounded-lg print:border-slate-300">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/50 print:p-3 print:bg-slate-100 print:border-slate-300">
            <h3 class="font-bold text-sm text-slate-800 print:text-xs print:uppercase">Rincian Pengajuan Cuti ({{ $periodLabel }})</h3>
        </div>
        <!-- Mobile / Tablet Card View (Rincian) -->
        <div class="lg:hidden print:hidden divide-y divide-slate-100 max-h-[55vh] overflow-y-auto">
            @forelse($leaves as $item)
            <div class="p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-slate-800 truncate">{{ $item->doctor->full_name ?? '-' }}</div>
                        <div class="text-[11px] text-slate-500 truncate">{{ $item->doctor->specialty ?? '-' }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full font-bold text-[10px] uppercase shrink-0
                        {{ $item->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($item->status === 'ditolak' ? 'bg-rose-100 text-rose-800' : ($item->status === 'dibatalkan' ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-800')) }}">
                        {{ $item->status === 'pending' ? 'Proses' : ucfirst($item->status) }}
                    </span>
                </div>
                <div class="text-xs text-slate-700">
                    <span class="font-semibold">{{ $item->formattedDateLabel() }}</span>
                    <span class="mx-1 text-slate-300">&bull;</span>
                    <span class="font-bold text-emerald-600">{{ $item->duration_days }} Hari</span>
                </div>
                <div class="text-xs">
                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px] uppercase">{{ $item->leave_reason_category }}</span>
                    @if($item->custom_leave_reason)
                        <p class="text-[11px] text-slate-600 mt-1">{{ $item->custom_leave_reason }}</p>
                    @endif
                </div>
                <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200/70 text-[11px] space-y-0.5">
                    <div><span class="font-bold text-slate-600">Poli:</span> {{ $item->poliReplacementDoctor->full_name ?? '-' }}</div>
                    <div><span class="font-bold text-slate-600">IGD:</span> {{ $item->effectiveIgdReplacementDoctor()?->full_name ?? '-' }}</div>
                    <div><span class="font-bold text-slate-600">Visite:</span> {{ $item->effectiveVisiteReplacementDoctor()?->full_name ?? '-' }}</div>
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-xs text-slate-400">Tidak ada rincian pengajuan cuti pada periode ini.</div>
            @endforelse
        </div>

        <div class="hidden lg:block print:block overflow-x-auto max-h-[55vh] overflow-y-auto print:max-h-none print:overflow-visible">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">Dokter</th>
                        <th class="py-3 px-4">Tanggal & Durasi</th>
                        <th class="py-3 px-4">Alasan</th>
                        <th class="py-3 px-4">Dokter Pengganti</th>
                        <th class="py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($leaves as $item)
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3 px-4">
                            <div class="font-bold text-slate-800">{{ $item->doctor->full_name ?? '-' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $item->doctor->specialty ?? '-' }}</div>
                        </td>
                        <td class="py-3 px-4">
                            <div class="font-semibold text-slate-800">{{ $item->formattedDateLabel() }}</div>
                            <div class="text-[11px] text-emerald-600 font-bold">{{ $item->duration_days }} Hari</div>
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px] uppercase">{{ $item->leave_reason_category }}</span>
                            @if($item->custom_leave_reason)
                                <div class="text-[11px] text-slate-600 mt-1">{{ $item->custom_leave_reason }}</div>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-[11px]">
                            <div><span class="font-bold text-slate-600">Poli:</span> {{ $item->poliReplacementDoctor->full_name ?? '-' }}</div>
                            <div><span class="font-bold text-slate-600">IGD:</span> {{ $item->effectiveIgdReplacementDoctor()?->full_name ?? '-' }}</div>
                            <div><span class="font-bold text-slate-600">Visite:</span> {{ $item->effectiveVisiteReplacementDoctor()?->full_name ?? '-' }}</div>
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] uppercase
                                {{ $item->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($item->status === 'ditolak' ? 'bg-rose-100 text-rose-800' : ($item->status === 'dibatalkan' ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-800')) }}">
                                {{ $item->status === 'pending' ? 'Proses' : ucfirst($item->status) }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-slate-400">Tidak ada rincian pengajuan cuti pada periode ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Catatan Kaki Cetak -->
    <div class="hidden print:flex items-center justify-between text-[10px] text-slate-500 pt-2 border-t border-slate-300">
        <span>Dokumen internal RS Azra Bogor — dihasilkan dari Sistem Portal DokterAzra.</span>
        <span>Dicetak oleh: {{ Auth::user()?->name ?? '-' }}</span>
    </div>
    </div>
</div>

<script>
    (function () {
        const form = document.getElementById('leaveReportFilterForm');
        const periodInput = document.getElementById('reportPeriodInput');
        const allPeriodBtn = document.getElementById('reportAllPeriodBtn');
        const statusInput = document.getElementById('reportStatusInput');
        const ksmInput = document.getElementById('reportKsmInput');
        const searchInput = document.getElementById('reportSearchInput');
        const clearBtn = document.getElementById('reportSearchClearBtn');
        const pdfBtn = document.getElementById('leaveReportPdfBtn');
        const excelBtn = document.getElementById('leaveReportExcelBtn');
        const resultsEl = document.getElementById('leaveReportResults');
        if (!form || !resultsEl) return;

        const baseReportUrl = "{{ route('dashboard.leave-reports.index') }}";
        const basePdfUrl = "{{ route('dashboard.leave-reports.pdf') }}";
        const baseExcelUrl = "{{ route('dashboard.leave-reports.excel') }}";
        let debounceTimer = null;
        let abortController = null;

        function buildParams() {
            const params = new URLSearchParams();
            const periodVal = periodInput?.value.trim() || '';
            const statusVal = statusInput?.value.trim() || '';
            const ksmVal = ksmInput?.value.trim() || '';
            const searchVal = searchInput?.value.trim() || '';

            params.set('period', periodVal || 'all');
            if (statusVal) params.set('status', statusVal);
            if (ksmVal) params.set('ksm', ksmVal);
            if (searchVal.length >= 2) params.set('search', searchVal);

            return params;
        }

        function syncAllPeriodButton() {
            if (!allPeriodBtn || !periodInput) return;
            const isAll = periodInput.value.trim() === '';
            allPeriodBtn.className = `px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap border cursor-pointer transition ${isAll ? 'bg-[#007774] hover:bg-[#094745] text-white border-[#007774] shadow-2xs' : 'bg-white border-slate-200 hover:border-azra-pine/40 text-slate-700'}`;
        }

        function syncClearButton() {
            if (!clearBtn || !searchInput) return;
            clearBtn.classList.toggle('hidden', searchInput.value.trim() === '');
        }

        async function fetchReport() {
            const params = buildParams();
            const targetUrl = `${baseReportUrl}?${params.toString()}`;
            if (pdfBtn) {
                pdfBtn.href = `${basePdfUrl}?${params.toString()}`;
            }
            if (excelBtn) {
                excelBtn.href = `${baseExcelUrl}?${params.toString()}`;
            }

            if (abortController) abortController.abort();
            abortController = new AbortController();
            resultsEl.classList.add('opacity-50');

            try {
                const res = await fetch(targetUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: abortController.signal,
                });
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const nextSummary = doc.getElementById('leaveReportSummary');
                const summaryEl = document.getElementById('leaveReportSummary');
                if (nextSummary && summaryEl) {
                    summaryEl.innerHTML = nextSummary.innerHTML;
                }
                const nextResults = doc.getElementById('leaveReportResults');
                if (nextResults) {
                    resultsEl.innerHTML = nextResults.innerHTML;
                    if (typeof initDashboardSummary === 'function') {
                        initDashboardSummary('azra_leave_reports_stats_collapsed');
                    }
                    window.history.replaceState({}, '', targetUrl);
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    form.submit();
                }
            } finally {
                resultsEl.classList.remove('opacity-50');
            }
        }

        periodInput?.addEventListener('change', () => {
            syncAllPeriodButton();
            fetchReport();
        });

        allPeriodBtn?.addEventListener('click', () => {
            if (periodInput) periodInput.value = '';
            syncAllPeriodButton();
            fetchReport();
        });

        statusInput?.addEventListener('change', fetchReport);
        ksmInput?.addEventListener('change', fetchReport);

        searchInput?.addEventListener('input', () => {
            syncClearButton();
            const val = searchInput.value.trim();
            clearTimeout(debounceTimer);
            if (val.length === 1) return;
            debounceTimer = setTimeout(fetchReport, 300);
        });

        clearBtn?.addEventListener('click', () => {
            if (searchInput) {
                searchInput.value = '';
                searchInput.focus();
            }
            syncClearButton();
            clearTimeout(debounceTimer);
            fetchReport();
        });

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(debounceTimer);
            fetchReport();
        });

        if (typeof initDashboardSummary === 'function') {
            initDashboardSummary('azra_leave_reports_stats_collapsed');
        }
    })();
</script>
@endsection
