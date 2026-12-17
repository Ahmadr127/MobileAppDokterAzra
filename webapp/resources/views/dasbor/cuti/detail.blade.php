@extends('tata-letak.dasbor')

@section('title', 'Detail Pengajuan Cuti')
@section('page_title', 'Detail Pengajuan Cuti Dokter')

@section('content')
@php
    $doctorName = $leave->doctor->full_name ?? 'Dokter';
    $activeStep = $leave->activeApprovalStep();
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
            @can('approve', $leave)
                <form action="{{ route('dashboard.leaves.approve', $leave->id) }}" method="POST"
                    data-confirm="Apakah Anda yakin ingin menyetujui pengajuan cuti untuk {{ $doctorName }}?"
                    data-confirm-title="Konfirmasi Persetujuan ({{ $activeStep?->role_name ?? 'Tahap Aktif' }})"
                    data-confirm-btn="Ya, Setuju"
                    data-confirm-cancel="Tidak">
                    @csrf
                    <button type="submit" class="h-9 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-2xs cursor-pointer inline-flex items-center gap-1.5 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Setuju</span>
                    </button>
                </form>
                <button type="button" onclick="openDetailRejectModal('{{ $leave->id }}')"
                    class="h-9 px-4 bg-white border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold rounded-xl text-xs cursor-pointer inline-flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    <span>Tolak</span>
                </button>
            @endcan

            @can('printLetter', $leave)
                <a href="{{ route('dashboard.leaves.letter', $leave->id) }}" target="_blank" rel="noopener"
                    class="h-9 px-4 bg-azra-pine hover:bg-azra-dark text-white font-bold rounded-xl text-xs shadow-2xs inline-flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span>Cetak PDF Cuti</span>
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

    <!-- Detail Pengajuan Cuti -->
    <div class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-200">
            <!-- Identitas Pemohon -->
            <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="min-w-0">
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 truncate">{{ $doctorName }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $leave->doctor->specialty ?? '-' }}
                        @if($leave->doctor?->ksm_name)
                            <span class="mx-1 text-slate-300">&bull;</span>
                            <span class="font-semibold text-azra-pine">{{ $leave->doctor->ksm_name }}</span>
                        @endif
                    </p>
                </div>

                @php
                    $hideDirekturStep = (Auth::user()?->isManajer() ?? false)
                        && !(Auth::user()?->isAdmin() ?? false)
                        && !(Auth::user()?->isDirektur() ?? false);
                @endphp
                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                    @if($leave->status === 'dibatalkan')
                        <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-bold">Dibatalkan</span>
                    @else
                        @foreach($leave->approvals as $step)
                            @continue($step->status === 'skipped')
                            @continue($hideDirekturStep && strtolower($step->role?->name ?? $step->role_name) === 'direktur')
                            @if($step->status === 'approved')
                                <span class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200/70 text-[11px] font-bold">{{ $step->role_name }}: Disetujui</span>
                            @elseif($step->status === 'rejected')
                                <span class="px-2.5 py-1 rounded-md bg-rose-50 text-rose-700 border border-rose-200/70 text-[11px] font-bold">{{ $step->role_name }}: Ditolak</span>
                            @elseif($leave->status === 'pending' && $step->step_order === $leave->current_step_order)
                                <span class="px-2.5 py-1 rounded-md bg-amber-50 text-amber-700 border border-amber-200/70 text-[11px] font-bold">{{ $step->role_name }}: Proses</span>
                            @else
                                <span class="px-2.5 py-1 rounded-md bg-slate-50 text-slate-500 border border-slate-200 text-[11px] font-bold">{{ $step->role_name }}: -</span>
                            @endif
                        @endforeach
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
                    <dt class="text-xs font-semibold text-slate-500">Dokter Ketua KSM</dt>
                    <dd class="sm:col-span-2">
                        @if($leave->doctor?->is_ksm_chair)
                            <div class="font-semibold text-slate-900">{{ $doctorName }}</div>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded bg-azra-mint text-azra-pine text-[11px] font-bold">Pemohon adalah Ketua {{ $leave->doctor->ksm_name }}</span>
                        @elseif(isset($ksmChairDoctor) && $ksmChairDoctor)
                            <div class="font-semibold text-slate-900">{{ $ksmChairDoctor->full_name }}</div>
                            <div class="text-xs text-slate-500">Ketua {{ $ksmChairDoctor->ksm_name }}</div>
                        @else
                            <div class="font-semibold text-slate-500">-</div>
                        @endif
                    </dd>
                </div>

                @php
                    $igdRep = $leave->effectiveIgdReplacementDoctor();
                    $visiteRep = $leave->effectiveVisiteReplacementDoctor();
                @endphp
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
                    <dt class="text-xs font-semibold text-slate-500">Dokter Pengganti IGD</dt>
                    <dd class="sm:col-span-2">
                        <div class="font-semibold text-slate-900">{{ $igdRep->full_name ?? '-' }}</div>
                        @if($igdRep?->specialty)
                            <div class="text-xs text-slate-500">{{ $igdRep->specialty }}</div>
                        @endif
                    </dd>
                </div>

                <div class="px-5 sm:px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-1 sm:gap-4">
                    <dt class="text-xs font-semibold text-slate-500">Dokter Pengganti Visite</dt>
                    <dd class="sm:col-span-2">
                        <div class="font-semibold text-slate-900">{{ $visiteRep->full_name ?? '-' }}</div>
                        @if($visiteRep?->specialty)
                            <div class="text-xs text-slate-500">{{ $visiteRep->specialty }}</div>
                        @endif
                    </dd>
                </div>

            </dl>

            <!-- Riwayat Tahapan Persetujuan Dinamis -->
            <div class="p-5 sm:p-6 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Alur & Riwayat Persetujuan</h3>
                    @if($leave->workflow)
                        <span class="text-[11px] font-semibold text-slate-500">Workflow: {{ $leave->workflow->name }}</span>
                    @endif
                </div>
                <div class="divide-y divide-slate-100 border border-slate-200/80 rounded-xl overflow-hidden">
                    @if($leave->status === 'dibatalkan')
                        <div class="px-4 py-3 flex items-start justify-between gap-3 bg-white">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="w-7 h-7 rounded-full bg-slate-100 text-slate-600 inline-flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-900">
                                        Pengajuan Dibatalkan oleh Dokter
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        Oleh <span class="font-semibold text-slate-700">{{ $doctorName }}</span>
                                        @if($leave->reviewed_at || $leave->updated_at)
                                            · {{ ($leave->reviewed_at ?? $leave->updated_at)->translatedFormat('d M Y H:i') }} WIB
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200">
                                Dibatalkan
                            </span>
                        </div>
                    @endif
                    @foreach($leave->approvals as $step)
                        @continue($step->status === 'skipped')
                        @php
                            $isActive = $leave->status === 'pending' && $step->step_order === $leave->current_step_order;
                        @endphp
                        <div class="px-4 py-3 flex items-start justify-between gap-3 bg-white">
                            <div class="flex items-start gap-3 min-w-0">
                                @if($step->status === 'approved')
                                    <span class="w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 inline-flex items-center justify-center shrink-0 mt-0.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7"></path></svg>
                                    </span>
                                @elseif($step->status === 'rejected')
                                    <span class="w-7 h-7 rounded-full bg-rose-100 text-rose-700 inline-flex items-center justify-center shrink-0 mt-0.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </span>
                                @elseif($isActive)
                                    <span class="w-7 h-7 rounded-full bg-amber-100 text-amber-700 inline-flex items-center justify-center shrink-0 mt-0.5 font-extrabold text-xs">
                                        {{ $step->step_order }}
                                    </span>
                                @else
                                    <span class="w-7 h-7 rounded-full bg-slate-100 text-slate-500 inline-flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs">
                                        {{ $step->step_order }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-900">
                                        Tahap {{ $step->step_order }} · {{ $step->role_name }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        @if($step->actor)
                                            Oleh <span class="font-semibold text-slate-700">{{ $step->actor->name }}</span>
                                            @if($step->acted_at)
                                                · {{ $step->acted_at->translatedFormat('d M Y H:i') }}
                                            @endif
                                        @elseif($isActive)
                                            Menunggu keputusan dari role {{ $step->role_name }}
                                        @else
                                            Belum diproses
                                        @endif
                                    </div>
                                    @if($step->note)
                                        <p class="text-[11px] text-rose-600 italic mt-1 break-words [overflow-wrap:anywhere]">"{{ $step->note }}"</p>
                                    @endif
                                </div>
                            </div>
                            <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-md
                                {{ $step->status === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70' : ($step->status === 'rejected' ? 'bg-rose-50 text-rose-700 border border-rose-200/70' : ($isActive ? 'bg-amber-50 text-amber-700 border border-amber-200/70' : 'bg-slate-50 text-slate-500 border border-slate-200')) }}">
                                {{ $step->status === 'approved' ? 'Disetujui' : ($step->status === 'rejected' ? 'Ditolak' : ($isActive ? 'Proses' : 'Menunggu')) }}
                            </span>
                        </div>
                    @endforeach
                </div>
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
            <div class="flex items-center justify-between mb-1">
                <label class="block text-xs font-bold text-slate-700">Catatan Penolakan (Wajib)</label>
                <span class="text-[10px] font-semibold text-slate-400 tabular-nums"><span id="detailRejectNoteCount">0</span>/500</span>
            </div>
            <textarea id="detailRejectNoteInput" name="reviewer_note" required minlength="5" maxlength="500" rows="3" placeholder="Tuliskan alasan penolakan..."
                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
            <p class="text-[10px] text-slate-400 mt-1">Minimal 5 karakter, maksimal 500 karakter.</p>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeDetailRejectModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-2xs cursor-pointer">Konfirmasi Tolak</button>
        </div>
    </form>
</x-forms.modal>

<script>
    function openDetailRejectModal(leaveId) {
        const form = document.getElementById('detailRejectForm');
        const noteInput = document.getElementById('detailRejectNoteInput');
        const noteCount = document.getElementById('detailRejectNoteCount');
        form.action = `/dashboard/cuti/${leaveId}/reject`;
        if (noteInput) noteInput.value = '';
        if (noteCount) noteCount.textContent = '0';
        document.getElementById('detailRejectModal').classList.remove('hidden');
    }
    document.getElementById('detailRejectNoteInput')?.addEventListener('input', function () {
        const noteCount = document.getElementById('detailRejectNoteCount');
        if (noteCount) noteCount.textContent = String(this.value.length);
    });
    function closeDetailRejectModal() {
        document.getElementById('detailRejectModal').classList.add('hidden');
    }
</script>
@endsection
