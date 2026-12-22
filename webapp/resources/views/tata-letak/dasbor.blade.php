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
                            pine: '#007774',
                            dark: '#094745',
                            mint: '#EAF4F0',
                            border: '#E6EFEA',
                        }
                    }
                }
            }
        }
    </script>
    <script>
        try {
            if (localStorage.getItem('azra_sidebar_collapsed') === 'true') {
                document.documentElement.classList.add('azra-sidebar-preload-collapsed');
            }
        } catch (e) {}
    </script>
    <style>
        html.azra-sidebar-preload-collapsed #azraSidebar,
        html.azra-sidebar-preload-collapsed #azraSidebar *,
        html.azra-sidebar-preload-collapsed #sidebarToggleIcon {
            transition: none !important;
        }
        html.azra-sidebar-preload-collapsed #sidebarToggleIcon {
            transform: rotate(180deg);
        }
        #azraSidebar.is-collapsed,
        html.azra-sidebar-preload-collapsed #azraSidebar {
            width: 5rem; /* w-20 */
        }
        #azraSidebar.is-collapsed .sidebar-brand-text,
        #azraSidebar.is-collapsed .sidebar-label,
        #azraSidebar.is-collapsed .sidebar-section-title,
        #azraSidebar.is-collapsed .sidebar-user-info,
        html.azra-sidebar-preload-collapsed #azraSidebar .sidebar-brand-text,
        html.azra-sidebar-preload-collapsed #azraSidebar .sidebar-label,
        html.azra-sidebar-preload-collapsed #azraSidebar .sidebar-section-title,
        html.azra-sidebar-preload-collapsed #azraSidebar .sidebar-user-info {
            display: none;
        }
        #azraSidebar.is-collapsed .sidebar-brand-header,
        html.azra-sidebar-preload-collapsed #azraSidebar .sidebar-brand-header {
            padding-left: 0;
            padding-right: 0;
            justify-content: center;
        }
        #azraSidebar.is-collapsed .sidebar-nav-link,
        html.azra-sidebar-preload-collapsed #azraSidebar .sidebar-nav-link {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }
        #azraSidebar.is-collapsed .sidebar-footer-inner,
        html.azra-sidebar-preload-collapsed #azraSidebar .sidebar-footer-inner {
            justify-content: center;
        }
        #azraSidebar.is-collapsed .sidebar-section-divider,
        html.azra-sidebar-preload-collapsed #azraSidebar .sidebar-section-divider {
            display: block;
        }
        #azraSidebar.is-collapsed .sidebar-tooltip,
        html.azra-sidebar-preload-collapsed #azraSidebar .sidebar-tooltip {
            display: block;
        }
        .scrollbar-none {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .scrollbar-none::-webkit-scrollbar {
            display: none;
        }
        @media print {
            @page { size: A4; margin: 12mm; }
            body { background: #fff !important; }
            #azraSidebar, #azraSidebarBackdrop, #azraMainScroll > header { display: none !important; }
            .h-screen, #azraMainScroll { height: auto !important; overflow: visible !important; display: block !important; }
            #azraMainScroll > main { padding: 0 !important; }
        }
    </style>
    <x-styles.micro-animations />
</head>
<body class="bg-slate-100 font-sans antialiased text-slate-800">
    <div class="h-screen overflow-hidden flex relative">
        <!-- Mobile Sidebar Backdrop -->
        <div id="azraSidebarBackdrop" onclick="closeMobileSidebar()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-30 hidden md:hidden transition-opacity"></div>

        <!-- Sidebar (Deep Pine #074033) -->
        <aside id="azraSidebar" class="fixed inset-y-0 left-0 -translate-x-full md:translate-x-0 md:static md:h-screen w-64 bg-azra-dark text-white flex flex-col justify-between shadow-xl flex-shrink-0 transition-all duration-300 ease-in-out z-40">
            <div class="flex-1 min-h-0 flex flex-col">
                <!-- Brand Header -->
                <div class="sidebar-brand-header h-16 shrink-0 flex items-center justify-between md:justify-start px-5 md:px-6 border-b border-white/10 transition-all duration-300">
                    <div class="flex items-center space-x-3 min-w-0">
                        @if(file_exists(public_path('images/logo.png')))
                            <img src="{{ asset('images/logo.png') }}" alt="Logo DokterAzra" class="w-9 h-9 object-contain rounded-lg bg-white p-0.5 shadow-sm shrink-0">
                        @else
                            <div class="w-8 h-8 rounded-lg bg-emerald-400 text-azra-dark font-bold flex items-center justify-center text-sm shadow shrink-0">
                                AZ
                            </div>
                        @endif
                        <div class="sidebar-brand-text min-w-0">
                            <div class="font-extrabold text-sm tracking-wide truncate">RS AZRA BOGOR</div>
                            <div class="text-[10px] text-emerald-300 truncate">Portal Operasional & Persetujuan</div>
                        </div>
                    </div>
                    <button type="button" onclick="closeMobileSidebar()" class="md:hidden p-1.5 text-slate-300 hover:text-white rounded-lg" title="Tutup Menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- Navigation Links -->
                @php
                    $navUser = Auth::user();
                    $hasLeaveSection = $navUser?->canAccessLeaves() || $navUser?->canAccessLeaveReport();
                    $hasPatientSection = ($navUser?->hasPermission(\App\Enums\PermissionName::PatientView) ?? false)
                        || ($navUser?->hasPermission(\App\Enums\PermissionName::VisitView) ?? false);
                    $hasJasmedSection = $navUser?->canAccessJasmed() ?? false;
                    $hasAccessSection = ($navUser?->hasPermission(\App\Enums\PermissionName::UserView) ?? false)
                        || ($navUser?->hasPermission(\App\Enums\PermissionName::RoleView) ?? false);
                    $hasSettingSection = ($navUser?->hasPermission(\App\Enums\PermissionName::WorkflowView) ?? false)
                        || ($navUser?->hasPermission(\App\Enums\PermissionName::AuditLogView) ?? false);
                @endphp
                <nav class="flex-1 overflow-y-auto scrollbar-none px-3 py-2.5 space-y-0.5 text-xs font-semibold">
                    <a href="{{ route('dashboard.home') }}" class="sidebar-nav-link group relative flex items-center space-x-3 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard.home') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                        <span class="sidebar-label truncate">Dashboard</span>
                        <span class="sidebar-tooltip hidden pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-150 z-50">
                            Dashboard
                        </span>
                    </a>

                    @if($hasLeaveSection)
                    <div class="sidebar-section-title px-3 pt-2.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-emerald-300/75">
                        Manajemen Cuti
                    </div>
                    <div class="sidebar-section-divider hidden my-2 border-t border-white/10"></div>

                    @if($navUser?->canAccessLeaves())
                    <a href="{{ route('dashboard.leaves.index') }}" class="sidebar-nav-link group relative flex items-center space-x-3 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard.leaves.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span class="sidebar-label truncate">Persetujuan Cuti Dokter</span>
                        <span class="sidebar-tooltip hidden pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-150 z-50">
                            Persetujuan Cuti Dokter
                        </span>
                    </a>
                    @endif

                    @if($navUser?->canAccessLeaveReport())
                    <a href="{{ route('dashboard.leave-reports.index') }}" class="sidebar-nav-link group relative flex items-center space-x-3 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard.leave-reports.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        <span class="sidebar-label truncate">Laporan Cuti Dokter</span>
                        <span class="sidebar-tooltip hidden pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-150 z-50">
                            Laporan Cuti Dokter
                        </span>
                    </a>
                    @endif
                    @endif

                    @if($hasPatientSection)
                    <div class="sidebar-section-title px-3 pt-2.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-emerald-300/75">
                        Pelayanan Pasien
                    </div>
                    <div class="sidebar-section-divider hidden my-2 border-t border-white/10"></div>

                    @if($navUser?->hasPermission(\App\Enums\PermissionName::PatientView))
                    <a href="{{ route('dashboard.patients.master.index') }}" class="sidebar-nav-link group relative flex items-center space-x-3 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard.patients.master.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        <span class="sidebar-label truncate">Data Pasien</span>
                        <span class="sidebar-tooltip hidden pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-150 z-50">
                            Data Pasien
                        </span>
                    </a>
                    @endif

                    @if($navUser?->hasPermission(\App\Enums\PermissionName::VisitView))
                    <a href="{{ route('dashboard.patients.index') }}" class="sidebar-nav-link group relative flex items-center space-x-3 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard.patients.index', 'dashboard.patients.store', 'dashboard.patients.update', 'dashboard.patients.destroy') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <span class="sidebar-label truncate">Jadwal Pasien</span>
                        <span class="sidebar-tooltip hidden pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-150 z-50">
                            Jadwal Pasien
                        </span>
                    </a>
                    @endif
                    @endif

                    @if($hasJasmedSection)
                    <div class="sidebar-section-title px-3 pt-2.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-emerald-300/75">
                        Jasa Medis
                    </div>
                    <div class="sidebar-section-divider hidden my-2 border-t border-white/10"></div>

                    <a href="{{ route('dashboard.jasmed.index') }}" class="sidebar-nav-link group relative flex items-center space-x-3 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard.jasmed.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span class="sidebar-label truncate">Manajemen Jasmed</span>
                        <span class="sidebar-tooltip hidden pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-150 z-50">
                            Manajemen Jasmed
                        </span>
                    </a>
                    @endif

                    @if($hasAccessSection)
                    <div class="sidebar-section-title px-3 pt-2.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-emerald-300/75">
                        Manajemen Akses
                    </div>
                    <div class="sidebar-section-divider hidden my-2 border-t border-white/10"></div>

                    @if($navUser?->hasPermission(\App\Enums\PermissionName::UserView))
                    <a href="{{ route('dashboard.users.index') }}" class="sidebar-nav-link group relative flex items-center space-x-3 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard.users.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                        <span class="sidebar-label truncate">Manajemen User</span>
                        <span class="sidebar-tooltip hidden pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-150 z-50">
                            Manajemen User
                        </span>
                    </a>
                    @endif

                    @if($navUser?->hasPermission(\App\Enums\PermissionName::RoleView))
                    <a href="{{ route('dashboard.roles.index') }}" class="sidebar-nav-link group relative flex items-center space-x-3 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard.roles.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        <span class="sidebar-label truncate">Manajemen Role</span>
                        <span class="sidebar-tooltip hidden pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-150 z-50">
                            Manajemen Role
                        </span>
                    </a>
                    @endif
                    @endif

                    @if($hasSettingSection)
                    <div class="sidebar-section-title px-3 pt-2.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-emerald-300/75">
                        Pengaturan
                    </div>
                    <div class="sidebar-section-divider hidden my-2 border-t border-white/10"></div>

                    @if($navUser?->hasPermission(\App\Enums\PermissionName::WorkflowView))
                    <a href="{{ route('dashboard.workflows.index') }}" class="sidebar-nav-link group relative flex items-center space-x-3 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard.workflows.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10m-7 6h13"></path></svg>
                        <span class="sidebar-label truncate">Workflow Approval</span>
                        <span class="sidebar-tooltip hidden pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-150 z-50">
                            Workflow Approval
                        </span>
                    </a>
                    @endif

                    @if($navUser?->hasPermission(\App\Enums\PermissionName::AuditLogView))
                    <a href="{{ route('dashboard.audit-logs.index') }}" class="sidebar-nav-link group relative flex items-center space-x-3 px-3 py-2 rounded-xl transition-all duration-200 {{ request()->routeIs('dashboard.audit-logs.*') ? 'bg-azra-pine text-white shadow-sm' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                        <span class="sidebar-label truncate">Audit Log</span>
                        <span class="sidebar-tooltip hidden pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-150 z-50">
                            Audit Log
                        </span>
                    </a>
                    @endif
                    @endif
                </nav>
            </div>

            <!-- User Footer Profile -->
            <div class="shrink-0 p-4 border-t border-white/10">
                <div class="sidebar-footer-inner flex items-center justify-between">
                    <div class="sidebar-user-info min-w-0">
                        <div class="font-bold text-xs truncate max-w-[140px]">{{ Auth::user()?->name ?? 'Petugas RS Azra' }}</div>
                        <div class="text-[10px] text-emerald-300 uppercase font-semibold">{{ Auth::user()?->primaryRoleDisplayName() ?? 'Staf' }}</div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST"
                        class="group relative"
                        data-confirm="Apakah Anda yakin ingin keluar dari Portal Operasional RS Azra?"
                        data-confirm-title="Konfirmasi Keluar"
                        data-confirm-btn="Ya, Keluar"
                        data-confirm-cancel="Tidak"
                        data-confirm-danger="true">
                        @csrf
                        <button type="submit" class="p-1.5 bg-rose-500/15 text-rose-400 hover:bg-rose-500/25 hover:text-rose-300 rounded-lg transition cursor-pointer" title="Keluar">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        </button>
                        <span class="sidebar-tooltip hidden pointer-events-none absolute left-full top-1/2 -translate-y-1/2 ml-3 px-2.5 py-1.5 rounded-lg bg-slate-900 text-white text-[11px] font-semibold whitespace-nowrap shadow-lg opacity-0 group-hover:opacity-100 transition-opacity duration-150 z-50">
                            Keluar
                        </span>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div id="azraMainScroll" class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
            <!-- Topbar -->
            <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 md:px-8 flex items-center justify-between gap-3 sticky top-0 z-20 shrink-0">
                <div class="flex items-center space-x-2.5 sm:space-x-3 min-w-0">
                    <button type="button" id="sidebarToggleBtn" onclick="toggleAzraSidebar()" class="p-2 rounded-xl text-slate-500 hover:text-azra-pine hover:bg-azra-mint transition cursor-pointer shrink-0" title="Ciutkan / Lebarkan Sidebar">
                        <svg class="w-5 h-5 md:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                        <svg id="sidebarToggleIcon" class="w-5 h-5 hidden md:block transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
                        </svg>
                    </button>
                    <h1 class="text-sm sm:text-base md:text-lg font-bold text-slate-800 truncate">@yield('page_title', 'Dashboard')</h1>
                </div>
                @php($unreadDashboardNotifCount = Auth::check() ? \App\Models\Notification::where('user_id', Auth::id())->where('is_read', false)->count() : 0)
                <div class="flex items-center space-x-2 shrink-0">
                    <a href="{{ route('dashboard.notifications.index') }}" class="relative p-2 rounded-xl text-slate-500 hover:text-azra-pine hover:bg-azra-mint transition" title="Notifikasi">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                        @if($unreadDashboardNotifCount > 0)
                            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">
                                {{ $unreadDashboardNotifCount }}
                            </span>
                        @endif
                    </a>
                </div>
            </header>

            <main class="p-4 sm:p-6 md:p-8 flex-1 azra-page-enter">
                <x-alerts.flash wrapper-class="mb-6" />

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
                <button type="button" id="azraConfirmYesBtn" class="w-full py-2.5 px-3 bg-[#007774] hover:bg-[#094745] text-white font-bold text-xs rounded-xl transition shadow-md shadow-azra-pine/20 cursor-pointer flex items-center justify-center space-x-1.5">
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
                yesBtn.className = 'w-full py-2.5 px-3 bg-[#007774] hover:bg-[#094745] text-white font-bold text-xs rounded-xl transition shadow-md shadow-azra-pine/20 cursor-pointer flex items-center justify-center space-x-1.5';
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

        // Collapsible Sidebar Toggle & State Persistence
        function applySidebarState(collapsed) {
            const sidebar = document.getElementById('azraSidebar');
            const toggleIcon = document.getElementById('sidebarToggleIcon');
            if (!sidebar) return;

            if (collapsed) {
                sidebar.classList.add('is-collapsed');
                if (toggleIcon) toggleIcon.classList.add('rotate-180');
            } else {
                sidebar.classList.remove('is-collapsed');
                if (toggleIcon) toggleIcon.classList.remove('rotate-180');
            }
        }

        function openMobileSidebar() {
            const sidebar = document.getElementById('azraSidebar');
            const backdrop = document.getElementById('azraSidebarBackdrop');
            if (sidebar) sidebar.classList.remove('-translate-x-full');
            if (backdrop) backdrop.classList.remove('hidden');
        }

        function closeMobileSidebar() {
            const sidebar = document.getElementById('azraSidebar');
            const backdrop = document.getElementById('azraSidebarBackdrop');
            if (sidebar) sidebar.classList.add('-translate-x-full');
            if (backdrop) backdrop.classList.add('hidden');
        }

        function toggleAzraSidebar() {
            if (window.innerWidth < 768) {
                const sidebar = document.getElementById('azraSidebar');
                if (sidebar && sidebar.classList.contains('-translate-x-full')) {
                    openMobileSidebar();
                } else {
                    closeMobileSidebar();
                }
                return;
            }

            const sidebar = document.getElementById('azraSidebar');
            const isCurrentlyCollapsed = sidebar.classList.contains('is-collapsed');
            const nextState = !isCurrentlyCollapsed;
            applySidebarState(nextState);
            localStorage.setItem('azra_sidebar_collapsed', nextState ? 'true' : 'false');
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (localStorage.getItem('azra_sidebar_collapsed') === 'true') {
                applySidebarState(true);
                const sidebar = document.getElementById('azraSidebar');
                if (sidebar) void sidebar.offsetHeight;
            }
            document.documentElement.classList.remove('azra-sidebar-preload-collapsed');

            document.addEventListener('submit', function(e) {
                const form = e.target;
                if (!form || !form.hasAttribute || !form.hasAttribute('data-confirm')) return;
                if (form.dataset.confirmed === 'true') return;
                if (form.checkValidity && !form.checkValidity()) {
                    form.reportValidity();
                    return;
                }
                e.preventDefault();

                openAzraConfirm({
                    title: form.dataset.confirmTitle || 'Konfirmasi',
                    message: form.dataset.confirm,
                    yesText: form.dataset.confirmBtn || 'Ya',
                    cancelText: form.dataset.confirmCancel || 'Tidak',
                    isDanger: form.dataset.confirmDanger === 'true',
                    onConfirm: () => {
                        form.dataset.confirmed = 'true';
                        if (window.lockSubmittingForm && !window.lockSubmittingForm(form)) return;
                        form.submit();
                    }
                });
            });
        });

        function applyDashboardSummaryState(collapsed) {
            const cards = document.getElementById('dashboardSummaryCards');
            const inlineSummary = document.getElementById('dashboardSummaryInline');
            const toggleText = document.getElementById('toggleDashboardSummaryText');
            const toggleIcon = document.getElementById('toggleDashboardSummaryIcon');
            if (!cards || !inlineSummary || !toggleText || !toggleIcon) return;

            if (collapsed) {
                cards.classList.add('hidden');
                inlineSummary.classList.remove('hidden');
                toggleText.textContent = 'Tampilkan Ringkasan';
                toggleIcon.style.transform = 'rotate(180deg)';
            } else {
                cards.classList.remove('hidden');
                inlineSummary.classList.add('hidden');
                toggleText.textContent = 'Tutup Ringkasan';
                toggleIcon.style.transform = 'rotate(0deg)';
            }
        }

        function toggleDashboardSummary(storageKey) {
            const cards = document.getElementById('dashboardSummaryCards');
            if (!cards) return;
            const willCollapse = !cards.classList.contains('hidden');
            localStorage.setItem(storageKey, willCollapse ? '1' : '0');
            applyDashboardSummaryState(willCollapse);
        }

        function initDashboardSummary(storageKey) {
            applyDashboardSummaryState(localStorage.getItem(storageKey) === '1');
        }

        function initLiveSearch({ formId, inputId, clearId, spinnerId, hintId, containerId }) {
            const form = document.getElementById(formId);
            const input = document.getElementById(inputId);
            const clearBtn = document.getElementById(clearId);
            const spinner = document.getElementById(spinnerId);
            const hint = document.getElementById(hintId);
            if (!form || !input) return;

            let debounceTimer = null;
            let activeController = null;
            let lastFetchedQuery = input.value.trim();

            function toggleClearAndHint(val) {
                if (clearBtn && spinner) clearBtn.classList.toggle('hidden', val.length === 0 || !spinner.classList.contains('hidden'));
                if (hint) hint.classList.toggle('hidden', val.length === 0 || val.length >= 2);
            }

            async function runSearch(query) {
                if (query === lastFetchedQuery) return;
                if (activeController) activeController.abort();
                activeController = new AbortController();

                const url = new URL(form.action, window.location.origin);
                form.querySelectorAll('input[type="hidden"]').forEach((hidden) => {
                    if (hidden.name && hidden.value) {
                        url.searchParams.set(hidden.name, hidden.value);
                    }
                });
                if (query.length >= 2) url.searchParams.set('search', query);

                const container = document.getElementById(containerId);
                if (spinner) spinner.classList.remove('hidden');
                if (clearBtn) clearBtn.classList.add('hidden');
                if (container) container.classList.add('opacity-60');

                try {
                    const res = await fetch(url.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: activeController.signal,
                    });
                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const next = doc.getElementById(containerId);
                    if (next && container) {
                        container.innerHTML = next.innerHTML;
                        lastFetchedQuery = query;
                        window.history.replaceState({}, '', url.toString());
                    }
                } catch (err) {
                    if (err.name !== 'AbortError') console.error(err);
                } finally {
                    if (spinner) spinner.classList.add('hidden');
                    if (container) container.classList.remove('opacity-60');
                    toggleClearAndHint(input.value.trim());
                }
            }

            input.addEventListener('input', function () {
                const val = input.value.trim();
                toggleClearAndHint(val);
                clearTimeout(debounceTimer);
                if (val.length === 1) return;
                debounceTimer = setTimeout(() => runSearch(val), 400);
            });

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                clearTimeout(debounceTimer);
                const val = input.value.trim();
                if (val.length === 1) {
                    toggleClearAndHint(val);
                    return;
                }
                runSearch(val);
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    input.value = '';
                    toggleClearAndHint('');
                    clearTimeout(debounceTimer);
                    runSearch('');
                    input.focus();
                });
            }
        }

        function resetLazyCombobox(id) {
            const hiddenInput = document.getElementById(id);
            const searchInput = document.getElementById(`${id}_search`);
            const clearBtn = document.getElementById(`${id}_clear`);
            const panel = document.getElementById(`${id}_panel`);
            if (hiddenInput) hiddenInput.value = '';
            if (searchInput) {
                searchInput.value = '';
                searchInput.classList.remove('font-medium');
                searchInput.setCustomValidity('');
                searchInput.setAttribute('aria-expanded', 'false');
            }
            if (clearBtn) clearBtn.classList.add('hidden');
            if (panel) panel.classList.add('hidden');
        }

        function initLazyCombobox({ id, endpoint, emptyText = 'Data tidak ditemukan.' }) {
            const wrapper = document.querySelector(`[data-lazy-combobox="${id}"]`);
            const hiddenInput = document.getElementById(id);
            const searchInput = document.getElementById(`${id}_search`);
            const toggleBtn = document.getElementById(`${id}_toggle`);
            const clearBtn = document.getElementById(`${id}_clear`);
            const panel = document.getElementById(`${id}_panel`);
            const spinner = document.getElementById(`${id}_spinner`);
            const listEl = document.getElementById(`${id}_list`);
            const footerEl = document.getElementById(`${id}_footer`);
            if (!wrapper || !hiddenInput || !searchInput || !panel || !listEl) return;

            let currentPage = 1;
            let hasMore = false;
            let isLoading = false;
            let loadedOnce = false;
            let currentQuery = '';
            let selectedName = searchInput.value.trim();
            let debounceTimer = null;
            let abortController = null;

            function syncValidity() {
                if (hiddenInput.value.trim() === '') {
                    searchInput.setCustomValidity('Pilih salah satu dari daftar.');
                } else {
                    searchInput.setCustomValidity('');
                }
            }

            function updateClearVisibility() {
                if (!clearBtn) return;
                const hasText = searchInput.value.trim() !== '';
                const spinnerActive = spinner && !spinner.classList.contains('hidden');
                clearBtn.classList.toggle('hidden', !hasText || spinnerActive);
            }

            function closePanel() {
                panel.classList.add('hidden');
                searchInput.setAttribute('aria-expanded', 'false');
            }

            function openPanel() {
                document.querySelectorAll('[data-lazy-combobox]').forEach((el) => {
                    if (el !== wrapper) {
                        const otherId = el.getAttribute('data-lazy-combobox');
                        document.getElementById(`${otherId}_panel`)?.classList.add('hidden');
                        document.getElementById(`${otherId}_search`)?.setAttribute('aria-expanded', 'false');
                    }
                });
                panel.classList.remove('hidden');
                searchInput.setAttribute('aria-expanded', 'true');
                if (!loadedOnce) {
                    currentQuery = hiddenInput.value ? '' : searchInput.value.trim();
                    fetchItems(currentQuery, 1, false);
                }
            }

            function setSelected(item) {
                hiddenInput.value = item ? String(item.id) : '';
                selectedName = item ? item.label : '';
                searchInput.value = selectedName;
                searchInput.classList.toggle('font-medium', Boolean(item));
                syncValidity();
                updateClearVisibility();
                hiddenInput.dispatchEvent(new Event('change'));
                closePanel();
            }

            function renderEmpty(message) {
                listEl.innerHTML = `<div class="px-3 py-4 text-center text-slate-400">${message}</div>`;
            }

            function appendItems(items, append) {
                if (!append) listEl.innerHTML = '';
                if (!append && items.length === 0) {
                    renderEmpty(emptyText);
                    return;
                }
                const selectedId = hiddenInput.value;
                const frag = document.createDocumentFragment();
                items.forEach((item) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.setAttribute('role', 'option');
                    const isSelected = String(item.id) === selectedId;
                    btn.className = `w-full px-3 py-2 text-left hover:bg-azra-mint/40 transition flex flex-col cursor-pointer ${isSelected ? 'bg-azra-mint/60 text-azra-pine font-bold' : 'text-slate-700'}`;

                    const labelSpan = document.createElement('span');
                    labelSpan.className = 'font-semibold truncate';
                    labelSpan.textContent = item.label;
                    btn.appendChild(labelSpan);

                    if (item.sublabel) {
                        const subSpan = document.createElement('span');
                        subSpan.className = 'text-[10px] text-slate-400 truncate';
                        subSpan.textContent = item.sublabel;
                        btn.appendChild(subSpan);
                    }

                    btn.addEventListener('click', () => setSelected(item));
                    frag.appendChild(btn);
                });
                listEl.appendChild(frag);
            }

            async function fetchItems(query, page, append) {
                if (isLoading && append) return;
                if (!append && abortController) abortController.abort();
                abortController = new AbortController();
                isLoading = true;

                if (spinner) spinner.classList.remove('hidden');
                updateClearVisibility();
                if (append && footerEl) footerEl.classList.remove('hidden');
                if (!append && !loadedOnce) renderEmpty('Memuat data...');

                try {
                    const url = new URL(endpoint, window.location.origin);
                    if (query) url.searchParams.set('q', query);
                    url.searchParams.set('page', String(page));

                    const res = await fetch(url.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: abortController.signal,
                    });
                    const payload = await res.json();
                    loadedOnce = true;
                    currentPage = payload.current_page ?? page;
                    hasMore = Boolean(payload.has_more);
                    appendItems(payload.data ?? [], append);
                } catch (err) {
                    if (err.name !== 'AbortError' && !append) {
                        renderEmpty('Gagal memuat data.');
                    }
                } finally {
                    isLoading = false;
                    if (spinner) spinner.classList.add('hidden');
                    if (footerEl) footerEl.classList.add('hidden');
                    updateClearVisibility();
                }
            }

            searchInput.addEventListener('focus', openPanel);
            searchInput.addEventListener('click', openPanel);

            if (toggleBtn) {
                toggleBtn.addEventListener('click', () => {
                    if (panel.classList.contains('hidden')) {
                        openPanel();
                        searchInput.focus();
                    } else {
                        closePanel();
                    }
                });
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    setSelected(null);
                    currentQuery = '';
                    fetchItems('', 1, false);
                    openPanel();
                    searchInput.focus();
                });
            }

            searchInput.addEventListener('input', () => {
                const val = searchInput.value.trim();
                if (hiddenInput.value && val !== selectedName) {
                    hiddenInput.value = '';
                    selectedName = '';
                    searchInput.classList.remove('font-medium');
                    hiddenInput.dispatchEvent(new Event('change'));
                }
                syncValidity();
                updateClearVisibility();
                if (panel.classList.contains('hidden')) {
                    panel.classList.remove('hidden');
                    searchInput.setAttribute('aria-expanded', 'true');
                }
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    currentQuery = val;
                    fetchItems(currentQuery, 1, false);
                }, 300);
            });

            listEl.addEventListener('scroll', () => {
                if (!hasMore || isLoading) return;
                if (listEl.scrollTop + listEl.clientHeight >= listEl.scrollHeight - 24) {
                    fetchItems(currentQuery, currentPage + 1, true);
                }
            });

            document.addEventListener('click', (e) => {
                if (!wrapper.contains(e.target)) closePanel();
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closePanel();
            });

            syncValidity();
        }
    </script>
    <x-scripts.prevent-double-submit />
    @stack('scripts')
</body>
</html>
