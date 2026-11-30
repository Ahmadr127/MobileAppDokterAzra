<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DokterAzra - Portal Mobile Dokter RS Azra Bogor</title>
    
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
    <div class="max-w-md w-full h-[680px] bg-white rounded-3xl shadow-2xl border border-slate-200 p-8 flex flex-col justify-between items-center text-center relative overflow-hidden">
        <div></div>

        <!-- Center Logo & Branding -->
        <div class="flex flex-col items-center">
            @if(file_exists(public_path('images/logo.png')))
                <div class="mb-6">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo DokterAzra" class="w-24 h-24 object-contain mx-auto drop-shadow-md">
                </div>
            @else
                <div class="w-24 h-24 bg-azra-mint rounded-3xl flex items-center justify-center mb-6 relative border-2 border-azra-pine/20 shadow-sm animate-pulse">
                    <span class="text-5xl text-azra-pine font-bold leading-none">+</span>
                    <span class="absolute text-sm font-extrabold text-azra-dark top-11">da</span>
                </div>
            @endif
            <h1 class="text-3xl font-extrabold text-azra-dark tracking-tight">DokterAzra</h1>
            <p class="text-sm font-medium text-slate-500 mt-2 max-w-[260px] leading-relaxed">
                Portal Mobile Dokter RS Azra Bogor
            </p>
        </div>

        <!-- Footer & Auto Redirect -->
        <div class="w-full flex flex-col items-center space-y-4">
            <div class="flex items-center space-x-2 text-xs text-azra-pine font-semibold">
                <svg class="animate-spin h-4 w-4 text-azra-pine" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>Memuat ekosistem dokter...</span>
            </div>
            <a href="{{ route('onboarding') }}" class="text-xs text-slate-400 hover:text-azra-pine transition">
                Klik jika tidak diarahkan otomatis
            </a>
            <span class="text-[11px] text-slate-400">Versi 1.0.0</span>
        </div>
    </div>

    <script>
        setTimeout(() => {
            window.location.href = "{{ route('onboarding') }}";
        }, 2200);
    </script>
</body>
</html>
