@php
    /** @var \App\Models\User|null $user */
    $user = Auth::user();
    $userRoles = $user ? $user->getRolesList() : ['user'];
    $isAdmin = $user?->isAdmin() ?? false;
    $isPanelUser = $user?->hasAnyPengelolaRole() ?? false;

    $roleBadgeMap = [
        'admin' => ['label' => 'Admin', 'bg' => 'bg-red-600'],
        'pengelola_surat' => ['label' => 'Pengelola Surat', 'bg' => 'bg-amber-500'],
        'pengelola_aula' => ['label' => 'Pengelola Aula', 'bg' => 'bg-indigo-500'],
        'pengelola_absensi' => ['label' => 'Pengelola Absensi', 'bg' => 'bg-pink-500'],
        'pengelola_kendaraan' => ['label' => 'Pengelola Kendaraan', 'bg' => 'bg-emerald-600'],
    ];

    // Menentukan Judul Menu berdasarkan Role
    $menuTitle = 'MENU USER';
    if ($isAdmin) {
        $menuTitle = 'MENU ADMIN';
    } elseif ($isPanelUser) {
        $pengelolaRoles = array_values(array_filter($userRoles, fn ($r) => $r !== 'user'));
        if (count($pengelolaRoles) > 1) {
            $menuTitle = 'MENU PENGELOLA';
        } elseif (($pengelolaRoles[0] ?? '') === 'pengelola_surat') {
            $menuTitle = 'MENU PENGELOLA SURAT';
        } elseif (($pengelolaRoles[0] ?? '') === 'pengelola_aula') {
            $menuTitle = 'MENU PENGELOLA AULA';
        } elseif (($pengelolaRoles[0] ?? '') === 'pengelola_absensi') {
            $menuTitle = 'MENU PENGELOLA ABSENSI';
        } elseif (($pengelolaRoles[0] ?? '') === 'pengelola_kendaraan') {
            $menuTitle = 'MENU PENGELOLA KENDARAAN';
        }
    }
@endphp

