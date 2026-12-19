@php
    $isEdit = isset($portfolio) && $portfolio->exists;
    $isUrl = $isEdit && str_starts_with((string) $portfolio->image, 'http');
    $initialType = old('image_type', $isUrl ? 'url' : 'file');

    $existingTechs = [];
    if (old('technologies') !== null) {
        $decodedOldTech = json_decode((string) old('technologies'), true);
        $existingTechs = is_array($decodedOldTech)
            ? $decodedOldTech
            : array_values(array_filter(array_map('trim', explode(',', (string) old('technologies')))));
    } elseif ($isEdit && is_array($portfolio->technologies)) {
        $existingTechs = array_values(array_filter($portfolio->technologies));
    }

    $mainFeaturesText = old('main_features');
    if ($mainFeaturesText === null && $isEdit && is_array($portfolio->main_features)) {
        $mainFeaturesText = implode("\n", $portfolio->main_features);
    }

    $processText = old('development_process');
    if ($processText === null && $isEdit && is_array($portfolio->development_process)) {
        $lines = [];
        foreach ($portfolio->development_process as $step) {
            if (is_array($step)) {
                $t = trim((string) ($step['title'] ?? ''));
                $d = trim((string) ($step['desc'] ?? ''));
                if ($t !== '' || $d !== '') {
                    $lines[] = $d !== '' ? "{$t} | {$d}" : $t;
                }
            } elseif (is_string($step) && trim($step) !== '') {
                $lines[] = trim($step);
            }
        }
        $processText = implode("\n", $lines);
    }

    $existingGallery = $isEdit ? $portfolio->gallery_items : [];
    $selectedCategory = old('category', $isEdit ? $portfolio->category : ($standardCategories[0] ?? 'Web Development'));
    $hasCustomCategory = $selectedCategory !== '' && !in_array($selectedCategory, $standardCategories, true);
    $isPublishedChecked = old('is_published') !== null
        ? filter_var(old('is_published'), FILTER_VALIDATE_BOOLEAN)
        : ($isEdit ? ($portfolio->is_published === null ? true : (bool) $portfolio->is_published) : true);
@endphp

@if($isEdit && trim((string) $portfolio->needs_review_note) !== '')
    <div class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-4 sm:p-5 flex items-start gap-3">
        <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
        <div class="text-xs sm:text-sm text-amber-950 space-y-1">
            <p class="font-bold">Catatan Review Admin untuk Proyek Ini:</p>
            <p class="leading-relaxed">{{ $portfolio->needs_review_note }}</p>
            <p class="text-xs text-amber-800/80">Setelah data diverifikasi/diperbarui, Anda dapat mengosongkan kolom "Catatan Review Internal" di bagian bawah.</p>
        </div>
    </div>
@endif

<div
    class="max-w-5xl"
    x-data="{
        imageType: @js($initialType),
        filePreview: @js($isEdit && !$isUrl && $portfolio->image_url ? $portfolio->image_url : ''),
        urlPreview: @js(old('image_url', $isUrl ? $portfolio->image : '')),
        techs: @js($existingTechs),
        techInput: '',
        newFileSlots: [0],
        newUrlSlots: [],
        addTech(name) {
            const val = (name || this.techInput || '').trim();
            if (!val) return;
            if (!this.techs.some(t => t.toLowerCase() === val.toLowerCase())) {
                this.techs.push(val);
            }
            if (!name) this.techInput = '';
        },
        removeTech(idx) {
            this.techs.splice(idx, 1);
        },
        addFileSlot() {
            this.newFileSlots.push(Date.now() + Math.random());
        },
        addUrlSlot() {
            this.newUrlSlots.push(Date.now() + Math.random());
        },
        onFileChange(e) {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => { this.filePreview = ev.target.result; };
            reader.readAsDataURL(file);
        },
        onAiAutofill(detail) {
            const fields = detail?.fields || {};
            if (Array.isArray(fields.technologies) && fields.technologies.length) {
                this.techs = fields.technologies.map(t => String(t).trim()).filter(Boolean);
            }
        }
    }"
    @ai-autofill:applied="onAiAutofill($event.detail)"
