@extends('layouts.doctor')

@section('title', 'Transparansi Jasa Medis')

@section('header_content')
<div class="flex items-center justify-between w-full">
    <div class="flex items-center space-x-2">
        <span class="text-azra-pine">💰</span>
        <h1 class="text-sm font-bold text-azra-dark">Transparansi Jasa Medis</h1>
    </div>
    <form action="{{ route('jasmed.toggle-mask') }}" method="POST">
        @csrf
        <button type="submit" class="p-1 text-slate-600 hover:text-azra-pine" title="Toggle Sembunyikan Nominal">
            @if($hideAmount)
                <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path></svg>
            @else
                <svg class="w-5 h-5 text-azra-pine" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
            @endif
        </button>
    </form>
</div>
@endsection

@section('content')
<!-- Header Summary Card (Dark Pine #074033) -->
<div class="bg-azra-dark text-white rounded-2xl p-4 shadow-lg">
    <div class="grid grid-cols-3 gap-2 text-center">
        <div>
            <p class="text-[10px] text-slate-300">Total Klaim</p>
            <p class="text-xs font-extrabold mt-1 truncate">
                {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($totalKlaim, 0, ',', '.') }}
            </p>
        </div>
        <div class="border-x border-white/10">
            <p class="text-[10px] text-slate-300">Pending</p>
            <p class="text-xs font-extrabold mt-1 truncate text-amber-300">
                {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($totalPending, 0, ',', '.') }}
            </p>
        </div>
        <div>
            <p class="text-[10px] text-slate-300">Sudah Cair</p>
            <p class="text-xs font-extrabold mt-1 truncate text-emerald-300">
                {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($totalCair, 0, ',', '.') }}
            </p>
        </div>
    </div>
</div>

<!-- Filter Chips -->
<div class="flex space-x-2 overflow-x-auto pb-1">
    <a href="{{ route('jasmed.index') }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ !request('status') ? 'bg-azra-pine text-white' : 'bg-white text-slate-600 border border-azra-border' }}">
        Semua
    </a>
    <a href="{{ route('jasmed.index', ['status' => 'terverifikasi']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'terverifikasi' ? 'bg-azra-pine text-white' : 'bg-white text-slate-600 border border-azra-border' }}">
        Verifikasi
    </a>
    <a href="{{ route('jasmed.index', ['status' => 'pending']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'pending' ? 'bg-azra-pine text-white' : 'bg-white text-slate-600 border border-azra-border' }}">
        Pending
    </a>
    <a href="{{ route('jasmed.index', ['status' => 'cair']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'cair' ? 'bg-azra-pine text-white' : 'bg-white text-slate-600 border border-azra-border' }}">
        Cair
    </a>
</div>

<!-- Jasmed Items -->
<div class="space-y-3 pt-1">
    @forelse($items as $item)
    <div class="bg-white p-4 rounded-2xl border border-azra-border shadow-sm">
        <div class="flex justify-between items-start mb-1">
            <h3 class="font-extrabold text-xs text-slate-800 leading-snug">{{ $item->service_type }}</h3>
            <span class="text-[9px] font-bold px-2 py-0.5 rounded uppercase
                {{ $item->status == 'cair' ? 'bg-emerald-100 text-emerald-800' : ($item->status == 'terverifikasi' ? 'bg-azra-mint text-azra-pine' : 'bg-amber-100 text-amber-800') }}">
                {{ $item->status }}
            </span>
        </div>
        <p class="text-[11px] text-slate-500">{{ $item->patient_label }} • {{ $item->service_date->format('d M Y') }}</p>

        <div class="mt-3 pt-2.5 border-t border-slate-100 flex justify-between items-center">
            <span class="text-sm font-extrabold text-azra-dark">
                {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($item->amount, 0, ',', '.') }}
            </span>
            <button class="text-xs text-azra-pine font-bold hover:underline">
                Lihat Rincian
            </button>
        </div>
    </div>
    @empty
    <div class="text-center py-10 bg-white rounded-2xl border border-azra-border text-slate-400 text-xs">
        Belum ada data jasa medis untuk periode ini.
    </div>
    @endforelse
</div>
@endsection
