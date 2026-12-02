@extends('layouts.doctor')

@section('title', 'Daftar Pasien Aktif')

@section('content')
<div class="space-y-4">
    <!-- Sticky Header: Judul, Search Bar & Filter Tabs -->
    <div class="sticky top-[calc(4rem+1px)] z-10 bg-azra-surface/95 backdrop-blur-sm -mx-4 sm:-mx-6 px-4 sm:px-6 pt-1 pb-3 space-y-3 border-b border-slate-200/70">
        <div class="flex items-center justify-between">
            <h2 class="text-base sm:text-lg font-bold text-slate-800">Daftar Pasien Aktif</h2>
            <span class="text-xs bg-azra-mint text-azra-pine font-bold px-3 py-1 rounded-full">
                {{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}
            </span>
        </div>

        <!-- Search Bar -->
        <form action="{{ route('patients.index') }}" method="GET" class="flex items-center gap-2">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="relative flex-1">
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Cari nama pasien atau No. RM..."
                    class="w-full bg-white border border-slate-200 rounded-xl pl-10 pr-4 py-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-azra-pine focus:border-azra-pine focus:outline-none shadow-2xs">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            @if(request('search'))
                <a href="{{ route('patients.index', request('status') ? ['status' => request('status')] : []) }}" class="px-3 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </form>

        <!-- Filter Tabs -->
        <div class="flex space-x-2 overflow-x-auto pb-0.5 scrollbar-none">
            <a href="{{ route('patients.index', request('search') ? ['search' => request('search')] : []) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ !request('status') ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Semua Pasien
            </a>
            <a href="{{ route('patients.index', array_filter(['status' => 'belum_visit', 'search' => request('search')])) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'belum_visit' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Belum Visite
            </a>
            <a href="{{ route('patients.index', array_filter(['status' => 'sudah_visit', 'search' => request('search')])) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition {{ request('status') == 'sudah_visit' ? 'bg-azra-pine text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-azra-mint/50' }}">
                Sudah Visite
            </a>
        </div>
    </div>

    <!-- Patients List -->
    <div class="space-y-3.5">
        @forelse($visits as $item)
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-2xs hover:shadow-sm transition space-y-3.5">
            <!-- Baris 1: Ruang/Bed & Status Visite -->
            <div class="flex justify-between items-center gap-2">
                <div class="inline-flex items-center space-x-1.5 px-2.5 py-1 rounded-lg bg-azra-mint/70 text-azra-pine font-bold text-xs">
                    <svg class="w-3.5 h-3.5 text-azra-pine shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                    <span>{{ $item->patient->location_label }}</span>
                </div>

                @if($item->isCompleted())
                <span class="inline-flex items-center space-x-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>Sudah Visite</span>
                </span>
                @else
                <span class="inline-flex items-center space-x-1.5 bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                    <span>Belum Visite</span>
                </span>
                @endif
            </div>

            <!-- Baris 2: Identitas Pasien -->
            <div>
                <h3 class="font-extrabold text-base text-slate-800 leading-snug">{{ $item->patient->full_name }}</h3>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500 mt-1">
                    <span class="font-semibold text-slate-700">{{ $item->patient->medical_record_no }}</span>
                    <span class="text-slate-300">•</span>
                    <span>{{ $item->patient->age_years }} Th ({{ $item->patient->gender == 'L' ? 'L' : 'P' }})</span>
                    <span class="text-slate-300">•</span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-medium text-[11px]">{{ $item->patient->care_type }}</span>
                    @if($item->scheduled_at)
                    <span class="text-slate-300">•</span>
                    <span class="inline-flex items-center space-x-1 text-slate-600 font-medium">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>{{ $item->scheduled_at->format('H:i') }} WIB</span>
                    </span>
                    @endif
                </div>
            </div>

            <!-- Baris 3: Catatan Klinis -->
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/70 text-xs text-slate-700">
                <span class="font-semibold text-slate-500 block mb-0.5">Catatan Klinis</span>
                <p class="leading-relaxed text-slate-800">{{ $item->patient->clinical_note }}</p>
            </div>

            <!-- Baris 4: Aksi -->
            <div>
                @if(!$item->isCompleted())
                <form action="{{ route('patients.complete', $item->id) }}" method="POST"
                    data-confirm="Apakah Anda yakin telah menyelesaikan pemeriksaan dan visite untuk pasien {{ $item->patient->full_name }} ({{ $item->patient->location_label }})?"
                    data-confirm-title="Konfirmasi Selesai Visite"
                    data-confirm-btn="Ya, Selesaikan"
                    data-confirm-cancel="Tidak">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-2.5 rounded-xl text-xs sm:text-sm transition shadow-xs cursor-pointer flex items-center justify-center space-x-2 active:scale-[0.99]">
                        <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                        <span>Tandai Sudah Visite</span>
                    </button>
                </form>
                @else
                <div class="p-2.5 bg-emerald-50/80 border border-emerald-200/70 rounded-xl flex items-center justify-between text-xs text-emerald-800">
                    <div class="flex items-center space-x-2">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        <span class="font-semibold">Pemeriksaan Visite Selesai</span>
                    </div>
                    <span class="text-[11px] font-bold text-emerald-700 bg-white px-2.5 py-0.5 rounded-md border border-emerald-200">
                        {{ $item->visited_at ? $item->visited_at->format('H:i') . ' WIB' : 'Hari ini' }}
                    </span>
                </div>
                @endif
            </div>
        </div>
        @empty
        <div class="text-center py-12 bg-white rounded-2xl border border-slate-200/80 text-slate-400 text-xs sm:text-sm">
            Tidak ada jadwal visite yang sesuai kriteria.
        </div>
        @endforelse
    </div>
</div>
@endsection
