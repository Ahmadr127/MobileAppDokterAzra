<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Onboarding - DokterAzra RS Azra Bogor</title>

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
                            border: '#E6EFEA',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-100 font-sans antialiased text-slate-800 flex items-center justify-center min-h-screen p-4">
    <div class="max-w-md w-full h-[680px] bg-white rounded-3xl shadow-2xl border border-slate-200 p-8 flex flex-col justify-between relative overflow-hidden">
        <!-- Top Action Bar -->
        <div class="flex justify-between items-center w-full">
            <span id="stepCounter" class="text-xs font-bold text-slate-400">1/4</span>
            <a href="{{ route('login') }}" class="text-xs font-semibold text-slate-500 hover:text-azra-pine transition">
                Lewati
            </a>
        </div>

        <!-- Slides Container -->
        <div class="flex-1 flex flex-col justify-center items-center text-center my-auto">
            <!-- Slide 1 -->
            <div id="slide-0" class="slide-content transition-all duration-300">
                <div class="w-32 h-32 mx-auto bg-azra-mint rounded-full flex items-center justify-center border-4 border-azra-pine/15 mb-8 shadow-inner">
                    <svg class="w-14 h-14 text-azra-pine" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </div>
                <h2 class="text-2xl font-extrabold text-azra-dark">Real Pasien App</h2>
                <p class="text-sm text-slate-500 mt-3 max-w-[280px] mx-auto leading-relaxed">
                    Akses langsung rekam medis dan daftar pasien rawat inap dan rawat jalan DPJP secara akurat dalam satu sentuhan praktis.
                </p>
            </div>

            <!-- Slide 2 -->
            <div id="slide-1" class="slide-content hidden transition-all duration-300">
                <div class="w-32 h-32 mx-auto bg-azra-mint rounded-full flex items-center justify-center border-4 border-azra-pine/15 mb-8 shadow-inner">
                    <svg class="w-14 h-14 text-azra-pine" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                </div>
                <h2 class="text-2xl font-extrabold text-azra-dark">Pantau Jadwal Visite</h2>
                <p class="text-sm text-slate-500 mt-3 max-w-[280px] mx-auto leading-relaxed">
                    Tandai penyelesaian visite pasien bangsal dengan timestamp waktu nyata dan sinkronisasi otomatis ke sistem bangsal rumah sakit.
                </p>
            </div>

            <!-- Slide 3 -->
            <div id="slide-2" class="slide-content hidden transition-all duration-300">
                <div class="w-32 h-32 mx-auto bg-azra-mint rounded-full flex items-center justify-center border-4 border-azra-pine/15 mb-8 shadow-inner">
                    <svg class="w-14 h-14 text-azra-pine" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
                <h2 class="text-2xl font-extrabold text-azra-dark">Transparansi Real Bill Jasmed</h2>
                <p class="text-sm text-slate-500 mt-3 max-w-[280px] mx-auto leading-relaxed">
                    Pantau rincian jasa medis per periode dengan fitur privasi masking nominal yang aman dibuka saat berada di ruang publik.
                </p>
            </div>

            <!-- Slide 4 -->
            <div id="slide-3" class="slide-content hidden transition-all duration-300">
                <div class="w-32 h-32 mx-auto bg-azra-mint rounded-full flex items-center justify-center border-4 border-azra-pine/15 mb-8 shadow-inner">
                    <svg class="w-14 h-14 text-azra-pine" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h2 class="text-2xl font-extrabold text-azra-dark">Pengajuan Cuti 2-Level</h2>
                <p class="text-sm text-slate-500 mt-3 max-w-[280px] mx-auto leading-relaxed">
                    Delegasikan dokter pengganti Poli dan IGD secara terpisah dengan alur persetujuan transparan dari SDM dan Direksi RS Azra.
                </p>
            </div>
        </div>

        <!-- Pagination Dots & Button -->
        <div class="w-full flex flex-col items-center space-y-6">
            <!-- Dots -->
            <div class="flex space-x-2">
                <button onclick="goToSlide(0)" id="dot-0" class="h-2 w-7 bg-azra-pine rounded-full transition-all duration-300"></button>
                <button onclick="goToSlide(1)" id="dot-1" class="h-2 w-2 bg-slate-200 rounded-full transition-all duration-300"></button>
                <button onclick="goToSlide(2)" id="dot-2" class="h-2 w-2 bg-slate-200 rounded-full transition-all duration-300"></button>
                <button onclick="goToSlide(3)" id="dot-3" class="h-2 w-2 bg-slate-200 rounded-full transition-all duration-300"></button>
            </div>

            <!-- Next / Finish Button -->
            <button id="btnNext" onclick="nextSlide()"
                class="w-full bg-azra-pine hover:bg-azra-dark text-white font-bold py-3.5 rounded-xl transition shadow-lg shadow-azra-pine/20 text-sm flex items-center justify-center space-x-2 cursor-pointer">
                <span id="btnNextText">Lanjut</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </button>
        </div>
    </div>

    <script>
        let currentSlide = 0;
        const totalSlides = 4;

        function updateSlideUI() {
            document.getElementById('stepCounter').textContent = `${currentSlide + 1}/${totalSlides}`;

            for (let i = 0; i < totalSlides; i++) {
                const slide = document.getElementById(`slide-${i}`);
                const dot = document.getElementById(`dot-${i}`);

                if (i === currentSlide) {
                    slide.classList.remove('hidden');
                    dot.classList.remove('w-2', 'bg-slate-200');
                    dot.classList.add('w-7', 'bg-azra-pine');
                } else {
                    slide.classList.add('hidden');
                    dot.classList.remove('w-7', 'bg-azra-pine');
                    dot.classList.add('w-2', 'bg-slate-200');
                }
            }

            const btnNextText = document.getElementById('btnNextText');
            if (currentSlide === totalSlides - 1) {
                btnNextText.textContent = 'Mulai Sekarang';
            } else {
                btnNextText.textContent = 'Lanjut';
            }
        }

        function nextSlide() {
            if (currentSlide < totalSlides - 1) {
                currentSlide++;
                updateSlideUI();
            } else {
                window.location.href = "{{ route('login') }}";
            }
        }

        function goToSlide(idx) {
            currentSlide = idx;
            updateSlideUI();
        }
    </script>
</body>
</html>
