@extends('layouts.doctor')

@section('title', 'Pengajuan Cuti')

@section('header_content')
<div class="flex items-center justify-between w-full">
    <div class="flex items-center space-x-2">
        <span class="text-azra-pine">📝</span>
        <h1 class="text-sm font-bold text-azra-dark">Pengajuan Cuti</h1>
    </div>
    <div class="p-1 text-slate-500">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
    </div>
</div>
@endsection

@section('content')
<!-- Quota Stats Header (3 Cards) -->
<div class="bg-white p-3.5 rounded-2xl border border-azra-border shadow-sm grid grid-cols-3 gap-2 text-center">
    <div>
        <div class="text-base font-extrabold text-azra-pine">{{ $quota }} Hari</div>
        <div class="text-[10px] text-slate-500 mt-0.5">Sisa Kuota</div>
    </div>
    <div class="border-x border-slate-100">
        <div class="text-base font-extrabold text-slate-800">3 Hari</div>
        <div class="text-[10px] text-slate-500 mt-0.5">Terpakai</div>
    </div>
    <div>
        <div class="text-base font-extrabold text-slate-400">12 Hari</div>
        <div class="text-[10px] text-slate-500 mt-0.5">Total Cuti</div>
    </div>
</div>

<!-- Filter Chips -->
<div class="flex space-x-2 overflow-x-auto pb-1">
    <a href="{{ route('leaves.index') }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ !request('status') ? 'bg-azra-pine text-white' : 'bg-white text-slate-600 border border-azra-border' }}">
        Semua
    </a>
    <a href="{{ route('leaves.index', ['status' => 'pending']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'pending' ? 'bg-azra-pine text-white' : 'bg-white text-slate-600 border border-azra-border' }}">
        Pending
    </a>
    <a href="{{ route('leaves.index', ['status' => 'disetujui']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'disetujui' ? 'bg-azra-pine text-white' : 'bg-white text-slate-600 border border-azra-border' }}">
        Disetujui
    </a>
    <a href="{{ route('leaves.index', ['status' => 'ditolak']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'ditolak' ? 'bg-azra-pine text-white' : 'bg-white text-slate-600 border border-azra-border' }}">
        Ditolak
    </a>
</div>

<!-- Leaves List -->
<div class="space-y-3 pb-12">
    @forelse($leaves as $item)
    <div class="bg-white p-4 rounded-2xl border border-azra-border shadow-sm">
        <div class="flex justify-between items-center mb-1.5">
            <span class="font-bold text-xs text-slate-800 flex items-center space-x-1">
                <span>{{ $item->start_date->format('d M') }} s/d {{ $item->end_date->format('d M Y') }} ({{ $item->duration_days }} Hari)</span>
            </span>
            <span class="text-[9px] font-bold px-2 py-0.5 rounded uppercase
                {{ $item->status == 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($item->status == 'ditolak' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                {{ $item->status }}
            </span>
        </div>

        <p class="text-xs text-slate-700 mt-1">
            <span class="font-semibold text-slate-500">Alasan:</span> {{ $item->custom_leave_reason ?? ucfirst($item->leave_reason_category) }}
        </p>
        <p class="text-[11px] text-slate-500 mt-1">
            Pengganti: {{ $item->poliReplacementDoctor->full_name ?? '-' }} (Poli) & {{ $item->igdVisiteReplacementDoctor->full_name ?? '-' }} (IGD)
        </p>

        @if($item->reviewer_note)
        <div class="mt-2.5 p-2 bg-slate-50 rounded-lg text-xs text-slate-600 italic">
            "{{ $item->reviewer_note }}"
        </div>
        @endif
    </div>
    @empty
    <div class="text-center py-10 bg-white rounded-2xl border border-azra-border text-slate-400 text-xs">
        Belum ada riwayat pengajuan cuti.
    </div>
    @endforelse
</div>

<!-- Sticky Bottom "+ Ajukan Cuti Baru" -->
<div class="fixed bottom-14 max-w-[405px] w-full px-4 left-1/2 -translate-x-1/2 z-20">
    <a href="{{ route('leaves.create') }}" class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3 rounded-xl flex items-center justify-center space-x-2 shadow-lg shadow-azra-pine/30 transition">
        <span>+ Ajukan Cuti Baru</span>
    </a>
</div>
@endsection
