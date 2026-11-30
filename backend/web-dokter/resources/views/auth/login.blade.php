<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Portal Dokter - RS Azra</title>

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
                            input: '#EDF4F1',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-50 font-sans antialiased text-slate-800 flex items-center justify-center min-h-screen p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl border border-slate-100 p-8">
        <div class="flex flex-col items-center mb-6">
            @if(file_exists(public_path('images/logo.png')))
                <div class="mb-4">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo DokterAzra" class="w-16 h-16 object-contain mx-auto drop-shadow-sm">
                </div>
            @else
                <div class="w-16 h-16 bg-azra-mint rounded-2xl flex items-center justify-center mb-4 relative">
                    <span class="text-3xl text-azra-pine font-bold">+</span>
                    <span class="absolute text-[11px] font-bold text-azra-dark top-7">da</span>
                </div>
            @endif
            <h1 class="text-2xl font-bold text-azra-dark">Masuk Portal Dokter</h1>
            <p class="text-sm text-slate-500 mt-1">Gunakan NIP/Email terdaftar di RS Azra</p>
        </div>

        @if($errors->any())
            <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">NIP atau Surel</label>
                <input type="text" name="login" value="{{ old('login', '198504122010121001') }}" required
                    class="w-full bg-azra-input border-0 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-azra-pine focus:bg-white transition"
                    placeholder="Contoh: 198504122010121001">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" value="password123" required
                    class="w-full bg-azra-input border-0 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-azra-pine focus:bg-white transition"
                    placeholder="Masukkan kata sandi Anda">
            </div>

            <button type="submit"
                class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3 rounded-xl transition shadow-md shadow-azra-pine/20 flex items-center justify-center space-x-2 cursor-pointer">
                <span>Masuk</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
            </button>
        </form>

        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200"></div></div>
            <div class="relative flex justify-center text-xs uppercase"><span class="bg-white px-2 text-slate-400 font-semibold">Atau Pilih Dokter (Demo)</span></div>
        </div>

        <div class="space-y-2">
            <form action="{{ route('login.post') }}" method="POST">
                @csrf
                <input type="hidden" name="login" value="198504122010121001">
                <input type="hidden" name="password" value="password123">
                <button type="submit" class="w-full text-left p-3 rounded-xl border border-azra-border hover:bg-azra-mint/40 flex items-center justify-between transition">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-full bg-azra-mint text-azra-pine font-bold flex items-center justify-center text-sm">A</div>
                        <div>
                            <div class="font-bold text-xs text-slate-800">dr. Andi Pratama, Sp.PD</div>
                            <div class="text-[11px] text-slate-500">Spesialis Penyakit Dalam</div>
                        </div>
                    </div>
                    <span class="text-xs bg-azra-mint text-azra-pine font-bold px-2 py-1 rounded">Pilih</span>
                </button>
            </form>

            <form action="{{ route('login.post') }}" method="POST">
                @csrf
                <input type="hidden" name="login" value="198211052008121004">
                <input type="hidden" name="password" value="password123">
                <button type="submit" class="w-full text-left p-3 rounded-xl border border-azra-border hover:bg-azra-mint/40 flex items-center justify-between transition">
                    <div class="flex items-center space-x-3">
                        <div class="w-9 h-9 rounded-full bg-azra-mint text-azra-pine font-bold flex items-center justify-center text-sm">R</div>
                        <div>
                            <div class="font-bold text-xs text-slate-800">dr. Riko Kusuma, Sp.A</div>
                            <div class="text-[11px] text-slate-500">Spesialis Anak</div>
                        </div>
                    </div>
                    <span class="text-xs bg-azra-mint text-azra-pine font-bold px-2 py-1 rounded">Pilih</span>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
