@props([
    'id',
    'name',
    'label',
    'selectedDoctor' => null,
    'oldValue' => null,
])

@php
    $value = $oldValue ?: ($selectedDoctor?->id ?? '');
    $displayText = $selectedDoctor?->full_name ?? '-';
@endphp

<div class="relative" data-doctor-picker="{{ $id }}">
    <label for="{{ $id }}_trigger" class="block text-xs font-bold text-slate-700 mb-1">
        {{ $label }} <span class="text-rose-500">*</span>
    </label>
    <input type="hidden" name="{{ $name }}" id="{{ $id }}" value="{{ $value }}" required>

    <div class="relative">
        <button type="button" id="{{ $id }}_trigger" aria-haspopup="listbox" aria-expanded="false"
            class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-3 pr-14 py-2 text-left text-xs sm:text-sm text-slate-800 hover:border-azra-pine/50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-azra-pine focus:border-azra-pine transition flex items-center justify-between cursor-pointer">
            <span id="{{ $id }}_label" class="truncate {{ $value ? 'text-slate-800 font-medium' : 'text-slate-400' }}">{{ $displayText }}</span>
        </button>

        <button type="button" id="{{ $id }}_clear" title="Hapus pilihan dokter"
            class="{{ $value ? '' : 'hidden' }} absolute right-7 top-1/2 -translate-y-1/2 p-1 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>

        <span class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
        </span>
    </div>

    <div id="{{ $id }}_panel"
        class="hidden absolute left-0 right-0 z-30 mt-1.5 bg-white border border-slate-200 rounded-2xl shadow-lg overflow-hidden">
        <div class="p-2 border-b border-slate-100 bg-slate-50/70">
            <div class="relative">
                <input type="text" id="{{ $id }}_search" autocomplete="off" maxlength="80"
                    placeholder="Cari nama / spesialisasi dokter..."
                    class="w-full pl-8 pr-8 py-1.5 rounded-xl border border-slate-200 bg-white text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-azra-pine">
                <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                <svg id="{{ $id }}_spinner" class="hidden w-3.5 h-3.5 text-azra-pine animate-spin absolute right-2.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
            </div>
        </div>
        <div id="{{ $id }}_list" role="listbox" class="max-h-56 overflow-y-auto divide-y divide-slate-100 text-xs"></div>
        <div id="{{ $id }}_footer" class="hidden px-3 py-2 text-[11px] text-center text-slate-400 border-t border-slate-100 bg-slate-50/50">
            Memuat dokter lainnya...
        </div>
    </div>
</div>
