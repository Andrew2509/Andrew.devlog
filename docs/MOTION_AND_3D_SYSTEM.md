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

2. **`heroVisual.js`** + **`heroGlobeCanvas.js`** + **`resources/views/component/hero-visual.blade.php`** *(Active Homepage Hero Visual)*
   - `initHeroVisual()` + `mountHeroGlobeCanvas()` — Menggerakkan komposisi 6-layer yang memadukan **Bola Dunia Digital Biru Bercahaya** berbasis HTML5 Canvas 2D berproyeksi 3D (`heroGlobeCanvas.js`, port transparan langsung dari `public/assets/image/bola_dunia_digital_biru_bercahaya.html` dengan 32 meridian, 20 paralel, titik cahaya glowing, percikan internal, refleksi studio kaca & cincin Fresnel) di belakang **Laptop 3D transparan** (`public/assets/image/hero-laptop-3d.png`) pada `#hero-visual-stage`:
     - **Layering System:** Layer 1 background gelombang putih-biru lembut, Layer 2 ambient blue lighting + rear orbital arc (`z-[1]`), Layer 3 Digital Globe 3D Canvas berputar real-time (`z-[2]`), bayangan ambien lembut (`z-[3]`), Layer 4 Laptop 3D metallic di foreground (`z-[4]`), Layer 5 partikel cahaya melayang (`z-[5]`), dan Layer 6 orbital light arc dengan pulsa cahaya (`z-[6]`).
     - **Animasi Independen & Parallax:** Entrance choreography halus, rotasi 3D bola dunia real-time (`0.14 rad/s`) + floating vertikal + glow pulse pada Globe, independent float + sinkronisasi bayangan pada Laptop, serta layered mouse parallax (`gsap.quickTo` + tilt responsif pada sudut bola) dan subtle scroll depth pada desktop.
     - **Optimasi & Aksesibilitas:** Canvas transparan penuh (`clearRect` tanpa latar putih) yang otomatis berhenti saat di luar viewport (`IntersectionObserver`) atau tab tersembunyi (`visibilitychange`), tidak mengunduh bundel WebGL Three.js di beranda, serta merender satu frame statis tajam tanpa loop animasi saat `prefers-reduced-motion: reduce`.

3. **`hero3d.js`** *(Dynamic Chunk `hero3d-*.js`, opsional untuk halaman yang memasang `#hero-3d-canvas`)*
   - `mountHero3D(canvas, fallbackEl)` — Membangun adegan WebGL Three.js **Premium Glassmorphism** dengan lingkungan pantulan studio `PMREMGenerator` (`#DCEBFF` / `#1677FF` / `#0755C9` / `#FFFFFF` / `#07152F`) pada `#hero-3d-stage`:
     - **Translucent Optical Glass Digital Globe:** Gabungan inti Fresnel shader volumetrik, lapisan grid lintang/bujur + titik bercahaya, cangkang kaca fisik `MeshPhysicalMaterial` (`transmission`, `ior: 1.48`, `thickness`, `clearcoat: 1`), dan aura bloom halus.
     - **Silver-Blue Metallic 3D Laptop:** Unibody `ExtrudeGeometry` membulat berbevel aluminium metalik, keyboard bercahaya biru, bezel dark navy `#07152F`, layar prosedural `1024×640` (*"Build / Deploy / Scale"*), serta lapisan kaca refleksi fisik di atas layar.
     - **Tiga Panel Kaca Beveled 3D (`ExtrudeGeometry` + `transmission` + `ior`):** Panel analitik kaca biru dengan bar putih bercahaya, ubin simbol `</>`, dan kartu proyek frosted glass (`Project X+ Selesai ✓` dari count DB aktual via `data-project-count`).
     - **Multi-Layer Light Orbit & Sparkle Particles:** Cincin cahaya inti + selubung bloom aditif dengan flare bergerak, bola kaca biru glossy, dan partikel bintang halus di atas aset background resmi `public/assets/image/hero-background.jpg`.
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