>
    <form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="gallery_submitted" value="1">

        {{-- AI Auto-Fill --}}
        <div class="admin-card p-6 sm:p-7">
            <x-admin.ai-autofill
                form-type="portfolio"
                title="✨ Isi Studi Kasus Portfolio Otomatis dengan AI"
                description="Ceritakan singkat proyek yang telah dikerjakan. AI akan membantu menyusun ringkasan, kategori standar, stack teknologi, tantangan, solusi, fitur utama, proses pengembangan, dan metadata SEO."
                placeholder="Proyek pembuatan website portal sekolah untuk SD & SMP menggunakan Laravel, Tailwind CSS, dan MySQL dengan fitur profil sekolah, agenda, berita, galeri, dan info PPDB."
                :examples="[
                    'Portal Sekolah (Web Dev)' => 'Website portal informasi sekolah dengan profil, visi misi, agenda kegiatan, galeri foto, berita, dan informasi PPDB menggunakan Laravel dan MySQL.',
                    'Aplikasi Mobile Booking (Flutter)' => 'Aplikasi mobile Flutter untuk booking servis kendaraan bengkel dengan fitur antrean servis, manajemen data kendaraan, dan prototipe Figma.',
                    'Integrasi API Bisnis' => 'Solusi portal integrasi REST API notifikasi WhatsApp untuk UKM dan developer lengkap dengan dokumentasi endpoint.',
                ]"
            />
        </div>

        {{-- SECTION 1: INFORMASI DASAR & TAUTAN --}}
        <div class="admin-card p-6 sm:p-7 space-y-6">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-900">1. Informasi Dasar &amp; Tautan Proyek</h2>
                <p class="text-xs text-slate-500 mt-0.5">Identitas proyek, kategori standar, status, tahun selesai, serta URL Live Demo dan Figma.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="title" class="admin-label">Judul Proyek <span class="text-red-500">*</span></label>
                    <input type="text" name="title" id="title" required value="{{ old('title', $isEdit ? $portfolio->title : '') }}"
                           class="admin-input @error('title') is-invalid @enderror"
                           placeholder="Contoh: Website Portal Pendidikan Bina Citra Insani">
                    @error('title')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="slug" class="admin-label">Slug URL <span class="text-slate-400 font-normal">(Otomatis jika dikosongkan)</span></label>
                    <div class="flex items-center">
                        <span class="px-3 py-2.5 rounded-l-xl bg-slate-100 border border-r-0 border-slate-200 font-mono text-xs text-slate-500">/portofolio/</span>
                        <input type="text" name="slug" id="slug" value="{{ old('slug', $isEdit ? $portfolio->slug : '') }}"
                               class="admin-input rounded-l-none font-mono text-xs @error('slug') is-invalid @enderror"
                               placeholder="portal-pendidikan-bci">
                    </div>
                    @error('slug')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="category" class="admin-label">Kategori Proyek <span class="text-red-500">*</span></label>
                    <select name="category" id="category" required class="admin-select @error('category') is-invalid @enderror">
                        @foreach($standardCategories as $cat)
                            <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                        @if($hasCustomCategory)
                            <option value="{{ $selectedCategory }}" selected>{{ $selectedCategory }} (Label Lama — Sebaiknya Standarkan)</option>
                        @endif
                    </select>
                    @error('category')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="project_status" class="admin-label">Status Proyek</label>
                        <select name="project_status" id="project_status" class="admin-select">
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" {{ old('project_status', $isEdit ? ($portfolio->project_status ?: 'completed') : 'completed') === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="completion_date" class="admin-label">Tahun / Waktu Selesai</label>
                        <input type="text" name="completion_date" id="completion_date" value="{{ old('completion_date', $isEdit ? $portfolio->completion_date : '') }}"
                               class="admin-input" placeholder="Misal: 2026 atau Q1 2026">
                    </div>
                </div>

                <div>
                    <label for="link" class="admin-label">Live Demo / Website URL <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="url" name="link" id="link" value="{{ old('link', $isEdit ? $portfolio->link : '') }}"
                           class="admin-input @error('link') is-invalid @enderror"
                           placeholder="https://binacitrainsani.com">
                    @error('link')<p class="admin-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="figma_url" class="admin-label">URL Prototipe Figma <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="url" name="figma_url" id="figma_url" value="{{ old('figma_url', $isEdit ? $portfolio->figma_url : '') }}"
                           class="admin-input @error('figma_url') is-invalid @enderror"
                           placeholder="https://www.figma.com/proto/...">
                    @error('figma_url')<p class="admin-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- SECTION 2: THUMBNAIL & GALERI SCREENSHOT --}}
        <div class="admin-card p-6 sm:p-7 space-y-6">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-900">2. Thumbnail Utama &amp; Galeri Screenshot</h2>
                <p class="text-xs text-slate-500 mt-0.5">Unggah screenshot asli desktop, mobile, tablet, atau dashboard (JPG, PNG, WebP maks 4MB).</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Cover Image --}}
                <div class="lg:col-span-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <label class="admin-label mb-0">Thumbnail Sampul {!! $isEdit ? '' : '<span class="text-red-500">*</span>' !!}</label>
                        <div class="inline-flex p-0.5 rounded-lg bg-slate-100 border border-slate-200">
                            <button type="button" @click="imageType = 'file'"
                                    :class="imageType === 'file' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                                    class="px-3 py-1 rounded-md text-xs font-semibold transition-all">Upload File</button>
                            <button type="button" @click="imageType = 'url'"
                                    :class="imageType === 'url' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                                    class="px-3 py-1 rounded-md text-xs font-semibold transition-all">Link URL</button>
                        </div>
                        <input type="hidden" name="image_type" :value="imageType">
                    </div>

                    <div x-show="imageType === 'file'">
                        <label for="image" class="relative flex flex-col items-center justify-center w-full aspect-[16/10] rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 hover:bg-slate-100/70 hover:border-blue-400 transition-colors cursor-pointer overflow-hidden">
                            <template x-if="filePreview">
                                <img :src="filePreview" alt="Preview sampul" class="absolute inset-0 w-full h-full object-cover">
                            </template>
                            <div x-show="!filePreview" class="text-center p-4">
                                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto mb-2">
                                    <i data-lucide="upload" class="w-5 h-5"></i>
                                </div>
                                <p class="text-xs font-semibold text-slate-700">{{ $isEdit ? 'Klik untuk ganti gambar sampul' : 'Klik untuk unggah gambar sampul' }}</p>
                                <p class="text-[11px] text-slate-400 mt-1">Rekomendasi 16:10 (JPG/PNG/WebP, maks 4MB)</p>
                            </div>
                            <input type="file" name="image" id="image" class="hidden" accept="image/*" @change="onFileChange($event)">
                        </label>
                        @if($isEdit)
                            <p class="text-[11px] text-slate-500 mt-1.5">Klik area gambar di atas jika ingin mengganti thumbnail sampul.</p>
                        @endif
                        @error('image')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>

                    <div x-show="imageType === 'url'" x-cloak class="space-y-3">
                        <input type="url" name="image_url" id="image_url" x-model="urlPreview"
                               class="admin-input @error('image_url') is-invalid @enderror"
                               placeholder="https://example.com/screenshot.webp">
                        <div x-show="urlPreview" class="w-full aspect-[16/10] rounded-xl border border-slate-200 bg-slate-50 overflow-hidden">
                            <img :src="urlPreview" alt="Preview URL" class="w-full h-full object-cover" x-on:error="$el.style.display='none'" x-on:load="$el.style.display='block'">
                        </div>
                        @error('image_url')<p class="admin-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Multi-Device Gallery Manager --}}
                <div class="lg:col-span-7 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="admin-label mb-0">Galeri Screenshot Tambahan <span class="text-slate-400 font-normal">(Multi-perangkat)</span></label>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="addFileSlot()" class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition-colors cursor-pointer">
                                + Upload Gambar
                            </button>
                            <button type="button" @click="addUrlSlot()" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors cursor-pointer">
                                + Tambah URL
                            </button>
                        </div>
                    </div>

                    @if(!empty($existingGallery))
                        <div class="space-y-2.5">
                            @foreach($existingGallery as $idx => $shot)
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row items-start sm:items-center gap-3">
                                    <img src="{{ $shot['url'] }}" alt="{{ $shot['alt'] }}" class="w-20 h-14 rounded-lg object-cover border border-slate-200 shrink-0 bg-white">
                                    <input type="hidden" name="gallery_existing[{{ $idx }}][path]" value="{{ $shot['raw'] }}">
                                    <div class="flex-1 grid grid-cols-1 sm:grid-cols-12 gap-2 w-full">
                                        <input type="text" name="gallery_existing[{{ $idx }}][caption]" value="{{ $shot['caption'] }}"
                                               placeholder="Caption tampilan..." class="admin-input py-1.5 text-xs sm:col-span-7">
                                        <select name="gallery_existing[{{ $idx }}][device]" class="admin-select py-1.5 text-xs sm:col-span-5">
                                            @foreach($galleryDevices as $dKey => $dLabel)
                                                <option value="{{ $dKey }}" {{ $shot['device'] === $dKey ? 'selected' : '' }}>{{ $dLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 cursor-pointer shrink-0">
                                        <input type="checkbox" name="gallery_existing[{{ $idx }}][remove]" value="1" class="rounded border-red-300 text-red-600">
                                        <span>Hapus</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-blue-200 bg-blue-50/50 p-4 text-xs text-slate-600 flex items-start gap-2.5">
                            <i data-lucide="images" class="w-4 h-4 text-blue-600 shrink-0 mt-0.5"></i>
                            <p>Belum ada screenshot galeri tambahan. Unggah screenshot tampilan Desktop, Mobile, Dashboard, atau UI/UX asli proyek di bawah agar halaman studi kasus lebih meyakinkan.</p>
                        </div>
                    @endif

                    {{-- New Upload Slots --}}
                    <div class="space-y-2.5">
                        <template x-for="(slotId, idx) in newFileSlots" :key="slotId">
                            <div class="p-3 rounded-xl bg-white border border-slate-200 grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                                <div class="sm:col-span-5">
                                    <input type="file" name="gallery_files[]" accept="image/*" class="block w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                                </div>
                                <div class="sm:col-span-4">
                                    <input type="text" name="gallery_file_captions[]" placeholder="Caption screenshot..." class="admin-input py-1.5 text-xs">
                                </div>
                                <div class="sm:col-span-3">
                                    <select name="gallery_file_devices[]" class="admin-select py-1.5 text-xs">
                                        @foreach($galleryDevices as $dKey => $dLabel)
                                            <option value="{{ $dKey }}">{{ $dLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </template>

                        {{-- New External URL Slots --}}
                        <template x-for="(slotId, idx) in newUrlSlots" :key="slotId">
                            <div class="p-3 rounded-xl bg-white border border-slate-200 grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                                <div class="sm:col-span-5">
                                    <input type="url" name="gallery_urls[]" placeholder="https://example.com/screen.webp" class="admin-input py-1.5 text-xs">
                                </div>
                                <div class="sm:col-span-4">
                                    <input type="text" name="gallery_url_captions[]" placeholder="Caption screenshot..." class="admin-input py-1.5 text-xs">
                                </div>
                                <div class="sm:col-span-3">
                                    <select name="gallery_url_devices[]" class="admin-select py-1.5 text-xs">
                                        @foreach($galleryDevices as $dKey => $dLabel)
                                            <option value="{{ $dKey }}">{{ $dLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 3: TEKNOLOGI --}}
        <div class="admin-card p-6 sm:p-7 space-y-4">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-900">3. Teknologi yang Digunakan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Tambahkan hanya teknologi yang benar-benar digunakan dalam pengembangan proyek ini.</p>
            </div>

            <input type="hidden" name="technologies" :value="JSON.stringify(techs)">

            <div class="flex flex-wrap gap-2 min-h-[38px] p-3 rounded-xl bg-slate-50 border border-slate-200">
                <template x-for="(tech, idx) in techs" :key="tech + idx">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-blue-50 border border-blue-200 text-blue-800 text-xs font-semibold">
                        <span x-text="tech"></span>
                        <button type="button" @click="removeTech(idx)" class="text-blue-500 hover:text-red-600 cursor-pointer" aria-label="Hapus teknologi">&times;</button>
                    </span>
                </template>
                <span x-show="techs.length === 0" class="text-xs text-slate-400 self-center">Belum ada teknologi dipilih.</span>
            </div>

            <div class="flex gap-2 max-w-md">
                <input type="text" x-model="techInput" @keydown.enter.prevent="addTech()" placeholder="Ketik nama teknologi lalu Enter..." class="admin-input py-2 text-xs">
                <button type="button" @click="addTech()" class="admin-btn-secondary py-2 px-4 text-xs shrink-0">Tambah</button>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                <span class="text-[11px] font-semibold text-slate-400 mr-1">Cepat pilih:</span>
                @foreach($suggestedTechnologies as $tech)
                    <button type="button"
                            @click="addTech(@js($tech))"
                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-blue-50 border border-slate-200 hover:border-blue-300 text-[11px] font-medium text-slate-700 hover:text-blue-700 transition-colors cursor-pointer">
                        + {{ $tech }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- SECTION 4: DESKRIPSI & STUDI KASUS LENGKAP --}}
        <div class="admin-card p-6 sm:p-7 space-y-5">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-900">4. Konten &amp; Studi Kasus Proyek</h2>
                <p class="text-xs text-slate-500 mt-0.5">Bagian yang dikosongkan akan otomatis disembunyikan dengan rapi pada halaman detail proyek.</p>
            </div>

            <div>
                <label for="short_description" class="admin-label">Ringkasan Singkat (Untuk Kartu Portofolio — 2–3 kalimat)</label>
                <textarea name="short_description" id="short_description" rows="2"
                          class="admin-textarea @error('short_description') is-invalid @enderror"
                          placeholder="Ringkasan padat 2 kalimat yang menjelaskan inti proyek dan manfaatnya...">{{ old('short_description', $isEdit ? $portfolio->short_description : '') }}</textarea>
                @error('short_description')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="description" class="admin-label">Deskripsi Lengkap Proyek <span class="text-red-500">*</span></label>
                <textarea name="description" id="description" required rows="4"
                          class="admin-textarea @error('description') is-invalid @enderror"
                          placeholder="Jelaskan profil proyek, target pengguna, serta ruang lingkup pengerjaan secara natural dan akurat...">{{ old('description', $isEdit ? $portfolio->description : '') }}</textarea>
                @error('description')<p class="admin-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="problem_description" class="admin-label">Permasalahan &amp; Tantangan</label>
                    <textarea name="problem_description" id="problem_description" rows="3"
                              class="admin-textarea"
                              placeholder="Masalah apa yang dihadapi pengguna/klien sebelum proyek ini dibuat?">{{ old('problem_description', $isEdit ? $portfolio->problem_description : '') }}</textarea>
                </div>
                <div>
                    <label for="objectives" class="admin-label">Tujuan Pengembangan</label>
                    <textarea name="objectives" id="objectives" rows="3"
                              class="admin-textarea"
                              placeholder="Target utama yang ingin dicapai melalui pengembangan proyek ini...">{{ old('objectives', $isEdit ? $portfolio->objectives : '') }}</textarea>
                </div>
            </div>

            <div>
                <label for="solution_description" class="admin-label">Solusi yang Dirancang &amp; Dibangun</label>
                <textarea name="solution_description" id="solution_description" rows="3"
                          class="admin-textarea"
                          placeholder="Jelaskan bagaimana arsitektur, alur UI/UX, atau sistem yang dibangun menyelesaikan tantangan di atas...">{{ old('solution_description', $isEdit ? $portfolio->solution_description : '') }}</textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="main_features" class="admin-label">Fitur Utama <span class="text-slate-400 font-normal">(1 fitur per baris)</span></label>
                    <textarea name="main_features" id="main_features" rows="5"
                              class="admin-textarea font-mono text-xs"
                              placeholder="Halaman profil sekolah dan visi misi&#10;Agenda kegiatan &amp; galeri dokumentasi&#10;Informasi PPDB responsif">{{ $mainFeaturesText }}</textarea>
                </div>

                <div>
                    <label for="development_process" class="admin-label">Proses Pengembangan <span class="text-slate-400 font-normal">(Format: Judul Tahap | Deskripsi)</span></label>
                    <textarea name="development_process" id="development_process" rows="5"
                              class="admin-textarea font-mono text-xs"
                              placeholder="Riset &amp; Perencanaan | Memetakan struktur halaman dan kebutuhan pengguna&#10;Desain UI/UX | Menyusun antarmuka responsif di Figma&#10;Implementasi | Pengembangan fitur inti dan pengujian">{{ $processText }}</textarea>
                </div>
            </div>

            <div>
                <label for="contribution" class="admin-label">Kontribusi Pengembangan</label>
                <textarea name="contribution" id="contribution" rows="2"
                          class="admin-textarea"
                          placeholder="Contoh: Perancangan UI/UX, pengembangan frontend &amp; backend Laravel, serta deployment produksi.">{{ old('contribution', $isEdit ? $portfolio->contribution : '') }}</textarea>
            </div>
        </div>

        {{-- SECTION 5: SEO, VISIBILITAS & CATATAN REVIEW --}}
        <div class="admin-card p-6 sm:p-7 space-y-5">
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-900">5. SEO Metadata, Publikasi &amp; Urutan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Optimasi mesin pencari dan pengaturan tampil di halaman portofolio publik.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                <div class="md:col-span-8">
                    <label for="seo_title" class="admin-label">SEO Title <span class="text-slate-400 font-normal">(Opsional, maks 65 karakter ideal)</span></label>
                    <input type="text" name="seo_title" id="seo_title" value="{{ old('seo_title', $isEdit ? $portfolio->seo_title : '') }}"
                           class="admin-input" placeholder="Judul khusus untuk tab browser &amp; Google Search">
                </div>
                <div class="md:col-span-4">
                    <label for="display_order" class="admin-label">Urutan Tampil</label>
                    <input type="number" name="display_order" id="display_order" min="0" max="9999" value="{{ old('display_order', $isEdit ? ($portfolio->display_order ?? 0) : 0) }}"
                           class="admin-input">
                </div>
            </div>

            <div>
                <label for="seo_description" class="admin-label">SEO Meta Description <span class="text-slate-400 font-normal">(Opsional, 120–155 karakter ideal)</span></label>
                <textarea name="seo_description" id="seo_description" rows="2"
                          class="admin-textarea"
                          placeholder="Ringkasan proyek yang muncul di hasil pencarian Google &amp; pratinjau media sosial...">{{ old('seo_description', $isEdit ? $portfolio->seo_description : '') }}</textarea>
            </div>

            <div>
                <label for="needs_review_note" class="admin-label">Catatan Review Internal Admin <span class="text-slate-400 font-normal">(Tidak tampil di website publik)</span></label>
                <textarea name="needs_review_note" id="needs_review_note" rows="2"
                          class="admin-textarea text-xs"
                          placeholder="Catat bagian yang masih perlu verifikasi (misal: ganti screenshot mockup, perbarui live URL)...">{{ old('needs_review_note', $isEdit ? $portfolio->needs_review_note : '') }}</textarea>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                <div class="flex items-center justify-between gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Publikasikan Proyek (Published)</p>
                        <p class="text-xs text-slate-500 mt-0.5">Nonaktifkan untuk menyimpan sebagai Draft tersembunyi.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="hidden" name="is_published" value="0">
                        <input type="checkbox" name="is_published" id="is_published" value="1" class="sr-only peer" {{ $isPublishedChecked ? 'checked' : '' }}>
                        <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:bg-emerald-600 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
                    </label>
                </div>

                <div class="flex items-center justify-between gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Project Utama (Featured)</p>
                        <p class="text-xs text-slate-500 mt-0.5">Diprioritaskan pada sorotan Featured &amp; halaman beranda.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" name="is_featured" id="is_featured" value="1" class="sr-only peer" {{ old('is_featured', $isEdit ? $portfolio->is_featured : false) ? 'checked' : '' }}>
                        <div class="w-11 h-6 bg-slate-300 rounded-full peer peer-checked:bg-blue-600 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-5"></div>
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.portfolio.index') }}" class="admin-btn-secondary">Batal</a>
                <button type="submit" class="admin-btn-primary">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Project' }}</span>
                </button>
            </div>
        </div>
    </form>
</div>
