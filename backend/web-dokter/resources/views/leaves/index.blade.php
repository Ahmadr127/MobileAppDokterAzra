@extends('layouts.doctor')

@section('title', 'Riwayat Pengajuan Cuti')

@section('content')
<div class="space-y-4">
    <!-- Sticky Quota Card & Filter Chips Section -->
    <div class="sticky top-[calc(4rem+1px)] z-10 bg-azra-surface -mx-4 px-4 pt-1 pb-3 space-y-3 border-b border-azra-border/60 shadow-sm">
        <!-- Quota Stats Header -->
        <div class="bg-white p-4 rounded-xl border border-azra-border shadow-sm grid grid-cols-3 gap-2 text-center">
            <div>
                <div class="text-lg font-bold text-azra-pine">{{ $quota }} Hari</div>
                <div class="text-[11px] text-slate-500">Sisa Kuota</div>
            </div>
            <div class="border-x border-slate-100">
                <div class="text-lg font-bold text-slate-800">3 Hari</div>
                <div class="text-[11px] text-slate-500">Terpakai</div>
            </div>
            <div>
                <div class="text-lg font-bold text-slate-400">12 Hari</div>
                <div class="text-[11px] text-slate-500">Total Kuota</div>
            </div>
        </div>

        <!-- Filter Chips -->
        <div class="flex space-x-2 overflow-x-auto pb-0.5 scrollbar-none">
            <a href="{{ route('leaves.index') }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ !request('status') ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Semua
            </a>
            <a href="{{ route('leaves.index', ['status' => 'pending']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'pending' ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Menunggu
            </a>
            <a href="{{ route('leaves.index', ['status' => 'disetujui']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'disetujui' ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Disetujui
            </a>
            <a href="{{ route('leaves.index', ['status' => 'ditolak']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'ditolak' ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Ditolak
            </a>
        </div>
    </div>

    <!-- Leaves List -->
    <div class="space-y-3 pb-32">
        @forelse($leaves as $item)
        <div class="bg-white p-4 rounded-xl border border-azra-border shadow-sm">
            <div class="flex justify-between items-center mb-1.5">
                <span class="font-bold text-xs text-slate-800 flex items-center space-x-1">
                    <svg class="w-4 h-4 text-azra-pine" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    <span>{{ $item->start_date->translatedFormat('d M') }} s/d {{ $item->end_date->translatedFormat('d M Y') }} ({{ $item->duration_days }} Hari)</span>
                </span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded uppercase
                    {{ $item->status == 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($item->status == 'ditolak' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                    {{ $item->status == 'pending' ? 'Menunggu' : ($item->status == 'disetujui' ? 'Disetujui' : 'Ditolak') }}
                </span>
            </div>

            <p class="text-xs text-slate-700 mt-1">
                <span class="font-semibold">Alasan:</span> {{ $item->custom_leave_reason ?? ucfirst($item->leave_reason_category) }}
            </p>
            <p class="text-[11px] text-slate-500 mt-1">
                Pengganti Poli: {{ $item->poliReplacementDoctor->full_name ?? '-' }} | IGD: {{ $item->igdVisiteReplacementDoctor->full_name ?? '-' }}
            </p>

            @if($item->reviewer_note)
            <div class="mt-2.5 p-2 bg-slate-50 rounded text-xs text-slate-600 italic">
                Catatan Peninjau: {{ $item->reviewer_note }}
            </div>
            @endif
        </div>
        @empty
        <div class="text-center py-10 bg-white rounded-xl border border-azra-border text-slate-400 text-xs">
            Belum ada riwayat pengajuan cuti.
        </div>
        @endforelse
    </div>

    <!-- Floating Action Button "Ajukan Cuti Baru" (Ditempatkan rapi di atas navbar) -->
    <div class="fixed bottom-[76px] max-w-md w-full px-4 left-1/2 -translate-x-1/2 z-20 pointer-events-none">
        <a href="{{ route('leaves.create') }}" class="pointer-events-auto w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3.5 rounded-xl flex items-center justify-center space-x-2 shadow-xl shadow-azra-pine/30 transition transform active:scale-95">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"></path></svg>
            <span class="text-xs tracking-wide font-extrabold">Ajukan Cuti Baru</span>
        </a>
    </div>
</div>
@endsection
