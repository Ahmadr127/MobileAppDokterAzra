<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Dashboard Operasional - RS Azra</title>

    <!-- Favicon & App Icon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        azra: {
                            pine: '#0B5A47',
                            dark: '#074033',
                            mint: '#EAF4F0',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-100 font-sans antialiased text-slate-800 flex items-center justify-center min-h-screen p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl border border-slate-200 p-8">
        <div class="text-center mb-6">
            @if(file_exists(public_path('images/logo.png')))
                <img src="{{ asset('images/logo.png') }}" alt="Logo DokterAzra" class="w-16 h-16 object-contain mx-auto mb-3 drop-shadow-sm">
            @else
                <div class="w-14 h-14 bg-azra-dark text-white rounded-xl mx-auto flex items-center justify-center font-bold text-lg mb-3 shadow">
                    AZ
                </div>
            @endif
            <h1 class="text-xl font-bold text-slate-800">Dashboard Operasional RS Azra</h1>
            <p class="text-xs text-slate-500 mt-1">Portal Khusus SDM, Keuangan & Manajemen</p>
        </div>

        @if($errors->any())
            <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('dashboard.login.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pengguna / Surel Staf</label>
                <input type="text" name="login" value="{{ old('login', 'sdm_azra') }}" required
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-azra-pine focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" value="password123" required
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs focus:ring-2 focus:ring-azra-pine focus:outline-none">
            </div>

            <button type="submit" class="w-full bg-azra-dark hover:bg-azra-pine text-white font-bold py-3 rounded-xl transition text-xs shadow-md flex items-center justify-center space-x-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path></svg>
                <span>Masuk ke Dashboard</span>
            </button>
        </form>

        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200"></div></div>
            <div class="relative flex justify-center text-xs uppercase"><span class="bg-white px-2 text-slate-400 font-semibold">Pilih Role Demo</span></div>
        </div>

        <div class="grid grid-cols-2 gap-2 text-xs">
            <form action="{{ route('dashboard.login.post') }}" method="POST">
                @csrf
                <input type="hidden" name="login" value="sdm_azra">
                <input type="hidden" name="password" value="password123">
                <button type="submit" class="w-full p-2.5 bg-slate-50 hover:bg-azra-mint border border-slate-200 rounded-lg text-left transition flex items-center space-x-2.5 cursor-pointer">
                    <div class="w-7 h-7 rounded-md bg-emerald-100 text-azra-pine flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="font-bold text-slate-800 truncate">1. SDM (L1)</div>
                        <div class="text-[10px] text-slate-500 truncate">Siti Rahmawati</div>
                    </div>
                </button>
            </form>

            <form action="{{ route('dashboard.login.post') }}" method="POST">
                @csrf
                <input type="hidden" name="login" value="direksi_azra">
                <input type="hidden" name="password" value="password123">
                <button type="submit" class="w-full p-2.5 bg-slate-50 hover:bg-azra-mint border border-slate-200 rounded-lg text-left transition flex items-center space-x-2.5 cursor-pointer">
                    <div class="w-7 h-7 rounded-md bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="font-bold text-slate-800 truncate">2. Direksi (L2)</div>
                        <div class="text-[10px] text-slate-500 truncate">dr. Hendra, MARS</div>
                    </div>
                </button>
            </form>

            <form action="{{ route('dashboard.login.post') }}" method="POST">
                @csrf
                <input type="hidden" name="login" value="keuangan_azra">
                <input type="hidden" name="password" value="password123">
                <button type="submit" class="w-full p-2.5 bg-slate-50 hover:bg-azra-mint border border-slate-200 rounded-lg text-left transition flex items-center space-x-2.5 cursor-pointer">
                    <div class="w-7 h-7 rounded-md bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="font-bold text-slate-800 truncate">3. Keuangan</div>
                        <div class="text-[10px] text-slate-500 truncate">Ahmad Fauzan, SE</div>
                    </div>
                </button>
            </form>

            <form action="{{ route('dashboard.login.post') }}" method="POST">
                @csrf
                <input type="hidden" name="login" value="superadmin">
                <input type="hidden" name="password" value="password123">
                <button type="submit" class="w-full p-2.5 bg-slate-50 hover:bg-azra-mint border border-slate-200 rounded-lg text-left transition flex items-center space-x-2.5 cursor-pointer">
                    <div class="w-7 h-7 rounded-md bg-purple-100 text-purple-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="font-bold text-slate-800 truncate">4. Superadmin</div>
                        <div class="text-[10px] text-slate-500 truncate">Administrator IT</div>
                    </div>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
