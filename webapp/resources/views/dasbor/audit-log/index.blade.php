@extends('tata-letak.dasbor')

@section('title', 'Audit Log Sistem')
@section('page_title', 'Audit Log Sistem')

@section('content')
<div class="space-y-4">
    <!-- Sticky Stat Summary -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-full bg-slate-200/80 text-slate-700 font-bold">Total: {{ number_format($totalCount) }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-azra-mint text-azra-pine font-bold">Hari Ini: {{ number_format($todayCount) }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Aktor Unik: {{ number_format($uniqueActorsCount) }}</span>
                </div>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_audit_stats_collapsed')"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>
        <div id="dashboardSummaryCards" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Aktivitas</div>
                <div class="text-2xl font-extrabold text-slate-800 mt-1 tabular-nums">{{ number_format($totalCount) }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Seluruh catatan audit terekam</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Aktivitas Hari Ini</div>
                <div class="text-2xl font-extrabold text-azra-pine mt-1 tabular-nums">{{ number_format($todayCount) }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">{{ now()->format('d M Y') }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Aktor Unik</div>
                <div class="text-2xl font-extrabold text-emerald-600 mt-1 tabular-nums">{{ number_format($uniqueActorsCount) }}</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Pengguna yang melakukan aksi</div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/50 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-sm text-slate-800">Riwayat Audit Log</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Pantau aktivitas perubahan data dan persetujuan pada sistem RS Azra (khusus Admin).</p>
                </div>
            </div>

            <form method="GET" action="{{ route('dashboard.audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                <input type="text" name="search" value="{{ $search }}"
                    placeholder="Cari aktor, aksi, target, IP..."
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-azra-pine/20 focus:border-azra-pine">

                <select name="action"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-azra-pine/20 focus:border-azra-pine">
                    <option value="">Semua Aksi</option>
                    @foreach($actions as $act)
                        <option value="{{ $act }}" @selected($action === $act)>{{ $act }}</option>
                    @endforeach
                </select>

                <select name="target_type"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-azra-pine/20 focus:border-azra-pine">
                    <option value="">Semua Target</option>
                    @foreach($targetTypes as $type)
                        <option value="{{ $type }}" @selected($targetType === $type)>{{ $type }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    <button type="submit"
                        class="flex-1 bg-[#007774] hover:bg-[#094745] text-white font-bold px-3.5 py-2 rounded-xl text-xs transition">
                        Filter
                    </button>
                    @if($search !== '' || $action !== '' || $targetType !== '')
                        <a href="{{ route('dashboard.audit-logs.index') }}"
                            class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 font-bold text-xs transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Mobile Card View -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse($logs as $log)
            <div class="p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-xs text-slate-800 truncate">{{ $log->actor?->name ?? 'System / Unknown' }}</div>
                        <div class="text-[11px] text-slate-500">{{ $log->actor?->username ?? '-' }} • {{ $log->ip_address ?? '-' }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full bg-azra-mint text-azra-pine text-[10px] font-bold shrink-0">
                        {{ $log->action }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-600">
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 font-semibold">{{ $log->target_type }} #{{ $log->target_id }}</span>
                    <span class="text-slate-400">{{ $log->created_at?->format('d M Y H:i:s') ?? '-' }}</span>
                </div>
                @if($log->old_values || $log->new_values)
                    <details class="text-[11px] bg-slate-50 rounded-xl border border-slate-200/70 p-2.5">
                        <summary class="font-bold text-azra-pine cursor-pointer select-none">Lihat Detail Perubahan</summary>
                        <div class="mt-2 space-y-2">
                            @if($log->old_values)
                                <div>
                                    <div class="font-bold text-rose-700 mb-0.5">Nilai Lama:</div>
                                    <pre class="text-[10px] text-slate-700 whitespace-pre-wrap break-all bg-white p-2 rounded-lg border border-slate-200">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            @endif
                            @if($log->new_values)
                                <div>
                                    <div class="font-bold text-emerald-700 mb-0.5">Nilai Baru:</div>
                                    <pre class="text-[10px] text-slate-700 whitespace-pre-wrap break-all bg-white p-2 rounded-lg border border-slate-200">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            @endif
                        </div>
                    </details>
                @endif
            </div>
            @empty
            <div class="p-8 text-center text-xs text-slate-400">Belum ada catatan audit log yang sesuai filter.</div>
            @endforelse
        </div>

        <!-- Desktop Table View -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4">Waktu</th>
                        <th class="py-3.5 px-4">Aktor</th>
                        <th class="py-3.5 px-4">Aksi</th>
                        <th class="py-3.5 px-4">Target</th>
                        <th class="py-3.5 px-4">IP Address</th>
                        <th class="py-3.5 px-4">Perubahan Data</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/70 transition align-top">
                        <td class="py-3.5 px-4 whitespace-nowrap text-slate-600 tabular-nums">
                            {{ $log->created_at?->format('d M Y') }}<br>
                            <span class="text-[11px] text-slate-400">{{ $log->created_at?->format('H:i:s') }}</span>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="font-bold text-slate-800">{{ $log->actor?->name ?? 'System / Unknown' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $log->actor?->username ?? '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full bg-azra-mint text-azra-pine font-bold text-[11px]">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                {{ $log->target_type }} #{{ $log->target_id }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap text-slate-500 font-mono text-[11px]">
                            {{ $log->ip_address ?? '-' }}
                        </td>
                        <td class="py-3.5 px-4 max-w-md">
                            @if($log->old_values || $log->new_values)
                                <details class="text-[11px]">
                                    <summary class="font-bold text-azra-pine cursor-pointer select-none hover:underline">Lihat Payload</summary>
                                    <div class="mt-2 space-y-1.5">
                                        @if($log->old_values)
                                            <div>
                                                <span class="font-bold text-rose-700">Lama:</span>
                                                <pre class="mt-0.5 text-[10px] text-slate-700 whitespace-pre-wrap break-all bg-slate-50 p-2 rounded-lg border border-slate-200">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                            </div>
                                        @endif
                                        @if($log->new_values)
                                            <div>
                                                <span class="font-bold text-emerald-700">Baru:</span>
                                                <pre class="mt-0.5 text-[10px] text-slate-700 whitespace-pre-wrap break-all bg-slate-50 p-2 rounded-lg border border-slate-200">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                            </div>
                                        @endif
                                    </div>
                                </details>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-xs text-slate-400">Belum ada catatan audit log yang sesuai filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50/40">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', () => initDashboardSummary('azra_audit_stats_collapsed'));
</script>
@endsection
