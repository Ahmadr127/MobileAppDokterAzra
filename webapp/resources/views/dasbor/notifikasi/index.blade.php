@extends('tata-letak.dasbor')

@section('title', 'Notifikasi')
@section('page_title', 'Pusat Notifikasi Dashboard')

@section('content')
@php
    $totalNotifications = $notifications->count();
    $readNotifications = max(0, $totalNotifications - $unreadCount);
@endphp
<div class="space-y-4">
    <!-- Sticky Stat Summary -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-full bg-slate-200/80 text-slate-700 font-bold">Total: {{ $totalNotifications }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-azra-mint text-azra-pine font-bold">Belum Dibaca: {{ $unreadCount }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Sudah Dibaca: {{ $readNotifications }}</span>
                </div>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_notifications_stats_collapsed')"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>
        <div id="dashboardSummaryCards" class="grid grid-cols-3 gap-2.5 sm:gap-3.5">
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Notifikasi</span>
                <div class="text-xl sm:text-2xl font-extrabold text-slate-800 sm:mt-1 tabular-nums">{{ $totalNotifications }}</div>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Belum Dibaca</span>
                <div class="text-xl sm:text-2xl font-extrabold text-azra-pine sm:mt-1 tabular-nums">{{ $unreadCount }}</div>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Sudah Dibaca</span>
                <div class="text-xl sm:text-2xl font-extrabold text-emerald-600 sm:mt-1 tabular-nums">{{ $readNotifications }}</div>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="text-xs text-slate-600">
            Menampilkan <strong class="text-slate-800">{{ $notifications->count() }}</strong> notifikasi
            (<strong class="text-azra-pine">{{ $unreadCount }} belum dibaca</strong>).
        </div>
        @if($unreadCount > 0)
        <form action="{{ route('dashboard.notifications.read-all') }}" method="POST">
            @csrf
            @method('PATCH')
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#007774] hover:bg-[#094745] text-white font-bold text-xs cursor-pointer transition">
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
<script>
    document.addEventListener('DOMContentLoaded', () => initDashboardSummary('azra_notifications_stats_collapsed'));
</script>
@endsection
