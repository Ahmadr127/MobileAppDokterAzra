@extends('tata-letak.dasbor')

@section('title', 'Notifikasi')
@section('page_title', 'Pusat Notifikasi Dashboard')

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-xs text-slate-600">
            Menampilkan <strong class="text-slate-800">{{ $notifications->count() }}</strong> notifikasi
            (<strong class="text-azra-pine">{{ $unreadCount }} belum dibaca</strong>).
        </div>
        @if($unreadCount > 0)
        <form action="{{ route('dashboard.notifications.read-all') }}" method="POST">
            @csrf
            @method('PATCH')
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs cursor-pointer transition">
                Tandai Semua Dibaca
            </button>
        </form>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm divide-y divide-slate-100 overflow-hidden max-h-[70vh] overflow-y-auto">
        @forelse($notifications as $item)
        <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ !$item->is_read ? 'bg-azra-mint/30' : '' }}">
            <div class="space-y-1 min-w-0">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ !$item->is_read ? 'bg-azra-pine text-white' : 'bg-slate-100 text-slate-500' }}">
                        {{ $item->category }}
                    </span>
                    <span class="text-[11px] text-slate-400">{{ $item->created_at?->diffForHumans() }}</span>
                </div>
                <div class="font-bold text-sm text-slate-800">{{ $item->title }}</div>
                <p class="text-xs text-slate-600 leading-relaxed">{{ $item->body }}</p>
            </div>
            @if(!$item->is_read)
            <form action="{{ route('dashboard.notifications.read', $item->id) }}" method="POST" class="shrink-0">
                @csrf
                @method('PATCH')
                <button type="submit" class="px-3 py-1.5 rounded-xl border border-azra-pine/40 text-azra-pine hover:bg-azra-mint font-bold text-xs cursor-pointer transition">
                    Tandai Dibaca
                </button>
            </form>
            @endif
        </div>
        @empty
        <div class="p-10 text-center text-slate-400 text-xs">
            Belum ada notifikasi untuk akun Anda.
        </div>
        @endforelse
    </div>
</div>
@endsection
