@extends('tata-letak.dasbor')

@section('title', 'Detail Workflow Approval')
@section('page_title', 'Detail Workflow Approval')

@section('content')
@php
    $canEdit = Auth::user()?->hasPermission(\App\Enums\PermissionName::WorkflowEdit) ?? false;
@endphp

<div class="max-w-4xl mx-auto space-y-4">
    <!-- Top Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('dashboard.workflows.index') }}"
            class="h-9 px-3 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-xs font-bold inline-flex items-center gap-1.5 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            <span>Kembali</span>
        </a>

        @if($canEdit)
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('dashboard.workflows.edit', $workflow->id) }}"
                class="h-9 px-3.5 rounded-xl bg-white border border-slate-200 hover:border-azra-pine/40 text-slate-700 hover:text-azra-pine text-xs font-bold inline-flex items-center gap-1.5 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                <span>Edit</span>
            </a>

            @if(!$workflow->is_default)
            <form action="{{ route('dashboard.workflows.set-default', $workflow->id) }}" method="POST"
                data-confirm="Jadikan workflow {{ $workflow->name }} sebagai default?"
                data-confirm-title="Tetapkan Workflow Default"
                data-confirm-btn="Ya, Jadikan Default"
                data-confirm-cancel="Tidak">
                @csrf
                @method('PATCH')
                <button type="submit"
                    class="h-9 px-4 rounded-xl bg-azra-pine hover:bg-azra-dark text-white text-xs font-bold shadow-2xs cursor-pointer inline-flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>
                    <span>Jadikan Default</span>
                </button>
            </form>
            @endif
        </div>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 divide-y divide-slate-200">
        <!-- Header Workflow -->
        <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900">{{ $workflow->name }}</h2>
                <p class="text-xs text-slate-500 mt-1">{{ $workflow->description ?: 'Tidak ada deskripsi tambahan.' }}</p>
                <p class="text-[11px] text-slate-400 mt-1.5">Aturan Durasi: <span class="font-semibold text-slate-600">{{ $workflow->durationRuleLabel() }}</span></p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $workflow->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                    {{ $workflow->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
                @if($workflow->is_default)
                    <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">Default</span>
                @endif
            </div>
        </div>

        <!-- Langkah-Langkah Approval -->
        <div class="p-5 sm:p-6">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-5">Langkah-Langkah Approval</h3>

            <ol class="relative space-y-4">
                @foreach($workflow->steps as $index => $step)
                <li class="relative flex items-start gap-4">
                    @if(!$loop->last)
                        <span class="absolute left-3.5 top-8 -bottom-4 w-px bg-slate-200" aria-hidden="true"></span>
                    @endif
                    <span class="relative z-10 w-7 h-7 rounded-full bg-azra-pine text-white font-extrabold text-xs flex items-center justify-center shrink-0 tabular-nums">
                        {{ $step->step_order }}
                    </span>
                    <div class="flex-1 pb-2 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 last:border-b-0">
                        <div>
                            <div class="text-sm font-bold text-slate-800 flex items-center gap-2">
                                <span>{{ $step->name }}</span>
                                @if($loop->last)
                                    <span class="px-2 py-0.5 rounded bg-azra-mint text-azra-pine text-[10px] font-bold uppercase">Final</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                Role: <span class="font-semibold text-slate-700">{{ $step->role->display_name ?? '-' }}</span>
                                <span class="font-mono text-[11px] text-slate-400">({{ $step->role->name ?? '-' }})</span>
                            </div>
                        </div>
                        @if($step->is_required)
                            <span class="px-2 py-0.5 rounded bg-rose-50 text-rose-600 text-[10px] font-bold">Wajib</span>
                        @endif
                    </div>
                </li>
                @endforeach
            </ol>
        </div>
    </div>
</div>
@endsection
