@extends('tata-letak.dasbor')

@section('title', 'Persetujuan Cuti Dokter')
@section('page_title', 'Antrean & Persetujuan Cuti Dokter RS Azra')

@section('content')
@php
    $canApproveL1 = Auth::user()?->isApproverL1() ?? false;
    $canApproveL2 = Auth::user()?->isApproverL2() ?? false;
    $showL1Card = $canApproveL1 || !$canApproveL2;
    $showL2Card = $canApproveL2 || !$canApproveL1;
@endphp
<div class="space-y-4 sm:space-y-6">
    <!-- Sticky Stat Metrics (Dapat ditutup agar tidak memakan banyak layar) -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div id="leaveStatsInlineSummary" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    @if($showL1Card)
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">Proses (L1): {{ $pendingL1Count }}</span>
                    @endif
                    @if($showL2Card)
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">Proses (L2): {{ $pendingL2Count }}</span>
                    @endif
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Disetujui: {{ $approvedCount }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 font-bold">Ditolak: {{ $rejectedCount }}</span>
                </div>
            </div>
            <button type="button" id="toggleLeaveStatsBtn" onclick="toggleLeaveStatsCards()"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleLeaveStatsText">Tutup Ringkasan</span>
                <svg id="toggleLeaveStatsIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>

        <div id="leaveStatsCards" class="grid {{ $showL1Card && $showL2Card ? 'grid-cols-2 lg:grid-cols-4' : 'grid-cols-1 sm:grid-cols-3' }} gap-2.5 sm:gap-4">
            @if($showL1Card)
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider block truncate">Antrean Manajer (L1)</span>
                    <p class="hidden sm:block text-[11px] text-slate-400 mt-0.5 truncate">Verifikasi administratif & bukti</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-amber-600 sm:mt-1">{{ $pendingL1Count }}</div>
            </div>
            @endif
            @if($showL2Card)
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider block truncate">Antrean Direktur (L2)</span>
                    <p class="hidden sm:block text-[11px] text-slate-400 mt-0.5 truncate">Persetujuan final & potong kuota</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-amber-600 sm:mt-1">{{ $pendingL2Count }}</div>
            </div>
            @endif
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider block truncate">Cuti Disetujui</span>
                    <p class="hidden sm:block text-[11px] text-slate-400 mt-0.5 truncate">Telah disetujui bulan ini</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-emerald-600 sm:mt-1">{{ $approvedCount }}</div>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <div>
                    <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider block truncate">Cuti Ditolak</span>
                    <p class="hidden sm:block text-[11px] text-slate-400 mt-0.5 truncate">Tidak memenuhi syarat</p>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-rose-600 sm:mt-1">{{ $rejectedCount }}</div>
            </div>
        </div>
    </div>

    <!-- Table Container -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 bg-slate-50/50">
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="font-bold text-sm text-slate-800">Daftar Pengajuan Cuti Dokter</h3>
                <div class="flex flex-wrap gap-1.5">
                    <a href="{{ route('dashboard.leaves.index', array_filter(['search' => $search ?? null])) }}"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap {{ empty($statusFilter) ? 'bg-azra-dark text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                        Semua
                    </a>
                    <a href="{{ route('dashboard.leaves.index', array_filter(['status' => 'pending', 'search' => $search ?? null])) }}"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap {{ ($statusFilter ?? '') === 'pending' ? 'bg-azra-dark text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                        Proses
                    </a>
                    <a href="{{ route('dashboard.leaves.index', array_filter(['status' => 'disetujui', 'search' => $search ?? null])) }}"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap {{ ($statusFilter ?? '') === 'disetujui' ? 'bg-azra-dark text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                        Disetujui
                    </a>
                    <a href="{{ route('dashboard.leaves.index', array_filter(['status' => 'ditolak', 'search' => $search ?? null])) }}"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap {{ ($statusFilter ?? '') === 'ditolak' ? 'bg-azra-dark text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                        Ditolak
                    </a>
                </div>
            </div>

            <form id="leaveSearchForm" action="{{ route('dashboard.leaves.index') }}" method="GET" class="w-full lg:w-auto">
                @if(!empty($statusFilter))
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                <div class="flex items-center gap-2">
                    <div class="relative flex-1 lg:w-72">
                        <input type="text" id="leaveSearchInput" name="search" value="{{ $search ?? '' }}"
                            maxlength="80" autocomplete="off"
                            placeholder="Cari nama dokter (min. 2 huruf)..."
                            class="w-full pl-8 pr-8 py-1.5 rounded-xl border border-slate-200 bg-white text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-azra-pine">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <svg id="leaveSearchSpinner" class="hidden w-3.5 h-3.5 text-azra-pine animate-spin absolute right-2.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <button type="button" id="leaveSearchClear" class="{{ !empty($search) ? '' : 'hidden' }} absolute right-2 top-1/2 -translate-y-1/2 p-0.5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer" title="Hapus pencarian">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                </div>
                <p id="leaveSearchHint" class="hidden text-[10px] text-amber-600 font-medium mt-1 pl-1">Ketik minimal 2 karakter untuk mencari...</p>
            </form>
        </div>

        <div id="leavesListContainer" class="transition-opacity duration-150">

        <!-- Tampilan Kartu Ringkas untuk Mobile & Tablet (Tanpa Gulir Horizontal) -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse($leaves as $item)
            <div class="p-4 space-y-3">
                <!-- Baris Atas: Dokter & Status -->
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-slate-800 truncate">{{ $item->doctor->full_name }}</div>
                        <div class="text-[11px] text-slate-500">{{ $item->doctor->specialty }} • Sisa: {{ $item->doctor->annual_leave_quota }} Hari</div>
                    </div>
                    <div class="flex flex-col items-end gap-1 shrink-0">
                        @if($item->level_1_approved_at)
                            <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-md font-bold text-[10px] whitespace-nowrap">Manajer: Disetujui</span>
                        @elseif($item->status === 'ditolak')
                            <span class="px-2 py-0.5 bg-rose-100 text-rose-800 rounded-md font-bold text-[10px] whitespace-nowrap">Manajer: Ditolak</span>
                        @else
                            <span class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded-md font-bold text-[10px] whitespace-nowrap">Manajer: Proses</span>
                        @endif

                        @if($item->level_2_approved_at)
                            <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded-md font-bold text-[10px] whitespace-nowrap">Direktur: Disetujui</span>
                        @elseif($item->status === 'ditolak' && $item->level_1_approved_at)
                            <span class="px-2 py-0.5 bg-rose-100 text-rose-800 rounded-md font-bold text-[10px] whitespace-nowrap">Direktur: Ditolak</span>
                        @elseif($item->status === 'pending' && $item->approval_stage === 'level_2_review')
                            <span class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded-md font-bold text-[10px] whitespace-nowrap">Direktur: Proses</span>
                        @else
                            <span class="px-2 py-0.5 bg-slate-100 text-slate-500 rounded-md font-bold text-[10px] whitespace-nowrap">Direktur: -</span>
                        @endif
                    </div>
                </div>

                <!-- Info Detail 2 Kolom -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-slate-50 rounded-xl p-3 text-xs border border-slate-200/60">
                    <div>
                        <span class="text-[11px] text-slate-400 block">Tanggal & Durasi</span>
                        <span class="font-semibold text-slate-800">{{ $item->start_date->translatedFormat('d M') }} - {{ $item->end_date->translatedFormat('d M Y') }}</span>
                        <span class="text-[11px] text-emerald-600 font-bold ml-1">({{ $item->duration_days }} Hari)</span>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">Alasan Cuti</span>
                        <span class="font-semibold text-slate-800 uppercase">{{ $item->leave_reason_category }}</span>
                        @if($item->custom_leave_reason)
                            <span class="text-[11px] text-slate-600 block truncate">{{ $item->custom_leave_reason }}</span>
                        @endif
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">Dokter Pengganti</span>
                        <div class="text-[11px] text-slate-700"><span class="font-semibold">Poli:</span> {{ $item->poliReplacementDoctor->full_name ?? '-' }}</div>
                        <div class="text-[11px] text-slate-700"><span class="font-semibold">IGD:</span> {{ $item->igdVisiteReplacementDoctor->full_name ?? '-' }}</div>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-400 block">Bukti Lampiran</span>
                        @if($item->attachments->count() > 0)
                            <a href="{{ route('dashboard.leaves.attachment', $item->id) }}" target="_blank" class="text-azra-pine hover:underline font-bold inline-flex items-center space-x-1 mt-0.5">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                <span class="truncate max-w-[180px]">{{ $item->attachments->first()->file_name }}</span>
                            </a>
                        @else
                            <span class="text-slate-400 italic text-[11px]">Tidak ada berkas</span>
                        @endif
                    </div>
                </div>

                @if($item->status === 'ditolak' && $item->reviewer_note)
                <div class="text-[11px] text-rose-600 italic px-1">Catatan penolakan: "{{ $item->reviewer_note }}"</div>
                @endif

                <!-- Tombol Aksi Cepat (Tanpa Gulir Kanan-Kiri) -->
                <div class="space-y-2 pt-1">
                    @can('approveL1', $item)
                        <div class="grid grid-cols-2 gap-2">
                            <form action="{{ route('dashboard.leaves.approve-l1', $item->id) }}" method="POST"
                                data-confirm="Apakah Anda yakin ingin menyetujui (Tingkat 1 Manajer) pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                data-confirm-title="Konfirmasi Persetujuan Manajer (L1)"
                                data-confirm-btn="Ya, Setujui L1"
                                data-confirm-cancel="Tidak">
                                @csrf
                                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-3 rounded-xl text-xs shadow-xs cursor-pointer inline-flex items-center justify-center space-x-1.5 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    <span>Setuju</span>
                                </button>
                            </form>
                            <button type="button" onclick="openRejectModal('{{ $item->id }}', '1')" class="w-full border border-rose-400 text-rose-600 hover:bg-rose-50 font-bold py-2.5 px-3 rounded-xl text-xs cursor-pointer inline-flex items-center justify-center space-x-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                <span>Tolak</span>
                            </button>
                        </div>
                    @endcan

                    @can('approveL2', $item)
                        <div class="grid grid-cols-2 gap-2">
                            <form action="{{ route('dashboard.leaves.approve-l2', $item->id) }}" method="POST"
                                data-confirm="Apakah Anda yakin ingin menyetujui FINAL (Tingkat 2 Direktur) pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                data-confirm-title="Konfirmasi Persetujuan Final (L2)"
                                data-confirm-btn="Ya, Setujui Final"
                                data-confirm-cancel="Tidak">
                                @csrf
                                <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-3 rounded-xl text-xs shadow-xs cursor-pointer inline-flex items-center justify-center space-x-1.5 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    <span>Setuju</span>
                                </button>
                            </form>
                            <button type="button" onclick="openRejectModal('{{ $item->id }}', '2')" class="w-full border border-rose-400 text-rose-600 hover:bg-rose-50 font-bold py-2.5 px-3 rounded-xl text-xs cursor-pointer inline-flex items-center justify-center space-x-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                <span>Tolak</span>
                            </button>
                        </div>
                    @elseif(Auth::user()?->isApproverL2() && !Auth::user()?->isApproverL1() && $item->status === 'pending' && $item->approval_stage === 'level_1_review')
                        <div class="w-full py-2 px-3 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-700 text-[11px] font-semibold text-center">
                            Menunggu persetujuan Manajer terlebih dahulu
                        </div>
                    @endcan

                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('dashboard.leaves.show', $item->id) }}"
                            title="Lihat Detail Pengajuan Cuti"
                            aria-label="Lihat Detail Pengajuan Cuti"
                            class="flex-1 py-2 px-3 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-xl text-xs inline-flex items-center justify-center space-x-1.5 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                            <span>Detail</span>
                        </a>
                        @can('delete', $item)
                        <form action="{{ route('dashboard.leaves.destroy', $item->id) }}" method="POST" class="flex-1"
                            data-confirm="Apakah Anda yakin ingin menghapus data pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                            data-confirm-title="Konfirmasi Hapus Cuti"
                            data-confirm-btn="Ya, Hapus"
                            data-confirm-cancel="Tidak"
                            data-confirm-danger="true">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                title="Hapus Pengajuan Cuti"
                                aria-label="Hapus Pengajuan Cuti"
                                class="w-full py-2 px-3 border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold rounded-xl text-xs inline-flex items-center justify-center space-x-1.5 cursor-pointer transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                <span>Hapus</span>
                            </button>
                        </form>
                        @endcan
                    </div>
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-slate-400 text-xs">Tidak ada data cuti dalam antrean.</div>
            @endforelse
        </div>

        <!-- Tampilan Tabel untuk Desktop -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">Dokter Pemohon</th>
                        <th class="py-3.5 px-4">Rentang & Durasi</th>
                        <th class="py-3.5 px-4">Alasan Cuti</th>
                        <th class="py-3.5 px-4">Dokter Pengganti</th>
                        <th class="py-3.5 px-4">Bukti Lampiran</th>
                        <th class="py-3.5 px-4">Tahap / Status</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($leaves as $item)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-800">{{ $item->doctor->full_name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $item->doctor->specialty }} • Sisa: {{ $item->doctor->annual_leave_quota }} Hari</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-semibold text-slate-800">{{ $item->start_date->translatedFormat('d M') }} - {{ $item->end_date->translatedFormat('d M Y') }}</div>
                            <div class="text-[11px] text-emerald-600 font-bold">{{ $item->duration_days }} Hari Kerja</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px] uppercase">{{ $item->leave_reason_category }}</span>
                            <div class="text-[11px] text-slate-600 mt-1 max-w-[180px] truncate">{{ $item->custom_leave_reason ?? '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="text-[11px]"><span class="font-bold text-slate-600">Poli:</span> {{ $item->poliReplacementDoctor->full_name ?? '-' }}</div>
                            <div class="text-[11px]"><span class="font-bold text-slate-600">IGD:</span> {{ $item->igdVisiteReplacementDoctor->full_name ?? '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            @if($item->attachments->count() > 0)
                                <a href="{{ route('dashboard.leaves.attachment', $item->id) }}" target="_blank" class="text-azra-pine hover:underline font-bold flex items-center space-x-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                    <span>Unduh ({{ $item->attachments->first()->file_name }})</span>
                                </a>
                            @else
                                <span class="text-slate-400 italic">Tidak ada berkas</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="flex flex-col items-start gap-1">
                                @if($item->level_1_approved_at)
                                    <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded font-bold text-[10px] whitespace-nowrap">Manajer: Disetujui</span>
                                @elseif($item->status === 'ditolak')
                                    <span class="px-2 py-0.5 bg-rose-100 text-rose-800 rounded font-bold text-[10px] whitespace-nowrap">Manajer: Ditolak</span>
                                @else
                                    <span class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded font-bold text-[10px] whitespace-nowrap">Manajer: Proses</span>
                                @endif

                                @if($item->level_2_approved_at)
                                    <span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded font-bold text-[10px] whitespace-nowrap">Direktur: Disetujui</span>
                                @elseif($item->status === 'ditolak' && $item->level_1_approved_at)
                                    <span class="px-2 py-0.5 bg-rose-100 text-rose-800 rounded font-bold text-[10px] whitespace-nowrap">Direktur: Ditolak</span>
                                @elseif($item->status === 'pending' && $item->approval_stage === 'level_2_review')
                                    <span class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded font-bold text-[10px] whitespace-nowrap">Direktur: Proses</span>
                                @else
                                    <span class="px-2 py-0.5 bg-slate-100 text-slate-500 rounded font-bold text-[10px] whitespace-nowrap">Direktur: -</span>
                                @endif
                            </div>
                            @if($item->status === 'ditolak' && $item->reviewer_note)
                                <div class="text-[10px] text-rose-500 mt-1 truncate max-w-[160px] italic">"{{ $item->reviewer_note }}"</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            @php
                                $canDecideL1 = Auth::user()?->can('approveL1', $item) ?? false;
                                $canDecideL2 = Auth::user()?->can('approveL2', $item) ?? false;
                                $hasDecisionAction = $canDecideL1 || $canDecideL2;
                            @endphp
                            <div class="inline-flex items-center justify-center gap-1.5 flex-nowrap">
                                @if($canDecideL1)
                                    <form action="{{ route('dashboard.leaves.approve-l1', $item->id) }}" method="POST"
                                        data-confirm="Apakah Anda yakin ingin menyetujui pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                        data-confirm-title="Konfirmasi Persetujuan Manajer"
                                        data-confirm-btn="Ya, Setuju"
                                        data-confirm-cancel="Tidak">
                                        @csrf
                                        <button type="submit" class="h-8 px-2.5 bg-emerald-600 hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 text-white font-semibold rounded-lg text-[11px] shadow-2xs cursor-pointer inline-flex items-center gap-1 transition">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"></path></svg>
                                            <span>Setuju</span>
                                        </button>
                                    </form>
                                    <button type="button" onclick="openRejectModal('{{ $item->id }}', '1')" class="h-8 px-2.5 bg-white border border-rose-300 text-rose-600 hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 font-semibold rounded-lg text-[11px] cursor-pointer inline-flex items-center gap-1 transition">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        <span>Tolak</span>
                                    </button>
                                @endif

                                @if($canDecideL2)
                                    <form action="{{ route('dashboard.leaves.approve-l2', $item->id) }}" method="POST"
                                        data-confirm="Apakah Anda yakin ingin menyetujui final pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                        data-confirm-title="Konfirmasi Persetujuan Direktur"
                                        data-confirm-btn="Ya, Setuju"
                                        data-confirm-cancel="Tidak">
                                        @csrf
                                        <button type="submit" class="h-8 px-2.5 bg-emerald-600 hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 text-white font-semibold rounded-lg text-[11px] shadow-2xs cursor-pointer inline-flex items-center gap-1 transition">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"></path></svg>
                                            <span>Setuju</span>
                                        </button>
                                    </form>
                                    <button type="button" onclick="openRejectModal('{{ $item->id }}', '2')" class="h-8 px-2.5 bg-white border border-rose-300 text-rose-600 hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 font-semibold rounded-lg text-[11px] cursor-pointer inline-flex items-center gap-1 transition">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        <span>Tolak</span>
                                    </button>
                                @elseif(Auth::user()?->isApproverL2() && !Auth::user()?->isApproverL1() && $item->status === 'pending' && $item->approval_stage === 'level_1_review')
                                    <span class="px-2 py-1 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-700 text-[10px] font-semibold whitespace-nowrap">
                                        Menunggu Manajer
                                    </span>
                                @endif

                                @if($hasDecisionAction)
                                    <span class="h-5 w-px bg-slate-200 mx-0.5" aria-hidden="true"></span>
                                @endif

                                <a href="{{ route('dashboard.leaves.show', $item->id) }}"
                                    title="Lihat Detail Pengajuan Cuti"
                                    aria-label="Lihat Detail Pengajuan Cuti"
                                    class="h-8 w-8 bg-slate-100 hover:bg-azra-mint text-slate-700 hover:text-azra-pine focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-azra-pine rounded-lg inline-flex items-center justify-center transition">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </a>

                                @can('delete', $item)
                                <form action="{{ route('dashboard.leaves.destroy', $item->id) }}" method="POST"
                                    data-confirm="Apakah Anda yakin ingin menghapus data pengajuan cuti untuk {{ $item->doctor->full_name ?? 'dokter ini' }}?"
                                    data-confirm-title="Konfirmasi Hapus Cuti"
                                    data-confirm-btn="Ya, Hapus"
                                    data-confirm-cancel="Tidak"
                                    data-confirm-danger="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        title="Hapus Pengajuan Cuti"
                                        aria-label="Hapus Pengajuan Cuti"
                                        class="h-8 w-8 bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 rounded-lg inline-flex items-center justify-center cursor-pointer transition">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400 text-xs">Tidak ada data cuti dalam antrean.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($leaves->hasPages())
        <div class="p-4 border-t border-slate-200 bg-slate-50/40">
            {{ $leaves->links() }}
        </div>
        @endif
        </div>
    </div>
</div>

<!-- Modal Penolakan Cuti Wajib Catatan -->
<div id="rejectModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm hidden flex items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <h3 class="font-bold text-base text-slate-800">Alasan Penolakan Pengajuan Cuti</h3>
        <p class="text-xs text-slate-500 mt-1">Catatan penolakan wajib diisi untuk menginformasikan alasan ke dokter pemohon.</p>

        <form id="rejectForm" method="POST" class="mt-4 space-y-4"
            data-confirm="Apakah Anda yakin ingin menolak pengajuan cuti ini dengan catatan alasan tersebut?"
            data-confirm-title="Konfirmasi Penolakan Cuti"
            data-confirm-btn="Ya, Tolak Cuti"
            data-confirm-cancel="Tidak"
            data-confirm-danger="true">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Penolakan (Wajib)</label>
                <textarea name="reviewer_note" required rows="3" placeholder="Contoh: Jadwal berbenturan dengan akreditasi atau kuota dokter pengganti tidak mencukupi..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
            </div>

            <div class="flex justify-end space-x-2 pt-2">
                <button type="button" onclick="closeRejectModal()" class="px-4 py-2 border rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer inline-flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    <span>Batal</span>
                </button>
                <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow cursor-pointer inline-flex items-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <span>Konfirmasi Tolak Cuti</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function applyLeaveStatsState(collapsed) {
        const cards = document.getElementById('leaveStatsCards');
        const inlineSummary = document.getElementById('leaveStatsInlineSummary');
        const toggleText = document.getElementById('toggleLeaveStatsText');
        const toggleIcon = document.getElementById('toggleLeaveStatsIcon');
        if (!cards || !inlineSummary || !toggleText || !toggleIcon) return;

        if (collapsed) {
            cards.classList.add('hidden');
            inlineSummary.classList.remove('hidden');
            toggleText.textContent = 'Tampilkan Ringkasan';
            toggleIcon.style.transform = 'rotate(180deg)';
        } else {
            cards.classList.remove('hidden');
            inlineSummary.classList.add('hidden');
            toggleText.textContent = 'Tutup Ringkasan';
            toggleIcon.style.transform = 'rotate(0deg)';
        }
    }

    function toggleLeaveStatsCards() {
        const cards = document.getElementById('leaveStatsCards');
        const willCollapse = !cards.classList.contains('hidden');
        localStorage.setItem('azra_leave_stats_collapsed', willCollapse ? '1' : '0');
        applyLeaveStatsState(willCollapse);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const isCollapsed = localStorage.getItem('azra_leave_stats_collapsed') === '1';
        applyLeaveStatsState(isCollapsed);
    });

    function openRejectModal(leaveId, level) {
        const form = document.getElementById('rejectForm');
        form.action = `/dashboard/cuti/${leaveId}/tolak-l${level}`;
        document.getElementById('rejectModal').classList.remove('hidden');
    }
    function closeRejectModal() {
        document.getElementById('rejectModal').classList.add('hidden');
    }

    (function () {
        const form = document.getElementById('leaveSearchForm');
        const input = document.getElementById('leaveSearchInput');
        const clearBtn = document.getElementById('leaveSearchClear');
        const spinner = document.getElementById('leaveSearchSpinner');
        const hint = document.getElementById('leaveSearchHint');
        const containerId = 'leavesListContainer';
        if (!form || !input) return;

        let debounceTimer = null;
        let activeController = null;
        let lastFetchedQuery = input.value.trim();

        function toggleClearAndHint(val) {
            if (clearBtn) clearBtn.classList.toggle('hidden', val.length === 0 || !spinner.classList.contains('hidden'));
            if (hint) hint.classList.toggle('hidden', val.length === 0 || val.length >= 2);
        }

        async function runSearch(query) {
            if (query === lastFetchedQuery) return;
            if (activeController) activeController.abort();
            activeController = new AbortController();

            const url = new URL(form.action, window.location.origin);
            const statusInput = form.querySelector('input[name="status"]');
            if (statusInput && statusInput.value) url.searchParams.set('status', statusInput.value);
            if (query.length >= 2) url.searchParams.set('search', query);

            const container = document.getElementById(containerId);
            if (spinner) spinner.classList.remove('hidden');
            if (clearBtn) clearBtn.classList.add('hidden');
            if (container) container.classList.add('opacity-60');

            try {
                const res = await fetch(url.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: activeController.signal,
                });
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const next = doc.getElementById(containerId);
                if (next && container) {
                    container.innerHTML = next.innerHTML;
                    lastFetchedQuery = query;
                    window.history.replaceState({}, '', url.toString());
                }
            } catch (err) {
                if (err.name !== 'AbortError') console.error(err);
            } finally {
                if (spinner) spinner.classList.add('hidden');
                if (container) container.classList.remove('opacity-60');
                toggleClearAndHint(input.value.trim());
            }
        }

        input.addEventListener('input', function () {
            const val = input.value.trim();
            toggleClearAndHint(val);
            clearTimeout(debounceTimer);
            if (val.length === 1) return;
            debounceTimer = setTimeout(() => runSearch(val), 400);
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            clearTimeout(debounceTimer);
            const val = input.value.trim();
            if (val.length === 1) {
                toggleClearAndHint(val);
                return;
            }
            runSearch(val);
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                input.value = '';
                toggleClearAndHint('');
                clearTimeout(debounceTimer);
                runSearch('');
                input.focus();
            });
        }
    })();
</script>
@endsection
