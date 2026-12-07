@props([
    'id',
    'title',
    'subtitle' => null,
    'maxWidth' => 'max-w-lg',
])

<div id="{{ $id }}" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs hidden flex items-center justify-center z-50 p-4"
    onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="bg-white rounded-2xl {{ $maxWidth }} w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-200">
        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-3">
            <div>
                <h3 class="font-bold text-sm sm:text-base text-slate-800">{{ $title }}</h3>
                @if($subtitle)
                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button" onclick="document.getElementById('{{ $id }}').classList.add('hidden')"
                aria-label="Tutup modal"
                class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <div class="p-5 sm:p-6">
            {{ $slot }}
        </div>
    </div>
</div>
