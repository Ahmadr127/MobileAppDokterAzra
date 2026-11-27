<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Portal Dokter - RS Azra</title>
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
                            surface: '#F8FAFB',
                            border: '#E6EFEA',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-900 font-sans antialiased text-slate-800 min-h-screen flex items-center justify-center p-0 md:p-6">

    <!-- Phone Frame Container (1:1 with Flutter Mobile App) -->
    <div class="w-full max-w-[425px] h-screen md:h-[900px] bg-white md:rounded-[44px] md:border-[10px] md:border-slate-800 shadow-2xl relative flex flex-col overflow-hidden">
        
        <!-- Status Bar -->
        <div class="bg-white px-7 pt-3 pb-2 flex justify-between items-center text-xs text-slate-800 font-semibold select-none flex-shrink-0 z-30">
            <span>17.17</span>
            <div class="w-24 h-4 bg-slate-900 rounded-full hidden md:block"></div>
            <div class="flex items-center space-x-1.5 text-[11px]">
                <span>📶</span>
                <span>🔋</span>
            </div>
        </div>

        <!-- Scrollable Body -->
        <div class="flex-1 overflow-y-auto px-6 py-6">
            <div class="flex flex-col items-center mb-6">
                <!-- Medical Cross Logo -->
                <div class="w-16 h-16 bg-azra-mint rounded-2xl flex items-center justify-center mb-3 relative border border-azra-pine/20">
                    <span class="text-3xl text-azra-pine font-bold">+</span>
                    <span class="absolute text-[11px] font-bold text-azra-dark top-7">da</span>
                </div>
                <h1 class="text-xl font-bold text-azra-dark">Masuk Portal Dokter</h1>
                <p class="text-xs text-slate-500 mt-1">Gunakan NIP/Email terdaftar di RS Azra</p>
            </div>

            @if($errors->any())
                <div class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">NIP atau Surel</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-3 text-azra-pine">👤</span>
                        <input type="text" name="login" value="{{ old('login', '198504122010121001') }}" required
                            class="w-full bg-azra-input border-0 rounded-xl pl-10 pr-4 py-3 text-xs focus:ring-2 focus:ring-azra-pine focus:bg-white transition"
                            placeholder="Contoh: 198504122010121001">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-3 text-azra-pine">🔒</span>
                        <input type="password" name="password" value="password123" required
                            class="w-full bg-azra-input border-0 rounded-xl pl-10 pr-4 py-3 text-xs focus:ring-2 focus:ring-azra-pine focus:bg-white transition"
                            placeholder="Masukkan kata sandi Anda">
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3.5 rounded-xl text-xs transition shadow-md shadow-azra-pine/20">
                    Masuk
                </button>
            </form>

            <div class="relative my-6">
                <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200"></div></div>
                <div class="relative flex justify-center text-xs uppercase"><span class="bg-white px-2 text-slate-400 font-semibold text-[10px]">Atau Pilih Dokter (Demo)</span></div>
            </div>

            <div class="space-y-2">
                <form action="{{ route('login.post') }}" method="POST">
                    @csrf
                    <input type="hidden" name="login" value="198504122010121001">
                    <input type="hidden" name="password" value="password123">
                    <button type="submit" class="w-full text-left p-3 rounded-2xl border border-azra-border hover:bg-azra-mint/40 flex items-center justify-between transition">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-full bg-azra-mint text-azra-pine font-bold flex items-center justify-center text-xs">A</div>
                            <div>
                                <div class="font-bold text-xs text-slate-800">dr. Andi Pratama, Sp.PD</div>
                                <div class="text-[10px] text-slate-500">Spesialis Penyakit Dalam</div>
                            </div>
                        </div>
                        <span class="text-[11px] bg-azra-mint text-azra-pine font-bold px-2.5 py-1 rounded-lg">Pilih</span>
                    </button>
                </form>

                <form action="{{ route('login.post') }}" method="POST">
                    @csrf
                    <input type="hidden" name="login" value="198211052008121004">
                    <input type="hidden" name="password" value="password123">
                    <button type="submit" class="w-full text-left p-3 rounded-2xl border border-azra-border hover:bg-azra-mint/40 flex items-center justify-between transition">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-full bg-azra-mint text-azra-pine font-bold flex items-center justify-center text-xs">R</div>
                            <div>
                                <div class="font-bold text-xs text-slate-800">dr. Riko Kusuma, Sp.A</div>
                                <div class="text-[10px] text-slate-500">Spesialis Anak</div>
                            </div>
                        </div>
                        <span class="text-[11px] bg-azra-mint text-azra-pine font-bold px-2.5 py-1 rounded-lg">Pilih</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
