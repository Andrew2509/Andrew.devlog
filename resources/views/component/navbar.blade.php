@php
    $navLinks = [
        ['label' => 'Beranda', 'url' => route('home'), 'active' => Request::is('/')],
        ['label' => 'Portofolio', 'url' => route('portfolio'), 'active' => Request::is('portofolio*')],
        ['label' => 'Template', 'url' => route('templates'), 'active' => Request::is('templates*')],
        ['label' => 'Harga', 'url' => route('harga'), 'active' => Request::is('harga*')],
        ['label' => 'Joki', 'url' => route('joki'), 'active' => Request::is('joki*')],
        ['label' => 'Blog', 'url' => route('blog'), 'active' => Request::is('blog*')],
    ];
    $siteName = setting('site_name', 'Andrew.DevLog');
@endphp

<header id="main-nav"
     x-data="{ mobileMenuOpen: false }"
     x-init="$watch('mobileMenuOpen', value => {
         document.body.classList.toggle('mobile-menu-open', value);
     })"
     @keydown.escape.window="mobileMenuOpen = false"
     class="sticky top-0 z-50 w-full border-b border-zinc-200/80 bg-white/85 backdrop-blur-md transition-shadow duration-200 [&.is-scrolled]:shadow-[0_1px_12px_rgba(9,9,11,0.06)]">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
        <!-- Brand Lockup -->
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 group shrink-0 focus:outline-none">
            <div class="w-9 h-9 rounded-xl bg-zinc-950 border border-zinc-800 flex items-center justify-center p-1.5 shadow-xs group-hover:border-primary/60 transition-colors">
                <img src="{{ site_logo_url() }}" alt="{{ $siteName }} Logo" class="w-full h-full object-contain {{ setting('site_logo') ? '' : 'invert' }}">
            </div>
            <div class="flex items-baseline gap-1.5">
                <span class="font-display font-bold text-lg tracking-tight text-zinc-950">{{ $siteName }}</span>
                <span class="hidden xl:inline-block font-mono text-[10px] font-medium text-zinc-400 border border-zinc-200 rounded px-1.5 py-0.5">STUDIO</span>
            </div>
        </a>

        <!-- Desktop Navigation -->
        <nav aria-label="Navigasi Utama" class="hidden lg:flex items-center gap-1 bg-zinc-100/75 border border-zinc-200/70 rounded-full p-1">
            @foreach($navLinks as $link)
                <a href="{{ $link['url'] }}"
                   class="px-4 py-1.5 text-[13px] font-semibold rounded-full transition-all duration-150 {{ $link['active'] ? 'bg-white text-zinc-950 shadow-xs ring-1 ring-zinc-200/70' : 'text-zinc-600 hover:text-zinc-950 hover:bg-white/50' }}">
                    {{ $link['label'] }}
                </a>
            @endforeach
        </nav>

        <!-- Actions -->
        <div class="flex items-center gap-2.5">
            <!-- Command Search Trigger -->
            <button type="button"
                    onclick="openSearch()"
                    aria-label="Cari layanan, portofolio, atau artikel"
                    class="h-9 px-2.5 sm:px-3 flex items-center gap-2 rounded-xl border border-zinc-200 bg-white text-zinc-500 hover:text-zinc-950 hover:border-zinc-300 transition-colors text-xs font-medium cursor-pointer">
                <i data-lucide="search" class="w-4 h-4 shrink-0"></i>
                <span class="hidden sm:inline text-zinc-400">Cari</span>
                <kbd class="hidden md:inline-flex items-center px-1.5 py-0.5 text-[10px] font-mono text-zinc-400 bg-zinc-50 border border-zinc-200 rounded">⌘K</kbd>
            </button>

            <!-- Primary CTA -->
            <a href="{{ route('pesan') }}"
               data-magnetic
               data-cursor="Mulai"
               class="hidden sm:inline-flex items-center gap-2 h-9 px-4 rounded-xl bg-zinc-950 hover:bg-primary text-white text-[13px] font-semibold transition-colors shadow-xs">
                <span>Mulai Proyek</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>

            <!-- Mobile Hamburger Button -->
            <button type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen.toString()"
                    aria-controls="mobile-overlay"
                    aria-label="Buka menu navigasi"
                    class="lg:hidden w-9 h-9 flex items-center justify-center rounded-xl border border-zinc-200 bg-white text-zinc-800 hover:bg-zinc-50 transition-colors cursor-pointer">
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
                    <a href="{{ route('home') }}" @click="mobileMenuOpen = false" class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-zinc-950 flex items-center justify-center p-1.5">
                            <img src="{{ site_logo_url() }}" alt="{{ $siteName }}" class="w-full h-full object-contain {{ setting('site_logo') ? '' : 'invert' }}">
                        </div>
                        <span class="font-display font-bold text-base text-zinc-950">{{ $siteName }}</span>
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
