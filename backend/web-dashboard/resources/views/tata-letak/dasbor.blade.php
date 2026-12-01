<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard Operasional') - RS Azra Bogor</title>

    <!-- Favicon & App Icon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">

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
                            border: '#E6EFEA',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-100 font-sans antialiased text-slate-800">
    <div class="min-h-screen flex">
        <!-- Sidebar (Deep Pine #074033) -->
        <aside class="w-64 bg-azra-dark text-white flex flex-col justify-between shadow-xl flex-shrink-0">
            <div>
                <!-- Brand Header -->
                <div class="h-16 flex items-center px-6 border-b border-white/10 space-x-3">
                    @if(file_exists(public_path('images/logo.png')))
                        <img src="{{ asset('images/logo.png') }}" alt="Logo DokterAzra" class="w-9 h-9 object-contain rounded-lg bg-white p-0.5 shadow-sm shrink-0">
                    @else
                        <div class="w-8 h-8 rounded-lg bg-emerald-400 text-azra-dark font-bold flex items-center justify-center text-sm shadow">
                            AZ
                        </div>
                    @endif
                    <div>
                        <div class="font-extrabold text-sm tracking-wide">RS AZRA BOGOR</div>
                        <div class="text-[10px] text-emerald-300">Portal Operasional & Persetujuan</div>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="p-4 space-y-1 text-xs font-semibold">
                    <div class="px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-emerald-400/80">Menu Utama</div>
                    
                    <a href="{{ route('dashboard.leaves.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard.leaves.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Persetujuan Cuti Dokter</span>
                    </a>

                    <a href="{{ route('dashboard.jasmed.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard.jasmed.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span>Manajemen Jasmed</span>
                    </a>

                    <div class="pt-4 px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-emerald-400/80">Administrasi</div>

                    <a href="{{ route('dashboard.announcements.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard.announcements.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
                        <span>Pengumuman RS</span>
                    </a>

                    <a href="{{ route('dashboard.audit.index') }}" class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard.audit.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                        <span>Catatan Audit Sistem</span>
                    </a>
                </nav>
            </div>

            <!-- User Footer Profile -->
            <div class="p-4 border-t border-white/10">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="font-bold text-xs truncate max-w-[140px]">{{ Auth::user()?->name ?? 'Petugas RS Azra' }}</div>
                        <div class="text-[10px] text-emerald-300 uppercase font-semibold">{{ Auth::user()?->role ?? 'Admin' }}</div>
                    </div>
                    <form action="{{ route('dashboard.logout') }}" method="POST"
                        data-confirm="Apakah Anda yakin ingin keluar dari Portal Operasional RS Azra?"
                        data-confirm-title="Konfirmasi Keluar"
                        data-confirm-btn="Ya, Keluar"
                        data-confirm-cancel="Tidak"
                        data-confirm-danger="true">
                        @csrf
                        <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-300 rounded-lg transition cursor-pointer" title="Keluar">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">
            <!-- Topbar -->
            <header class="h-16 bg-white border-b border-slate-200 px-8 flex items-center justify-between sticky top-0 z-10">
                <h1 class="text-lg font-bold text-slate-800">@yield('page_title', 'Dashboard')</h1>
                <div class="flex items-center space-x-3">
                    <span class="text-xs bg-azra-mint text-azra-pine font-bold px-3 py-1.5 rounded-full">
                        {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
                    </span>
                </div>
            </header>

            <main class="p-8">
                @if(session('success'))
                    <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm flex items-center space-x-2">
                        <svg class="w-5 h-5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if(session('error'))
                    <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-sm flex items-center space-x-2">
                        <svg class="w-5 h-5 text-rose-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- REUSABLE POP-UP KONFIRMASI YA / TIDAK -->
    <div id="azraConfirmModal" class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
        <div id="azraConfirmBox" class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 text-center transform scale-95 transition-all duration-200">
            <!-- Icon Dynamic -->
            <div id="azraConfirmIconWrapper" class="w-14 h-14 mx-auto rounded-full bg-azra-mint flex items-center justify-center text-azra-pine mb-4">
                <svg id="azraConfirmIconDefault" class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <svg id="azraConfirmIconDanger" class="w-7 h-7 hidden text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>

            <!-- Title & Message -->
            <h3 id="azraConfirmTitle" class="text-base font-extrabold text-slate-800">Konfirmasi Tindakan</h3>
            <p id="azraConfirmMessage" class="text-xs text-slate-500 mt-2 leading-relaxed">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>

            <!-- Action Buttons: Tidak & Ya -->
            <div class="grid grid-cols-2 gap-2.5 mt-6">
                <button type="button" id="azraConfirmCancelBtn" class="w-full py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition cursor-pointer flex items-center justify-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    <span id="azraConfirmCancelBtnText">Tidak</span>
                </button>
                <button type="button" id="azraConfirmYesBtn" class="w-full py-2.5 px-3 bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs rounded-xl transition shadow-md shadow-azra-pine/20 cursor-pointer flex items-center justify-center space-x-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span id="azraConfirmYesBtnText">Ya, Lanjutkan</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        let azraConfirmCallback = null;

        function openAzraConfirm({ title, message, yesText, cancelText, isDanger, onConfirm }) {
            const modal = document.getElementById('azraConfirmModal');
            const box = document.getElementById('azraConfirmBox');
            const iconWrap = document.getElementById('azraConfirmIconWrapper');
            const iconDef = document.getElementById('azraConfirmIconDefault');
            const iconDan = document.getElementById('azraConfirmIconDanger');
            const yesBtn = document.getElementById('azraConfirmYesBtn');
            const yesBtnText = document.getElementById('azraConfirmYesBtnText');
            const cancelBtnText = document.getElementById('azraConfirmCancelBtnText');

            document.getElementById('azraConfirmTitle').textContent = title || 'Konfirmasi Tindakan';
            document.getElementById('azraConfirmMessage').textContent = message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            yesBtnText.textContent = yesText || 'Ya';
            cancelBtnText.textContent = cancelText || 'Tidak';

            if (isDanger) {
                iconWrap.className = 'w-14 h-14 mx-auto rounded-full bg-rose-50 flex items-center justify-center text-rose-600 mb-4';
                iconDef.classList.add('hidden');
                iconDan.classList.remove('hidden');
                yesBtn.className = 'w-full py-2.5 px-3 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl transition shadow-md shadow-rose-600/20 cursor-pointer flex items-center justify-center space-x-1.5';
            } else {
                iconWrap.className = 'w-14 h-14 mx-auto rounded-full bg-azra-mint flex items-center justify-center text-azra-pine mb-4';
                iconDef.classList.remove('hidden');
                iconDan.classList.add('hidden');
                yesBtn.className = 'w-full py-2.5 px-3 bg-azra-pine hover:bg-azra-dark text-white font-bold text-xs rounded-xl transition shadow-md shadow-azra-pine/20 cursor-pointer flex items-center justify-center space-x-1.5';
            }

            azraConfirmCallback = onConfirm;
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                box.classList.remove('scale-95');
                box.classList.add('scale-100');
            }, 10);
        }

        function closeAzraConfirm() {
            const modal = document.getElementById('azraConfirmModal');
            const box = document.getElementById('azraConfirmBox');
            modal.classList.add('opacity-0');
            box.classList.remove('scale-100');
            box.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                azraConfirmCallback = null;
            }, 200);
        }

        document.getElementById('azraConfirmCancelBtn').addEventListener('click', closeAzraConfirm);
        document.getElementById('azraConfirmModal').addEventListener('click', (e) => {
            if (e.target === e.currentTarget) closeAzraConfirm();
        });
        document.getElementById('azraConfirmYesBtn').addEventListener('click', () => {
            if (typeof azraConfirmCallback === 'function') {
                const cb = azraConfirmCallback;
                closeAzraConfirm();
                cb();
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('form[data-confirm]').forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (this.dataset.confirmed === 'true') return;
                    e.preventDefault();

                    const targetForm = this;
                    openAzraConfirm({
                        title: targetForm.dataset.confirmTitle || 'Konfirmasi',
                        message: targetForm.dataset.confirm,
                        yesText: targetForm.dataset.confirmBtn || 'Ya',
                        cancelText: targetForm.dataset.confirmCancel || 'Tidak',
                        isDanger: targetForm.dataset.confirmDanger === 'true',
                        onConfirm: () => {
                            targetForm.dataset.confirmed = 'true';
                            targetForm.submit();
                        }
                    });
                });
            });
        });
    </script>
</body>
</html>
