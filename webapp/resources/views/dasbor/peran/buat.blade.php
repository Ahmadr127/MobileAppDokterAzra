@extends('tata-letak.dasbor')

@section('title', 'Buat Role Baru')
@section('page_title', 'Buat Role Baru')

@section('content')
<div class="max-w-5xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <a href="{{ route('dashboard.roles.index') }}"
            class="inline-flex items-center space-x-1.5 px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-azra-pine hover:border-azra-pine/40 text-xs font-bold transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
            <span>Kembali ke Daftar Role</span>
        </a>
    </div>

    <x-forms.role-form
        :form-action="route('dashboard.roles.store')"
        :permissions-by-group="$permissionsByGroup"
    />
</div>
@endsection
