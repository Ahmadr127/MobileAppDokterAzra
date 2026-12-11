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

    <!-- Filter Periode & Pencarian -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm print:hidden">
        <form action="{{ route('dashboard.leave-reports.index') }}" method="GET" class="flex flex-col lg:flex-row lg:items-end justify-between gap-3">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                <div>
                    <label for="reportPeriodInput" class="block text-[11px] font-bold text-slate-600 mb-1">Periode Bulan</label>
                    <div class="flex items-center gap-1.5">
                        <input type="month" id="reportPeriodInput" name="period"
                            value="{{ $period !== 'all' ? $period : '' }}"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-azra-pine">
                        <a href="{{ route('dashboard.leave-reports.index', array_filter(['period' => 'all', 'status' => $statusFilter ?: null, 'search' => $search ?: null])) }}"
                            class="px-2.5 py-2 rounded-xl text-[11px] font-bold whitespace-nowrap border transition {{ $period === 'all' ? 'bg-azra-dark text-white border-azra-dark' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                            Semua
                        </a>
                    </div>
                </div>
                <div>
                    <label for="reportStatusInput" class="block text-[11px] font-bold text-slate-600 mb-1">Status Pengajuan</label>
                    <select id="reportStatusInput" name="status"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-azra-pine">
                        <option value="">Semua Status</option>
                        <option value="disetujui" {{ $statusFilter === 'disetujui' ? 'selected' : '' }}>Disetujui</option>
                        <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Proses</option>
                        <option value="ditolak" {{ $statusFilter === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        <option value="dibatalkan" {{ $statusFilter === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
                <div>
                    <label for="reportSearchInput" class="block text-[11px] font-bold text-slate-600 mb-1">Cari Nama Dokter</label>
                    <input type="text" id="reportSearchInput" name="search" value="{{ $search }}" maxlength="80"
                        placeholder="Ketik nama dokter (min. 2 huruf)..."
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-700 focus:bg-white focus:outline-none focus:border-azra-pine">
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="submit" class="px-4 py-2 bg-azra-pine hover:bg-azra-dark text-white font-bold rounded-xl text-xs shadow-2xs cursor-pointer transition">
                    Tampilkan
                </button>
                <a href="{{ route('dashboard.leave-reports.pdf', array_filter(['period' => $period, 'status' => $statusFilter ?: null, 'search' => $search ?: null])) }}"
                    target="_blank" rel="noopener"
                    class="px-3.5 py-2 bg-white border border-slate-200 hover:border-azra-pine/40 text-slate-700 font-bold rounded-xl text-xs inline-flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span>Cetak PDF</span>
                </a>
            </div>
        </form>
    </div>

    <!-- Kartu Ringkasan Periode -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4 print:gap-2">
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

    <!-- Rekapitulasi Per Dokter -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden print:shadow-none print:rounded-lg print:border-slate-300">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/50 print:p-3 print:bg-slate-100 print:border-slate-300">
            <h3 class="font-bold text-sm text-slate-800 print:text-xs print:uppercase">Rekapitulasi Cuti Per Dokter ({{ $periodLabel }})</h3>
            <p class="text-[11px] text-slate-500 mt-0.5 print:hidden">Jumlah pengajuan dan akumulasi hari cuti disetujui per dokter.</p>
        </div>
        <div class="overflow-x-auto max-h-[55vh] overflow-y-auto print:max-h-none print:overflow-visible">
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
        <div class="overflow-x-auto max-h-[55vh] overflow-y-auto print:max-h-none print:overflow-visible">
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
                            <div class="font-semibold text-slate-800">{{ $item->start_date->translatedFormat('d M') }} – {{ $item->end_date->translatedFormat('d M Y') }}</div>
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
@endsection
