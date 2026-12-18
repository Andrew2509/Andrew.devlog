{{-- Dedicated Joki Development 3D Hero Visual: Rotating Blue Digital Globe + Floating 3D Laptop + Glass Code Snippets --}}
<div id="hero-visual-stage"
     class="hero-visual-stage relative w-full h-[340px] sm:h-[440px] md:h-[480px] lg:h-[510px] flex items-center justify-center select-none pointer-events-none lg:pointer-events-auto">

    {{-- Layer 2: Ambient Blue Lighting --}}
    <div data-hero-ambient
         aria-hidden="true"
         class="absolute inset-0 z-[1] pointer-events-none flex items-center justify-center">
        <div data-hero-glow-pulse
             class="hero-ambient-bloom absolute w-[300px] h-[300px] sm:w-[400px] sm:h-[400px] lg:w-[480px] lg:h-[480px] rounded-full translate-x-2 sm:translate-x-5 -translate-y-4"></div>
        <div class="hero-ambient-reflection absolute w-[240px] h-[170px] sm:w-[340px] sm:h-[230px] rounded-full -translate-x-4 translate-y-12"></div>
    </div>

    {{-- Layer 3: Interactive Rotating Blue Digital Globe Canvas --}}
    <div data-hero-globe-parallax
         class="hero-globe-layer absolute z-[2] pointer-events-none flex items-center justify-center">
        <div data-hero-globe-float class="w-full h-full will-change-transform relative">
            <canvas id="hero-globe-canvas"
                    aria-label="Digital Globe 3D Andrew.DevLog"
                    role="img"
                    class="hero-globe-img w-full h-full block"></canvas>
            <noscript>
                <picture>
                    <source type="image/webp" srcset="{{ asset('assets/image/optimized/hero-digital-globe-768.webp') }}">
                    <img src="{{ asset('assets/image/hero-digital-globe.png') }}"
                         alt="Digital Globe 3D"
                         width="768"
                         height="512"
                         decoding="async"
                         class="hero-globe-img w-full h-full object-contain block" />
                </picture>
            </noscript>
        </div>
    </div>

    {{-- Layer 3.5: Grounded Soft Floating Shadow --}}
    <div data-hero-laptop-shadow
         aria-hidden="true"
         class="hero-laptop-shadow absolute z-[3] pointer-events-none"></div>

    {{-- Layer 4: Floating Silver-Blue Metallic 3D Laptop with Dark Code Editor --}}
    <div data-hero-laptop-parallax
         class="hero-laptop-layer absolute z-[4] pointer-events-none flex items-center justify-center">
        <div data-hero-laptop-float class="w-full h-full will-change-transform">
            <picture>
                <source type="image/webp"
                        srcset="{{ asset('assets/image/optimized/hero-laptop-3d-480.webp') }} 480w, {{ asset('assets/image/optimized/hero-laptop-3d-768.webp') }} 768w, {{ asset('assets/image/optimized/hero-laptop-3d-1152.webp') }} 1152w"
                        sizes="(max-width: 639px) 355px, (max-width: 1023px) 465px, 600px" />
                <img src="{{ asset('assets/image/optimized/hero-laptop-3d-768.png') }}"
                     alt="Andrew.DevLog Software Development Workspace"
                     width="768"
                     height="512"
                     decoding="async"
                     fetchpriority="high"
                     draggable="false"
                     class="hero-laptop-img w-full h-full object-contain block" />
            </picture>
        </div>
    </div>

    {{-- Layer 5: Floating Selective Glass Panels & Animated Code Snippet --}}
    <div data-hero-particles
         aria-hidden="true"
         class="absolute inset-0 z-[5] pointer-events-none overflow-visible">
        {{-- Upper-Left Floating Dark Code Snippet Glass Card --}}
        <div class="hidden sm:block absolute top-4 sm:top-6 left-0 lg:-left-3 w-[205px] rounded-2xl bg-[#0B1120]/90 backdrop-blur-md border border-white/15 shadow-[0_18px_40px_-14px_rgba(11,17,32,0.55)] p-3.5 text-left animate-float-slow">
            <div class="flex items-center justify-between mb-2 pb-1.5 border-b border-white/10">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-rose-400/80"></span>
                    <span class="w-2 h-2 rounded-full bg-amber-400/80"></span>
                    <span class="w-2 h-2 rounded-full bg-emerald-400/80"></span>
                </div>
                <span class="font-mono text-[9px] font-semibold uppercase tracking-wider text-[#38BDF8]">api.service.ts</span>
            </div>
            <div class="font-mono text-[10px] leading-relaxed text-slate-300 space-y-0.5">
                <p><span class="text-[#60A5FA]">const</span> build = <span class="text-emerald-400">'clean'</span>;</p>
                <p><span class="text-[#60A5FA]">await</span> <span class="text-[#38BDF8]">deploy</span>(project);</p>
                <p class="text-slate-400 flex items-center gap-1.5 pt-0.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Status: Ready</span>
                </p>
            </div>
        </div>

        {{-- Bottom-Right Floating Light Glass Architecture Pill --}}
        <div class="hidden sm:flex items-center gap-2.5 absolute bottom-5 sm:bottom-8 right-1 lg:-right-2 px-3.5 py-2.5 rounded-2xl bg-white/88 backdrop-blur-md border border-white/95 shadow-[0_16px_36px_-14px_rgba(37,99,235,0.28)] animate-float-slow" style="animation-delay: 1.4s;">
            <span class="w-8 h-8 rounded-xl bg-[#EFF6FF] border border-[#DBEAFE] text-[#2563EB] flex items-center justify-center shrink-0">
                <i data-lucide="layers" class="w-4 h-4"></i>
            </span>
            <div class="text-left leading-tight">
                <p class="font-display text-xs font-bold text-[#111827]">Structured Delivery</p>
                <p class="font-mono text-[10px] text-[#64748B]">Web · Mobile · API</p>
            </div>
        </div>

        {{-- Subtle Sparkle Particles --}}
        <span class="hero-particle hero-particle--star" style="top: 10%; right: 12%; --p-size: 13px; --p-delay: 0.4s; --p-dur: 5.4s;"></span>
        <span class="hero-particle hero-particle--dot"  style="top: 26%; right: 4%;  --p-size: 6px;  --p-delay: 1.5s; --p-dur: 6.2s;"></span>
        <span class="hero-particle hero-particle--glow" style="bottom: 22%; left: 6%; --p-size: 8px;  --p-delay: 1.1s; --p-dur: 6.6s;"></span>
        <span class="hero-particle hero-particle--dot"  style="top: 8%;  left: 52%; --p-size: 5px;  --p-delay: 2.4s; --p-dur: 5.8s;"></span>
    </div>

    {{-- Layer 6: Subtle Luminous Orbital Light Curve --}}
    <div data-hero-orbit
         aria-hidden="true"
         class="absolute inset-0 z-[6] pointer-events-none overflow-visible">
        <svg viewBox="0 0 640 480" fill="none" class="w-full h-full overflow-visible opacity-90">
            <defs>
                <linearGradient id="jokiOrbitGlow" x1="8%" y1="62%" x2="95%" y2="40%">
                    <stop offset="0%" stop-color="#0EA5E9" stop-opacity="0" />
                    <stop offset="22%" stop-color="#38BDF8" stop-opacity="0.5" />
                    <stop offset="55%" stop-color="#FFFFFF" stop-opacity="0.9" />
                    <stop offset="85%" stop-color="#2563EB" stop-opacity="0.45" />
                    <stop offset="100%" stop-color="#2563EB" stop-opacity="0" />
                </linearGradient>
            </defs>
            <path d="M 52 320 C 190 398, 464 374, 592 214"
                  stroke="url(#jokiOrbitGlow)"
                  stroke-width="1.75"
                  stroke-linecap="round" />
        </svg>
    </div>
</div>
