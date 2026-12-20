<x-admin.ai-autofill
    form-type="digital_service"
    title="✨ Isi Form Layanan Digital Otomatis dengan AI"
    description="Jelaskan layanan teknis Andrew.DevLog yang ingin dibuat. AI membantu mengisi judul, harga estimasi, daftar deliverables, syarat klien, dan SEO."
    placeholder="Buatkan layanan Jasa Migrasi Website WordPress ke Hostinger tanpa downtime dengan estimasi 1-2 hari kerja, termasuk backup penuh, verifikasi SSL, dan pengecekan database."
/>

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label class="admin-label">Nama Layanan *</label>
        <input type="text" name="name" value="{{ old('name', $service->name) }}" required class="admin-input">
    </div>
    <div>
        <label class="admin-label">Slug URL</label>
        <input type="text" name="slug" value="{{ old('slug', $service->slug) }}" placeholder="otomatis dari nama" class="admin-input font-mono">
    </div>
    <div>
        <label class="admin-label">Kategori *</label>
        <select name="category" required class="admin-select">
            @foreach($categories as $k => $lbl)
                <option value="{{ $k }}" {{ old('category', $service->category) === $k ? 'selected' : '' }}>{{ $lbl }}</option>
            @endforeach
        </select>
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="admin-label">Harga Jasa (IDR) *</label>
            <input type="number" name="price" value="{{ old('price', $service->price ?? 0) }}" min="0" required class="admin-input font-mono">
        </div>
        <div>
            <label class="admin-label">Label Harga</label>
            <input type="text" name="price_label" value="{{ old('price_label', $service->price_label ?: 'Mulai dari') }}" class="admin-input">
        </div>
    </div>
    <div>
        <label class="admin-label">Estimasi Pengerjaan</label>
        <input type="text" name="estimated_days" value="{{ old('estimated_days', $service->estimated_days ?: '3-5 Hari Kerja') }}" class="admin-input">
    </div>
    <div>
        <label class="admin-label">Urutan Tampil</label>
        <input type="number" name="sort_order" value="{{ old('sort_order', $service->sort_order ?? 10) }}" min="0" class="admin-input font-mono">
    </div>
</div>

<div>
    <label class="admin-label">Ringkasan Singkat</label>
    <input type="text" name="short_description" value="{{ old('short_description', $service->short_description) }}" class="admin-input">
</div>

<div>
    <label class="admin-label">Deskripsi Lengkap</label>
    <textarea name="description" rows="3" class="admin-textarea">{{ old('description', $service->description) }}</textarea>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="admin-label">Yang Termasuk / Deliverables (1 per baris)</label>
        <textarea name="deliverables_text" rows="5" class="admin-textarea">{{ old('deliverables_text', implode("\n", $service->deliverables ?? [])) }}</textarea>
    </div>
    <div>
        <label class="admin-label">Persyaratan dari Klien (1 per baris)</label>
        <textarea name="requirements_text" rows="5" class="admin-textarea">{{ old('requirements_text', implode("\n", $service->requirements ?? [])) }}</textarea>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
    <div>
        <label class="admin-label">SEO Title</label>
        <input type="text" name="seo_title" value="{{ old('seo_title', $service->seo_title) }}" class="admin-input">
    </div>
    <div>
        <label class="admin-label">SEO Description</label>
        <input type="text" name="seo_description" value="{{ old('seo_description', $service->seo_description) }}" class="admin-input">
    </div>
</div>

<div class="flex flex-wrap items-center gap-6">
    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $service->is_active ?? true) ? 'checked' : '' }}>
        <span>Aktif di Website</span>
    </label>
    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $service->is_featured) ? 'checked' : '' }}>
        <span>Tampilkan sebagai Layanan Populer</span>
    </label>
</div>
