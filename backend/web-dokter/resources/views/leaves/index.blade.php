@extends('layouts.doctor')

@section('title', 'Riwayat Pengajuan Cuti')

@section('content')
<div class="space-y-4">
    <!-- Sticky Header: Judul, Tombol Ajukan Cuti & Filter Chips -->
    <div class="sticky top-[calc(4rem+1px)] z-10 bg-azra-surface/95 backdrop-blur-sm -mx-4 sm:-mx-6 px-4 sm:px-6 pt-1 pb-3 space-y-3 border-b border-slate-200/70">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-base sm:text-lg font-bold text-slate-800">Riwayat Cuti</h2>
            <a href="{{ route('leaves.create') }}" class="bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs px-3.5 py-2 rounded-xl shadow-xs transition inline-flex items-center space-x-1.5 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
                <span>Ajukan Cuti Baru</span>
            </a>
        </div>

        <!-- Filter Chips -->
        <div class="flex space-x-2 overflow-x-auto pb-0.5 scrollbar-none">
            <a href="{{ route('leaves.index') }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ !request('status') ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Semua
            </a>
            <a href="{{ route('leaves.index', ['status' => 'pending']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'pending' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Menunggu
            </a>
            <a href="{{ route('leaves.index', ['status' => 'disetujui']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'disetujui' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Disetujui
            </a>
            <a href="{{ route('leaves.index', ['status' => 'ditolak']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'ditolak' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Ditolak
            </a>
        </div>
    </div>

    <!-- Leaves List -->
    <div class="space-y-3.5">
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
                    {{ $item->status == 'disetujui' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($item->status == 'ditolak' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                    {{ $item->status == 'pending' ? 'Menunggu' : ($item->status == 'approved_l1' ? 'Disetujui L1' : ($item->status == 'disetujui' ? 'Disetujui' : 'Ditolak')) }}
                </span>
            </div>

            <div class="text-xs text-slate-700">
                <span class="text-slate-500">Alasan:</span>
                <span class="font-semibold text-slate-800">{{ $item->custom_leave_reason ?? ucfirst($item->leave_reason_category) }}</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 bg-slate-50 rounded-xl border border-slate-200/70 text-xs">
                <div>
                    <span class="text-slate-400 block text-[11px]">Pengganti Poli</span>
                    <span class="font-semibold text-slate-700">{{ $item->poliReplacementDoctor->full_name ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Pengganti IGD & Visite</span>
                    <span class="font-semibold text-slate-700">{{ $item->igdVisiteReplacementDoctor->full_name ?? '-' }}</span>
                </div>
            </div>

            @if($item->reviewer_note)
            <div class="p-3 bg-amber-50/60 border border-amber-200/60 rounded-xl text-xs text-slate-700">
                <span class="font-semibold text-amber-800 block mb-0.5">Catatan Peninjau</span>
                <span>{{ $item->reviewer_note }}</span>
            </div>
            @endif
        </div>
        @empty
        <div class="text-center py-12 bg-white rounded-2xl border border-slate-200/80 space-y-3">
            <p class="text-slate-400 text-xs sm:text-sm">Belum ada riwayat pengajuan cuti.</p>
            <a href="{{ route('leaves.create') }}" class="inline-flex items-center space-x-1.5 bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs px-4 py-2 rounded-xl transition">
                <span>Ajukan Cuti Baru</span>
            </a>
        </div>
        @endforelse
    </div>
</div>
@endsection