<!-- WRAPPER: Mengatur Sembunyi/Munculnya Navbar -->
<div x-data="{ 
        showNavbar: true, 
        lastScrollY: 0,
        mobileMenuOpen: false
    }" 
     x-init="
        lastScrollY = window.pageYOffset;
        window.addEventListener('scroll', () => {
            const currentScrollY = window.pageYOffset;
            
            if (currentScrollY <= 10) {
                showNavbar = true;
            } 
            else if (currentScrollY > lastScrollY && currentScrollY > 60) {
                showNavbar = false;
            } 
            else if (currentScrollY < lastScrollY) {
                showNavbar = true;
            }
            lastScrollY = currentScrollY;
        }, { passive: true });
     "
     x-effect="
        document.documentElement.style.overflow = mobileMenuOpen ? 'hidden' : '';
        document.body.style.overflow = mobileMenuOpen ? 'hidden' : '';
        if (mobileMenuOpen) showNavbar = true;
     "
     :class="showNavbar ? 'translate-y-0' : '-translate-y-full'"
     class="sticky top-0 z-50 transition-transform duration-300 ease-in-out bg-white dark:bg-slate-900 shadow-md">

    <!-- NAVBAR UTAMA -->
    <nav class="bg-gradient-to-r from-green-500 via-teal-600 to-blue-600 dark:from-gray-950 dark:via-slate-900 dark:to-gray-950 dark:border-b dark:border-slate-800 relative z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">

                <!-- KIRI: Logo -->
                <div class="flex items-center">
                    <a href="{{ route('booking.index') }}" class="inline-flex items-center gap-3">
                        <img src="{{ asset('image/logo.png') }}"
                             alt="Logo SADAYA UMPEG"
                             class="h-12 w-12 rounded-xl object-cover shadow-sm ring-2 ring-white/30">
                        <span class="text-xl font-bold text-white">SADAYA UMPEG</span>
                    </a>
                </div>

                <!-- TENGAH: Menu Utama (HANYA DESKTOP) -->
                <div class="hidden md:flex md:items-center md:space-x-8">
                    <a href="{{ route('admin.dashboard.index') }}" class="text-white/90 hover:text-white font-medium transition-colors {{ request()->routeIs('admin.dashboard.index') ? 'text-white border-b-2 border-white pb-1' : '' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('booking.index') }}" class="text-white/90 hover:text-white font-medium transition-colors {{ request()->routeIs('booking.*') ? 'text-white border-b-2 border-white pb-1' : '' }}">
                        Booking Aula
                    </a>

                    <a href="{{ route('surat.index') }}" class="text-white/90 hover:text-white font-medium transition-colors {{ request()->routeIs('surat.*') ? 'text-white border-b-2 border-white pb-1' : '' }}">
                        Ambil Surat
                    </a>
                    <a href="{{ route('presensi.index') }}" class="text-white/90 hover:text-white font-medium transition-colors {{ request()->routeIs('presensi.*') ? 'text-white border-b-2 border-white pb-1' : '' }}">
                        Presensi
                    </a>

                    <a href="{{ route('kendaraan.index') }}" class="text-white/90 hover:text-amber-300 font-medium transition-colors {{ request()->routeIs('kendaraan.*', 'admin.kendaraan.*') ? 'text-amber-300 border-b-2 border-amber-300 pb-1' : '' }}">
                        Pajak Kendaraan
                    </a>
                                        <a href="{{ route('riwayat.index') }}" class="text-white/90 hover:text-white font-medium transition-colors {{ request()->routeIs('riwayat.*') ? 'text-white border-b-2 border-white pb-1' : '' }}">
                        Riwayat Booking Aula
                    </a>
                </div>

                <!-- KANAN: Theme Toggle + Notif + Dropdown Profil + Hamburger Mobile -->
                <div class="flex items-center gap-2 sm:gap-2.5">
                    @auth

                    {{-- Theme Toggle (Light/Dark) --}}
                    <button type="button"
                            @click="toggleTheme()" 
                            x-data="{ isDark: document.documentElement.classList.contains('dark') }"
                            @theme-changed.window="isDark = $event.detail.isDark"
                            @storage.window="isDark = document.documentElement.classList.contains('dark')"
                            role="switch"
                            :aria-checked="isDark"
                            aria-label="Ganti Tema Gelap atau Terang"
                            title="Ganti Tema (Gelap / Terang)"
                            class="relative inline-flex items-center h-8 w-14 shrink-0 rounded-full p-1 transition-colors duration-300 focus:outline-none focus:ring-2 focus:ring-white/50 ring-1 ring-white/25 backdrop-blur-sm"
                            :class="isDark ? 'bg-slate-800/90' : 'bg-white/20 hover:bg-white/30'">
                        <span class="sr-only">Ganti Tema</span>
                        <!-- Track Icons -->
                        <span class="flex w-full items-center justify-between px-1 pointer-events-none">
                            <svg class="w-3.5 h-3.5 text-amber-300 transition-opacity duration-200" :class="isDark ? 'opacity-40' : 'opacity-0'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <svg class="w-3.5 h-3.5 text-blue-200 transition-opacity duration-200" :class="isDark ? 'opacity-0' : 'opacity-70'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                            </svg>
                        </span>
                        <!-- Sliding Knob -->
                        <span class="absolute left-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-white shadow-md transition-transform duration-300 ease-in-out"
                              :class="isDark ? 'translate-x-6 bg-slate-950 ring-1 ring-slate-700' : 'translate-x-0 bg-white'">
                            <svg x-show="!isDark" x-cloak class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <svg x-show="isDark" x-cloak class="w-3.5 h-3.5 text-indigo-300" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                            </svg>
                        </span>
                    </button>

                    {{-- Bell Notifikasi (Admin & User) --}}
                    @include('components.notification-bell')

                    <!-- Hamburger Button (Hanya Mobile, paling kanan) -->
                    <button type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            aria-label="Buka menu navigasi"
                            class="md:hidden inline-flex items-center justify-center p-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white shadow-sm backdrop-blur-sm focus:outline-none transition-all active:scale-95">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>

                    <!-- Profil Dropdown (Hanya Desktop) -->
                    <div class="hidden md:block relative" x-data="{ open: false, adminFlyout: false }" @click.away="open = false; adminFlyout = false">

                        @if($isAdmin)
                            <button @click="open = !open"
                                class="inline-flex items-center justify-center p-2 rounded-md text-white hover:bg-black/10 focus:outline-none transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                                </svg>
                            </button>
                        @else
                            <button @click="open = !open" class="flex items-center space-x-3 focus:outline-none py-2 px-3 rounded-md hover:bg-black/10 transition-colors">
                                <span class="text-sm font-medium text-white">{{ Auth::user()->name }}</span>
                                <svg class="w-4 h-4 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                        @endif

                        <!-- DROPDOWN DESKTOP -->
                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             class="absolute right-0 mt-2 w-64 rounded-xl shadow-xl bg-white dark:bg-slate-900 border border-transparent dark:border-slate-800 ring-1 ring-black ring-opacity-5 dark:ring-slate-800 z-50">
                            <div class="py-1">

                                <!-- Profile Info -->
                                <div class="px-4 py-2 text-sm text-gray-700 border-b">
                                    <div class="font-medium">{{ Auth::user()->name }}</div>
                                    <div class="text-xs text-gray-500">{{ Auth::user()->email }}</div>
                                    
                                    {{-- Badge Role Dinamis (Multi-Role) --}}
                                    <div class="flex flex-wrap gap-1 mt-1.5">
                                        @foreach($userRoles as $r)
                                            @if(isset($roleBadgeMap[$r]))
                                                <span class="inline-block px-2 py-0.5 text-[11px] font-semibold text-white {{ $roleBadgeMap[$r]['bg'] }} rounded-full">{{ $roleBadgeMap[$r]['label'] }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>

                                <!-- MENU PANEL (HANYA UNTUK ADMIN & PENGELOLA) -->
                                @if($isPanelUser)
                                    <div class="relative" @mouseenter="adminFlyout = true" @mouseleave="adminFlyout = false">
                                        <button type="button" @click="adminFlyout = !adminFlyout"
                                                class="group flex w-full items-center justify-between gap-3 px-4 py-2.5 text-sm border-l-2 border-transparent text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 hover:border-teal-600 transition-all">
                                            <span class="flex items-center gap-3">
                                                <svg class="w-4 h-4 text-gray-400 group-hover:text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                                                </svg>
                                                {{ $menuTitle }}
                                            </span>
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                                            </svg>
                                        </button>

                                        <div x-show="adminFlyout" x-cloak
                                             x-transition:enter="transition ease-out duration-100"
                                             x-transition:enter-start="opacity-0 translate-x-1"
                                             x-transition:enter-end="opacity-100 translate-x-0"
                                             class="absolute right-full top-0 w-64 max-h-[80vh] overflow-y-auto rounded-xl shadow-xl bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 ring-1 ring-black ring-opacity-5 z-50">

                                    {{-- Dashboard (Bisa dilihat semua staf) --}}
                                    <a href="{{ route('admin.dashboard.index') }}"
                                       class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                              {{ request()->routeIs('admin.dashboard.index')
                                                  ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                                  : 'text-gray-700 border-transparent hover:bg-teal-50 hover:text-teal-600 hover:border-teal-600' }}">
                                        <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.dashboard.index') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-3m0 0l7-4 7 4M5 9v10a1 1 0 001 1h12a1 1 0 001-1V9m-9 16l4-4m0 0l4 4m-4-4V5"></path>
                                        </svg>
                                        Dashboard Utama
                                    </a>

                                    {{-- MENU PENGELOLA SURAT --}}
                                    @if($user?->hasRole(['admin', 'pengelola_surat']))
                                        @if($user?->hasRole('pengelola_surat'))
                                            <a href="{{ route('admin.dashboard.surat') }}"
                                               class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                                      {{ request()->routeIs('admin.dashboard.surat')
                                                          ? 'bg-amber-50 text-amber-600 border-amber-500 font-semibold'
                                                          : 'text-gray-700 border-transparent hover:bg-amber-50 hover:text-amber-600 hover:border-amber-500' }}">
                                                <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.dashboard.surat') ? 'text-amber-600' : 'text-gray-400 group-hover:text-amber-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                                </svg>
                                                Dashboard Surat
                                            </a>
                                        @endif

                                        <a href="{{ route('admin.kelolasurat.index') }}"
                                           class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                                  {{ request()->routeIs('admin.kelolasurat.*')
                                                      ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                                      : 'text-gray-700 border-transparent hover:bg-teal-50 hover:text-teal-600 hover:border-teal-600' }}">
                                            <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.kelolasurat.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                            </svg>
                                            Kelola Surat
                                        </a>
                                    @endif

                                    {{-- MENU PENGELOLA AULA --}}
                                    @if($user?->hasRole(['admin', 'pengelola_aula']))
                                        @if($user?->hasRole('pengelola_aula'))
                                            <a href="{{ route('admin.dashboard.aula') }}"
                                               class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                                      {{ request()->routeIs('admin.dashboard.aula')
                                                          ? 'bg-indigo-50 text-indigo-600 border-indigo-500 font-semibold'
                                                          : 'text-gray-700 border-transparent hover:bg-indigo-50 hover:text-indigo-600 hover:border-indigo-500' }}">
                                                <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.dashboard.aula') ? 'text-indigo-600' : 'text-gray-400 group-hover:text-indigo-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                                </svg>
                                                Dashboard Aula
                                            </a>
                                        @endif

                                        <a href="{{ route('admin.kelolabooking.index') }}"
                                           class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                                  {{ request()->routeIs('admin.kelolabooking.*')
                                                      ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                                      : 'text-gray-700 border-transparent hover:bg-teal-50 hover:text-teal-600 hover:border-teal-600' }}">
                                            <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.kelolabooking.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                            Kelola Booking
                                        </a>

                                        <a href="{{ route('admin.aula.index') }}"
                                           class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                                  {{ request()->routeIs('admin.aula.*')
                                                      ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                                      : 'text-gray-700 border-transparent hover:bg-teal-50 hover:text-teal-600 hover:border-teal-600' }}">
                                            <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.aula.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                            </svg>
                                            Kelola Aula
                                        </a>
                                    @endif

                                    {{-- MENU PENGELOLA ABSENSI --}}
                                    @if($user?->hasRole(['admin', 'pengelola_absensi']))
                                        @if($user?->hasRole('pengelola_absensi'))
                                            <a href="{{ route('admin.dashboard.absensi') }}"
                                               class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                                      {{ request()->routeIs('admin.dashboard.absensi')
                                                          ? 'bg-pink-50 text-pink-600 border-pink-500 font-semibold'
                                                          : 'text-gray-700 border-transparent hover:bg-pink-50 hover:text-pink-600 hover:border-pink-500' }}">
                                                <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.dashboard.absensi') ? 'text-pink-600' : 'text-gray-400 group-hover:text-pink-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                                </svg>
                                                Dashboard Absensi
                                            </a>
                                        @endif

                                        <a href="{{ route('admin.absensi.index') }}"
                                           class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                                  {{ request()->routeIs('admin.absensi.*')
                                                      ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                                      : 'text-gray-700 border-transparent hover:bg-teal-50 hover:text-teal-600 hover:border-teal-600' }}">
                                            <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.absensi.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                                            </svg>
                                            Kelola Absensi
                                        </a>
                                    @endif

                                    {{-- MENU PENGELOLA KENDARAAN --}}
                                    @if($user?->hasRole(['admin', 'pengelola_kendaraan']))
                                        @if($user?->hasRole('pengelola_kendaraan'))
                                            <a href="{{ route('admin.dashboard.kendaraan') }}"
                                               class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                                      {{ request()->routeIs('admin.dashboard.kendaraan')
                                                          ? 'bg-emerald-50 text-emerald-600 border-emerald-500 font-semibold'
                                                          : 'text-gray-700 border-transparent hover:bg-emerald-50 hover:text-emerald-600 hover:border-emerald-500' }}">
                                                <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.dashboard.kendaraan') ? 'text-emerald-600' : 'text-gray-400 group-hover:text-emerald-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                                </svg>
                                                Dashboard Kendaraan
                                            </a>
                                        @endif

                                        <a href="{{ route('admin.kendaraan.index') }}"
                                           class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                                  {{ request()->routeIs('admin.kendaraan.*')
                                                      ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                                      : 'text-gray-700 border-transparent hover:bg-teal-50 hover:text-teal-600 hover:border-teal-600' }}">
                                            <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.kendaraan.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17h8M8 17a2 2 0 11-4 0 2 2 0 014 0zm8 0a2 2 0 104 0 2 2 0 00-4 0zM3 13l2-5a2 2 0 011.9-1.3h10.2A2 2 0 0119 8l2 5m-18 0h18v3a1 1 0 01-1 1h-1m-14 0H4a1 1 0 01-1-1v-3z"></path>
                                            </svg>
                                            Kelola Kendaraan
                                        </a>
                                    @endif

                                    {{-- MENU MASTER (HANYA ADMIN) --}}
                                    @if($isAdmin)
                                        <a href="{{ route('admin.kelolaakun.index') }}"
                                           class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                                  {{ request()->routeIs('admin.kelolaakun.*')
                                                      ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                                      : 'text-gray-700 border-transparent hover:bg-teal-50 hover:text-teal-600 hover:border-teal-600' }}">
                                            <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.kelolaakun.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                            </svg>
                                            Kelola Akun
                                        </a>

                                        <a href="{{ route('admin.settings.index') }}"
                                           class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                                  {{ request()->routeIs('admin.settings.*')
                                                      ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                                      : 'text-gray-700 border-transparent hover:bg-teal-50 hover:text-teal-600 hover:border-teal-600' }}">
                                            <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.settings.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            </svg>
                                            Pengaturan Sistem
                                        </a>
                                    @endif

                                        </div>
                                    </div>
                                @endif

                                <!-- MENU USER -->
                                <div class="px-4 pt-2 pb-1 text-xs font-semibold text-gray-400 tracking-wider">MENU USER</div>

                                @if(! $isPanelUser)
                                    <a href="{{ route('admin.dashboard.index') }}"
                                       class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                              {{ request()->routeIs('admin.dashboard.*')
                                                  ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                                  : 'text-gray-700 border-transparent hover:bg-gray-50 hover:text-teal-600 hover:border-teal-600' }}">
                                        <svg class="w-4 h-4 transition-colors {{ request()->routeIs('admin.dashboard.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-3m0 0l7-4 7 4M5 9v10a1 1 0 001 1h12a1 1 0 001-1V9m-9 16l4-4m0 0l4 4m-4-4V5"></path>
                                        </svg>
                                        Dashboard
                                    </a>
                                @endif

                                <a href="{{ route('booking.index') }}"
                                   class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                          {{ request()->routeIs('booking.*')
                                              ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                              : 'text-gray-700 border-transparent hover:bg-gray-50 hover:text-teal-600 hover:border-teal-600' }}">
                                    <svg class="w-4 h-4 transition-colors {{ request()->routeIs('booking.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                    Booking Aula
                                </a>

                                <a href="{{ route('riwayat.index') }}"
                                   class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                          {{ request()->routeIs('riwayat.*')
                                              ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                              : 'text-gray-700 border-transparent hover:bg-gray-50 hover:text-teal-600 hover:border-teal-600' }}">
                                    <svg class="w-4 h-4 transition-colors {{ request()->routeIs('riwayat.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    Riwayat Booking
                                </a>

                                <a href="{{ route('surat.index') }}"
                                   class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                          {{ request()->routeIs('surat.*')
                                              ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                              : 'text-gray-700 border-transparent hover:bg-gray-50 hover:text-teal-600 hover:border-teal-600' }}">
                                    <svg class="w-4 h-4 transition-colors {{ request()->routeIs('surat.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                    </svg>
                                    Ambil Surat
                                </a>

                                <a href="{{ route('kendaraan.index') }}"
                                   class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                          {{ request()->routeIs('kendaraan.*', 'admin.kendaraan.*')
                                              ? 'bg-amber-50 text-amber-600 border-amber-600 font-semibold'
                                              : 'text-gray-700 border-transparent hover:bg-amber-50 hover:text-amber-600 hover:border-amber-600' }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 17h14m-1 0a2 2 0 11-4 0m-6 0a2 2 0 11-4 0m1-9h8l3 4H5l1-4zm0 0H4a2 2 0 00-2 2v4h2m14 0h4v-3a1 1 0 00-1-1h-3m-8 0v-2h3v2" />
                                    </svg>
                                    Pajak Kendaraan
                                </a>

                                <a href="{{ route('presensi.index') }}"
                                   class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                          {{ request()->routeIs('presensi.*')
                                              ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                              : 'text-gray-700 border-transparent hover:bg-teal-50 hover:text-teal-600 hover:border-teal-600' }}">
                                    <svg class="w-4 h-4 transition-colors {{ request()->routeIs('presensi.*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    Presensi Saya
                                </a>

                                {{-- Menu Scan Absensi --}}
                                <a href="{{ route('absensi.scan-page') }}"
                                   class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                          {{ request()->routeIs('absensi.scan*')
                                              ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                              : 'text-gray-700 border-transparent hover:bg-teal-50 hover:text-teal-600 hover:border-teal-600' }}">
                                    <svg class="w-4 h-4 transition-colors {{ request()->routeIs('absensi.scan*') ? 'text-teal-600' : 'text-gray-400 group-hover:text-teal-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                                    </svg>
                                    Scan Absensi
                                </a>

                                {{-- AKUN --}}
                                <a href="{{ route('akun.edit') }}"
                                   class="group flex items-center gap-3 px-4 py-2.5 text-sm border-l-2 transition-all
                                          {{ request()->routeIs('akun.*')
                                              ? 'bg-teal-50 text-teal-600 border-teal-600 font-semibold'
                                              : 'text-gray-700 border-transparent hover:bg-gray-50 hover:text-teal-600 hover:border-teal-600' }}">
                                    <svg class="w-4 h-4 transition-colors
                                                {{ request()->routeIs('akun.*')
                                                    ? 'text-teal-600'
                                                    : 'text-gray-400 group-hover:text-teal-600' }}"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                    Akun Profil
                                </a>

                                <div class="border-t my-1"></div>

                                <!-- LOGOUT -->
                                <form id="logout-form" method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="button" onclick="confirmLogout()"
                                            class="group flex items-center gap-3 w-full text-left px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-all">
                                        <svg class="w-4 h-4 text-red-400 group-hover:text-red-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                        </svg>
                                        Log Out
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endauth
                </div>

            </div>
        </div>
    </nav>

    <!-- ========================================== -->
    <!-- MOBILE MENU: SIDEBAR KANAN (Kanan ke Kiri) -->
    <!-- ========================================== -->
    <template x-teleport="body">
        <div class="md:hidden">
            <!-- Backdrop (Layar Gelap Transparan, kunci scroll di sisi kiri) -->
            <div x-show="mobileMenuOpen" 
                 x-cloak
                 x-transition:enter="transition-opacity ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="mobileMenuOpen = false"
                 @touchmove.prevent
                 @wheel.prevent
                 class="fixed inset-0 bg-black/50 backdrop-blur-[1px] z-[60] touch-none"></div>

            <!-- Panel Sidebar Kanan (Animasi slide kanan -> kiri) -->
            <div x-show="mobileMenuOpen"
                 x-cloak
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="translate-x-full"
                 class="fixed inset-y-0 right-0 w-80 max-w-[85%] bg-white dark:bg-slate-900 shadow-2xl z-[70] flex flex-col overscroll-contain">
                 
                <!-- Header Sidebar Mobile (Gradasi sesuai Navbar) -->
                <div class="flex items-center justify-between px-4 py-3.5 bg-gradient-to-r from-green-500 via-teal-600 to-blue-600 dark:from-slate-900 dark:via-slate-800 dark:to-slate-900 border-b border-white/15 dark:border-slate-800 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <img src="{{ asset('image/logo.png') }}" alt="Logo" class="h-8 w-8 rounded-lg object-cover ring-2 ring-white/30 shadow-sm">
                        <span class="font-bold text-white tracking-tight">Menu Navigasi</span>
                    </div>
                    <button type="button"
                            @click="mobileMenuOpen = false"
                            aria-label="Tutup menu navigasi"
                            class="p-1.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/20 transition-all active:scale-95">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                
                <!-- Isi Menu (Scrollable) -->
                <div class="flex-1 overflow-y-auto overscroll-contain px-2 py-3 space-y-1">
            <!-- Profile Info Mobile -->
            @auth
            <div class="px-3 py-3 mb-2 border-b dark:border-slate-700 bg-gray-50 dark:bg-slate-800/50 rounded-lg">
                <div class="font-medium text-gray-900 dark:text-white">{{ Auth::user()->name }}</div>
                <div class="text-xs text-gray-500 dark:text-gray-400">{{ Auth::user()->email }}</div>
                <div class="flex flex-wrap gap-1 mt-2">
                    @foreach($userRoles as $r)
                        @if(isset($roleBadgeMap[$r]))
                            <span class="inline-block px-2 py-0.5 text-xs font-semibold text-white {{ $roleBadgeMap[$r]['bg'] }} rounded-full">{{ $roleBadgeMap[$r]['label'] }}</span>
                        @endif
                    @endforeach
                </div>
            </div>

            <!-- MOBILE ADMIN / PENGELOLA MENU -->
            @if($isPanelUser)
                <details class="group rounded-md">
                    <summary class="flex cursor-pointer list-none items-center justify-between px-3 py-2 rounded-md text-sm font-semibold text-teal-600 hover:bg-teal-50 dark:hover:bg-slate-800 [&::-webkit-details-marker]:hidden">
                        <span>{{ $menuTitle }}</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </summary>
                    <div class="mt-1 ml-2 pl-2 border-l border-gray-200 dark:border-slate-700 space-y-0.5">
                
                <a href="{{ route('admin.dashboard.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('admin.dashboard.index') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Dashboard Utama</a>
                
                @if($user?->hasRole(['admin', 'pengelola_surat']))
                    @if($user?->hasRole('pengelola_surat'))
                        <a href="{{ route('admin.dashboard.surat') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-slate-800 hover:text-amber-600 {{ request()->routeIs('admin.dashboard.surat') ? 'bg-amber-50 dark:bg-slate-800 text-amber-600 font-semibold' : '' }}">Dashboard Surat</a>
                    @endif
                    <a href="{{ route('admin.kelolasurat.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('admin.kelolasurat.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Kelola Surat</a>
                @endif
                
                @if($user?->hasRole(['admin', 'pengelola_aula']))
                    @if($user?->hasRole('pengelola_aula'))
                        <a href="{{ route('admin.dashboard.aula') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-indigo-50 dark:hover:bg-slate-800 hover:text-indigo-600 {{ request()->routeIs('admin.dashboard.aula') ? 'bg-indigo-50 dark:bg-slate-800 text-indigo-600 font-semibold' : '' }}">Dashboard Aula</a>
                    @endif
                    <a href="{{ route('admin.kelolabooking.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('admin.kelolabooking.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Kelola Booking</a>
                    <a href="{{ route('admin.aula.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('admin.aula.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Kelola Aula</a>
                @endif
                
                @if($user?->hasRole(['admin', 'pengelola_absensi']))
                    @if($user?->hasRole('pengelola_absensi'))
                        <a href="{{ route('admin.dashboard.absensi') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-pink-50 dark:hover:bg-slate-800 hover:text-pink-600 {{ request()->routeIs('admin.dashboard.absensi') ? 'bg-pink-50 dark:bg-slate-800 text-pink-600 font-semibold' : '' }}">Dashboard Absensi</a>
                    @endif
                    <a href="{{ route('admin.absensi.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('admin.absensi.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Kelola Absensi</a>
                @endif

                @if($user?->hasRole(['admin', 'pengelola_kendaraan']))
                    @if($user?->hasRole('pengelola_kendaraan'))
                        <a href="{{ route('admin.dashboard.kendaraan') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-emerald-50 dark:hover:bg-slate-800 hover:text-emerald-600 {{ request()->routeIs('admin.dashboard.kendaraan') ? 'bg-emerald-50 dark:bg-slate-800 text-emerald-600 font-semibold' : '' }}">Dashboard Kendaraan</a>
                    @endif
                    <a href="{{ route('admin.kendaraan.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('admin.kendaraan.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Kelola Kendaraan</a>
                @endif
                
                @if($isAdmin)
                    <a href="{{ route('admin.kelolaakun.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('admin.kelolaakun.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Kelola Akun</a>
                    <a href="{{ route('admin.settings.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('admin.settings.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Pengaturan Sistem</a>
                @endif
                    </div>
                </details>
                <div class="border-t dark:border-slate-700 my-2"></div>
            @endif

            <!-- MOBILE USER MENU -->
            <div class="px-3 pt-2 pb-1 text-xs font-semibold text-gray-400 tracking-wider">MENU USER</div>
            @if(! $isPanelUser)
                <a href="{{ route('admin.dashboard.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('admin.dashboard.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Dashboard</a>
            @endif
            <a href="{{ route('booking.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('booking.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Booking Aula</a>
            <a href="{{ route('riwayat.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('riwayat.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Riwayat Booking</a>
            <a href="{{ route('surat.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('surat.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Ambil Surat</a>
            <a href="{{ route('kendaraan.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('kendaraan.*', 'admin.kendaraan.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Pajak Kendaraan</a>
            <a href="{{ route('presensi.index') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('presensi.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Presensi Saya</a>
            <a href="{{ route('absensi.scan-page') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('absensi.scan*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Scan Absensi</a>
            <a href="{{ route('akun.edit') }}" class="block px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-teal-50 dark:hover:bg-slate-800 hover:text-teal-600 {{ request()->routeIs('akun.*') ? 'bg-teal-50 dark:bg-slate-800 text-teal-600' : '' }}">Akun Profil</a>
            
            <div class="border-t dark:border-slate-700 my-2"></div>
            
            <!-- Actions: Logout -->
            <button type="button" onclick="confirmLogout()" class="block w-full text-left px-3 py-2 rounded-md text-sm font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20">Log Out</button>
            @endauth
                </div>
            </div>
        </div>
    </template>

</div><!-- /x-data wrapper -->

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    window.toggleTheme = function() {
        document.documentElement.classList.add('theme-transition');
        const isDark = document.documentElement.classList.contains('dark');
        const newTheme = isDark ? 'light' : 'dark';

        localStorage.setItem('theme', newTheme);
        document.documentElement.classList.toggle('dark', newTheme === 'dark');

        window.dispatchEvent(new CustomEvent('theme-changed', {
            detail: { theme: newTheme, isDark: newTheme === 'dark' }
        }));
        window.dispatchEvent(new Event('storage'));

        setTimeout(() => {
            document.documentElement.classList.remove('theme-transition');
        }, 350);
    };

    window.confirmLogout = function() {
        const submitLogout = () => {
            const form = document.getElementById('logout-form');
            if (form) form.submit();
        };

        if (typeof Swal === 'undefined') {
            if (confirm('Yakin ingin log out?')) submitLogout();
            return;
        }

        Swal.fire({
            title: 'Yakin ingin log out?',
            text: 'Sesi Anda akan diakhiri.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#0d9488',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Log out!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                submitLogout();
            }
        });
    };
</script>