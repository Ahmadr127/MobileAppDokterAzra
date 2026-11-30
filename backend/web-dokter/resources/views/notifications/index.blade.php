@extends('layouts.doctor')

@section('title', 'Pusat Notifikasi')

@section('content')
<div class="space-y-4 pb-20">
    <!-- Sticky Header: Judul Notifikasi & Filter Kategori -->
    <div class="sticky top-[calc(4rem+1px)] z-10 bg-azra-surface -mx-4 px-4 pt-1 pb-3 space-y-3 border-b border-azra-border/60 shadow-sm">
        <div class="flex justify-between items-center">
            <h2 class="text-base font-bold text-slate-800">Pusat Notifikasi</h2>
            <form action="{{ route('notifications.read-all') }}" method="POST"
                data-confirm="Apakah Anda yakin ingin menandai semua notifikasi sebagai telah dibaca?"
                data-confirm-title="Konfirmasi Notifikasi"
                data-confirm-btn="Ya, Tandai Semua"
                data-confirm-cancel="Tidak">
                @csrf
                @method('PATCH')
                <button type="submit" class="text-xs font-bold text-azra-pine hover:underline cursor-pointer flex items-center space-x-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7m-14 4l4 4L19 11"></path></svg>
                    <span>Tandai Semua Dibaca</span>
                </button>
            </form>
        </div>

        <!-- Tombol Filter Kategori Notifikasi -->
        @php
            $currentCategory = request('category', '');
        @endphp
        <div class="flex items-center space-x-2 overflow-x-auto pb-0.5 scrollbar-none text-xs">
            <a href="{{ route('notifications.index') }}"
                class="px-3.5 py-1.5 rounded-full font-bold whitespace-nowrap transition {{ $currentCategory === '' ? 'bg-azra-pine text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Semua
            </a>
            <a href="{{ route('notifications.index', ['category' => 'visit']) }}"
                class="px-3.5 py-1.5 rounded-full font-bold whitespace-nowrap transition {{ $currentCategory === 'visit' ? 'bg-azra-pine text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Visite
            </a>
            <a href="{{ route('notifications.index', ['category' => 'jasmed']) }}"
                class="px-3.5 py-1.5 rounded-full font-bold whitespace-nowrap transition {{ $currentCategory === 'jasmed' ? 'bg-azra-pine text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Jasmed
            </a>
            <a href="{{ route('notifications.index', ['category' => 'cuti']) }}"
                class="px-3.5 py-1.5 rounded-full font-bold whitespace-nowrap transition {{ $currentCategory === 'cuti' ? 'bg-azra-pine text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Cuti
            </a>
            <a href="{{ route('notifications.index', ['category' => 'info_rs']) }}"
                class="px-3.5 py-1.5 rounded-full font-bold whitespace-nowrap transition {{ $currentCategory === 'info_rs' ? 'bg-azra-pine text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                Info RS
            </a>
        </div>
    </div>

    <!-- Notification Cards -->
    <div class="space-y-3 pt-1">
        @forelse($notifications as $item)
        <div class="p-4 rounded-xl border border-azra-border shadow-sm {{ $item->is_read ? 'bg-white' : 'bg-azra-mint/40 border-azra-pine/30' }}">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded uppercase
                        {{ $item->category == 'visit' ? 'bg-emerald-100 text-emerald-800' : ($item->category == 'jasmed' ? 'bg-amber-100 text-amber-800' : ($item->category == 'cuti' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800')) }}">
                        {{ $item->category == 'visit' ? 'Visite' : ($item->category == 'jasmed' ? 'Jasa Medis' : ($item->category == 'cuti' ? 'Cuti' : 'Informasi RS')) }}
                    </span>
                    <h3 class="font-bold text-sm text-slate-800 mt-1">{{ $item->title }}</h3>
                </div>
                <span class="text-[10px] text-slate-400">{{ $item->created_at->diffForHumans() }}</span>
            </div>

            <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $item->body }}</p>

            @if(!$item->is_read)
            <div class="mt-2 text-right">
                <form action="{{ route('notifications.read', $item->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="text-[11px] font-bold text-azra-pine hover:underline cursor-pointer inline-flex items-center space-x-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <span>Tandai dibaca</span>
                    </button>
                </form>
            </div>
            @endif
        </div>
        @empty
        <div class="text-center py-10 bg-white rounded-xl border border-azra-border text-slate-400 text-xs">
            Tidak ada notifikasi untuk kategori ini.
        </div>
        @endforelse
    </div>
</div>
@endsection
