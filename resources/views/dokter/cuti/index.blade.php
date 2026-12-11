@extends('tata-letak.dokter')

@section('title', 'Riwayat Pengajuan Cuti')

@section('content')
<div class="space-y-4 pb-24">
    <!-- Sticky Header: Judul, Tombol Ajukan Cuti & Filter Chips -->
    <div class="sticky top-[calc(4rem+1px)] z-10 bg-azra-surface/95 backdrop-blur-sm -mx-4 sm:-mx-6 px-4 sm:px-6 pt-1 pb-3 space-y-3 border-b border-slate-200/70">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-base sm:text-lg font-bold text-slate-800">Riwayat Cuti</h2>
            <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full bg-azra-mint border border-azra-pine/20 text-azra-pine text-xs font-bold tabular-nums">
                <span>Cuti Terpakai: {{ $usedLeaveDays ?? 0 }} Hari</span>
            </span>
        </div>

        <!-- Filter Chips -->
        <div class="flex space-x-2 overflow-x-auto pb-0.5 scrollbar-none">
            <a href="{{ route('leaves.index') }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ !request('status') ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Semua ({{ $filterCounts['all'] ?? 0 }})
            </a>
            <a href="{{ route('leaves.index', ['status' => 'pending']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'pending' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Proses ({{ $filterCounts['pending'] ?? 0 }})
            </a>
            <a href="{{ route('leaves.index', ['status' => 'disetujui']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'disetujui' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Disetujui ({{ $filterCounts['disetujui'] ?? 0 }})
            </a>
            <a href="{{ route('leaves.index', ['status' => 'ditolak']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'ditolak' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Ditolak ({{ $filterCounts['ditolak'] ?? 0 }})
            </a>
            <a href="{{ route('leaves.index', ['status' => 'dibatalkan']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'dibatalkan' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Dibatalkan ({{ $filterCounts['dibatalkan'] ?? 0 }})
            </a>
        </div>
    </div>

    <!-- Leaves List -->
    <div class="space-y-3.5 pb-16">
        @forelse($leaves as $item)
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
            <div class="flex justify-between items-start gap-2">
                <div class="flex items-center space-x-2 text-slate-800">
                    <span class="p-1.5 rounded-lg bg-azra-mint text-azra-pine shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </span>
                    <div>
                        <p class="font-bold text-xs sm:text-sm">{{ $item->start_date->translatedFormat('d M') }} – {{ $item->end_date->translatedFormat('d M Y') }}</p>
                        <p class="text-[11px] text-slate-500">Durasi {{ $item->duration_days }} Hari</p>
                    </div>
                </div>
                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full shrink-0
                    {{ $item->status == 'disetujui' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($item->status == 'ditolak' ? 'bg-rose-50 text-rose-700 border border-rose-200' : ($item->status == 'dibatalkan' ? 'bg-slate-100 text-slate-600 border border-slate-200' : 'bg-amber-50 text-amber-700 border border-amber-200')) }}">
                    {{ $item->status == 'disetujui' ? 'Disetujui' : ($item->status == 'ditolak' ? 'Ditolak' : ($item->status == 'dibatalkan' ? 'Dibatalkan' : 'Proses')) }}
                </span>
            </div>

            @php
                $visibleSteps = $item->approvals->where('status', '!=', 'skipped');
            @endphp

            @if($visibleSteps->isNotEmpty())
            <div class="flex flex-wrap gap-1.5">
                @foreach($visibleSteps as $step)
                    @if($step->status === 'approved')
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-700 text-[11px] font-semibold">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>{{ $step->role_name }}: Sudah Disetujui</span>
                        </span>
                    @elseif($step->status === 'rejected')
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200/80 text-rose-700 text-[11px] font-semibold">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            <span>{{ $step->role_name }}: Ditolak</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-700 text-[11px] font-semibold">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <span>{{ $step->role_name }}: Belum Disetujui</span>
                        </span>
                    @endif
                @endforeach
            </div>
            @endif

            <div class="text-xs text-slate-700 break-words [overflow-wrap:anywhere]">
                <span class="text-slate-500">Alasan:</span>
                <span class="font-semibold text-slate-800">{{ $item->custom_leave_reason ?? ucfirst($item->leave_reason_category) }}</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 p-3 bg-slate-50 rounded-xl border border-slate-200/70 text-xs">
                <div>
                    <span class="text-slate-400 block text-[11px]">Pengganti Poli</span>
                    <span class="font-semibold text-slate-700">{{ $item->poliReplacementDoctor->full_name ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Pengganti IGD</span>
                    <span class="font-semibold text-slate-700">{{ $item->effectiveIgdReplacementDoctor()?->full_name ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Pengganti Visite</span>
                    <span class="font-semibold text-slate-700">{{ $item->effectiveVisiteReplacementDoctor()?->full_name ?? '-' }}</span>
                </div>
            </div>

            @if($item->reviewer_note)
            <div class="p-3 {{ $item->status === 'dibatalkan' ? 'bg-slate-100/80 border-slate-200' : 'bg-amber-50/60 border-amber-200/60' }} border rounded-xl text-xs text-slate-700 min-w-0">
                <span class="font-semibold {{ $item->status === 'dibatalkan' ? 'text-slate-700' : 'text-amber-800' }} block mb-0.5">
                    {{ $item->status === 'dibatalkan' ? 'Alasan Pembatalan' : 'Catatan Peninjau' }}
                </span>
                <p class="break-words [overflow-wrap:anywhere] leading-relaxed">{{ $item->reviewer_note }}</p>
            </div>
            @endif

            @can('cancel', $item)
            <div class="pt-1">
                <button type="button"
                    onclick="openCancelLeaveModal('{{ $item->id }}', '{{ $item->start_date->translatedFormat('d M Y') }}')"
                    class="w-full py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 font-bold text-xs inline-flex items-center justify-center space-x-1.5 cursor-pointer transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    <span>Batalkan Pengajuan</span>
                </button>
            </div>
            @endcan

            @can('printLetter', $item)
            <div class="pt-1">
                <a href="{{ route('leaves.letter', $item->id) }}" target="_blank" rel="noopener" class="w-full py-2 px-3 rounded-xl bg-azra-mint hover:bg-azra-pine hover:text-white text-azra-pine font-bold text-xs inline-flex items-center justify-center space-x-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span>Cetak Surat Cuti</span>
                </a>
            </div>
            @endcan
        </div>
        @empty
        <div class="text-center py-12 bg-white rounded-2xl border border-slate-200/80 text-slate-400 text-xs sm:text-sm">
            Belum ada riwayat pengajuan cuti.
        </div>
        @endforelse
    </div>

    <!-- Tombol Ajukan Cuti Baru di Bawah (di atas navbar bawah) -->
    <div class="fixed bottom-[4.75rem] left-1/2 -translate-x-1/2 max-w-2xl w-full px-4 sm:px-6 z-20 pointer-events-none">
        <a href="{{ route('leaves.create') }}" class="pointer-events-auto w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3.5 rounded-xl flex items-center justify-center space-x-2 shadow-lg shadow-azra-pine/25 transition active:scale-[0.99] text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
            <span>Ajukan Cuti Baru</span>
        </a>
    </div>
</div>

<!-- Modal Alasan Pembatalan Cuti -->
<div id="cancelLeaveModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden">
    <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl border border-slate-200 space-y-4">
        <div>
            <h3 class="text-sm font-bold text-slate-800">Batalkan Pengajuan Cuti</h3>
            <p id="cancelLeaveSubtitle" class="text-xs text-slate-500 mt-0.5"></p>
        </div>
        <form id="cancelLeaveForm" method="POST" class="space-y-3">
            @csrf
            @method('DELETE')
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="cancelReasonInput" class="block text-xs font-bold text-slate-700">Alasan Pembatalan <span class="text-rose-500">*</span></label>
                    <span class="text-[10px] font-semibold text-slate-400 tabular-nums"><span id="cancelReasonCount">0</span>/500</span>
                </div>
                <textarea id="cancelReasonInput" name="cancel_reason" rows="3" required minlength="5" maxlength="500"
                    placeholder="Tuliskan alasan pembatalan cuti (minimal 5 karakter, maksimal 500 karakter)..."
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                <p class="text-[10px] text-slate-400 mt-1">Minimal 5 karakter, maksimal 500 karakter.</p>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeCancelLeaveModal()" class="px-3.5 py-2 border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Tutup</button>
                <button type="submit" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold cursor-pointer">Ya, Batalkan Cuti</button>
            </div>
        </form>
    </div>
</div>

<script>
    const cancelReasonInput = document.getElementById('cancelReasonInput');
    const cancelReasonCount = document.getElementById('cancelReasonCount');

    function updateCancelReasonCounter() {
        if (cancelReasonInput && cancelReasonCount) {
            cancelReasonCount.textContent = String(cancelReasonInput.value.length);
        }
    }

    function openCancelLeaveModal(leaveId, dateLabel) {
        const form = document.getElementById('cancelLeaveForm');
        const subtitle = document.getElementById('cancelLeaveSubtitle');
        if (form) form.action = `/cuti/${leaveId}/batal`;
        if (subtitle) subtitle.textContent = `Pengajuan cuti tanggal ${dateLabel}`;
        if (cancelReasonInput) {
            cancelReasonInput.value = '';
            updateCancelReasonCounter();
        }
        document.getElementById('cancelLeaveModal')?.classList.remove('hidden');
        setTimeout(() => cancelReasonInput?.focus(), 50);
    }

    function closeCancelLeaveModal() {
        document.getElementById('cancelLeaveModal')?.classList.add('hidden');
    }

    cancelReasonInput?.addEventListener('input', updateCancelReasonCounter);
</script>
@endsection
