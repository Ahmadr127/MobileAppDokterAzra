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
                Menunggu
            </a>
            <a href="{{ route('jasmed.index', ['status' => 'cair']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'cair' ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Cair
            </a>
        </div>
    </div>

    <!-- Jasmed Item List -->
    <div class="space-y-3">
        @forelse($items as $item)
        <div class="bg-white p-4 rounded-2xl border border-azra-border shadow-xs hover:shadow-md transition space-y-3">
            <!-- Baris 1: Judul Layanan & Nominal -->
            <div class="flex justify-between items-start gap-2">
                <div class="flex-1 min-w-0">
                    <h3 class="font-bold text-sm text-slate-800 leading-snug">{{ $item->service_type }}</h3>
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

            <!-- Baris 2: Footer Status & Informasi Tanggal (Format: 29 Nov 2026) -->
            <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs">
                <!-- Status Badge -->
                <div>
                    @if($item->status == 'cair')
                        <span class="inline-flex items-center space-x-1 bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[10px] font-bold px-2.5 py-0.5 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Sudah Cair</span>
                        </span>
                    @elseif($item->status == 'terverifikasi')
                        <span class="inline-flex items-center space-x-1 bg-azra-mint text-azra-pine border border-azra-pine/20 text-[10px] font-bold px-2.5 py-0.5 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-azra-pine"></span>
                            <span>Terverifikasi</span>
                        </span>
                    @else
                        <span class="inline-flex items-center space-x-1 bg-amber-50 text-amber-700 border border-amber-200/80 text-[10px] font-bold px-2.5 py-0.5 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Menunggu Verif</span>
                        </span>
                    @endif
                </div>

                <!-- Tanggal Pelayanan & Tanggal Verifikasi -->
                <div class="text-right text-[11px] text-slate-500 space-y-0.5">
                    <div class="flex items-center justify-end space-x-1 text-slate-400">
                        <span>Layanan:</span>
                        <span class="font-medium text-slate-600">{{ $item->service_date ? $item->service_date->translatedFormat('d M Y') : '-' }}</span>
                    </div>
                    <div class="flex items-center justify-end space-x-1">
                        <span class="text-slate-400">Verif:</span>
                        <span class="font-bold {{ $item->verified_at ? 'text-azra-pine' : 'text-slate-400 font-normal italic' }}">
                            {{ $item->verified_at ? $item->verified_at->translatedFormat('d M Y') : 'Belum verif' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="text-center py-10 bg-white rounded-2xl border border-azra-border text-slate-400 text-xs">
            Belum ada data rincian jasa medis untuk periode ini.
        </div>
        @endforelse
    </div>
</div>
@endsection
