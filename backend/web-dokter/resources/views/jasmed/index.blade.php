@extends('layouts.doctor')

@section('title', 'Transparansi Jasa Medis')

@section('content')
<div class="space-y-4">
    <!-- Sticky Card & Filter Status Section -->
    <div class="sticky top-[calc(4rem+1px)] z-10 bg-azra-surface/95 backdrop-blur-sm -mx-4 sm:-mx-6 px-4 sm:px-6 pt-1 pb-3 space-y-3 border-b border-slate-200/70">
        <!-- Header Summary Card (Dark Pine) -->
        <div class="bg-gradient-to-br from-azra-dark to-azra-pine text-white rounded-2xl p-4 sm:p-5 shadow-md">
            <div class="flex justify-between items-center gap-2 mb-3">
                <div>
                    <span class="text-xs font-bold text-emerald-200">Rekapitulasi Jasa Medis</span>
                    <span class="ml-2 text-[11px] text-emerald-100 bg-white/15 px-2.5 py-0.5 rounded-full font-medium">Periode {{ $periodKey }}</span>
                </div>
                <form action="{{ route('jasmed.toggle-mask') }}" method="POST">
                    @csrf
                    <button type="submit" title="{{ $hideAmount ? 'Tampilkan Nominal' : 'Samarkan Nominal' }}"
                        class="p-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-emerald-100 transition cursor-pointer">
                        @if($hideAmount)
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path></svg>
                        @else
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                        @endif
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-3 gap-2 text-center pt-3 border-t border-white/15">
                <div>
                    <p class="text-[11px] text-emerald-100/80">Total Klaim</p>
                    <p class="text-sm sm:text-base font-extrabold mt-0.5 truncate">
                        {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($totalKlaim, 0, ',', '.') }}
                    </p>
                </div>
                <div class="border-x border-white/15 px-1">
                    <p class="text-[11px] text-emerald-100/80">Pending</p>
                    <p class="text-sm sm:text-base font-extrabold mt-0.5 truncate text-amber-300">
                        {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($totalPending, 0, ',', '.') }}
                    </p>
                </div>
                <div>
                    <p class="text-[11px] text-emerald-100/80">Sudah Cair</p>
                    <p class="text-sm sm:text-base font-extrabold mt-0.5 truncate text-emerald-300">
                        {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($totalCair, 0, ',', '.') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Filter Status Chips -->
        <div class="flex space-x-2 overflow-x-auto pb-0.5 scrollbar-none">
            <a href="{{ route('jasmed.index') }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ !request('status') ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Semua
            </a>
            <a href="{{ route('jasmed.index', ['status' => 'terverifikasi']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'terverifikasi' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Verifikasi
            </a>
            <a href="{{ route('jasmed.index', ['status' => 'pending']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'pending' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Menunggu
            </a>
            <a href="{{ route('jasmed.index', ['status' => 'cair']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'cair' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Cair
            </a>
        </div>
    </div>

    <!-- Jasmed Item List -->
    <div class="space-y-3">
        @forelse($items as $item)
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-2xs hover:shadow-sm transition space-y-3">
            <!-- Baris 1: Judul Layanan & Nominal -->
            <div class="flex justify-between items-start gap-3">
                <div class="flex-1 min-w-0">
                    <h3 class="font-bold text-sm sm:text-base text-slate-800 leading-snug">{{ $item->service_type }}</h3>
                    <div class="flex items-center space-x-1.5 text-xs text-slate-500 mt-1">
                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        <span class="truncate font-medium">{{ $item->patient_label }}</span>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <span class="text-base font-extrabold text-azra-pine block">
                        {{ $hideAmount ? 'Rp ••••••••' : 'Rp ' . number_format($item->amount, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <!-- Baris 2: Status & Tanggal -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                <div>
                    @if($item->status == 'cair')
                        <span class="inline-flex items-center space-x-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Sudah Cair</span>
                        </span>
                    @elseif($item->status == 'terverifikasi')
                        <span class="inline-flex items-center space-x-1.5 bg-azra-mint text-azra-pine border border-azra-pine/20 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-azra-pine"></span>
                            <span>Terverifikasi</span>
                        </span>
                    @else
                        <span class="inline-flex items-center space-x-1.5 bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Menunggu Verif</span>
                        </span>
                    @endif
                </div>

                <div class="text-right text-[11px] text-slate-500 space-y-0.5">
                    <div>
                        <span class="text-slate-400">Layanan:</span>
                        <span class="font-medium text-slate-600">{{ $item->service_date ? $item->service_date->translatedFormat('d M Y') : '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400">Verif:</span>
                        <span class="font-semibold {{ $item->verified_at ? 'text-azra-pine' : 'text-slate-400 italic' }}">
                            {{ $item->verified_at ? $item->verified_at->translatedFormat('d M Y') : 'Belum verif' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="text-center py-12 bg-white rounded-2xl border border-slate-200/80 text-slate-400 text-xs sm:text-sm">
            Belum ada data rincian jasa medis untuk periode ini.
        </div>
        @endforelse
    </div>
</div>
@endsection
