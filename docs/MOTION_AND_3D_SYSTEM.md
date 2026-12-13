# Arsitektur 3D, Animasi & Motion Graphics — Andrew.DevLog

Dokumen ini mendokumentasikan arsitektur teknis sistem 3D WebGL, motion graphics, animasi scroll, dan mikrointeraksi interaktif yang digunakan pada website Andrew.DevLog.

## 1. Daftar Library yang Digunakan

| Library | Versi (`package.json`) | Peran & Alasan Pemilihan |
| :--- | :---: | :--- |
| **`three`** | `^0.187.0` | Rendering 3D WebGL real-time pada Hero Section. Dimuat secara dinamis (*dynamic code-splitting*) hanya jika halaman memiliki `#hero-3d-canvas` dan perangkat mendukung WebGL. |
| **`gsap`** (+ `ScrollTrigger`) | `^3.15.0` | Timeline animasi Hero, trigger scroll berbasis `ScrollTrigger`, animasi diagram pipeline SVG (`#workflow-beam-path`), tilt 3D presisi, tombol magnetik, dan kursor kustom desktop. |
| **`lenis`** | `^1.3.23` | Smooth wheel scrolling khusus pada desktop pointer presisi (`fine pointer`), tersinkronisasi dengan `gsap.ticker` dan `ScrollTrigger.update`. Dinonaktifkan otomatis di perangkat sentuh/mobile dan `prefers-reduced-motion`. |
| **`alpinejs`** | `^3.15.11` | Manajemen state interaktif UI (Workspace tabs, modal proyek, filter kategori, drawer mobile, wizard Joki, popover WhatsApp). |
| **`lucide`** | `^1.16.0` | Registrasi selektif ikon vektor ringan untuk UI. |

*Catatan Kompatibilitas:* Stack proyek menggunakan Laravel Blade + Vite + Alpine.js (bukan React), sehingga library khusus React seperti React Three Fiber, Drei, dan Framer Motion tidak dipasang untuk menjaga efisiensi ukuran bundel dan kompatibilitas native.

---

## 2. Struktur Modul JavaScript (`resources/js/motion/`)

1. **`capabilities.js`**
   - `prefersReducedMotion()` — Membaca media query `prefers-reduced-motion: reduce`.
   - `isFinePointerDesktop()` — Mendeteksi perangkat desktop (`hover: hover`, `pointer: fine`, lebar `>= 1024px`).
   - `isCompactViewport()` & `isLowPowerDevice()` — Penyesuaian kepadatan partikel & `devicePixelRatio`.
   - `supportsWebGL()` — Probe aman konteks `webgl2` / `webgl` beserta cleanup `WEBGL_lose_context`.

2. **`hero3d.js`** *(Dynamic Chunk `hero3d-*.js`)*
   - `mountHero3D(canvas, fallbackEl)` — Membangun adegan WebGL Three.js di dalam viewport obsidian khusus `#hero-3d-stage` pada Hero Section:
     - **Geodesic Digital Sphere & Crystalline Core:** Icosahedron wireframe bertingkat dengan inti octahedron `MeshPhysicalMaterial`.
     - **Orbital Telemetry Rings & Satellites:** Cincin ganda dengan node geometri yang mengorbit.
     - **Centerpiece 3D Developer Laptop + Live `CanvasTexture`:** Rangka laptop metalik dengan engsel terbuka dan layar bertekstur kode prosedural resolusi tinggi (`CanvasTexture`) yang berubah otomatis saat pengguna mengganti tab mode (`stack.config.ts`, `joki-pipeline.sh`, `templates-audit.json`), dilengkapi kartu analitik holografik mengambang.
     - **GPU Spatial Particle Network (`THREE.Points`):** Jaringan partikel 3D (`320` partikel desktop, `140` partikel mobile/low-power).
     - **Interaksi & Sinkronisasi:** Mengikuti pergerakan kursor, mendukung klik-dan-geser (drag orbit), parallax kamera berbasis posisi scroll, pencahayaan dinamis mengikuti kursor (`PointLight`), serta transisi warna aksen real-time saat pengguna mengganti tab Hero Workspace (`hero:tab-change`).
     - **Optimasi & Disposal:** Capping `devicePixelRatio` (maks. `2` desktop / `1.35` compact), jeda render otomatis saat tab tersembunyi (`visibilitychange`) atau di luar viewport (`IntersectionObserver`), dan pembersihan penuh geometry, material, serta renderer saat `pagehide`.

3. **`particleCanvas.js`** *(Canvas 2D Prosedural)*
   - `[data-canvas-particles]` — Jaringan partikel berinteraksi kursor dengan garis koneksi jarak dekat pada blok CTA gelap dan panel SLA (`/pesan`, `/portofolio`, `/templates`, beranda).
   - `[data-canvas-waves]` — Gelombang digital harmonik halus pada latar section Workflow (`#proses`) dan header halaman turunan.

4. **`smoothScroll.js`**
   - `initSmoothScroll()` — Menghubungkan Lenis dengan `gsap.ticker` khusus di desktop fine-pointer. Menghentikan sementara instance Lenis otomatis saat drawer/modal membuka class `mobile-menu-open` atau `modal-open` di `body`.

5. **`gsapSystem.js`**
   - **Scroll Progress Indicator:** `#scroll-progress-bar` di bagian paling atas viewport (`scaleX` ter-scrub lewat `ScrollTrigger`).
   - **Hero Entrance & Section Reveals:** Stagger animasi aman (`immediateRender: false` pada section di bawah lipatan agar konten tidak pernah terjebak tidak terlihat).
   - **Workflow Connected SVG Beam:** Menganimasikan `#workflow-beam-path` menghubungkan tiga titik tahapan layanan saat `#proses` masuk viewport.
   - **3D Card Tilt & Glare (`[data-tilt]`):** Rotasi perspektif `rotateX`/`rotateY` serta variabel CSS radial glare `--glare-x`/`--glare-y`.
   - **Magnetic Buttons (`[data-magnetic]`):** Efek tarikan kursor pada tombol CTA utama di desktop.
   - **Precision Studio Cursor (`#studio-cursor`):** Ring kursor desktop yang menampilkan badge kontekstual dari atribut `data-cursor`.
   - **Micro Page-Transition Veil (`#page-transition-veil`):** Transisi perpindahan rute 150ms yang ter-reset otomatis pada event `pageshow` / `bfcache`.

---

## 3. Primitif CSS & Fallback Aksesibilitas (`resources/css/app.css`)

- Seluruh efek kursor kustom, tilt 3D, dan tombol magnetik hanya aktif di desktop pointer presisi (`(hover: hover) and (pointer: fine)` dan lebar `>= 1024px`).
- Pada perangkat sentuh/smartphone dan pengguna yang mengaktifkan **`prefers-reduced-motion: reduce`**:
  - Smooth scrolling Lenis, partikel Canvas 2D, dan loop WebGL dinonaktifkan.
  - Hero otomatis menampilkan fallback statis ringan (`#hero-3d-fallback`) tanpa menghambat keterbacaan headline maupun tombol CTA.
  - `@media (prefers-reduced-motion: reduce)` menonaktifkan durasi animasi CSS, menyembunyikan `#studio-cursor` / `#scroll-progress-bar`, dan memastikan semua elemen berada pada `opacity: 1`.
