<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'DokterAzra') - Portal Dokter RS Azra Bogor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        azra: {
                            pine: '#0B5A47',
                            dark: '#074033',
                            mint: '#EAF4F0',
                            input: '#EDF4F1',
                            surface: '#F8FAFB',
                            border: '#E6EFEA'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #F8FAFB; }
    </style>
</head>
<body class="text-slate-800 antialiased font-sans">
    <div class="max-w-md mx-auto min-h-screen bg-white shadow-xl relative pb-20 flex flex-col">
        <!-- Top App Bar -->
        <header class="bg-white border-b border-azra-border px-4 py-3 flex items-center justify-between sticky top-0 z-20">
            <div>
                <p class="text-xs text-slate-500">Selamat Bertugas,</p>
                <h1 class="text-base font-bold text-azra-dark">@yield('header_title', 'dr. Andi Pratama, Sp.PD')</h1>
            </div>
            <div class="flex items-center space-x-2">
                <a href="{{ route('settings.edit') }}" class="p-2 text-slate-600 hover:text-azra-pine rounded-full hover:bg-azra-mint">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                </a>
                <a href="{{ route('notifications.index') }}" class="p-2 text-slate-600 hover:text-azra-pine rounded-full hover:bg-azra-mint relative">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                    <span class="absolute top-2 right-2 w-2 h-2 bg-rose-500 rounded-full"></span>
                </a>
            </div>
        </header>

        <!-- Flash Message -->
        @if(session('success'))
            <div class="m-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm flex items-center space-x-2">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="m-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-sm flex items-center space-x-2">
                <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Main Content -->
        <main class="flex-1 p-4 bg-azra-surface">
            @yield('content')
        </main>

        <!-- Bottom Navigation Shell (Mobile-Like) -->
        <nav class="fixed bottom-0 max-w-md w-full bg-white border-t border-azra-border flex justify-around items-center py-2 z-30 shadow-lg">
            <a href="{{ route('home') }}" class="flex flex-col items-center py-1 px-3 {{ request()->routeIs('home') ? 'text-azra-pine font-bold' : 'text-slate-500 hover:text-azra-pine' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                <span class="text-[11px] mt-0.5">Beranda</span>
            </a>
            <a href="{{ route('patients.index') }}" class="flex flex-col items-center py-1 px-3 {{ request()->routeIs('patients.*') ? 'text-azra-pine font-bold' : 'text-slate-500 hover:text-azra-pine' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <span class="text-[11px] mt-0.5">Pasien</span>
            </a>
            <a href="{{ route('jasmed.index') }}" class="flex flex-col items-center py-1 px-3 {{ request()->routeIs('jasmed.*') ? 'text-azra-pine font-bold' : 'text-slate-500 hover:text-azra-pine' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span class="text-[11px] mt-0.5">Jasmed</span>
            </a>
            <a href="{{ route('leaves.index') }}" class="flex flex-col items-center py-1 px-3 {{ request()->routeIs('leaves.*') ? 'text-azra-pine font-bold' : 'text-slate-500 hover:text-azra-pine' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <span class="text-[11px] mt-0.5">Cuti</span>
            </a>
            <a href="{{ route('settings.edit') }}" class="flex flex-col items-center py-1 px-3 {{ request()->routeIs('settings.*') ? 'text-azra-pine font-bold' : 'text-slate-500 hover:text-azra-pine' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                <span class="text-[11px] mt-0.5">Akun</span>
            </a>
        </nav>
    </div>
</body>
</html>
