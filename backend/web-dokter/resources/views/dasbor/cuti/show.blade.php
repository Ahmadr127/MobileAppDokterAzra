@extends('tata-letak.dasbor')

@section('title', 'Detail Pengajuan Cuti')
@section('page_title', 'Detail Pengajuan Cuti Dokter')

@section('content')
@php
    $rejectedByManager = $leave->status === 'ditolak' && !$leave->level_1_approved_at;
    $rejectedByDirector = $leave->status === 'ditolak' && (bool) $leave->level_1_approved_at;
    $doctorName = $leave->doctor->full_name ?? 'Dokter';
    $initials = collect(explode(' ', preg_replace('/^(dr\.?|prof\.?)\s+/i', '', $doctorName)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: 'DR';
@endphp

<div class="space-y-5">
    <!-- Top Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('dashboard.leaves.index') }}"
            class="h-9 px-3 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-xs font-bold inline-flex items-center gap-1.5 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            <span>Kembali ke Daftar Cuti</span>
        </a>

        <div class="flex flex-wrap items-center gap-2">
            @can('approveL1', $leave)
                <form action="{{ route('dashboard.leaves.approve-l1', $leave->id) }}" method="POST"
                    data-confirm="Apakah Anda yakin ingin menyetujui pengajuan cuti untuk {{ $doctorName }}?"
                    data-confirm-title="Konfirmasi Persetujuan Manajer"
                    data-confirm-btn="Ya, Setuju"
                    data-confirm-cancel="Tidak">
                    @csrf
                    <button type="submit" class="h-9 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-2xs cursor-pointer inline-flex items-center gap-1.5 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Setuju</span>
                    </button>
                </form>
                <button type="button" onclick="openDetailRejectModal('{{ $leave->id }}', '1')"
                    class="h-9 px-4 bg-white border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold rounded-xl text-xs cursor-pointer inline-flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    <span>Tolak</span>
                </button>
            @endcan

            @can('approveL2', $leave)
                <form action="{{ route('dashboard.leaves.approve-l2', $leave->id) }}" method="POST"
                    data-confirm="Apakah Anda yakin ingin menyetujui final pengajuan cuti untuk {{ $doctorName }}?"
                    data-confirm-title="Konfirmasi Persetujuan Direktur"
                    data-confirm-btn="Ya, Setuju"
                    data-confirm-cancel="Tidak">
                    @csrf
                    <button type="submit" class="h-9 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-2xs cursor-pointer inline-flex items-center gap-1.5 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Setuju</span>
                    </button>
                </form>
                <button type="button" onclick="openDetailRejectModal('{{ $leave->id }}', '2')"
                    class="h-9 px-4 bg-white border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold rounded-xl text-xs cursor-pointer inline-flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    <span>Tolak</span>
                </button>
            @endcan

            @can('printLetter', $leave)
                <a href="{{ route('dashboard.leaves.letter', $leave->id) }}"
                    class="h-9 px-4 bg-azra-pine hover:bg-azra-dark text-white font-bold rounded-xl text-xs shadow-2xs inline-flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span>Cetak Surat Cuti</span>
                </a>
            @endcan

            @can('delete', $leave)
                <form action="{{ route('dashboard.leaves.destroy', $leave->id) }}" method="POST"
                    data-confirm="Apakah Anda yakin ingin menghapus data pengajuan cuti ini?"
                    data-confirm-title="Konfirmasi Hapus Cuti"
                    data-confirm-btn="Ya, Hapus"
                    data-confirm-cancel="Tidak"
                    data-confirm-danger="true">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        title="Hapus Pengajuan Cuti"
                        aria-label="Hapus Pengajuan Cuti"
                        class="h-9 px-3.5 bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold rounded-xl text-xs cursor-pointer inline-flex items-center gap-1.5 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        <span>Hapus</span>
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <!-- Layout 2 Kolom Sejajar (Tanpa Card Dalam Card) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
        <!-- Kolom Kiri (2/3): Rincian Pengajuan Cuti -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 divide-y divide-slate-200">
            <!-- Identitas Pemohon -->
            <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-11 h-11 rounded-xl bg-azra-mint text-azra-pine font-extrabold text-sm flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900 truncate">{{ $doctorName }}</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ $leave->doctor->specialty ?? '-' }}
                            @if($leave->doctor?->doctor_code)
                                · <span class="font-mono font-semibold text-slate-700">{{ $leave->doctor->doctor_code }}</span>
                            @endif
                            · Sisa Kuota: <span class="font-bold text-azra-pine tabular-nums">{{ $leave->doctor->annual_leave_quota ?? 0 }} hari</span>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                    @if($leave->level_1_approved_at)
                        <span class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[11px] font-bold">Manajer: Disetujui</span>
                    @elseif($rejectedByManager)
                        <span class="px-2.5 py-1 rounded-md bg-rose-50 text-rose-700 border border-rose-200/70 text-[11px] font-bold">Manajer: Ditolak</span>
                    @else
                        <span class="px-2.5 py-1 rounded-md bg-amber-50 text-amber-700 border border-amber-200/70 text-[11px] font-bold">Manajer: Menunggu</span>
                    @endif

                    @if(!$rejectedByManager)
                        @if($leave->level_2_approved_at)
                            <span class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[11px] font-bold">Direktur: Disetujui</span>
                        @elseif($rejectedByDirector)
                            <span class="px-2.5 py-1 rounded-md bg-rose-50 text-rose-700 border border-rose-200/70 text-[11px] font-bold">Direktur: Ditolak</span>
                        @elseif($leave->status === 'pending' && $leave->approval_stage === 'level_2_review')
                            <span class="px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 border border-blue-200/70 text-[11px] font-bold">Direktur: Menunggu</span>
                        @else
                            <span class="px-2.5 py-1 rounded-md bg-slate-50 text-slate-500 border border-slate-200 text-[11px] font-bold">Direktur: -</span>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Baris Rincian Terstruktur (Key-Value Bersih) -->
            <dl class="divide-y divide-slate-100 text-xs sm:text-sm">
                <div class="px-5 sm:px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500">Periode & Durasi Cuti</dt>
                    <dd class="sm:col-span-2 font-bold text-slate-900">
                        {{ $leave->start_date->translatedFormat('d F Y') }} – {{ $leave->end_date->translatedFormat('d F Y') }}
                        <span class="inline-block ml-1.5 px-2 py-0.5 rounded bg-azra-mint text-azra-pine text-[11px] font-bold tabular-nums">{{ $leave->duration_days }} Hari Kerja</span>
                    </dd>
                </div>

                <div class="px-5 sm:px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500">Alasan Cuti</dt>
                    <dd class="sm:col-span-2 text-slate-800">
                        <span class="font-bold uppercase text-slate-900">{{ $leave->leave_reason_category }}</span>
                        @if($leave->custom_leave_reason)
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $leave->custom_leave_reason }}</p>
                        @endif
                    </dd>
                </div>

                <div class="px-5 sm:px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500">Dokter Pengganti Poli</dt>
                    <dd class="sm:col-span-2">
                        <div class="font-semibold text-slate-900">{{ $leave->poliReplacementDoctor->full_name ?? '-' }}</div>
                        @if($leave->poliReplacementDoctor?->specialty)
                            <div class="text-xs text-slate-500">{{ $leave->poliReplacementDoctor->specialty }}</div>
                        @endif
                    </dd>
                </div>

                <div class="px-5 sm:px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500">Dokter Pengganti IGD & Visite</dt>
                    <dd class="sm:col-span-2">
                        <div class="font-semibold text-slate-900">{{ $leave->igdVisiteReplacementDoctor->full_name ?? '-' }}</div>
                        @if($leave->igdVisiteReplacementDoctor?->specialty)
                            <div class="text-xs text-slate-500">{{ $leave->igdVisiteReplacementDoctor->specialty }}</div>
                        @endif
                    </dd>
                </div>

                <div class="px-5 sm:px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500">Berkas Bukti / Lampiran</dt>
                    <dd class="sm:col-span-2">
                        @if($leave->attachments->count() > 0)
                            <div class="space-y-1.5">
                                @foreach($leave->attachments as $att)
                                <a href="{{ route('dashboard.leaves.attachment', $leave->id) }}" target="_blank"
                                    class="inline-flex items-center gap-2 text-xs font-bold text-azra-pine hover:underline">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                                    <span class="truncate">{{ $att->file_name }}</span>
                                    <span class="text-[11px] font-semibold text-slate-400">↗</span>
                                </a>
                                @endforeach
                            </div>
                        @else
                            <span class="text-xs text-slate-400 italic">Tidak ada berkas lampiran</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </div>

        <!-- Kolom Kanan (1/3): Timeline Persetujuan Vertikal dengan Ikon -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 sm:p-6">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-5">Alur Persetujuan</h3>

            <ol class="relative space-y-6">
                <!-- Langkah 1: Pengajuan Dikirim -->
                <li class="relative flex items-start gap-3.5">
                    <span class="absolute left-3.5 top-8 -bottom-6 w-px bg-slate-200" aria-hidden="true"></span>
                    <span class="relative z-10 w-7 h-7 rounded-full bg-azra-mint text-azra-pine flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                    </span>
                    <div class="min-w-0 pt-0.5">
                        <div class="text-xs font-bold text-slate-800">Pengajuan Dikirim</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $doctorName }}</div>
                        <div class="text-[11px] text-slate-400 tabular-nums mt-0.5">
                            {{ $leave->submitted_at ? $leave->submitted_at->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                        </div>
                    </div>
                </li>

                <!-- Langkah 2: Persetujuan Manajer (L1) -->
                <li class="relative flex items-start gap-3.5">
                    @if(!$rejectedByManager)
                        <span class="absolute left-3.5 top-8 -bottom-6 w-px bg-slate-200" aria-hidden="true"></span>
                    @endif

                    @if($leave->level_1_approved_at)
                        <span class="relative z-10 w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7"></path></svg>
                        </span>
                    @elseif($rejectedByManager)
                        <span class="relative z-10 w-7 h-7 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </span>
                    @else
                        <span class="relative z-10 w-7 h-7 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </span>
                    @endif

                    <div class="min-w-0 pt-0.5 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-800">Manajer (L1)</span>
                            @if($leave->level_1_approved_at)
                                <span class="text-[10px] font-bold text-emerald-700">Disetujui</span>
                            @elseif($rejectedByManager)
                                <span class="text-[10px] font-bold text-rose-600">Ditolak</span>
                            @else
                                <span class="text-[10px] font-bold text-amber-700">Menunggu</span>
                            @endif
                        </div>

                        @if($leave->level_1_approved_at)
                            <div class="text-[11px] text-slate-600 mt-0.5">{{ $leave->level1Approver->name ?? 'Manajer' }}</div>
                            <div class="text-[11px] text-slate-400 tabular-nums mt-0.5">{{ $leave->level_1_approved_at->translatedFormat('d M Y, H:i') }} WIB</div>
                        @elseif($rejectedByManager)
                            <div class="text-[11px] text-slate-600 mt-0.5">{{ $leave->rejector->name ?? 'Manajer' }}</div>
                            <div class="text-[11px] text-slate-400 tabular-nums mt-0.5">{{ $leave->reviewed_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB</div>
                            @if($leave->reviewer_note)
                                <p class="mt-2 pl-2.5 border-l-2 border-rose-300 text-xs text-rose-700 leading-relaxed">
                                    "{{ $leave->reviewer_note }}"
                                </p>
                            @endif
                        @else
                            <div class="text-[11px] text-slate-500 mt-0.5">Menunggu tinjauan administratif.</div>
                        @endif
                    </div>
                </li>

                <!-- Langkah 3: Persetujuan Direktur (L2) — Disembunyikan bila sudah ditolak Manajer -->
                @if(!$rejectedByManager)
                <li class="relative flex items-start gap-3.5">
                    @if($leave->level_2_approved_at)
                        <span class="relative z-10 w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7"></path></svg>
                        </span>
                    @elseif($rejectedByDirector)
                        <span class="relative z-10 w-7 h-7 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </span>
                    @elseif($leave->status === 'pending' && $leave->approval_stage === 'level_2_review')
                        <span class="relative z-10 w-7 h-7 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </span>
                    @else
                        <span class="relative z-10 w-7 h-7 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </span>
                    @endif

                    <div class="min-w-0 pt-0.5 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-800">Direktur (L2 Final)</span>
                            @if($leave->level_2_approved_at)
                                <span class="text-[10px] font-bold text-emerald-700">Disetujui</span>
                            @elseif($rejectedByDirector)
                                <span class="text-[10px] font-bold text-rose-600">Ditolak</span>
                            @elseif($leave->status === 'pending' && $leave->approval_stage === 'level_2_review')
                                <span class="text-[10px] font-bold text-blue-700">Menunggu</span>
                            @else
                                <span class="text-[10px] font-semibold text-slate-400">Menunggu L1</span>
                            @endif
                        </div>

                        @if($leave->level_2_approved_at)
                            <div class="text-[11px] text-slate-600 mt-0.5">{{ $leave->level2Approver->name ?? 'Direktur' }}</div>
                            <div class="text-[11px] text-slate-400 tabular-nums mt-0.5">{{ $leave->level_2_approved_at->translatedFormat('d M Y, H:i') }} WIB</div>
                        @elseif($rejectedByDirector)
                            <div class="text-[11px] text-slate-600 mt-0.5">{{ $leave->rejector->name ?? 'Direktur' }}</div>
                            <div class="text-[11px] text-slate-400 tabular-nums mt-0.5">{{ $leave->reviewed_at?->translatedFormat('d M Y, H:i') ?? '-' }} WIB</div>
                            @if($leave->reviewer_note)
                                <p class="mt-2 pl-2.5 border-l-2 border-rose-300 text-xs text-rose-700 leading-relaxed">
                                    "{{ $leave->reviewer_note }}"
                                </p>
                            @endif
                        @elseif($leave->status === 'pending' && $leave->approval_stage === 'level_2_review')
                            <div class="text-[11px] text-slate-500 mt-0.5">Menunggu persetujuan final Direktur.</div>
                        @else
                            <div class="text-[11px] text-slate-400 mt-0.5">Diproses setelah persetujuan Manajer.</div>
                        @endif
                    </div>
                </li>
                @endif
            </ol>
        </div>
    </div>
</div>

<!-- Modal Penolakan Cuti -->
<x-forms.modal id="detailRejectModal" title="Alasan Penolakan Pengajuan Cuti" subtitle="Catatan penolakan wajib diisi untuk menginformasikan alasan ke dokter pemohon." max-width="max-w-md">
    <form id="detailRejectForm" method="POST" class="space-y-4"
        data-confirm="Apakah Anda yakin ingin menolak pengajuan cuti ini?"
        data-confirm-title="Konfirmasi Penolakan Cuti"
        data-confirm-btn="Ya, Tolak Cuti"
        data-confirm-cancel="Tidak"
        data-confirm-danger="true">
        @csrf
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Penolakan (Wajib)</label>
            <textarea name="reviewer_note" required rows="3" placeholder="Tuliskan alasan penolakan..."
                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeDetailRejectModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-2xs cursor-pointer">Konfirmasi Tolak</button>
        </div>
    </form>
</x-forms.modal>

<script>
    function openDetailRejectModal(leaveId, level) {
        const form = document.getElementById('detailRejectForm');
        form.action = `/dashboard/cuti/${leaveId}/tolak-l${level}`;
        document.getElementById('detailRejectModal').classList.remove('hidden');
    }
    function closeDetailRejectModal() {
        document.getElementById('detailRejectModal').classList.add('hidden');
    }
</script>
@endsection
