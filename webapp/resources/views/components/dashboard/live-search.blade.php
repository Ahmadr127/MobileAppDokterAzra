@props([
    'action',
    'search' => '',
    'placeholder' => 'Cari nama (min. 2 huruf)...',
    'containerId',
    'prefix' => 'liveSearch',
    'hiddenParams' => [],
])

<form id="{{ $prefix }}Form" action="{{ $action }}" method="GET" class="w-full sm:w-auto">
    @foreach($hiddenParams as $paramName => $paramValue)
        @if(!empty($paramValue))
            <input type="hidden" name="{{ $paramName }}" value="{{ $paramValue }}">
        @endif
    @endforeach
    <div class="relative w-full sm:w-64 lg:w-72">
        <input type="text" id="{{ $prefix }}Input" name="search" value="{{ $search ?? '' }}"
            maxlength="80" autocomplete="off"
            placeholder="{{ $placeholder }}"
            class="w-full pl-8 pr-8 py-1.5 rounded-xl border border-slate-200 bg-white text-xs text-slate-700 placeholder-slate-400 focus:outline-none focus:border-azra-pine">
        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
        </svg>
        <svg id="{{ $prefix }}Spinner" class="hidden w-3.5 h-3.5 text-azra-pine animate-spin absolute right-2.5 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
        <button type="button" id="{{ $prefix }}Clear" class="{{ !empty($search) ? '' : 'hidden' }} absolute right-2 top-1/2 -translate-y-1/2 p-0.5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer" title="Hapus pencarian">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    </div>
    <p id="{{ $prefix }}Hint" class="hidden text-[10px] text-amber-600 font-medium mt-1 pl-1">Ketik minimal 2 karakter untuk mencari...</p>
</form>

@push('scripts')
<script>
    initLiveSearch({
        formId: '{{ $prefix }}Form',
        inputId: '{{ $prefix }}Input',
        clearId: '{{ $prefix }}Clear',
        spinnerId: '{{ $prefix }}Spinner',
        hintId: '{{ $prefix }}Hint',
        containerId: '{{ $containerId }}'
    });
</script>
@endpush
