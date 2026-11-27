@extends('layouts.doctor')

@section('title', 'Pusat Notifikasi')

@section('content')
<div class="space-y-4">
    <div class="flex justify-between items-center">
        <h2 class="text-base font-bold text-slate-800">Pusat Notifikasi</h2>
        <form action="{{ route('notifications.read-all') }}" method="POST">
            @csrf
            @method('PATCH')
            <button type="submit" class="text-xs font-bold text-azra-pine hover:underline">
                Tandai Semua Dibaca
            </button>
        </form>
    </div>

    <!-- Notification Cards -->
    <div class="space-y-3">
        @forelse($notifications as $item)
        <div class="p-4 rounded-xl border border-azra-border shadow-sm {{ $item->is_read ? 'bg-white' : 'bg-azra-mint/40 border-azra-pine/30' }}">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded uppercase
                        {{ $item->category == 'visit' ? 'bg-emerald-100 text-emerald-800' : ($item->category == 'jasmed' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800') }}">
                        {{ $item->category }}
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
                    <button type="submit" class="text-[11px] font-bold text-azra-pine hover:underline">
                        Tandai dibaca
                    </button>
                </form>
            </div>
            @endif
        </div>
        @empty
        <div class="text-center py-10 bg-white rounded-xl border border-azra-border text-slate-400 text-xs">
            Tidak ada notifikasi baru.
        </div>
        @endforelse
    </div>
</div>
@endsection
