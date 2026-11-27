@extends('layouts.doctor')

@section('title', 'Notifikasi')

@section('header_content')
<div class="flex items-center justify-between w-full">
    <div class="flex items-center space-x-2">
        <h1 class="text-sm font-bold text-azra-dark">🔔 Notifikasi</h1>
        <span class="bg-rose-500 text-white text-[9px] font-bold px-1.5 py-0.2 rounded-full">3 Baru</span>
    </div>
    <form action="{{ route('notifications.read-all') }}" method="POST">
        @csrf
        @method('PATCH')
        <button type="submit" class="text-xs font-bold text-azra-pine hover:underline flex items-center space-x-1">
            <span>✔️ Tandai</span>
        </button>
    </form>
</div>
@endsection

@section('content')
<!-- Filter Chips -->
<div class="flex space-x-2 overflow-x-auto pb-1">
    <span class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap bg-azra-pine text-white">Semua</span>
    <span class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap bg-white text-slate-600 border border-azra-border">Visite</span>
    <span class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap bg-white text-slate-600 border border-azra-border">Jasmed</span>
    <span class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap bg-white text-slate-600 border border-azra-border">Cuti</span>
</div>

<!-- Notification Cards -->
<div class="space-y-3 pt-1">
    @forelse($notifications as $item)
    <div class="bg-white p-4 rounded-2xl border border-azra-border shadow-sm">
        <div class="flex items-start justify-between">
            <div class="flex items-center space-x-2">
                <span class="text-sm">
                    {{ $item->category == 'visit' ? '🩺' : ($item->category == 'jasmed' ? '💰' : '📝') }}
                </span>
                <h3 class="font-bold text-xs text-slate-800">{{ $item->title }}</h3>
            </div>
            <span class="text-[10px] text-slate-400">{{ $item->created_at->diffForHumans() }}</span>
        </div>

        <p class="text-xs text-slate-600 mt-2 leading-relaxed">{{ $item->body }}</p>

        <div class="mt-3 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
            <span class="text-slate-400 flex items-center space-x-1">
                <span>🕐 15 Menit Lagi</span>
            </span>
            <div class="flex space-x-2">
                @if(!$item->is_read)
                <form action="{{ route('notifications.read', $item->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="font-bold text-azra-pine hover:underline">Tandai Baca</button>
                </form>
                @endif
                <button class="font-semibold text-slate-500 hover:underline">Tunda 30 Mnt</button>
            </div>
        </div>
    </div>
    @empty
    <div class="text-center py-10 bg-white rounded-2xl border border-azra-border text-slate-400 text-xs">
        Tidak ada notifikasi baru.
    </div>
    @endforelse
</div>
@endsection
