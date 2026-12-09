<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Portal DokterAzra - RS Azra Bogor</title>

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
                            pine: '#007774',
                            dark: '#094745',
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
            <h1 class="text-2xl font-bold text-azra-dark">Masuk Portal DokterAzra</h1>
            <p class="text-sm text-slate-500 mt-1">Gunakan Username dan Kata Sandi RS Azra Anda</p>
        </div>

        @if($errors->any())
            <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required
                    class="w-full bg-azra-input border-0 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-azra-pine focus:bg-white transition"
                    placeholder="Masukkan Username Anda">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi</label>
                <div class="relative">
                    <input type="password" name="password" id="password_input" required
                        class="w-full bg-azra-input border-0 rounded-xl pl-4 pr-11 py-3 text-sm focus:ring-2 focus:ring-azra-pine focus:bg-white transition"
                        placeholder="Masukkan kata sandi Anda">
                    <button type="button" onclick="togglePasswordVisibility()"
                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-azra-pine transition cursor-pointer"
                        title="Tampilkan / Sembunyikan Kata Sandi">
                        <svg id="eyeIconClosed" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                        </svg>
                        <svg id="eyeIconOpen" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit"
                class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3 rounded-xl transition shadow-md shadow-azra-pine/20 flex items-center justify-center space-x-2 cursor-pointer">
                <span>Masuk</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
            </button>
        </form>
    </div>

    <script>
        function togglePasswordVisibility() {
            const input = document.getElementById('password_input');
            const eyeClosed = document.getElementById('eyeIconClosed');
            const eyeOpen = document.getElementById('eyeIconOpen');

            if (input.type === 'password') {
                input.type = 'text';
                eyeClosed.classList.add('hidden');
                eyeOpen.classList.remove('hidden');
            } else {
                input.type = 'password';
                eyeOpen.classList.add('hidden');
                eyeClosed.classList.remove('hidden');
            }
        }
    </script>
    <x-scripts.prevent-double-submit />
</body>
</html>
