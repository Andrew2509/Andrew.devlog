<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — {{ setting('site_name', 'Andrew.DevLog') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="{{ setting('site_favicon') ?: asset('assets/image/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAFAFA] text-zinc-900 font-sans antialiased flex flex-col justify-center items-center p-4 relative">
    <div class="absolute inset-0 bg-architectural-grid opacity-60 pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10 space-y-6">
        <!-- Brand Header -->
        <div class="text-center space-y-3">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-xl bg-zinc-950 border border-zinc-800 p-1.5 flex items-center justify-center shadow-xs">
                    <img src="{{ site_logo_url() }}" alt="{{ setting('site_name', 'Andrew.DevLog') }}" class="w-full h-full object-contain {{ setting('site_logo') ? '' : 'invert' }}">
                </div>
                <span class="font-display font-bold text-xl text-zinc-950 tracking-tight">{{ setting('site_name', 'Andrew.DevLog') }}</span>
            </a>
            <div>
                <h1 class="font-display text-2xl font-bold text-zinc-950 tracking-tight">Masuk ke Admin Studio</h1>
                <p class="text-sm text-zinc-500 mt-1">Kelola portofolio, katalog template, paket harga, dan pesan masuk.</p>
            </div>
        </div>

        <!-- Login Card -->
        <div class="studio-card p-7 sm:p-8">
            @if(session('error'))
                <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold flex items-center gap-2.5">
                    <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <form action="{{ url('/login') }}" method="POST" class="space-y-5">
                @csrf

                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-zinc-700" for="email">Email</label>
                    <input type="email"
                           name="email"
                           id="email"
                           value="{{ old('email') }}"
                           placeholder="admin@andrew.devlog"
                           required
                           autofocus
                           class="w-full px-4 py-3 rounded-xl bg-zinc-50 border {{ $errors->has('email') ? 'border-red-400' : 'border-zinc-200' }} focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
                    @error('email')
                        <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-zinc-700" for="password">Password</label>
                    <input type="password"
                           name="password"
                           id="password"
                           placeholder="••••••••"
                           required
                           class="w-full px-4 py-3 rounded-xl bg-zinc-50 border {{ $errors->has('password') ? 'border-red-400' : 'border-zinc-200' }} focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/15 outline-none text-sm font-medium text-zinc-900 transition-all">
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer text-xs font-medium text-zinc-600">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-zinc-300 text-primary focus:ring-primary">
                        <span>Ingat sesi saya</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full py-3.5 px-5 rounded-xl bg-zinc-950 hover:bg-primary text-white text-sm font-semibold transition-colors flex items-center justify-center gap-2 cursor-pointer">
                    <span>Masuk ke Dashboard</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>
        </div>

        <div class="text-center">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 hover:text-zinc-950 transition-colors">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Kembali ke Beranda</span>
            </a>
        </div>
    </div>
</body>
</html>
