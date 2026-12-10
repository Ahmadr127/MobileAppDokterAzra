<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'DokterAzra') - Portal Dokter RS Azra Bogor</title>
    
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
                            pine: '#007774',
                            dark: '#094745',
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
    @php
        $fontScale = session('font_scale', request()->cookie('font_scale', 'normal'));
    @endphp
    <style>
        body { background-color: #F8FAFB; }
        @if($fontScale === 'large')
            html { font-size: 17px !important; }
        @elseif($fontScale === 'extra_large')
            html { font-size: 18.5px !important; }
        @else
            html { font-size: 16px !important; }
        @endif
        .scrollbar-none {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .scrollbar-none::-webkit-scrollbar {
            display: none;
        }
    </style>
    <x-styles.micro-animations />
</head>
<body class="bg-slate-100 text-slate-800 antialiased font-sans">
    @php
        $unreadNotifCount = Auth::check()
            ? \App\Models\Notification::where('user_id', Auth::id())->where('is_read', false)->count()
            : 0;
    @endphp
    <div class="max-w-2xl mx-auto min-h-screen bg-azra-surface sm:border-x sm:border-slate-200/80 relative {{ View::hasSection('hide_nav') ? 'pb-6' : 'pb-24' }} flex flex-col">
        @if(!View::hasSection('hide_nav'))
        <!-- Top App Bar -->
        <header class="bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-6 py-3.5 flex items-center justify-between sticky top-0 z-20">
            <div class="flex items-center space-x-3 min-w-0">
                @if(file_exists(public_path('images/logo.png')))
                    <img src="{{ asset('images/logo.png') }}" alt="Logo DokterAzra" class="w-9 h-9 object-contain rounded-xl bg-azra-mint/50 p-1 shrink-0">
                @endif
                <div class="min-w-0">
                    <p class="text-[11px] font-medium text-slate-500">Selamat Bertugas,</p>
                    <h1 class="text-sm sm:text-base font-bold text-azra-dark truncate">@yield('header_title', $currentDoctor?->full_name ?? Auth::user()?->name ?? 'Dokter RS Azra')</h1>
                </div>
            </div>
            <div class="flex items-center space-x-1.5 shrink-0">
                <a href="{{ route('notifications.index') }}" class="p-2.5 text-slate-600 hover:text-azra-pine rounded-xl hover:bg-azra-mint/60 relative transition" title="Notifikasi" aria-label="Notifikasi{{ $unreadNotifCount > 0 ? ' (' . $unreadNotifCount . ' belum dibaca)' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                    @if($unreadNotifCount > 0)
                        <span class="absolute top-1 right-1 min-w-[1.125rem] h-[1.125rem] px-1 bg-rose-500 text-white text-[10px] font-bold leading-none rounded-full ring-2 ring-white flex items-center justify-center tabular-nums">
                            {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
                        </span>
                    @endif
                </a>
            </div>
        </header>
        @endif

        <!-- Flash Message -->
        @if(session('success'))
            <div class="mx-4 sm:mx-6 mt-4 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs sm:text-sm font-medium flex items-center space-x-2.5 shadow-2xs">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mx-4 sm:mx-6 mt-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs sm:text-sm font-medium flex items-center space-x-2.5 shadow-2xs">
                <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Main Content -->
        <main class="flex-1 p-4 sm:p-6 azra-page-enter">
            @yield('content')
        </main>

        @if(!View::hasSection('hide_nav'))
        <!-- Bottom Navigation Shell -->
        <nav class="fixed bottom-0 left-1/2 -translate-x-1/2 max-w-2xl w-full bg-white/95 backdrop-blur-md border-t border-slate-200/80 grid grid-cols-5 items-center py-1.5 px-2 z-30 shadow-[0_-4px_20px_rgba(15,23,42,0.05)]">
            <a href="{{ route('home') }}" class="flex flex-col items-center py-1 rounded-xl transition {{ request()->routeIs('home') ? 'text-azra-pine font-bold' : 'text-slate-500 hover:text-azra-pine' }}">
                <span class="px-3 py-1 rounded-full {{ request()->routeIs('home') ? 'bg-azra-mint' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                </span>
                <span class="text-[11px] mt-0.5">Beranda</span>
            </a>
            <a href="{{ route('patients.index') }}" class="flex flex-col items-center py-1 rounded-xl transition {{ request()->routeIs('patients.*') ? 'text-azra-pine font-bold' : 'text-slate-500 hover:text-azra-pine' }}">
                <span class="px-3 py-1 rounded-full {{ request()->routeIs('patients.*') ? 'bg-azra-mint' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </span>
                <span class="text-[11px] mt-0.5">Pasien</span>
            </a>
            <a href="{{ route('jasmed.index') }}" class="flex flex-col items-center py-1 rounded-xl transition {{ request()->routeIs('jasmed.*') ? 'text-azra-pine font-bold' : 'text-slate-500 hover:text-azra-pine' }}">
                <span class="px-3 py-1 rounded-full {{ request()->routeIs('jasmed.*') ? 'bg-azra-mint' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </span>
                <span class="text-[11px] mt-0.5">Jasmed</span>
            </a>
            <a href="{{ route('leaves.index') }}" class="flex flex-col items-center py-1 rounded-xl transition {{ request()->routeIs('leaves.*') ? 'text-azra-pine font-bold' : 'text-slate-500 hover:text-azra-pine' }}">
                <span class="px-3 py-1 rounded-full {{ request()->routeIs('leaves.*') ? 'bg-azra-mint' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </span>
                <span class="text-[11px] mt-0.5">Cuti</span>
            </a>
            <a href="{{ route('account.index') }}" class="flex flex-col items-center py-1 rounded-xl transition {{ request()->routeIs('account.*') ? 'text-azra-pine font-bold' : 'text-slate-500 hover:text-azra-pine' }}">
                <span class="px-3 py-1 rounded-full {{ request()->routeIs('account.*') ? 'bg-azra-mint' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                </span>
                <span class="text-[11px] mt-0.5">Akun</span>
            </a>
        </nav>
        @endif
    </div>

    <!-- REUSABLE POP-UP KONFIRMASI YA / TIDAK -->
    <div id="azraConfirmModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm hidden opacity-0 transition-opacity duration-200">
        <div id="azraConfirmBox" class="bg-white rounded-3xl max-w-xs w-full p-6 shadow-2xl border border-azra-border text-center transform scale-95 transition-all duration-200">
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

        function showAzraConfirm({
            title = 'Konfirmasi Tindakan',
            message = 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
            confirmText = 'Ya, Lanjutkan',
            cancelText = 'Tidak',
            type = 'pine',
            onConfirm = () => {}
        }) {
            const modal = document.getElementById('azraConfirmModal');
            const box = document.getElementById('azraConfirmBox');
            const titleEl = document.getElementById('azraConfirmTitle');
            const msgEl = document.getElementById('azraConfirmMessage');
            const yesBtn = document.getElementById('azraConfirmYesBtn');
            const cancelBtn = document.getElementById('azraConfirmCancelBtn');
            const iconWrapper = document.getElementById('azraConfirmIconWrapper');
            const iconDefault = document.getElementById('azraConfirmIconDefault');
            const iconDanger = document.getElementById('azraConfirmIconDanger');

            titleEl.textContent = title;
            msgEl.textContent = message;
            const yesBtnText = document.getElementById('azraConfirmYesBtnText') || yesBtn;
            const cancelBtnText = document.getElementById('azraConfirmCancelBtnText') || cancelBtn;
            yesBtnText.textContent = confirmText;
            cancelBtnText.textContent = cancelText;

            if (type === 'danger') {
                iconWrapper.className = 'w-14 h-14 mx-auto rounded-full bg-rose-100 flex items-center justify-center text-rose-600 mb-4';
                iconDefault.classList.add('hidden');
                iconDanger.classList.remove('hidden');
                yesBtn.className = 'w-full py-2.5 px-3 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl transition shadow-md shadow-rose-600/20 cursor-pointer flex items-center justify-center space-x-1.5';
            } else {
                iconWrapper.className = 'w-14 h-14 mx-auto rounded-full bg-azra-mint flex items-center justify-center text-azra-pine mb-4';
                iconDefault.classList.remove('hidden');
                iconDanger.classList.add('hidden');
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

        document.getElementById('azraConfirmYesBtn').addEventListener('click', function() {
            if (typeof azraConfirmCallback === 'function') {
                const cb = azraConfirmCallback;
                closeAzraConfirm();
                cb();
            } else {
                closeAzraConfirm();
            }
        });

        document.getElementById('azraConfirmModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeAzraConfirm();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAzraConfirm();
            }
        });

        // Intercept any form with data-confirm
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (form.hasAttribute('data-confirm') && !form.dataset.confirmed) {
                if (form.checkValidity && !form.checkValidity()) {
                    form.reportValidity();
                    return;
                }
                e.preventDefault();

                showAzraConfirm({
                    title: form.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan',
                    message: form.getAttribute('data-confirm'),
                    confirmText: form.getAttribute('data-confirm-btn') || 'Ya, Lanjutkan',
                    cancelText: form.getAttribute('data-confirm-cancel') || 'Tidak',
                    type: form.getAttribute('data-confirm-type') || 'pine',
                    onConfirm: () => {
                        form.dataset.confirmed = 'true';
                        if (window.lockSubmittingForm && !window.lockSubmittingForm(form)) return;
                        form.submit();
                    }
                });
            }
        });
    </script>
    <x-scripts.prevent-double-submit />
</body>
</html>
