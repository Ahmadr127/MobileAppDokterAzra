@extends('tata-letak.dokter')

@section('title', 'Beranda')
@section('header_title', $doctor->full_name)

@section('content')
<div class="space-y-6">
    @if(isset($replacementAssignments) && $replacementAssignments->isNotEmpty())
    <!-- NOTIFIKASI PENUNJUKAN DOKTER PENGGANTI CUTI -->
    <section>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-slate-800">Pemberitahuan Dokter Pengganti Cuti</h3>
            <span class="bg-azra-mint text-azra-pine border border-azra-pine/20 text-xs font-bold px-2.5 py-0.5 rounded-full tabular-nums shrink-0">
                {{ $replacementAssignments->count() }} Jadwal
            </span>
        </div>

        <div class="space-y-2.5">
            @foreach($replacementAssignments as $assignment)
            @php
                $assignedRoles = [];
                if ((int) $assignment->poli_replacement_doctor_id === $doctor->id) {
                    $assignedRoles[] = 'Pengganti Poli';
                }
                if ((int) $assignment->igd_replacement_doctor_id === $doctor->id) {
                    $assignedRoles[] = 'Pengganti IGD';
                }
                if ((int) $assignment->visite_replacement_doctor_id === $doctor->id) {
                    $assignedRoles[] = 'Pengganti Visite';
                }
                if (
                    (int) $assignment->igd_visite_replacement_doctor_id === $doctor->id
                    && empty($assignment->igd_replacement_doctor_id)
                    && empty($assignment->visite_replacement_doctor_id)
                ) {
                    $assignedRoles[] = 'Pengganti IGD & Visite';
                }
            @endphp
            <div class="bg-white p-4 rounded-2xl border border-azra-pine/25 border-l-4 border-l-azra-pine shadow-2xs space-y-2">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-slate-800 truncate">{{ $assignment->doctor->full_name ?? 'Dokter RS Azra' }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $assignment->start_date->translatedFormat('d M') }} – {{ $assignment->end_date->translatedFormat('d M Y') }}
                            <span class="mx-1 text-slate-300">&bull;</span>
                            <span class="font-semibold text-azra-pine">{{ $assignment->duration_days }} Hari</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0 {{ $assignment->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $assignment->status === 'disetujui' ? 'Disetujui' : 'Menunggu Persetujuan' }}
                    </span>
                </div>
                @if(!empty($assignedRoles))
                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                    @foreach($assignedRoles as $roleLabel)
                        <span class="px-2 py-0.5 rounded-md bg-azra-mint text-azra-pine text-[11px] font-bold border border-azra-pine/15">
                            {{ $roleLabel }}
                        </span>
                    @endforeach
                </div>
                @endif
            </div>
            @endforeach
        </div>
    </section>
    @endif

    @if($canApproveKsm)
    <!-- APPROVAL CUTI ANGGOTA KSM (Khusus Ketua KSM) -->
    <section>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-slate-800">Approval Cuti Anggota {{ $doctor->ksm_name }}</h3>
            <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-0.5 rounded-full tabular-nums shrink-0">
                {{ $ksmPendingLeaves->count() }} Menunggu
            </span>
        </div>

        <div class="space-y-3">
            @forelse($ksmPendingLeaves as $leave)
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-slate-800 truncate">{{ $leave->doctor->full_name }}</div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $leave->start_date->translatedFormat('d M') }} – {{ $leave->end_date->translatedFormat('d M Y') }}
                            <span class="mx-1 text-slate-300">&bull;</span>
                            <span class="font-semibold text-azra-pine">{{ $leave->duration_days }} Hari</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 shrink-0">
                        Menunggu Ketua KSM
                    </span>
                </div>

                <div class="text-xs text-slate-600">
                    <span class="text-slate-400">Alasan:</span>
                    <span class="font-semibold text-slate-800">{{ $leave->custom_leave_reason ?? ucfirst($leave->leave_reason_category) }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 p-2.5 bg-slate-50 rounded-xl border border-slate-200/70 text-[11px]">
                    <div>
                        <span class="text-slate-400 block">Pengganti Poli</span>
                        <span class="font-semibold text-slate-700">{{ $leave->poliReplacementDoctor->full_name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Pengganti IGD</span>
                        <span class="font-semibold text-slate-700">{{ $leave->effectiveIgdReplacementDoctor()?->full_name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Pengganti Visite</span>
                        <span class="font-semibold text-slate-700">{{ $leave->effectiveVisiteReplacementDoctor()?->full_name ?? '-' }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <form action="{{ route('leaves.ksm-approve', $leave->id) }}" method="POST"
                        data-confirm="Setujui pengajuan cuti {{ $leave->doctor->full_name }}?"
                        data-confirm-title="Setujui Cuti Anggota KSM"
                        data-confirm-btn="Ya, Setujui"
                        data-confirm-cancel="Batal">
                        @csrf
                        <button type="submit" class="w-full py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs cursor-pointer inline-flex items-center justify-center gap-1.5 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>Setuju</span>
                        </button>
                    </form>
                    <button type="button" onclick="openKsmRejectModal('{{ $leave->id }}', '{{ addslashes($leave->doctor->full_name) }}')"
                        class="w-full py-2 px-3 rounded-xl bg-white border border-rose-300 text-rose-600 hover:bg-rose-50 font-bold text-xs cursor-pointer inline-flex items-center justify-center gap-1.5 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        <span>Tolak</span>
                    </button>
                </div>
            </div>
            @empty
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 text-center text-xs text-slate-400">
                Tidak ada pengajuan cuti anggota {{ $doctor->ksm_name }} yang menunggu persetujuan.
            </div>
            @endforelse
        </div>
    </section>
    @endif

    <!-- KARTU MENUNGGU PERSETUJUAN -->
    <section>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-slate-800">Menunggu Persetujuan</h3>
            <span class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-0.5 rounded-full tabular-nums shrink-0">
                {{ $myPendingLeaves->count() }} Menunggu
            </span>
        </div>

        <div class="space-y-2.5">
            @forelse($myPendingLeaves as $pendingLeave)
            <div class="bg-white p-4 rounded-2xl border border-azra-pine/25 border-l-4 border-l-azra-pine shadow-2xs space-y-2">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-slate-800 truncate">
                            {{ $pendingLeave->custom_leave_reason ?? ucfirst($pendingLeave->leave_reason_category) }}
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            {{ $pendingLeave->start_date->translatedFormat('d M') }} – {{ $pendingLeave->end_date->translatedFormat('d M Y') }}
                            <span class="mx-1 text-slate-300">&bull;</span>
                            <span class="font-semibold text-azra-pine">{{ $pendingLeave->duration_days }} Hari</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold shrink-0 bg-amber-100 text-amber-800">
                        Menunggu Persetujuan
                    </span>
                </div>

                @php($visibleSteps = $pendingLeave->approvals->where('status', '!=', 'skipped'))
                @if($visibleSteps->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                    @foreach($visibleSteps as $step)
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold border {{ $step->status === 'approved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80' : 'bg-azra-mint text-azra-pine border-azra-pine/15' }}">
                            {{ $step->role_name }}: {{ $step->status === 'approved' ? 'Sudah Disetujui' : 'Belum Disetujui' }}
                        </span>
                    @endforeach
                </div>
                @endif
            </div>
            @empty
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 text-center text-xs text-slate-400">
                Tidak ada pengajuan cuti yang sedang menunggu persetujuan.
            </div>
            @endforelse
        </div>
    </section>

    <!-- AKSI CEPAT: AJUKAN CUTI -->
    <section>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-slate-800">Aksi Cepat</h3>
            @if(($pendingLeaveCount ?? 0) > 0)
            <span class="bg-amber-100 text-amber-800 text-xs font-semibold px-2.5 py-0.5 rounded-full">
                {{ $pendingLeaveCount }} Menunggu Persetujuan
            </span>
            @endif
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <div class="flex items-start space-x-4">
                <div class="w-11 h-11 rounded-xl bg-azra-mint text-azra-pine flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="font-bold text-sm sm:text-base text-slate-800">Ajukan Cuti Praktik Dokter</h4>
                    <div class="mt-3 flex flex-wrap items-center gap-2.5">
                        <a href="{{ route('leaves.create') }}" class="bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl shadow-xs transition inline-flex items-center space-x-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            <span>Ajukan Cuti Sekarang</span>
                        </a>
                        <a href="{{ route('leaves.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs sm:text-sm px-4 py-2.5 rounded-xl transition inline-flex items-center space-x-1.5">
                            <span>Riwayat Cuti</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

@if($canApproveKsm)
<!-- Modal Penolakan KSM -->
<div id="ksmRejectModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden">
    <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl border border-slate-200 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-800">Tolak Pengajuan Cuti</h3>
            <p id="ksmRejectSubtitle" class="text-xs text-slate-500 mt-0.5"></p>
        </div>
        <form id="ksmRejectForm" method="POST" class="space-y-3">
            @csrf
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="ksmRejectNote" class="block text-xs font-bold text-slate-700">Alasan Penolakan <span class="text-rose-500">*</span></label>
                    <span class="text-[10px] font-semibold text-slate-400 tabular-nums"><span id="ksmRejectNoteCount">0</span>/500</span>
                </div>
                <textarea id="ksmRejectNote" name="reviewer_note" rows="3" required minlength="5" maxlength="500"
                    placeholder="Tuliskan alasan penolakan (minimal 5 karakter, maksimal 500 karakter)..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                <p class="text-[10px] text-slate-400 mt-1">Minimal 5 karakter, maksimal 500 karakter.</p>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeKsmRejectModal()" class="px-3.5 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold cursor-pointer">Kirim Penolakan</button>
            </div>
        </form>
    </div>
</div>
<script>
    function openKsmRejectModal(id, doctorName) {
        const form = document.getElementById('ksmRejectForm');
        const subtitle = document.getElementById('ksmRejectSubtitle');
        const note = document.getElementById('ksmRejectNote');
        const countEl = document.getElementById('ksmRejectNoteCount');
        if (form) form.action = `/cuti/${id}/ksm-reject`;
        if (subtitle) subtitle.textContent = `Pengajuan cuti atas nama ${doctorName}`;
        if (note) note.value = '';
        if (countEl) countEl.textContent = '0';
        document.getElementById('ksmRejectModal')?.classList.remove('hidden');
    }
    document.getElementById('ksmRejectNote')?.addEventListener('input', function () {
        const countEl = document.getElementById('ksmRejectNoteCount');
        if (countEl) countEl.textContent = String(this.value.length);
    });
    function closeKsmRejectModal() {
        document.getElementById('ksmRejectModal')?.classList.add('hidden');
    }
</script>
@endif
@endsection
