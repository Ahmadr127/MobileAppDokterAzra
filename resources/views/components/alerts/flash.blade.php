@props([
    'wrapperClass' => '',
])

@php
    $alerts = [];
    if (session('success')) {
        $alerts[] = [
            'type' => 'success',
            'title' => 'Berhasil',
            'message' => session('success'),
            'bg' => 'bg-emerald-50/90 border-emerald-200/80 border-l-emerald-500',
            'iconBg' => 'bg-emerald-500 text-white',
            'titleColor' => 'text-emerald-950',
            'textColor' => 'text-emerald-800',
            'closeColor' => 'text-emerald-600 hover:bg-emerald-100',
        ];
    }
    if (session('warning') || session('info')) {
        $alerts[] = [
            'type' => 'warning',
            'title' => session('warning') ? 'Perhatian' : 'Informasi',
            'message' => session('warning') ?? session('info'),
            'bg' => 'bg-amber-50/90 border-amber-200/80 border-l-amber-500',
            'iconBg' => 'bg-amber-500 text-white',
            'titleColor' => 'text-amber-950',
            'textColor' => 'text-amber-800',
            'closeColor' => 'text-amber-600 hover:bg-amber-100',
        ];
    }
    if (session('error')) {
        $alerts[] = [
            'type' => 'error',
            'title' => 'Terjadi Kesalahan',
            'message' => session('error'),
            'bg' => 'bg-rose-50/90 border-rose-200/80 border-l-rose-500',
            'iconBg' => 'bg-rose-500 text-white',
            'titleColor' => 'text-rose-950',
            'textColor' => 'text-rose-800',
            'closeColor' => 'text-rose-600 hover:bg-rose-100',
        ];
    }
@endphp

@foreach($alerts as $alert)
    <div role="alert" data-azra-alert
        class="{{ $wrapperClass }} rounded-xl border border-l-4 {{ $alert['bg'] }} px-4 py-3 shadow-2xs flex items-start justify-between gap-3 transition-all duration-200">
        <div class="flex items-start gap-3 min-w-0">
            <span class="w-6 h-6 rounded-full {{ $alert['iconBg'] }} flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
                @if($alert['type'] === 'success')
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                    </svg>
                @elseif($alert['type'] === 'warning')
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                    </svg>
                @else
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"></path>
                    </svg>
                @endif
            </span>
            <div class="min-w-0">
                <div class="text-xs sm:text-sm font-bold {{ $alert['titleColor'] }} leading-snug">{{ $alert['title'] }}</div>
                <p class="text-xs {{ $alert['textColor'] }} mt-0.5 leading-relaxed break-words">{{ $alert['message'] }}</p>
            </div>
        </div>
        <button type="button" onclick="this.closest('[data-azra-alert]').remove()" aria-label="Tutup notifikasi"
            class="p-1 rounded-lg {{ $alert['closeColor'] }} cursor-pointer shrink-0 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>
@endforeach
