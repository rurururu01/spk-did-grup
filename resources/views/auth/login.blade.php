<!DOCTYPE html>
<html lang="id" class="h-full"
      x-data="{
          darkMode: localStorage.getItem('did_theme') ? localStorage.getItem('did_theme') === 'dark' : true,
          toggleTheme() {
              this.darkMode = !this.darkMode;
              localStorage.setItem('did_theme', this.darkMode ? 'dark' : 'light');
          }
      }"
      :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login Pengguna — SPK Prioritas Armada PT DID Grup Indonesia</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-did.png') }}">

    <script>
        if (localStorage.getItem('did_theme') === 'light') {
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.classList.add('dark');
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Inter"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        .login-glow {
            background: radial-gradient(circle at 80% 10%, rgba(229, 25, 46, 0.22) 0%, rgba(13, 13, 16, 0) 55%);
        }
    </style>
</head>
<body class="min-h-full font-sans antialiased bg-[#F6F6F8] dark:bg-[#0D0D10] text-zinc-900 dark:text-zinc-100 flex flex-col justify-between relative overflow-x-hidden">

    <!-- Background Subtle Glow -->
    <div class="pointer-events-none fixed inset-0 login-glow"></div>

    <!-- Top Right Theme Switcher -->
    <div class="relative z-10 flex items-center justify-between px-6 sm:px-10 py-6">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-sm border border-zinc-200/80 dark:border-white/10">
                <img src="{{ asset('images/logo-did.png') }}" alt="Logo PT DID Grup" class="w-full h-full object-contain">
            </div>
            <div class="leading-tight">
                <div class="text-sm font-bold text-zinc-900 dark:text-white">
                    PT <span class="text-[#E5192E]">DID</span> Grup Indonesia
                </div>
                <div class="text-[10px] font-medium uppercase tracking-wider text-zinc-400">
                    SPK AHP & TOPSIS
                </div>
            </div>
        </div>

        <button type="button"
                @click="toggleTheme()"
                :title="darkMode ? 'Beralih ke Light Mode' : 'Beralih ke Dark Mode'"
                class="p-2.5 rounded-xl bg-white dark:bg-[#16161B] border border-zinc-200 dark:border-[#24242C] text-zinc-600 dark:text-zinc-300 hover:border-[#E5192E] transition">
            <svg x-show="darkMode" x-cloak class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            <svg x-show="!darkMode" x-cloak class="w-4 h-4 text-zinc-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
            </svg>
        </button>
    </div>

    <!-- Main Centered Login Card -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-8">
        <div class="w-full max-w-md"
             x-data="{
                email: '{{ old('email', '') }}',
                showPassword: false,
                get isGmailValid() {
                    if (!this.email.trim()) return true;
                    return /^[a-zA-Z0-9._%+-]+@gmail\.com$/i.test(this.email.trim());
                }
             }">

            <div class="bg-white dark:bg-[#141417] rounded-3xl border border-zinc-200/80 dark:border-[#222227] shadow-2xl shadow-black/5 dark:shadow-black/40 p-7 sm:p-9 space-y-6">

                <!-- Header Card -->
                <div class="text-center space-y-3">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-white p-2.5 shadow-md border border-zinc-200/80 flex items-center justify-center">
                        <img src="{{ asset('images/logo-did.png') }}" alt="Logo PT DID Grup Indonesia" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-zinc-900 dark:text-white">
                            Masuk ke Dashboard SPK
                        </h1>
                        <p class="text-xs text-zinc-400 mt-1">
                            Pemeringkatan Penyewa Loyal untuk Pemberian Reward & Kontrak
                        </p>
                    </div>
                </div>

                <!-- Status Logout / Info -->
                @if (session('status'))
                    <div class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-emerald-600 dark:text-emerald-400 text-xs font-medium flex items-center gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                <!-- Error Validasi / Autentikasi / Rate Limit -->
                @if ($errors->any())
                    <div class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/25 text-rose-600 dark:text-rose-400 text-xs space-y-1">
                        @foreach ($errors->all() as $error)
                            <div class="flex items-start gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mt-1.5 shrink-0"></span>
                                <span class="font-medium">{{ $error }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Form Login -->
                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4" autocomplete="on">
                    @csrf

                    <!-- Input Email (@gmail.com) -->
                    <div>
                        <label for="email" class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">
                            Email Pengguna (@gmail.com)
                        </label>
                        <div class="relative">
                            <svg class="w-4 h-4 text-zinc-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <input id="email"
                                   type="email"
                                   name="email"
                                   x-model="email"
                                   required
                                   autofocus
                                   autocomplete="username"
                                   pattern="[a-zA-Z0-9._%+\-]+@gmail\.com$"
                                   title="Harus menggunakan alamat email @gmail.com yang valid"
                                   placeholder="nama@gmail.com"
                                   :class="!isGmailValid ? 'border-rose-500 focus:border-rose-500' : 'border-zinc-200 dark:border-[#282830] focus:border-[#E5192E]'"
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-zinc-100/90 dark:bg-[#1A1A1F] border text-sm text-zinc-900 dark:text-white placeholder-zinc-400 outline-none transition">
                        </div>
                        <p x-show="!isGmailValid" x-cloak class="mt-1.5 text-[11px] font-medium text-rose-500">
                            Format email wajib berakhiran @gmail.com.
                        </p>
                    </div>

                    <!-- Input Password -->
                    <div>
                        <label for="password" class="block text-xs font-semibold text-zinc-700 dark:text-zinc-300 mb-1.5">
                            Password
                        </label>
                        <div class="relative">
                            <svg class="w-4 h-4 text-zinc-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            <input id="password"
                                   :type="showPassword ? 'text' : 'password'"
                                   name="password"
                                   required
                                   minlength="8"
                                   autocomplete="current-password"
                                   placeholder="Masukkan password Anda"
                                   class="w-full pl-10 pr-11 py-2.5 rounded-xl bg-zinc-100/90 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] focus:border-[#E5192E] text-sm text-zinc-900 dark:text-white placeholder-zinc-400 outline-none transition">
                            <button type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200 p-1"
                                    :title="showPassword ? 'Sembunyikan password' : 'Lihat password'">
                                <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-xs text-zinc-500 dark:text-zinc-400 cursor-pointer select-none">
                            <input type="checkbox" name="remember" value="1"
                                   class="rounded border-zinc-300 dark:border-zinc-700 accent-[#E5192E] w-3.5 h-3.5">
                            <span>Ingat sesi login saya</span>
                        </label>
                        <span class="text-[11px] font-mono text-zinc-400">Bcrypt • CSRF</span>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit"
                            :disabled="!isGmailValid"
                            class="w-full py-3 rounded-xl bg-[#E5192E] hover:bg-[#c91427] disabled:opacity-50 text-white text-sm font-bold transition shadow-lg shadow-[#E5192E]/25">
                        Masuk ke Sistem
                    </button>
                </form>

                <!-- Security Info Footer -->
                <div class="pt-4 border-t border-zinc-200/70 dark:border-[#222227] flex items-center justify-center gap-2 text-[11px] text-zinc-400">
                    <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <span>RBAC 3 Peran (Direksi, Admin, Marketing) • Domain Gmail • Rate Limit</span>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="relative z-10 text-center py-5 text-xs text-zinc-400">
        &copy; {{ date('Y') }} PT DID Grup Indonesia — Sistem Pendukung Keputusan Prioritas Penyewa Armada
    </footer>

</body>
</html>
