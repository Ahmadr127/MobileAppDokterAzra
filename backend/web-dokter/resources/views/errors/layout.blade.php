<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') — @yield('title') | RS Azra Bogor</title>

    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
                    colors: {
                        azra: {
                            pine: '#0D5F5D',
                            dark: '#094745',
                            mint: '#EAF4F0',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-slate-100 font-sans antialiased text-slate-800 flex items-center justify-center p-4">
    @php
        $homeUrl = url('/login');
        $homeLabel = 'Ke Halaman Login';
        try {
            if (auth()->check()) {
                $homeUrl = route(auth()->user()->defaultHomeRoute());
                $homeLabel = auth()->user()->isDashboardStaff() ? 'Kembali ke Dashboard' : 'Kembali ke Beranda';
            }
        } catch (\Throwable $e) {
            $homeUrl = url('/login');
        }
    @endphp

    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <!-- Header Brand Tipis -->
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2.5">
                @if(file_exists(public_path('images/logo.png')))
                    <img src="{{ asset('images/logo.png') }}" alt="RS Azra Bogor" class="w-7 h-7 object-contain rounded-md">
                @else
                    <div class="w-7 h-7 rounded-md bg-azra-pine text-white font-bold text-xs flex items-center justify-center">AZ</div>
                @endif
                <span class="text-xs font-extrabold tracking-wide text-slate-700">RS AZRA BOGOR</span>
            </div>
            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 font-mono text-[11px] font-bold">HTTP @yield('code')</span>
        </div>

        <!-- Konten Error -->
        <div class="p-6 sm:p-8 text-center">
            <div class="w-12 h-12 mx-auto rounded-xl @yield('icon_bg', 'bg-azra-mint text-azra-pine') flex items-center justify-center mb-4">
                @yield('icon')
            </div>

            <div class="text-4xl font-extrabold tracking-tight text-slate-900 tabular-nums">@yield('code')</div>
            <h1 class="text-base font-bold text-slate-800 mt-1.5">@yield('title')</h1>
            <p class="text-xs text-slate-500 mt-2 leading-relaxed">@yield('message')</p>

            <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-2.5">
                <a href="{{ $homeUrl }}"
                    class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs shadow-2xs transition inline-flex items-center justify-center space-x-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                    <span>{{ $homeLabel }}</span>
                </a>
                <button type="button" onclick="window.history.length > 1 ? window.history.back() : window.location.href='{{ $homeUrl }}'"
                    class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs cursor-pointer transition inline-flex items-center justify-center space-x-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    <span>Halaman Sebelumnya</span>
                </button>
            </div>
        </div>
    </div>
</body>
</html>
