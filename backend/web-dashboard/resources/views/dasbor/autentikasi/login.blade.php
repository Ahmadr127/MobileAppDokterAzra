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

            <button type="submit" class="w-full bg-azra-dark hover:bg-azra-pine text-white font-bold py-3 rounded-xl transition text-xs shadow-md">
                Masuk ke Dashboard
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
                <button type="submit" class="w-full p-2.5 bg-slate-50 hover:bg-azra-mint border border-slate-200 rounded-lg text-left transition">
                    <div class="font-bold text-slate-800">1. SDM (L1)</div>
                    <div class="text-[10px] text-slate-500">Siti Rahmawati</div>
                </button>
            </form>

            <form action="{{ route('dashboard.login.post') }}" method="POST">
                @csrf
                <input type="hidden" name="login" value="direksi_azra">
                <input type="hidden" name="password" value="password123">
                <button type="submit" class="w-full p-2.5 bg-slate-50 hover:bg-azra-mint border border-slate-200 rounded-lg text-left transition">
                    <div class="font-bold text-slate-800">2. Direksi (L2)</div>
                    <div class="text-[10px] text-slate-500">dr. Hendra, MARS</div>
                </button>
            </form>

            <form action="{{ route('dashboard.login.post') }}" method="POST">
                @csrf
                <input type="hidden" name="login" value="keuangan_azra">
                <input type="hidden" name="password" value="password123">
                <button type="submit" class="w-full p-2.5 bg-slate-50 hover:bg-azra-mint border border-slate-200 rounded-lg text-left transition">
                    <div class="font-bold text-slate-800">3. Keuangan</div>
                    <div class="text-[10px] text-slate-500">Ahmad Fauzan, SE</div>
                </button>
            </form>

            <form action="{{ route('dashboard.login.post') }}" method="POST">
                @csrf
                <input type="hidden" name="login" value="superadmin">
                <input type="hidden" name="password" value="password123">
                <button type="submit" class="w-full p-2.5 bg-slate-50 hover:bg-azra-mint border border-slate-200 rounded-lg text-left transition">
                    <div class="font-bold text-slate-800">4. Superadmin</div>
                    <div class="text-[10px] text-slate-500">Administrator IT</div>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
