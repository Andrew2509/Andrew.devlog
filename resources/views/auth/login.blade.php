<!DOCTYPE html>
<html lang="id" class="h-full antialiased">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — {{ setting('site_name', 'Andrew.DevLog') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="{{ site_favicon_url() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body data-admin-shell="true" class="admin-shell min-h-full flex flex-col justify-center items-center p-4 relative">
    <div class="absolute inset-0 bg-architectural-grid opacity-50 pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10 space-y-6">
        {{-- Brand Header --}}
        <div class="text-center space-y-3">
            <a href="{{ route('home') }}" class="inline-flex items-center justify-center" aria-label="{{ setting('site_name') ?: 'Andrew.DevLog' }}">
                <picture>
                    <source type="image/webp" srcset="{{ asset('assets/image/optimized/logo-studio-288.webp') }} 288w, {{ asset('assets/image/optimized/logo-studio-576.webp') }} 576w" sizes="144px">
                    <img src="{{ asset('assets/image/optimized/logo-studio-576.png') }}" alt="{{ setting('site_name') ?: 'Andrew.DevLog' }} Studio" width="144" height="48" decoding="async" class="h-12 w-auto object-contain">
                </picture>
            </a>
            <div>
                <h1 class="font-display text-2xl font-bold text-slate-900 tracking-tight">Masuk ke Admin Console</h1>
                <p class="text-sm text-slate-500 mt-1">Kelola portfolio, paket harga, template, joki, dan pesan klien.</p>
            </div>
        </div>

        {{-- Login Card --}}
        <div class="admin-card p-6 sm:p-8" x-data="{ showPassword: false }">
            @if(session('error'))
                <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold flex items-center gap-2.5" role="alert">
                    <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <form action="{{ url('/login') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label class="admin-label" for="email">Alamat Email</label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        value="{{ old('email') }}"
                        placeholder="admin@andrew.devlog"
                        required
                        autofocus
                        autocomplete="email"
                        class="admin-input @error('email') is-invalid @enderror"
                    >
                    @error('email')
                        <p class="admin-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="admin-label" for="password">Password</label>
                    <div class="relative">
                        <input
                            :type="showPassword ? 'text' : 'password'"
                            name="password"
                            id="password"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                            class="admin-input pr-10 @error('password') is-invalid @enderror"
                        >
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 transition-colors"
                            aria-label="Tampilkan atau sembunyikan password"
                        >
                            <i data-lucide="eye" class="w-4 h-4" x-show="!showPassword"></i>
                            <i data-lucide="eye-off" class="w-4 h-4" x-show="showPassword" x-cloak></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="admin-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-medium text-slate-600">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Ingat sesi saya</span>
                    </label>
                </div>

                <button type="submit" class="admin-btn-primary w-full py-3">
                    <span>Masuk ke Dashboard</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>
        </div>

        <div class="text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900 transition-colors">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Kembali ke Website Utama</span>
            </a>
        </div>
    </div>
</body>
</html>
