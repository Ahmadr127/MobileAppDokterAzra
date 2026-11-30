@extends('layouts.doctor')

@section('title', 'Transparansi Jasa Medis')

@section('content')
<div class="space-y-4">
    <!-- Sticky Card & Filter Status Section -->
    <div class="sticky top-[calc(4rem+1px)] z-10 bg-azra-surface -mx-4 px-4 pt-1 pb-3 space-y-3 border-b border-azra-border/60 shadow-sm">
        <!-- Header Summary Card (Dark Pine #074033) -->
        <div class="bg-azra-dark text-white rounded-2xl p-4 shadow-lg">
            <div class="flex justify-between items-center mb-3">
                <span class="text-xs font-bold text-emerald-300 uppercase tracking-wider">Rekapitulasi Jasa Medis</span>
                <span class="text-[11px] text-emerald-200/90 bg-white/10 px-2.5 py-0.5 rounded-full font-medium">Periode {{ $periodKey }}</span>
            </div>

            <div class="grid grid-cols-3 gap-2 text-center pt-1 border-t border-white/10">
                <div>
                    <p class="text-[10px] text-slate-300">Total Klaim</p>
                    <p class="text-sm font-extrabold mt-0.5 truncate">
                        {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($totalKlaim, 0, ',', '.') }}
                    </p>
                </div>
                <div class="border-x border-white/10">
                    <p class="text-[10px] text-slate-300">Pending</p>
                    <p class="text-sm font-extrabold mt-0.5 truncate text-amber-300">
                        {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($totalPending, 0, ',', '.') }}
                    </p>
                </div>
                <div>
                    <p class="text-[10px] text-slate-300">Sudah Cair</p>
                    <p class="text-sm font-extrabold mt-0.5 truncate text-emerald-300">
                        {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($totalCair, 0, ',', '.') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Filter Status Chips -->
        <div class="flex space-x-2 overflow-x-auto pb-0.5 scrollbar-none">
            <a href="{{ route('jasmed.index') }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ !request('status') ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Semua
            </a>
            <a href="{{ route('jasmed.index', ['status' => 'terverifikasi']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'terverifikasi' ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Verifikasi
            </a>
            <a href="{{ route('jasmed.index', ['status' => 'pending']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'pending' ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Pending
            </a>
            <a href="{{ route('jasmed.index', ['status' => 'cair']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'cair' ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Cair
            </a>
        </div>
    </div>

    <!-- Jasmed Item List -->
    <div class="space-y-3">
        @forelse($items as $item)
        <div class="bg-white p-4 rounded-xl border border-azra-border shadow-sm">
            <div class="flex justify-between items-start mb-1.5">
                <h3 class="font-bold text-sm text-slate-800">{{ $item->service_type }}</h3>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded uppercase
                    {{ $item->status == 'cair' ? 'bg-emerald-100 text-emerald-800' : ($item->status == 'terverifikasi' ? 'bg-azra-mint text-azra-pine' : 'bg-amber-100 text-amber-800') }}">
                    {{ $item->status }}
                </span>
            </div>
            <p class="text-xs text-slate-500">{{ $item->patient_label }} • {{ $item->service_date->format('d M Y') }}</p>

            <div class="mt-3 pt-2.5 border-t border-slate-100 flex justify-between items-center">
                <span class="text-base font-extrabold text-azra-dark">
                    {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($item->amount, 0, ',', '.') }}
                </span>
                <span class="text-xs text-slate-400">
                    {{ $item->verified_at ? 'Verif: ' . $item->verified_at->format('d/m') : 'Belum verif' }}
                </span>
            </div>
        </div>
        @empty
        <div class="text-center py-10 bg-white rounded-xl border border-azra-border text-slate-400 text-xs">
            Belum ada data rincian jasa medis untuk periode ini.
        </div>
        @endforelse
    </div>
</div>
@endsection
