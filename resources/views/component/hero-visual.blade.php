{{-- Dedicated 6-Layer 3D Hero Visual: Transparent Digital Globe (Back) + Floating 3D Laptop (Foreground) --}}
<div id="hero-visual-stage"
     class="hero-visual-stage relative w-full h-[330px] sm:h-[440px] md:h-[485px] lg:h-[515px] xl:h-[550px] flex items-center justify-center select-none pointer-events-none lg:pointer-events-auto">

    {{-- LAYER 2 (z-[1]): Ambient Blue Lighting & Back Orbital Arc --}}
    <div data-hero-ambient
         aria-hidden="true"
         class="absolute inset-0 z-[1] pointer-events-none flex items-center justify-center">
        {{-- Primary Electric-Blue Soft Bloom Behind Globe --}}
        <div data-hero-glow-pulse
             class="hero-ambient-bloom absolute w-[300px] h-[300px] sm:w-[420px] sm:h-[420px] lg:w-[500px] lg:h-[500px] rounded-full translate-x-2 sm:translate-x-6 -translate-y-4"></div>

        {{-- Secondary Ice-Blue Atmospheric Reflection --}}
        <div class="hero-ambient-reflection absolute w-[240px] h-[180px] sm:w-[340px] sm:h-[240px] lg:w-[420px] lg:h-[280px] rounded-full -translate-x-4 translate-y-12"></div>

        {{-- Subtle Rear Half of Orbital Light Ring (passes behind Globe) --}}
        <svg viewBox="0 0 640 480" fill="none" class="absolute inset-0 w-full h-full overflow-visible opacity-75">
            <defs>
                <linearGradient id="heroOrbitBackGrad" x1="12%" y1="68%" x2="92%" y2="28%">
                    <stop offset="0%" stop-color="#93C5FD" stop-opacity="0" />
                    <stop offset="30%" stop-color="#60A5FA" stop-opacity="0.45" />
                    <stop offset="68%" stop-color="#DBEAFE" stop-opacity="0.65" />
                    <stop offset="100%" stop-color="#60A5FA" stop-opacity="0" />
                </linearGradient>
                <filter id="heroOrbitSoftBlur" x="-20%" y="-20%" width="140%" height="140%">
                    <feGaussianBlur stdDeviation="2.4" />
                </filter>
            </defs>
            <path d="M 68 308 C 90 198, 290 112, 578 168"
                  stroke="url(#heroOrbitBackGrad)"
                  stroke-width="2.2"
                  stroke-linecap="round"
                  filter="url(#heroOrbitSoftBlur)" />
        </svg>
    </div>

    {{-- LAYER 3 (z-[2]): Interactive Rotating Digital Globe Canvas (from bola_dunia_digital_biru_bercahaya.html) --}}
    <div data-hero-globe-parallax
         class="hero-globe-layer absolute z-[2] pointer-events-none flex items-center justify-center">
        <div data-hero-globe-float class="w-full h-full will-change-transform relative">
            <canvas id="hero-globe-canvas"
                    aria-label="Bola Dunia Digital Biru Bercahaya Interaktif Andrew.DevLog"
                    role="img"
                    class="hero-globe-img w-full h-full block"></canvas>
            <noscript>
                <img src="{{ asset('assets/image/hero-digital-globe.png') }}"
                     alt="Digital Globe 3D Andrew.DevLog"
                     width="1536"
                     height="1024"
                     class="hero-globe-img w-full h-full object-contain block" />
            </noscript>
        </div>
    </div>

    {{-- LAYER 3.5 (z-[3]): Soft Grounded Floating Shadow beneath Laptop --}}
    <div data-hero-laptop-shadow
         aria-hidden="true"
         class="hero-laptop-shadow absolute z-[3] pointer-events-none"></div>

    {{-- LAYER 4 (z-[4]): Silver Metallic 3D Laptop (Foreground hero focus) --}}
    <div data-hero-laptop-parallax
         class="hero-laptop-layer absolute z-[4] pointer-events-none flex items-center justify-center">
        <div data-hero-laptop-float class="w-full h-full will-change-transform">
            <img src="{{ asset('assets/image/hero-laptop-3d.png') }}"
                 alt="Andrew.DevLog 3D Coding Workspace Laptop"
                 width="1536"
                 height="1024"
                 decoding="async"
                 fetchpriority="high"
                 draggable="false"
                 class="hero-laptop-img w-full h-full object-contain block" />
        </div>
    </div>

    {{-- LAYER 5 (z-[5]): Floating Light Particles & Subtle Sparkle Glints --}}
    <div data-hero-particles
         aria-hidden="true"
         class="absolute inset-0 z-[5] pointer-events-none overflow-visible">
        <span class="hero-particle hero-particle--star" style="top: 10%; left: 22%; --p-size: 13px; --p-delay: 0s; --p-dur: 5.2s;"></span>
        <span class="hero-particle hero-particle--dot"  style="top: 18%; left: 10%; --p-size: 6px;  --p-delay: 0.7s; --p-dur: 6.1s;"></span>
        <span class="hero-particle hero-particle--star" style="top: 12%; right: 8%; --p-size: 15px; --p-delay: 1.4s; --p-dur: 5.8s;"></span>
        <span class="hero-particle hero-particle--dot"  style="top: 28%; right: 2%; --p-size: 7px;  --p-delay: 2.1s; --p-dur: 6.6s;"></span>
        <span class="hero-particle hero-particle--dot"  style="top: 42%; left: 4%;  --p-size: 5px;  --p-delay: 0.4s; --p-dur: 5.4s;"></span>
        <span class="hero-particle hero-particle--glow" style="top: 32%; left: 16%; --p-size: 9px;  --p-delay: 1.8s; --p-dur: 7.0s;"></span>
        <span class="hero-particle hero-particle--star" style="bottom: 24%; right: 6%; --p-size: 12px; --p-delay: 0.9s; --p-dur: 5.6s;"></span>
        <span class="hero-particle hero-particle--dot"  style="bottom: 16%; left: 14%; --p-size: 6px;  --p-delay: 2.6s; --p-dur: 6.4s;"></span>
        <span class="hero-particle hero-particle--glow" style="bottom: 10%; right: 20%; --p-size: 8px;  --p-delay: 1.2s; --p-dur: 6.8s;"></span>
        <span class="hero-particle hero-particle--dot"  style="top: 6%;  left: 58%; --p-size: 5px;  --p-delay: 3.0s; --p-dur: 5.9s;"></span>
    </div>

    {{-- LAYER 6 (z-[6]): Subtle Foreground Luminous Orbital Light Arc --}}
    <div data-hero-orbit
         aria-hidden="true"
         class="absolute inset-0 z-[6] pointer-events-none overflow-visible">
        <svg viewBox="0 0 640 480" fill="none" class="w-full h-full overflow-visible">
            <defs>
                <linearGradient id="heroOrbitFrontGlow" x1="8%" y1="60%" x2="96%" y2="42%">
                    <stop offset="0%" stop-color="#60A5FA" stop-opacity="0" />
                    <stop offset="16%" stop-color="#38BDF8" stop-opacity="0.52" />
                    <stop offset="52%" stop-color="#FFFFFF" stop-opacity="0.92" />
                    <stop offset="84%" stop-color="#60A5FA" stop-opacity="0.58" />
                    <stop offset="100%" stop-color="#2563EB" stop-opacity="0" />
                </linearGradient>
                <linearGradient id="heroOrbitFrontBloom" x1="8%" y1="60%" x2="96%" y2="42%">
                    <stop offset="0%" stop-color="#2563EB" stop-opacity="0" />
                    <stop offset="35%" stop-color="#38BDF8" stop-opacity="0.34" />
                    <stop offset="65%" stop-color="#60A5FA" stop-opacity="0.4" />
                    <stop offset="100%" stop-color="#2563EB" stop-opacity="0" />
                </linearGradient>
                <filter id="heroOrbitBloomFilter" x="-20%" y="-20%" width="140%" height="140%">
                    <feGaussianBlur stdDeviation="4.5" />
                </filter>
                <radialGradient id="heroOrbitPulseDot" cx="50%" cy="50%" r="50%">
                    <stop offset="0%" stop-color="#FFFFFF" stop-opacity="1" />
                    <stop offset="45%" stop-color="#93C5FD" stop-opacity="0.75" />
                    <stop offset="100%" stop-color="#2563EB" stop-opacity="0" />
                </radialGradient>
            </defs>

            {{-- Soft Blue Bloom Trail --}}
            <path d="M 48 316 C 188 398, 466 376, 594 214"
                  stroke="url(#heroOrbitFrontBloom)"
                  stroke-width="8"
                  stroke-linecap="round"
                  filter="url(#heroOrbitBloomFilter)" />

            {{-- Crisp Thin Luminous Core Line --}}
            <path id="hero-orbit-front-path"
                  d="M 48 316 C 188 398, 466 376, 594 214"
                  stroke="url(#heroOrbitFrontGlow)"
                  stroke-width="1.8"
                  stroke-linecap="round" />

            {{-- Gliding Light Flare Node along the Foreground Orbit --}}
            <circle data-hero-orbit-flare r="11" fill="url(#heroOrbitPulseDot)" opacity="0.92">
                <animateMotion dur="7.5s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                    <mpath href="#hero-orbit-front-path" />
                </animateMotion>
            </circle>
        </svg>
    </div>
</div>
