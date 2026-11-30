@extends('layouts.doctor')

@section('title', 'Daftar Pasien Aktif')

@section('content')
<div class="space-y-4">
    <!-- Sticky Header: Judul, Search Bar & Filter Tabs -->
    <div class="sticky top-[calc(4rem+1px)] z-10 bg-azra-surface -mx-4 px-4 pt-1 pb-3 space-y-3 border-b border-azra-border/60 shadow-sm">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-800">Daftar Pasien Aktif</h2>
            <span class="text-xs bg-azra-mint text-azra-pine font-bold px-2.5 py-1 rounded-full">
                {{ date('d M Y') }}
            </span>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('patients.index') }}" method="GET">
            <div class="relative">
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Cari Nama Pasien atau No. RM..."
                    class="w-full bg-white border border-azra-border rounded-xl pl-10 pr-4 py-2.5 text-xs focus:ring-2 focus:ring-azra-pine focus:outline-none shadow-sm">
                <svg class="w-4 h-4 text-azra-pine absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
        </form>

        <!-- Filter Tabs -->
        <div class="flex space-x-2 overflow-x-auto pb-0.5 scrollbar-none">
            <a href="{{ route('patients.index') }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ !request('status') ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Semua Pasien
            </a>
            <a href="{{ route('patients.index', ['status' => 'sudah_visit']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'sudah_visit' ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Sudah Visite
            </a>
            <a href="{{ route('patients.index', ['status' => 'belum_visit']) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap {{ request('status') == 'belum_visit' ? 'bg-azra-pine text-white shadow-sm' : 'bg-white text-slate-600 border border-azra-border' }}">
                Belum Visite
            </a>
        </div>
    </div>

    <!-- Patients List -->
    <div class="space-y-3">
        @forelse($visits as $item)
        <div class="bg-white p-4 rounded-xl border border-azra-border shadow-sm">
            <div class="flex justify-between items-center mb-2">
                <div class="flex items-center space-x-1 text-xs font-bold text-azra-pine">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    <span>{{ $item->patient->location_label }}</span>
                </div>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded {{ $item->isCompleted() ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $item->isCompleted() ? 'Sudah Visite' : 'Belum Visite' }}
                </span>
            </div>

            <h3 class="font-bold text-sm text-slate-800">{{ $item->patient->full_name }}</h3>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ $item->patient->medical_record_no }} • {{ $item->patient->age_years }} Th • {{ $item->patient->care_type }}
            </p>

            <div class="mt-2.5 p-2.5 bg-azra-input rounded-lg text-xs text-slate-700">
                {{ $item->patient->clinical_note }}
            </div>

            <div class="mt-3 pt-3 border-t border-slate-100">
                @if(!$item->isCompleted())
                <form action="{{ route('patients.complete', $item->id) }}" method="POST"
                    data-confirm="Apakah Anda yakin telah menyelesaikan pemeriksaan dan visite untuk pasien {{ $item->patient->full_name }} ({{ $item->patient->location_label }})?"
                    data-confirm-title="Konfirmasi Selesai Visite"
                    data-confirm-btn="Ya, Selesaikan"
                    data-confirm-cancel="Tidak">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-2 rounded-lg text-xs transition shadow-sm cursor-pointer flex items-center justify-center space-x-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Tandai Sudah Visite</span>
                    </button>
                </form>
                @else
                <div class="flex items-center space-x-1.5 text-xs text-emerald-700 font-semibold">
                    <svg class="w-4 h-4 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                    <span>Diselesaikan: {{ $item->visited_at ? $item->visited_at->format('H:i') . ' WIB' : 'Hari ini' }}</span>
                </div>
                @endif
            </div>
        </div>
        @empty
        <div class="text-center py-10 bg-white rounded-xl border border-azra-border text-slate-400 text-xs">
            Tidak ada jadwal visit yang sesuai kriteria.
        </div>
        @endforelse
    </div>
</div>
@endsection
