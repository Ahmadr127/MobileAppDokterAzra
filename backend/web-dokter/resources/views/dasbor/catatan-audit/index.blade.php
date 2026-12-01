@extends('tata-letak.dasbor')

@section('title', 'Catatan Audit Sistem')
@section('page_title', 'Rekam Jejak Mutasi Data')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
            <div>
                <h3 class="font-bold text-sm text-slate-800">Catatan Audit Sistem (Permanen)</h3>
                <p class="text-[11px] text-slate-500">Mencatat mutasi persetujuan cuti, pemotongan kuota, dan status keuangan</p>
            </div>
            <span class="text-xs bg-slate-100 text-slate-600 font-bold px-3 py-1 rounded-full">
                Total: {{ $logs->count() }} Transaksi
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Waktu</th>
                        <th class="py-3 px-4">Aktor Pengguna</th>
                        <th class="py-3 px-4">Aksi / Tindakan</th>
                        <th class="py-3 px-4">Target Entitas</th>
                        <th class="py-3 px-4">Data Perubahan (JSON)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ $log->created_at->translatedFormat('d M Y H:i:s') }} WIB</td>
                        <td class="py-3 px-4">
                            <span class="font-bold text-slate-800">{{ $log->actor->name ?? 'Sistem' }}</span>
                            <div class="text-[10px] text-slate-400">{{ $log->actor->role ?? '-' }}</div>
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded font-bold text-[10px] uppercase
                                {{ str_contains($log->action, 'APPROVE') ? 'bg-emerald-100 text-emerald-800' : (str_contains($log->action, 'REJECT') ? 'bg-rose-100 text-rose-800' : 'bg-blue-100 text-blue-800') }}">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="py-3 px-4 font-mono text-[11px] text-slate-600">{{ $log->target_type }} #{{ $log->target_id }}</td>
                        <td class="py-3 px-4 font-mono text-[10px] text-slate-500 max-w-xs truncate">
                            {{ json_encode($log->new_values) }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-6 text-center text-slate-400">Belum ada riwayat catatan audit.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
