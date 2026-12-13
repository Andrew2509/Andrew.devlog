<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', setting('site_name', 'Andrew.DevLog') . ' — ' . setting('site_tagline', 'Web Engineering & Digital Agency'))</title>

    <!-- SEO & Social Metadata -->
    <meta name="description" content="@yield('meta_description', setting('site_description', setting('meta_description', 'Andrew.DevLog menyediakan jasa pembuatan website profesional, pengembangan aplikasi web & mobile, template siap pakai, dan layanan engineering & coding terpercaya.')))">
    <meta name="keywords" content="@yield('meta_keywords', setting('meta_keywords', 'jasa pembuatan website, web development, aplikasi web, jasa seo, andrew devlog, digital agency surabaya, joki coding'))">
    <meta name="author" content="{{ setting('site_name', 'Andrew.DevLog') }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">

    <!-- Open Graph -->
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', setting('site_name', 'Andrew.DevLog'))">
    <meta property="og:description" content="@yield('meta_description', setting('site_description', setting('meta_description', 'Andrew.DevLog menyediakan jasa pembuatan website profesional, pengembangan aplikasi web & mobile, dan layanan engineering terpercaya.')))">
    <meta property="og:image" content="@yield('meta_image', site_logo_url())">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="{{ url()->current() }}">
    <meta name="twitter:title" content="@yield('title', setting('site_name', 'Andrew.DevLog'))">
    <meta name="twitter:description" content="@yield('meta_description', setting('site_description', setting('meta_description', 'Andrew.DevLog menyediakan jasa pembuatan website profesional, aplikasi web, dan optimasi SEO.')))">
    <meta name="twitter:image" content="@yield('meta_image', site_logo_url())">

    <!-- Favicons -->
    <link rel="icon" type="image/png" href="{{ setting('site_favicon') ?: asset('assets/image/logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ setting('site_favicon') ?: asset('assets/image/logo.png') }}">

    <!-- Google Fonts: Space Grotesk (Display), Plus Jakarta Sans (Body), JetBrains Mono (Code/Meta) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome (non-blocking for dynamic DB icon classes) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></noscript>

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @yield('head')

    <style>
        .skip-link {
            position: fixed;
            top: -64px;
            left: 16px;
            background: #09090B;
            color: #FFFFFF;
            padding: 10px 18px;
            z-index: 9999;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            transition: top 0.2s ease;
        }
        .skip-link:focus {
            top: 16px;
            outline: 2px solid #2563EB;
            outline-offset: 2px;
        }
    </style>
</head>
<body class="font-sans text-[#111111] antialiased bg-white selection:bg-primary selection:text-white flex flex-col min-h-screen">
    <!-- Top Scroll Progress Indicator -->
    <div id="scroll-progress-bar" aria-hidden="true"></div>

    <!-- Lightweight Route Transition Veil -->
    <div id="page-transition-veil" aria-hidden="true"></div>

    <!-- Desktop Precision Studio Cursor -->
    <div id="studio-cursor" class="opacity-0" aria-hidden="true">
        <div class="cursor-ring"></div>
        <span id="studio-cursor-label"></span>
    </div>

    <a href="#main-content" class="skip-link">Lewati ke konten utama</a>

    @include('component.navbar')

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    @include('component.footer')
    @include('component.search-modal')
    @include('component.whatsapp_button')
    @include('component.ai-chat-widget')

    @yield('scripts')
</body>
</html>
