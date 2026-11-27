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
                            border: '#E6EFEA',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    </style>
</head>
<body class="bg-slate-900 font-sans antialiased text-slate-800 min-h-screen flex items-center justify-center p-0 md:p-6">

    <!-- Phone Frame Container (1:1 with Flutter Mobile App) -->
    <div class="w-full max-w-[425px] h-screen md:h-[900px] bg-azra-surface md:rounded-[44px] md:border-[10px] md:border-slate-800 shadow-2xl relative flex flex-col overflow-hidden">
        
        <!-- Status Bar (Simulating Phone Top Bar) -->
        <div class="bg-white px-7 pt-3 pb-2 flex justify-between items-center text-xs text-slate-800 font-semibold select-none flex-shrink-0 z-30">
            <span>17.17</span>
            <!-- Camera / Dynamic Notch cutout -->
            <div class="w-24 h-4 bg-slate-900 rounded-full hidden md:block"></div>
            <div class="flex items-center space-x-1.5 text-[11px]">
                <span>📶</span>
                <span>🔋</span>
            </div>
        </div>

        <!-- Dynamic Header Bar -->
        <header class="bg-white border-b border-azra-border px-5 py-3 flex items-center justify-between sticky top-0 z-20 flex-shrink-0">
            @yield('header_content')
        </header>

        <!-- Flash Messages -->
        @if(session('success'))
            <div class="mx-4 mt-3 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs flex items-center space-x-2 animate-fade">
                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mx-4 mt-3 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs flex items-center space-x-2 animate-fade">
                <svg class="w-4 h-4 text-rose-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Scrollable Main Content -->
        <main class="flex-1 overflow-y-auto p-4 pb-24 space-y-4">
            @yield('content')
        </main>

        <!-- Bottom Navigation Bar (Synchronized with Flutter) -->
        <nav class="absolute bottom-0 left-0 right-0 bg-white border-t border-azra-border flex justify-around items-center py-2 z-30 shadow-lg">
            <a href="{{ route('home') }}" class="flex flex-col items-center py-1 px-3 {{ request()->routeIs('home') ? 'text-azra-pine font-bold' : 'text-slate-400 hover:text-azra-pine' }}">
                <svg class="w-5 h-5" fill="{{ request()->routeIs('home') ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                <span class="text-[10px] mt-1">Beranda</span>
            </a>
            <a href="{{ route('patients.index') }}" class="flex flex-col items-center py-1 px-3 {{ request()->routeIs('patients.*') ? 'text-azra-pine font-bold' : 'text-slate-400 hover:text-azra-pine' }}">
                <svg class="w-5 h-5" fill="{{ request()->routeIs('patients.*') ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <span class="text-[10px] mt-1">Pasien</span>
            </a>
            <a href="{{ route('jasmed.index') }}" class="flex flex-col items-center py-1 px-3 {{ request()->routeIs('jasmed.*') ? 'text-azra-pine font-bold' : 'text-slate-400 hover:text-azra-pine' }}">
                <svg class="w-5 h-5" fill="{{ request()->routeIs('jasmed.*') ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span class="text-[10px] mt-1">Jasmed</span>
            </a>
            <a href="{{ route('leaves.index') }}" class="flex flex-col items-center py-1 px-3 {{ request()->routeIs('leaves.*') ? 'text-azra-pine font-bold' : 'text-slate-400 hover:text-azra-pine' }}">
                <svg class="w-5 h-5" fill="{{ request()->routeIs('leaves.*') ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <span class="text-[10px] mt-1">Cuti</span>
            </a>
            <a href="{{ route('settings.edit') }}" class="flex flex-col items-center py-1 px-3 {{ request()->routeIs('settings.*') ? 'text-azra-pine font-bold' : 'text-slate-400 hover:text-azra-pine' }}">
                <svg class="w-5 h-5" fill="{{ request()->routeIs('settings.*') ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                <span class="text-[10px] mt-1">Akun</span>
            </a>
        </nav>
    </div>

</body>
</html>
