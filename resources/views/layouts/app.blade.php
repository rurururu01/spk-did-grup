<!DOCTYPE html>
<html lang="id" class="h-full"
      x-data="{
          darkMode: localStorage.getItem('did_theme') ? localStorage.getItem('did_theme') === 'dark' : true,
          sidebarOpen: false,
          toggleTheme() {
              this.darkMode = !this.darkMode;
              localStorage.setItem('did_theme', this.darkMode ? 'dark' : 'light');
              window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: this.darkMode } }));
          }
      }"
      :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SPK AHP-TOPSIS') — PT DID Grup Indonesia</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-did.png') }}">

    <!-- Prevent Flash of Wrong Theme -->
    <script>
        if (localStorage.getItem('did_theme') === 'light') {
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.classList.add('dark');
        }
    </script>

    <!-- Google Fonts: Inter & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Inter"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        crimson: {
                            50: '#fff1f2',
                            100: '#ffe4e6',
                            200: '#fecdd3',
                            300: '#fda4af',
                            400: '#fb7185',
                            500: '#f43f5e',
                            600: '#e5192e',
                            700: '#be123c',
                            800: '#9f1239',
                            900: '#881337',
                        },
                        obsidian: {
                            950: '#0a0a0c',
                            900: '#0d0d10',
                            800: '#141417',
                            700: '#1a1a1f',
                            600: '#222228',
                            500: '#2c2c34',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        .dark ::-webkit-scrollbar-track { background: #0d0d10; }
        .dark ::-webkit-scrollbar-thumb { background: #26262e; border-radius: 3px; }
        ::-webkit-scrollbar-track { background: #f4f4f6; }
        ::-webkit-scrollbar-thumb { background: #d4d4d8; border-radius: 3px; }

        /* Radial Glow Card (Seperti Kartu Kiri Bawah Referensi Adlytics) */
        .promo-glow-card {
            background: radial-gradient(circle at 85% 15%, rgba(229, 25, 46, 0.42) 0%, rgba(18, 18, 22, 0.96) 62%), #111114;
        }
    </style>
    @stack('styles')
</head>
<body class="h-full font-sans antialiased bg-[#F6F6F8] dark:bg-[#0D0D10] text-zinc-900 dark:text-zinc-100 transition-colors duration-200">

<div class="min-h-screen flex">
    <!-- Mobile Sidebar Backdrop -->
    <div x-show="sidebarOpen" x-cloak
         x-transition.opacity
         @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-black/70 backdrop-blur-xs lg:hidden"></div>

    <!-- ==========================================
         SIDEBAR KIRI (ADLYTICS STYLE — LIGHT & DARK)
         ========================================== -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 w-64 bg-white dark:bg-[#0A0A0C] border-r border-zinc-200/80 dark:border-[#1C1C21] flex flex-col justify-between transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-0 shrink-0">

        <div>
            <!-- Brand Header -->
            <div class="h-20 px-6 flex items-center justify-between">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-sm border border-zinc-200/80 dark:border-white/10 shrink-0">
                        <img src="{{ asset('images/logo-did.png') }}" alt="Logo PT DID Grup" class="w-full h-full object-contain">
                    </div>
                    <div class="leading-tight">
                        <div class="text-base font-bold tracking-tight text-zinc-900 dark:text-white">
                            PT <span class="text-[#E5192E]">DID</span> Grup
                        </div>
                        <div class="text-[10px] font-medium uppercase tracking-wider text-zinc-400">
                            SPK Armada
                        </div>
                    </div>
                </a>
                <button @click="sidebarOpen = false" class="lg:hidden text-zinc-400 hover:text-zinc-900 dark:hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Menu Navigasi Utama -->
            <nav class="px-4 py-2 space-y-1.5">
                <!-- 1. Dashboard -->
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('dashboard') || request()->routeIs('drilldown.*') ? 'bg-[#E5192E] text-white shadow-lg shadow-[#E5192E]/25 font-semibold' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100/80 dark:hover:bg-[#141418]' }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                    <span>Dashboard</span>
                </a>

                <!-- 2. Insight & Analisis AI -->
                <a href="{{ route('insight.index') }}"
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('insight.*') ? 'bg-[#E5192E] text-white shadow-lg shadow-[#E5192E]/25 font-semibold' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100/80 dark:hover:bg-[#141418]' }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                    </svg>
                    <span>Insight & Analisis</span>
                </a>

                @if (auth()->user()?->canManageData())
                    <!-- 3. Master Armada & Penyewa (Direktur & Admin) -->
                    <a href="{{ route('master.index') }}"
                       class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('master.*') ? 'bg-[#E5192E] text-white shadow-lg shadow-[#E5192E]/25 font-semibold' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100/80 dark:hover:bg-[#141418]' }}">
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Armada & Penyewa</span>
                    </a>

                    <!-- 4. Data Transaksi (Direktur & Admin) -->
                    <a href="{{ route('transaksi.index') }}"
                       class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('transaksi.*') ? 'bg-[#E5192E] text-white shadow-lg shadow-[#E5192E]/25 font-semibold' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100/80 dark:hover:bg-[#141418]' }}">
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Data Transaksi</span>
                    </a>

                    <!-- 5. Kriteria & Pembobotan AHP (Direktur Edit / Admin Read-Only Matriks) -->
                    <a href="{{ route('ahp.index') }}"
                       class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('ahp.*') ? 'bg-[#E5192E] text-white shadow-lg shadow-[#E5192E]/25 font-semibold' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100/80 dark:hover:bg-[#141418]' }}">
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span>Pembobotan AHP</span>
                    </a>
                @endif

                <!-- 6. Perankingan TOPSIS (Semua Peran) -->
                <a href="{{ route('topsis.index') }}"
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('topsis.*') ? 'bg-[#E5192E] text-white shadow-lg shadow-[#E5192E]/25 font-semibold' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100/80 dark:hover:bg-[#141418]' }}">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span>Perankingan TOPSIS</span>
                </a>

                <!-- 7. Laporan Cetak PDF (Semua Peran) -->
                <a href="{{ route('topsis.print') }}" target="_blank"
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-medium text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100/80 dark:hover:bg-[#141418] transition-all">
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Laporan Resmi PDF</span>
                </a>

                @if (auth()->user()?->canManageUsers())
                    <!-- 8. Manajemen Pengguna & Hak Akses RBAC (Khusus Direktur) -->
                    <a href="{{ route('users.index') }}"
                       class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-medium transition-all {{ request()->routeIs('users.*') ? 'bg-[#E5192E] text-white shadow-lg shadow-[#E5192E]/25 font-semibold' : 'text-zinc-500 dark:text-zinc-400 hover:text-zinc-900 dark:hover:text-zinc-100 hover:bg-zinc-100/80 dark:hover:bg-[#141418]' }}">
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        <span>Manajemen Pengguna</span>
                    </a>
                @endif
            </nav>
        </div>

        <!-- Bottom Promo / Info Card -->
        <div class="p-4">
            <div class="promo-glow-card rounded-2xl p-4 text-white border border-white/10 shadow-xl relative overflow-hidden">
                <div class="w-10 h-10 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-md mb-3">
                    <img src="{{ asset('images/logo-did.png') }}" alt="Logo PT DID Grup" class="w-full h-full object-contain">
                </div>
                <div class="font-bold text-sm tracking-tight">PT DID Grup Indonesia</div>
                <p class="text-[11px] text-zinc-400 mt-1 leading-relaxed">
                    Pemeringkatan Penyewa Loyal & Reward • 5 Kriteria Benefit • 50 Alternatif Utama.
                </p>
                <a href="{{ route('topsis.print') }}" target="_blank"
                   class="mt-4 block w-full py-2 rounded-xl bg-white/95 hover:bg-white text-zinc-950 text-center text-xs font-bold transition shadow-sm">
                    Export Laporan PDF
                </a>
            </div>
        </div>
    </aside>

    <!-- ==========================================
         AREA KONTEN UTAMA
         ========================================== -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header Bar (Persis Contoh Adlytics: Pill Dropdown Kiri, Search + Date + Theme Toggle + Avatar Kanan) -->
        <header class="h-20 px-4 sm:px-8 bg-white/80 dark:bg-[#0D0D10]/90 backdrop-blur-md border-b border-zinc-200/70 dark:border-[#1C1C21] sticky top-0 z-30 flex items-center justify-between gap-4">
            <!-- Kiri: Mobile Menu + Page Context Pill -->
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-xl text-zinc-500 hover:bg-zinc-100 dark:hover:bg-[#18181D]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div class="hidden sm:flex items-center gap-2 px-3.5 py-2 rounded-xl bg-zinc-100/90 dark:bg-[#16161B] border border-zinc-200/80 dark:border-[#24242C] text-xs font-medium text-zinc-700 dark:text-zinc-200">
                    <span class="w-2 h-2 rounded-full bg-[#E5192E]"></span>
                    <span>@yield('page_title', 'Dashboard Analitik SPK')</span>
                </div>
            </div>

            <!-- Kanan: Quick Search, Period Pill, Dark/Light Switcher, Profile -->
            <div class="flex items-center gap-2.5 sm:gap-3">
                @yield('header_actions')

                @if (auth()->user()?->canManageData())
                    <!-- Global Search Form ke Transaksi (Direktur & Admin) -->
                    <form action="{{ route('transaksi.index') }}" method="GET" class="hidden md:block relative w-64">
                        <svg class="w-4 h-4 text-zinc-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" name="search" placeholder="Cari penyewa, nopol, invoice..."
                               class="w-full pl-9 pr-3.5 py-2 rounded-xl bg-zinc-100/90 dark:bg-[#16161B] border border-zinc-200/80 dark:border-[#24242C] text-xs text-zinc-800 dark:text-zinc-200 placeholder-zinc-400 dark:placeholder-zinc-500 focus:border-[#E5192E] outline-none transition">
                    </form>
                @endif

                <!-- Period Pill -->
                <div class="hidden xl:flex items-center gap-2 px-3.5 py-2 rounded-xl bg-zinc-100/90 dark:bg-[#16161B] border border-zinc-200/80 dark:border-[#24242C] text-xs font-medium text-zinc-600 dark:text-zinc-300">
                    <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>Apr – Sep 2026</span>
                </div>

                <!-- Tombol Toggle Dark Mode / Light Mode -->
                <button type="button"
                        @click="toggleTheme()"
                        :title="darkMode ? 'Beralih ke Light Mode' : 'Beralih ke Dark Mode'"
                        class="p-2.5 rounded-xl bg-zinc-100/90 dark:bg-[#16161B] border border-zinc-200/80 dark:border-[#24242C] text-zinc-600 dark:text-zinc-300 hover:border-[#E5192E] dark:hover:border-[#E5192E] transition">
                    <!-- Sun Icon (muncul saat Dark Mode) -->
                    <svg x-show="darkMode" x-cloak class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <!-- Moon Icon (muncul saat Light Mode) -->
                    <svg x-show="!darkMode" x-cloak class="w-4 h-4 text-zinc-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                </button>

                <!-- User Profile Dropdown & Tombol Logout Aman -->
                <div class="relative" x-data="{ userMenu: false }">
                    <button type="button"
                            @click="userMenu = !userMenu"
                            class="flex items-center gap-2.5 pl-1.5 pr-3 py-1 rounded-full bg-zinc-100/90 dark:bg-[#16161B] border border-zinc-200/80 dark:border-[#24242C] hover:border-[#E5192E] transition">
                        <div class="w-7 h-7 rounded-full bg-white p-1 flex items-center justify-center shadow-xs shrink-0">
                            <img src="{{ asset('images/logo-did.png') }}" alt="PT DID Grup" class="w-full h-full object-contain">
                        </div>
                        <div class="hidden sm:flex flex-col items-start leading-tight max-w-[140px]">
                            <span class="text-xs font-semibold text-zinc-700 dark:text-zinc-200 truncate w-full">
                                {{ auth()->user()->name ?? 'Pengguna' }}
                            </span>
                            <span class="text-[10px] font-medium text-zinc-400 truncate w-full">
                                {{ auth()->user()->jabatan ?? '-' }}
                            </span>
                        </div>
                        <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Dropdown Menu -->
                    <div x-show="userMenu" x-cloak
                         @click.away="userMenu = false"
                         x-transition
                         class="absolute right-0 mt-2 w-64 rounded-2xl bg-white dark:bg-[#141417] border border-zinc-200 dark:border-[#26262E] shadow-xl py-2 z-50">
                        <div class="px-4 py-2.5 border-b border-zinc-200/70 dark:border-[#222227] space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-zinc-900 dark:text-white truncate">{{ auth()->user()->name ?? 'Pengguna' }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ auth()->user()?->isDirektur() ? 'bg-[#E5192E]/15 text-[#E5192E]' : (auth()->user()?->isAdmin() ? 'bg-blue-500/15 text-blue-500' : 'bg-emerald-500/15 text-emerald-500') }}">
                                    {{ auth()->user()?->roleBadge() ?? 'User' }}
                                </span>
                            </div>
                            <div class="text-[11px] font-medium text-zinc-500 dark:text-zinc-400 truncate">{{ auth()->user()->jabatan ?? '-' }}</div>
                            <div class="text-[11px] font-mono text-zinc-400 truncate">{{ auth()->user()->email ?? '' }}</div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="p-2">
                            @csrf
                            <button type="submit"
                                    class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold text-rose-500 hover:bg-rose-500/10 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                <span>Keluar (Logout)</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content Container -->
        <main class="flex-1 px-4 sm:px-8 py-6 max-w-[1600px] w-full mx-auto space-y-6">
            <!-- Flash Notifications -->
            @if (session('success'))
                <div x-data="{ show: true }" x-show="show" x-transition
                     class="flex items-center justify-between gap-4 px-4 py-3.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/25 text-emerald-700 dark:text-emerald-300 text-xs font-medium">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button @click="show = false" class="opacity-70 hover:opacity-100">&times;</button>
                </div>
            @endif

            @if (session('error'))
                <div x-data="{ show: true }" x-show="show" x-transition
                     class="flex items-center justify-between gap-4 px-4 py-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/25 text-rose-700 dark:text-rose-300 text-xs font-medium">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button @click="show = false" class="opacity-70 hover:opacity-100">&times;</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/25 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                    <div class="font-bold">Periksa kembali input Anda:</div>
                    <ul class="list-disc list-inside pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
