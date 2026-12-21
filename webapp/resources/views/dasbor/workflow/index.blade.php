@extends('tata-letak.dasbor')

@section('title', 'Kelola Workflow Approval')
@section('page_title', 'Kelola Workflow Approval')

@section('content')
@php
    $canCreate = Auth::user()?->hasPermission(\App\Enums\PermissionName::WorkflowCreate) ?? false;
    $canEdit = Auth::user()?->hasPermission(\App\Enums\PermissionName::WorkflowEdit) ?? false;
    $canDelete = Auth::user()?->hasPermission(\App\Enums\PermissionName::WorkflowDelete) ?? false;
    $totalWorkflows = $workflows->count();
    $activeWorkflows = $workflows->where('is_active', true)->count();
    $defaultWorkflows = $workflows->where('is_default', true)->count();
@endphp

<div class="space-y-4">
    <!-- Sticky Stat Summary -->
    <div class="sticky top-16 z-10 bg-slate-100 -mx-4 sm:-mx-6 md:-mx-8 px-4 sm:px-6 md:px-8 pt-1 pb-3 border-b border-slate-200/70">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div id="dashboardSummaryInline" class="hidden flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-full bg-slate-200/80 text-slate-700 font-bold">Total: {{ $totalWorkflows }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold">Aktif: {{ $activeWorkflows }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold">Default: {{ $defaultWorkflows }}</span>
                </div>
            </div>
            <button type="button" onclick="toggleDashboardSummary('azra_workflows_stats_collapsed')"
                class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-[11px] font-bold shadow-2xs cursor-pointer transition">
                <span id="toggleDashboardSummaryText">Tutup Ringkasan</span>
                <svg id="toggleDashboardSummaryIcon" class="w-3.5 h-3.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
            </button>
        </div>
        <div id="dashboardSummaryCards" class="grid grid-cols-3 gap-2.5 sm:gap-3.5">
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Workflow</span>
                <div class="text-xl sm:text-2xl font-extrabold text-slate-800 sm:mt-1 tabular-nums">{{ $totalWorkflows }}</div>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Aktif</span>
                <div class="text-xl sm:text-2xl font-extrabold text-emerald-600 sm:mt-1 tabular-nums">{{ $activeWorkflows }}</div>
            </div>
            <div class="bg-white p-3.5 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200 shadow-sm flex sm:block items-center justify-between">
                <span class="text-[10px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">Default</span>
                <div class="text-xl sm:text-2xl font-extrabold text-amber-600 sm:mt-1 tabular-nums">{{ $defaultWorkflows }}</div>
            </div>
        </div>
    </div>

    <x-forms.validation-errors />

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-200 bg-slate-50/50 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-sm text-slate-800">Daftar Workflow Approval Cuti</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Atur urutan langkah dan role penyetuju cuti dokter secara dinamis.</p>
            </div>
            @if($canCreate)
                <a href="{{ route('dashboard.workflows.create') }}"
                    class="bg-[#007774] hover:bg-[#094745] text-white font-bold px-3.5 py-2 rounded-xl text-xs shadow-xs inline-flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>Tambah Workflow</span>
                </a>
            @endif
        </div>

        <div class="max-h-[65vh] overflow-y-auto">
        <!-- Mobile Card View -->
        <div class="lg:hidden divide-y divide-slate-100">
            @forelse($workflows as $wf)
            <div class="p-4 space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <a href="{{ route('dashboard.workflows.show', $wf->id) }}" class="font-bold text-sm text-azra-pine hover:underline">{{ $wf->name }}</a>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $wf->description ?: '-' }}</p>
                    </div>
                    @if($wf->is_default)
                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold shrink-0">Default</span>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-bold">{{ $wf->steps_count }} Step</span>
                    <span class="px-2 py-0.5 rounded-md {{ $wf->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }} font-bold">
                        {{ $wf->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-semibold">{{ $wf->durationRuleLabel() }}</span>
                </div>
                <div class="flex items-center gap-2 pt-1">
                    <a href="{{ route('dashboard.workflows.show', $wf->id) }}" class="flex-1 py-2 px-3 bg-slate-100 hover:bg-azra-mint text-azra-pine font-bold rounded-xl text-xs text-center transition">Detail</a>
                    @if($canEdit)
                        <a href="{{ route('dashboard.workflows.edit', $wf->id) }}" class="flex-1 py-2 px-3 bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold rounded-xl text-xs text-center transition">Edit</a>
                    @endif
                </div>
            </div>
            @empty
            <div class="p-8 text-center text-xs text-slate-400">Belum ada template workflow approval.</div>
            @endforelse
        </div>

        <!-- Desktop Table View -->
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4">Nama</th>
                        <th class="py-3.5 px-4">Deskripsi</th>
                        <th class="py-3.5 px-4 text-center">Aturan Durasi</th>
                        <th class="py-3.5 px-4 text-center">Jumlah Step</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center">Default</th>
                        <th class="py-3.5 px-4 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($workflows as $wf)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="py-3.5 px-4 font-bold text-azra-pine">
                            <a href="{{ route('dashboard.workflows.show', $wf->id) }}" class="hover:underline">{{ $wf->name }}</a>
                        </td>
                        <td class="py-3.5 px-4 text-slate-600 max-w-xs">{{ $wf->description ?: '-' }}</td>
                        <td class="py-3.5 px-4 text-center">
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-semibold text-[11px]">{{ $wf->durationRuleLabel() }}</span>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 font-bold text-[11px] tabular-nums">{{ $wf->steps_count }} Step</span>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($wf->is_active)
                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[11px]">Aktif</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-500 font-bold text-[11px]">Nonaktif</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($wf->is_default)
                                <span title="Workflow Default Aktif" class="inline-flex items-center justify-center text-amber-500">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>
                                </span>
                            @elseif($canEdit)
                                <form action="{{ route('dashboard.workflows.set-default', $wf->id) }}" method="POST" class="inline"
                                    data-confirm="Jadikan workflow {{ $wf->name }} sebagai default?"
                                    data-confirm-title="Tetapkan Workflow Default"
                                    data-confirm-btn="Ya, Jadikan Default"
                                    data-confirm-cancel="Tidak">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" title="Jadikan Default" aria-label="Jadikan {{ $wf->name }} sebagai default"
                                        class="text-slate-300 hover:text-amber-500 cursor-pointer transition">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.921-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                                    </button>
                                </form>
                            @else
                                <span class="text-slate-300">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            <div class="inline-flex items-center justify-center gap-1.5 flex-nowrap">
                                <a href="{{ route('dashboard.workflows.show', $wf->id) }}"
                                    title="Detail Workflow"
                                    aria-label="Detail {{ $wf->name }}"
                                    class="h-8 w-8 bg-slate-100 hover:bg-azra-mint text-slate-700 hover:text-azra-pine rounded-lg inline-flex items-center justify-center transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </a>
                                @if($canEdit)
                                <a href="{{ route('dashboard.workflows.edit', $wf->id) }}"
                                    title="Edit Workflow"
                                    aria-label="Edit {{ $wf->name }}"
                                    class="h-8 w-8 bg-slate-100 hover:bg-azra-mint text-slate-700 hover:text-azra-pine rounded-lg inline-flex items-center justify-center transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </a>
                                @endif
                                @if($canDelete && !$wf->is_default)
                                <form action="{{ route('dashboard.workflows.destroy', $wf->id) }}" method="POST"
                                    data-confirm="Hapus workflow {{ $wf->name }}?"
                                    data-confirm-title="Konfirmasi Hapus Workflow"
                                    data-confirm-btn="Ya, Hapus"
                                    data-confirm-cancel="Tidak"
                                    data-confirm-danger="true">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        title="Hapus Workflow"
                                        aria-label="Hapus {{ $wf->name }}"
                                        class="h-8 w-8 bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 rounded-lg inline-flex items-center justify-center cursor-pointer transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">Belum ada template workflow approval.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', () => initDashboardSummary('azra_workflows_stats_collapsed'));
</script>
@endsection
