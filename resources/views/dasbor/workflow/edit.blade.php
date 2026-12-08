@extends('tata-letak.dasbor')

@section('title', 'Ubah Workflow Approval')
@section('page_title', 'Ubah Workflow Approval')

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    <div>
        <a href="{{ route('dashboard.workflows.show', $workflow->id) }}"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-xs font-bold transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            <span>Kembali ke Detail Workflow</span>
        </a>
    </div>

    <x-forms.workflow-form
        :form-action="route('dashboard.workflows.update', $workflow->id)"
        :roles="$roles"
        :workflow="$workflow"
    />
</div>
@endsection
