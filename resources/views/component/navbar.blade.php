@php
    $navLinks = [
        ['label' => 'Beranda', 'url' => route('home'), 'active' => Request::is('/')],
        ['label' => 'Domain & Hosting', 'url' => route('marketplace.index'), 'active' => Request::is('domain-hosting*') || Request::is('hosting*') || Request::is('domain') || Request::is('domain/*') || Request::is('domain-checker*')],
        ['label' => 'Jasa Website', 'url' => route('jasa.website'), 'active' => Request::is('jasa-website*') || Request::is('jasa-digital*') || Request::is('client-area*')],
        ['label' => 'Portofolio', 'url' => route('portfolio'), 'active' => Request::is('portofolio*')],
        ['label' => 'Harga', 'url' => route('harga'), 'active' => Request::is('harga*')],
        ['label' => 'Template', 'url' => route('templates'), 'active' => Request::is('templates*')],
        ['label' => 'Blog', 'url' => route('blog'), 'active' => Request::is('blog*')],
    ];
    $siteName = setting('site_name') ?: 'Andrew.DevLog';
    $brandLogoWebp288 = asset('assets/image/optimized/logo-studio-288.webp');
    $brandLogoWebp576 = asset('assets/image/optimized/logo-studio-576.webp');
    $brandLogoFallback = asset('assets/image/optimized/logo-studio-576.png');
@endphp

