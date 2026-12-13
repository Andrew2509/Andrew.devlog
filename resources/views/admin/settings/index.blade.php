@extends('layouts.admin')

@section('title', 'Pengaturan Website - ' . setting('site_name', 'Andrew.DevLog') . ' Admin')
@section('header_title', 'Pengaturan Website')

@section('breadcrumbs')
    <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300 shrink-0"></i>
    <span class="font-medium text-slate-700">Pengaturan Website</span>
@endsection

@section('admin_content')
<x-admin.page-header
    title="Pengaturan Website"
    subtitle="Konfigurasi identitas brand, konten hero, kontak, media sosial, integrasi API, dan footer."
/>

<div x-data="{ tab: 'general' }" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Section Navigation --}}
    <aside class="lg:col-span-3">
        <div class="admin-card p-2 lg:sticky lg:top-24 flex lg:flex-col gap-1 overflow-x-auto">
            @php
                $tabs = [
                    ['id' => 'general', 'label' => 'Umum & Branding', 'icon' => 'globe'],
                    ['id' => 'hero', 'label' => 'Hero Beranda', 'icon' => 'sparkles'],
                    ['id' => 'contact', 'label' => 'Kontak & Sosmed', 'icon' => 'phone'],
                    ['id' => 'stats', 'label' => 'Statistik Studio', 'icon' => 'trending-up'],
                    ['id' => 'integrations', 'label' => 'Integrasi API', 'icon' => 'key-round'],
                    ['id' => 'footer', 'label' => 'Footer & Legal', 'icon' => 'file-text'],
                ];
            @endphp
            @foreach($tabs as $t)
                <button
                    type="button"
                    @click="tab = '{{ $t['id'] }}'"
                    :class="tab === '{{ $t['id'] }}' ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium'"
                    class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg text-sm transition-colors whitespace-nowrap shrink-0 text-left"
                >
                    <i data-lucide="{{ $t['icon'] }}" class="w-4 h-4 shrink-0"></i>
                    <span>{{ $t['label'] }}</span>
                </button>
            @endforeach
        </div>
    </aside>

    {{-- Main Settings Form (All tabs remain in DOM via x-show so one submit saves everything cleanly) --}}
    <div class="lg:col-span-9">
        <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            {{-- 1. General & Branding --}}
            <div x-show="tab === 'general'" class="admin-card p-6 sm:p-8 space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="font-display text-base font-bold text-slate-900">Identitas & Branding Website</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Nama brand, deskripsi meta SEO, logo navbar, logo footer, dan favicon.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="site_name" class="admin-label">Nama Website / Brand</label>
                        <input id="site_name" type="text" name="site_name" value="{{ old('site_name', setting('site_name', 'Andrew.DevLog')) }}" class="admin-input" placeholder="Andrew.DevLog">
                    </div>

                    <div>
                        <label for="site_description" class="admin-label">Tagline / Deskripsi SEO</label>
                        <input id="site_description" type="text" name="site_description" value="{{ old('site_description', setting('site_description')) }}" class="admin-input" placeholder="Creative Technology Studio & Software Development">
                    </div>
                </div>

                {{-- Logo & Favicon Uploads --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-2">
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                        <label for="site_logo" class="admin-label mb-0">Logo Utama (Navbar)</label>
                        <div class="h-16 rounded-lg bg-slate-900 border border-slate-200 flex items-center justify-center p-2 overflow-hidden">
                            @if(setting('site_logo'))
                                <img id="preview-site-logo" src="{{ setting('site_logo') }}" alt="Logo Utama" class="max-h-full max-w-full object-contain">
                            @else
                                <span class="text-xs text-slate-400">Belum ada logo</span>
                            @endif
                        </div>
                        <input id="site_logo" type="file" name="site_logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100 file:border file:border-slate-200">
                        <p class="admin-help mt-0">PNG, SVG, WebP (Maks. 2MB)</p>
                        @error('site_logo')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                        <label for="footer_logo" class="admin-label mb-0">Logo Footer</label>
                        <div class="h-16 rounded-lg bg-slate-900 border border-slate-200 flex items-center justify-center p-2 overflow-hidden">
                            @if(setting('footer_logo'))
                                <img src="{{ setting('footer_logo') }}" alt="Logo Footer" class="max-h-full max-w-full object-contain">
                            @else
                                <span class="text-xs text-slate-400">Mengikuti logo utama</span>
                            @endif
                        </div>
                        <input id="footer_logo" type="file" name="footer_logo" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100">
                        <p class="admin-help mt-0">Opsional, khusus area footer</p>
                        @error('footer_logo')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-3">
                        <label for="site_favicon" class="admin-label mb-0">Favicon Browser</label>
                        <div class="h-16 rounded-lg bg-white border border-slate-200 flex items-center justify-center p-2 overflow-hidden">
                            @if(setting('site_favicon'))
                                <img src="{{ setting('site_favicon') }}" alt="Favicon" class="w-9 h-9 object-contain">
                            @else
                                <i data-lucide="globe" class="w-6 h-6 text-slate-300"></i>
                            @endif
                        </div>
                        <input id="site_favicon" type="file" name="site_favicon" accept="image/png,image/x-icon,image/svg+xml,image/webp" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-white file:text-slate-700 hover:file:bg-slate-100">
                        <p class="admin-help mt-0">PNG / ICO 32&times;32 atau 64&times;64</p>
                        @error('site_favicon')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- 2. Hero Beranda --}}
            <div x-show="tab === 'hero'" x-cloak class="admin-card p-6 sm:p-8 space-y-5">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="font-display text-base font-bold text-slate-900">Konten Hero Beranda</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Teks pengantar yang tampil pada bagian atas halaman utama.</p>
                </div>

                <div>
                    <label for="hero_badge" class="admin-label">Badge Hero</label>
                    <input id="hero_badge" type="text" name="hero_badge" value="{{ old('hero_badge', setting('hero_badge', 'Creative Technology Studio')) }}" class="admin-input">
                </div>

                <div>
                    <label for="hero_title" class="admin-label">Judul Utama (Headline)</label>
                    <input id="hero_title" type="text" name="hero_title" value="{{ old('hero_title', setting('hero_title')) }}" class="admin-input">
                </div>

                <div>
                    <label for="hero_subtitle" class="admin-label">Deskripsi Subheadline</label>
                    <textarea id="hero_subtitle" name="hero_subtitle" rows="4" class="admin-textarea">{{ old('hero_subtitle', setting('hero_subtitle')) }}</textarea>
                </div>
            </div>

            {{-- 3. Contact & Social Media --}}
            <div x-show="tab === 'contact'" x-cloak class="admin-card p-6 sm:p-8 space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="font-display text-base font-bold text-slate-900">Kontak & Media Sosial</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Informasi kontak resmi dan tautan media sosial yang tampil di halaman kontak & footer.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="contact_email" class="admin-label">Email Kontak</label>
                        <input id="contact_email" type="email" name="contact_email" value="{{ old('contact_email', setting('contact_email')) }}" class="admin-input @error('contact_email') is-invalid @enderror" placeholder="hello@andrewdevlog.com">
                        @error('contact_email')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="contact_whatsapp" class="admin-label">Nomor WhatsApp (Format 62...)</label>
                        <input id="contact_whatsapp" type="text" name="contact_whatsapp" value="{{ old('contact_whatsapp', setting('contact_whatsapp')) }}" class="admin-input font-mono" placeholder="6281234567890">
                        <p class="admin-help">Digunakan untuk seluruh tombol konsultasi & formulir brief WhatsApp.</p>
                    </div>

                    <div class="md:col-span-2">
                        <label for="contact_address" class="admin-label">Lokasi / Alamat Studio</label>
                        <input id="contact_address" type="text" name="contact_address" value="{{ old('contact_address', setting('contact_address')) }}" class="admin-input" placeholder="Surabaya, Indonesia">
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-5">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-4">Tautan Media Sosial</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="social_instagram" class="admin-label">Instagram URL</label>
                            <input id="social_instagram" type="text" name="social_instagram" value="{{ old('social_instagram', setting('social_instagram')) }}" class="admin-input" placeholder="https://instagram.com/...">
                        </div>
                        <div>
                            <label for="social_github" class="admin-label">GitHub URL</label>
                            <input id="social_github" type="text" name="social_github" value="{{ old('social_github', setting('social_github')) }}" class="admin-input" placeholder="https://github.com/...">
                        </div>
                        <div>
                            <label for="social_linkedin" class="admin-label">LinkedIn URL</label>
                            <input id="social_linkedin" type="text" name="social_linkedin" value="{{ old('social_linkedin', setting('social_linkedin')) }}" class="admin-input" placeholder="https://linkedin.com/in/...">
                        </div>
                        <div>
                            <label for="social_twitter" class="admin-label">X / Twitter URL</label>
                            <input id="social_twitter" type="text" name="social_twitter" value="{{ old('social_twitter', setting('social_twitter')) }}" class="admin-input" placeholder="https://x.com/...">
                        </div>
                    </div>
                </div>
            </div>

            {{-- 4. Studio Metrics --}}
            <div x-show="tab === 'stats'" x-cloak class="admin-card p-6 sm:p-8 space-y-5">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="font-display text-base font-bold text-slate-900">Statistik Publik Studio</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Angka ringkasan yang ditampilkan pada bagian sorotan halaman publik.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="stats_projects" class="admin-label">Proyek Selesai</label>
                        <input id="stats_projects" type="text" name="stats_projects" value="{{ old('stats_projects', setting('stats_projects', '12+')) }}" class="admin-input font-mono">
                    </div>
                    <div>
                        <label for="stats_clients" class="admin-label">Klien Puas</label>
                        <input id="stats_clients" type="text" name="stats_clients" value="{{ old('stats_clients', setting('stats_clients', '10+')) }}" class="admin-input font-mono">
                    </div>
                    <div>
                        <label for="stats_experience" class="admin-label">Tahun Pengalaman</label>
                        <input id="stats_experience" type="text" name="stats_experience" value="{{ old('stats_experience', setting('stats_experience', '3+')) }}" class="admin-input font-mono">
                    </div>
                    <div>
                        <label for="stats_rating" class="admin-label">Rating Kepuasan</label>
                        <input id="stats_rating" type="text" name="stats_rating" value="{{ old('stats_rating', setting('stats_rating', '5.0')) }}" class="admin-input font-mono">
                    </div>
                </div>
            </div>

            {{-- 5. API Integrations (Masked Secrets — Zero HTML Leakage) --}}
            <div x-show="tab === 'integrations'" x-cloak class="admin-card p-6 sm:p-8 space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="font-display text-base font-bold text-slate-900">Integrasi API & Layanan Eksternal</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kunci API disimpan secara aman di server dan tidak ditampilkan ulang ke HTML browser.</p>
                </div>

                {{-- Orbit WhatsApp --}}
                <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/60 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">Orbit WhatsApp Gateway</h3>
                        <x-admin.status-badge :variant="$hasOrbitApiKey ? 'success' : 'neutral'" dot>
                            {{ $hasOrbitApiKey ? 'API Key Tersimpan' : 'Belum Diatur' }}
                        </x-admin.status-badge>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="orbit_api_url" class="admin-label">Endpoint API URL</label>
                            <input id="orbit_api_url" type="url" name="orbit_api_url" value="{{ old('orbit_api_url', setting('orbit_api_url')) }}" class="admin-input font-mono text-xs" placeholder="https://api.orbit.example/send">
                            @error('orbit_api_url')<p class="admin-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="orbit_api_key" class="admin-label">Orbit API Key</label>
                            <input id="orbit_api_key" type="password" name="orbit_api_key" autocomplete="new-password" value="" class="admin-input font-mono text-xs" placeholder="{{ $hasOrbitApiKey ? '•••••••••••• (kosongkan untuk mempertahankan)' : 'Masukkan API Key baru' }}">
                            @if($hasOrbitApiKey)
                                <label class="inline-flex items-center gap-2 mt-2 text-xs text-slate-600 cursor-pointer">
                                    <input type="checkbox" name="clear_orbit_api_key" value="1" class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                                    <span>Hapus Orbit API Key yang tersimpan</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Blogger API --}}
                <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/60 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">Google Blogger API v3</h3>
                        <x-admin.status-badge :variant="$hasBloggerApiKey && setting('blogger_blog_id') ? 'success' : 'warning'" dot>
                            {{ $hasBloggerApiKey && setting('blogger_blog_id') ? 'Siap Digunakan' : 'Belum Lengkap' }}
                        </x-admin.status-badge>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="blogger_blog_id" class="admin-label">Blogger Blog ID</label>
                            <input id="blogger_blog_id" type="text" name="blogger_blog_id" value="{{ old('blogger_blog_id', setting('blogger_blog_id', config('services.blogger.blog_id'))) }}" class="admin-input font-mono text-xs" placeholder="1234567890123456789">
                        </div>
                        <div>
                            <label for="blogger_api_key" class="admin-label">Google Blogger API Key</label>
                            <input id="blogger_api_key" type="password" name="blogger_api_key" autocomplete="new-password" value="" class="admin-input font-mono text-xs" placeholder="{{ $hasBloggerApiKey ? '•••••••••••• (kosongkan untuk mempertahankan)' : 'AIzaSy...' }}">
                            @if($hasBloggerApiKey)
                                <label class="inline-flex items-center gap-2 mt-2 text-xs text-slate-600 cursor-pointer">
                                    <input type="checkbox" name="clear_blogger_api_key" value="1" class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                                    <span>Hapus Blogger API Key yang tersimpan</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Google Reviews Embed --}}
                <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/60 space-y-3">
                    <h3 class="text-sm font-bold text-slate-900">Google Reviews / Testimoni Embed</h3>
                    <div>
                        <label for="google_reviews_url" class="admin-label">Embed Widget URL</label>
                        <input id="google_reviews_url" type="url" name="google_reviews_url" value="{{ old('google_reviews_url', setting('google_reviews_url')) }}" class="admin-input font-mono text-xs" placeholder="https://...">
                        @error('google_reviews_url')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- 6. Footer --}}
            <div x-show="tab === 'footer'" x-cloak class="admin-card p-6 sm:p-8 space-y-5">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="font-display text-base font-bold text-slate-900">Konten Footer Website</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Deskripsi singkat studio dan teks hak cipta pada footer.</p>
                </div>

                <div>
                    <label for="footer_text" class="admin-label">Deskripsi Footer</label>
                    <textarea id="footer_text" name="footer_text" rows="3" class="admin-textarea">{{ old('footer_text', setting('footer_text')) }}</textarea>
                </div>

                <div>
                    <label for="footer_copyright" class="admin-label">Teks Copyright</label>
                    <input id="footer_copyright" type="text" name="footer_copyright" value="{{ old('footer_copyright', setting('footer_copyright')) }}" class="admin-input" placeholder="© 2026 Andrew.DevLog. All rights reserved.">
                </div>
            </div>

            {{-- Action Bar --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="submit" class="admin-btn-primary px-6 py-2.5">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Semua Pengaturan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
