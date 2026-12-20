@php
    $siteName = setting('site_name') ?: 'Andrew.DevLog';
    $brandLogoWebp288 = asset('assets/image/optimized/logo-studio-288.webp');
    $brandLogoWebp576 = asset('assets/image/optimized/logo-studio-576.webp');
    $brandLogoFallback = asset('assets/image/optimized/logo-studio-576.png');
    $footerCategories = \Illuminate\Support\Facades\Cache::remember('app.footer_categories.v1', 600, function () {
        return \App\Models\ServiceCategory::whereNull('parent_id')
            ->orderBy('order')
            ->take(5)
            ->get()
            ->map(fn ($category) => [
                'slug' => $category->slug,
                'display_name' => $category->display_name,
            ])
            ->all();
    });
@endphp

<footer class="bg-zinc-950 text-zinc-400 border-t border-zinc-900">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-12">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 lg:gap-8 pb-14 border-b border-zinc-800/80">

            <!-- Brand Info -->
            <div class="lg:col-span-4 space-y-5">
                <a href="{{ route('home') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-white/95 hover:bg-white transition-colors shadow-sm group" aria-label="{{ $siteName }}">
                    <picture>
                        <source type="image/webp" srcset="{{ $brandLogoWebp288 }} 288w, {{ $brandLogoWebp576 }} 576w" sizes="120px">
                        <img src="{{ $brandLogoFallback }}" alt="{{ $siteName }} Studio" width="120" height="40" loading="lazy" decoding="async" class="h-9 sm:h-10 w-auto object-contain">
                    </picture>
                </a>

                <p class="text-sm leading-relaxed text-zinc-400 max-w-sm">
                    {{ setting('site_tagline', 'Studio pengembangan web, aplikasi, dan solusi teknis berstandar industri untuk bisnis maupun kebutuhan akademik.') }}
                </p>

                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    @if(setting('social_github'))
                        <a href="{{ setting('social_github') }}" target="_blank" rel="noopener noreferrer" aria-label="GitHub" class="w-9 h-9 rounded-lg bg-zinc-900 border border-zinc-800 flex items-center justify-center text-zinc-400 hover:text-white hover:border-zinc-700 transition-colors">
                            <x-brand-icon name="github" class="w-4 h-4" />
                        </a>
                    @endif
                    @if(setting('social_instagram'))
                        <a href="{{ setting('social_instagram') }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="w-9 h-9 rounded-lg bg-zinc-900 border border-zinc-800 flex items-center justify-center text-zinc-400 hover:text-white hover:border-zinc-700 transition-colors">
                            <x-brand-icon name="instagram" class="w-4 h-4" />
                        </a>
                    @endif
                    @if(setting('social_linkedin'))
                        <a href="{{ setting('social_linkedin') }}" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" class="w-9 h-9 rounded-lg bg-zinc-900 border border-zinc-800 flex items-center justify-center text-zinc-400 hover:text-white hover:border-zinc-700 transition-colors">
                            <x-brand-icon name="linkedin" class="w-4 h-4" />
                        </a>
                    @endif
                    @if(setting('social_tiktok'))
                        <a href="{{ setting('social_tiktok') }}" target="_blank" rel="noopener noreferrer" aria-label="TikTok" class="w-9 h-9 rounded-lg bg-zinc-900 border border-zinc-800 flex items-center justify-center text-zinc-400 hover:text-white hover:border-zinc-700 transition-colors">
                            <x-brand-icon name="tiktok" class="w-4 h-4" />
                        </a>
                    @endif
                    @if(setting('social_facebook'))
                        <a href="{{ setting('social_facebook') }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="w-9 h-9 rounded-lg bg-zinc-900 border border-zinc-800 flex items-center justify-center text-zinc-400 hover:text-white hover:border-zinc-700 transition-colors">
                            <x-brand-icon name="facebook" class="w-4 h-4" />
                        </a>
                    @endif
                    @if(setting('social_twitter'))
                        <a href="{{ setting('social_twitter') }}" target="_blank" rel="noopener noreferrer" aria-label="X / Twitter" class="w-9 h-9 rounded-lg bg-zinc-900 border border-zinc-800 flex items-center justify-center text-zinc-400 hover:text-white hover:border-zinc-700 transition-colors">
                            <x-brand-icon name="x" class="w-4 h-4" />
                        </a>
                    @endif
                </div>
            </div>

            <!-- Layanan -->
            <div class="lg:col-span-3">
                <h3 class="font-mono text-[11px] font-semibold uppercase tracking-widest text-zinc-400 mb-4">Layanan</h3>
                <ul class="space-y-2.5 text-sm">
                    @forelse($footerCategories as $category)
                        <li>
                            <a href="{{ route('harga.layanan', $category['slug']) }}" class="hover:text-white transition-colors">{{ $category['display_name'] }}</a>
                        </li>
                    @empty
                        <li><a href="{{ route('harga') }}" class="hover:text-white transition-colors">Pembuatan Website</a></li>
                        <li><a href="{{ route('templates') }}" class="hover:text-white transition-colors">Template Siap Pakai</a></li>
                        <li><a href="{{ route('joki') }}" class="hover:text-white transition-colors">Joki Development</a></li>
                        <li><a href="{{ route('pesan') }}" class="hover:text-white transition-colors">Sistem &amp; Aplikasi Kustom</a></li>
                    @endforelse
                </ul>
            </div>

            <!-- Eksplorasi -->
            <div class="lg:col-span-2">
                <h3 class="font-mono text-[11px] font-semibold uppercase tracking-widest text-zinc-400 mb-4">Navigasi</h3>
                <ul class="space-y-2.5 text-sm">
                    <li><a href="{{ route('marketplace.index') }}" class="hover:text-white transition-colors">Domain &amp; Hosting</a></li>
                    <li><a href="{{ route('hosting.index') }}" class="hover:text-white transition-colors">Paket Hosting</a></li>
                    <li><a href="{{ route('domain.checker') }}" class="hover:text-white transition-colors">Domain Checker</a></li>
                    <li><a href="{{ route('jasa.website') }}" class="hover:text-white transition-colors">Jasa Digital &amp; Setup</a></li>
                    <li><a href="{{ route('client.area') }}" class="hover:text-white transition-colors">Client Area</a></li>
                    <li><a href="{{ route('portfolio') }}" class="hover:text-white transition-colors">Portofolio</a></li>
                    <li><a href="{{ route('harga') }}" class="hover:text-white transition-colors">Daftar Harga</a></li>
                    <li><a href="{{ route('joki') }}" class="hover:text-white transition-colors">Joki Coding</a></li>
                    <li><a href="{{ route('blog') }}" class="hover:text-white transition-colors">Blog &amp; Artikel</a></li>
                </ul>
            </div>

            <!-- Kontak -->
            <div class="lg:col-span-3">
                <h3 class="font-mono text-[11px] font-semibold uppercase tracking-widest text-zinc-400 mb-4">Kontak</h3>
                <ul class="space-y-3 text-sm">
                    <li class="flex items-start gap-2.5">
                        <i data-lucide="map-pin" class="w-4 h-4 text-primary-light shrink-0 mt-0.5"></i>
                        <span>{{ setting('contact_address') ?: 'Surabaya, Jawa Timur, Indonesia' }}</span>
                    </li>
                    <li>
                        <a href="{{ whatsapp_url() }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2.5 hover:text-white transition-colors">
                            <i data-lucide="phone" class="w-4 h-4 text-primary-light shrink-0"></i>
                            <span>{{ whatsapp_display() }}</span>
                        </a>
                    </li>
                    <li>
                        <a href="mailto:{{ site_email() }}" class="flex items-center gap-2.5 hover:text-white transition-colors">
                            <i data-lucide="mail" class="w-4 h-4 text-primary-light shrink-0"></i>
                            <span>{{ site_email() }}</span>
                        </a>
                    </li>
                </ul>
                <div class="mt-5">
                    <a href="{{ route('pesan') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-zinc-900 border border-zinc-800 hover:border-zinc-700 text-xs font-semibold text-white transition-colors">
                        <span>Minta Penawaran Kustom</span>
                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Bottom Copyright -->
        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-zinc-400">
            <div>
                {!! setting('footer_copyright') ?: ('&copy; ' . date('Y') . ' ' . e($siteName) . '. All rights reserved.') !!}
            </div>
            <div class="flex items-center gap-6">
                <a href="{{ route('privacy') }}" class="hover:text-white transition-colors">Kebijakan Privasi</a>
                <a href="{{ route('terms') }}" class="hover:text-white transition-colors">Syarat &amp; Ketentuan</a>
            </div>
        </div>
    </div>
</footer>
