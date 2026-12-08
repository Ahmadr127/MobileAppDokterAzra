@props([
    'id',
    'name',
    'label',
    'endpoint',
    'placeholder' => 'Cari...',
    'emptyText' => 'Data tidak ditemukan.',
    'selectedLabel' => '',
    'oldValue' => null,
])

@php
    $value = $oldValue ?: '';
    $displayText = $value !== '' ? $selectedLabel : '';
@endphp

<div class="relative" data-lazy-combobox="{{ $id }}">
    <label for="{{ $id }}_search" class="block text-xs font-bold text-slate-700 mb-1.5">
        {{ $label }}
    </label>
    <input type="hidden" name="{{ $name }}" id="{{ $id }}" value="{{ $value }}">

    <div class="relative">
        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
        </svg>

        <input type="text" id="{{ $id }}_search" value="{{ $displayText }}" autocomplete="off" maxlength="80" required
            role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="{{ $id }}_list"
            placeholder="{{ $placeholder }}"
            class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-8 pr-12 py-2.5 text-xs text-slate-700 placeholder-slate-400 hover:border-azra-pine/50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine/20 focus:border-azra-pine transition {{ $value ? 'font-medium' : '' }}">

        <svg id="{{ $id }}_spinner" class="hidden w-3.5 h-3.5 text-azra-pine animate-spin absolute right-7 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>

        <button type="button" id="{{ $id }}_clear" title="Hapus pilihan"
            class="{{ $displayText !== '' ? '' : 'hidden' }} absolute right-7 top-1/2 -translate-y-1/2 p-1 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>

        <button type="button" id="{{ $id }}_toggle" tabindex="-1" aria-label="Buka daftar pilihan"
            class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-azra-pine cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
        </button>
    </div>

    <div id="{{ $id }}_panel"
        class="hidden absolute left-0 right-0 z-30 mt-1.5 bg-white border border-slate-200 rounded-2xl shadow-lg overflow-hidden">
        <div id="{{ $id }}_list" role="listbox" class="max-h-52 overflow-y-auto divide-y divide-slate-100 text-xs"></div>
        <div id="{{ $id }}_footer" class="hidden px-3 py-2 text-[11px] text-center text-slate-400 border-t border-slate-100 bg-slate-50/50">
            Memuat data lainnya...
        </div>
    </div>
</div>

@push('scripts')
<script>
    initLazyCombobox({
        id: '{{ $id }}',
        endpoint: '{{ $endpoint }}',
        emptyText: '{{ $emptyText }}'
    });
</script>
@endpush