<header id="main-nav"
     x-data="{ mobileMenuOpen: false }"
     x-init="$watch('mobileMenuOpen', value => {
         document.body.classList.toggle('mobile-menu-open', value);
     })"
     @keydown.escape.window="mobileMenuOpen = false"
     class="sticky top-0 z-50 w-full border-b border-transparent bg-white/75 backdrop-blur-md transition-all duration-300 [&.is-scrolled]:bg-white/95 [&.is-scrolled]:border-[#E5E7EB] [&.is-scrolled]:shadow-[0_8px_30px_-14px_rgba(15,23,42,0.1)]">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-[72px] flex items-center justify-between gap-4">
        <!-- Brand Logo (Full Image) -->
        <a href="{{ route('home') }}" class="inline-flex items-center group shrink-0 focus:outline-none" aria-label="{{ $siteName }}">
            <picture>
                <source type="image/webp" srcset="{{ $brandLogoWebp288 }} 288w, {{ $brandLogoWebp576 }} 576w" sizes="144px">
                <img src="{{ $brandLogoFallback }}" alt="{{ $siteName }} Studio" width="144" height="48" decoding="async" class="h-10 sm:h-11 lg:h-12 w-auto object-contain transition-transform duration-200 group-hover:scale-[1.02]">
            </picture>
        </a>

        <!-- Clean Floating Desktop Navigation -->
        <nav aria-label="Navigasi Utama" class="hidden lg:flex items-center gap-1">
            @foreach($navLinks as $link)
                <a href="{{ $link['url'] }}"
                   class="relative px-4 py-2 text-[14px] font-medium rounded-full transition-all duration-200 {{ $link['active'] ? 'bg-[#EFF6FF] text-[#2563EB] font-semibold' : 'text-[#525252] hover:text-[#111111] hover:bg-[#F8FAFC]' }}">
                    {{ $link['label'] }}
                </a>
            @endforeach
        </nav>

        <!-- Actions -->
        <div class="flex items-center gap-2.5">
            <!-- Command Search Trigger -->
            <button type="button"
                    onclick="openSearch()"
                    class="h-10 px-3 sm:px-3.5 flex items-center gap-2.5 rounded-xl border border-[#E5E7EB] bg-[#F8FAFC] hover:bg-white text-[#525252] hover:text-[#111111] hover:border-zinc-300 transition-all text-xs font-medium cursor-pointer">
                <i data-lucide="search" aria-hidden="true" class="w-4 h-4 shrink-0 text-zinc-500"></i>
                <span class="sr-only sm:hidden">Cari sesuatu</span>
                <span class="hidden sm:inline text-zinc-600 pr-2">Cari sesuatu...</span>
                <kbd aria-hidden="true" class="hidden md:inline-flex items-center px-1.5 py-0.5 text-[10px] font-mono text-zinc-600 bg-white border border-[#E5E7EB] rounded shadow-2xs">Ctrl K</kbd>
            </button>

            <!-- Primary CTA -->
            <a href="{{ route('pesan') }}"
               data-magnetic
               class="hidden sm:inline-flex items-center gap-2 h-10 px-5 rounded-xl bg-[#080B12] hover:bg-[#2563EB] text-white text-[13px] font-semibold transition-all shadow-[0_6px_18px_-6px_rgba(8,11,18,0.45)] hover:shadow-[0_10px_24px_-8px_rgba(37,99,235,0.55)]">
                <span>Mulai Proyek</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>

            <!-- Mobile Hamburger Button -->
            <button type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen.toString()"
                    aria-controls="mobile-overlay"
                    aria-label="Buka menu navigasi"
                    class="lg:hidden w-10 h-10 flex items-center justify-center rounded-xl border border-[#E5E7EB] bg-white text-[#111111] hover:bg-[#F8FAFC] transition-colors cursor-pointer">
                <i data-lucide="menu" class="w-4.5 h-4.5"></i>
            </button>
        </div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <template x-teleport="body">
        <div id="mobile-overlay"
             x-show="mobileMenuOpen"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[100] lg:hidden bg-zinc-950/35 backdrop-blur-xs"
             @click.self="mobileMenuOpen = false">

            <div x-show="mobileMenuOpen"
                 x-transition:enter="transition ease-out duration-250"
                 x-transition:enter-start="translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="translate-x-full"
                 class="ml-auto w-full max-w-sm h-full bg-white border-l border-zinc-200 flex flex-col shadow-2xl overflow-y-auto">

                <!-- Drawer Header with Dedicated Close Button -->
                <div class="h-16 px-5 border-b border-zinc-200 flex items-center justify-between shrink-0">
                    <a href="{{ route('home') }}" @click="mobileMenuOpen = false" class="inline-flex items-center" aria-label="{{ $siteName }}">
                        <picture>
                            <source type="image/webp" srcset="{{ $brandLogoWebp288 }} 288w, {{ $brandLogoWebp576 }} 576w" sizes="108px">
                            <img src="{{ $brandLogoFallback }}" alt="{{ $siteName }} Studio" width="108" height="36" loading="lazy" decoding="async" class="h-9 w-auto object-contain">
                        </picture>
                    </a>
                    <button type="button"
                            @click="mobileMenuOpen = false"
                            aria-label="Tutup menu navigasi"
                            class="w-9 h-9 rounded-xl border border-zinc-200 bg-zinc-50 hover:bg-zinc-100 flex items-center justify-center text-zinc-700 cursor-pointer">
                        <i data-lucide="x" class="w-4.5 h-4.5"></i>
                    </button>
                </div>

                <!-- Drawer Links -->
                <div class="p-5 flex-1 flex flex-col justify-between gap-8">
                    <div class="space-y-1.5">
                        <p class="font-mono text-[10px] font-semibold uppercase tracking-widest text-zinc-400 px-3 mb-3">Navigasi</p>
                        @foreach($navLinks as $link)
                            <a href="{{ $link['url'] }}"
                               @click="mobileMenuOpen = false"
                               class="flex items-center justify-between px-3.5 py-3 rounded-xl text-base font-semibold transition-colors {{ $link['active'] ? 'bg-primary-50 text-primary' : 'text-zinc-800 hover:bg-zinc-100' }}">
                                <span>{{ $link['label'] }}</span>
                                <i data-lucide="arrow-right" class="w-4 h-4 {{ $link['active'] ? 'text-primary' : 'text-zinc-400' }}"></i>
                            </a>
                        @endforeach
                        <a href="{{ route('joki') }}"
                           @click="mobileMenuOpen = false"
                           class="flex items-center justify-between px-3.5 py-3 rounded-xl text-base font-semibold {{ Request::is('joki*') ? 'bg-primary-50 text-primary' : 'text-zinc-800 hover:bg-zinc-100' }}">
                            <span>Joki Coding</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 text-zinc-400"></i>
                        </a>
                        <a href="{{ route('client.area') }}"
                           @click="mobileMenuOpen = false"
                           class="flex items-center justify-between px-3.5 py-3 rounded-xl text-base font-semibold {{ Request::is('client-area*') ? 'bg-primary-50 text-primary' : 'text-zinc-800 hover:bg-zinc-100' }}">
                            <span>Client Area (Lacak Pesanan)</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 text-zinc-400"></i>
                        </a>
                        <a href="{{ route('sosmed') }}"
                           @click="mobileMenuOpen = false"
                           class="flex items-center justify-between px-3.5 py-3 rounded-xl text-base font-semibold {{ Request::is('me*') ? 'bg-primary-50 text-primary' : 'text-zinc-800 hover:bg-zinc-100' }}">
                            <span>Profil &amp; Tautan</span>
                            <i data-lucide="arrow-up-right" class="w-4 h-4 text-zinc-400"></i>
                        </a>
                    </div>

                    <div class="pt-5 border-t border-zinc-200 space-y-3">
                        <a href="{{ route('pesan') }}"
                           @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 w-full py-3.5 rounded-xl bg-zinc-950 hover:bg-primary text-white text-sm font-semibold transition-colors">
                            <span>Ajukan Penawaran Proyek</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                        <a href="{{ whatsapp_url('Halo Andrew.DevLog, saya ingin konsultasi mengenai proyek saya.') }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 w-full py-3.5 rounded-xl border border-zinc-200 bg-white hover:bg-zinc-50 text-zinc-900 text-sm font-semibold transition-colors">
                            <i data-lucide="message-circle" class="w-4 h-4 text-emerald-600"></i>
                            <span>Chat WhatsApp</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </template>
</header>
