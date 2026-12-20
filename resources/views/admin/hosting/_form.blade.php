<x-admin.ai-autofill
    form-type="hosting_package"
    title="✨ Isi Form Paket Hosting Otomatis dengan AI"
    description="Jelaskan paket hosting Hostinger yang ingin ditambahkan. AI mengisi spesifikasi, deskripsi, rekomendasi penggunaan, dan metadata SEO (harga tetap diverifikasi admin/API)."
    placeholder="Buatkan paket Cloud Startup untuk toko online menengah dengan backup harian, SSL gratis, 300 website, dan SEO metadata lengkap."
/>

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div>
        <label class="admin-label">Nama Paket *</label>
        <input type="text" name="name" value="{{ old('name', $package->name) }}" required class="admin-input">
    </div>
    <div>
        <label class="admin-label">Slug URL</label>
        <input type="text" name="slug" value="{{ old('slug', $package->slug) }}" placeholder="otomatis dari nama" class="admin-input font-mono">
    </div>
    <div>
        <label class="admin-label">Kategori *</label>
        <select name="category" required class="admin-select">
            @foreach($categories as $k => $lbl)
                <option value="{{ $k }}" {{ old('category', $package->category) === $k ? 'selected' : '' }}>{{ $lbl }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="admin-label">Hostinger Catalog Item ID (Opsional untuk API Sync)</label>
        <input type="text" name="catalog_item_id" value="{{ old('catalog_item_id', $package->catalog_item_id) }}" placeholder="hostingercoid-hosting-premium" class="admin-input font-mono">
    </div>
</div>

<div>
    <label class="admin-label">Tagline Singkat</label>
    <input type="text" name="tagline" value="{{ old('tagline', $package->tagline) }}" class="admin-input">
</div>

<div>
    <label class="admin-label">Deskripsi Lengkap</label>
    <textarea name="description" rows="3" class="admin-textarea">{{ old('description', $package->description) }}</textarea>
</div>

<div class="grid grid-cols-2 md:grid-cols-5 gap-4 pt-2 border-t border-slate-100">
    <div>
        <label class="admin-label">Harga Promo / Bln (IDR)</label>
        <input type="number" name="monthly_price" value="{{ old('monthly_price', $package->monthly_price) }}" min="0" class="admin-input font-mono">
    </div>
    <div>
        <label class="admin-label">Harga Normal / Bln</label>
        <input type="number" name="normal_monthly_price" value="{{ old('normal_monthly_price', $package->normal_monthly_price) }}" min="0" class="admin-input font-mono">
    </div>
    <div>
        <label class="admin-label">Harga Renewal / Bln</label>
        <input type="number" name="renewal_monthly_price" value="{{ old('renewal_monthly_price', $package->renewal_monthly_price) }}" min="0" class="admin-input font-mono">
    </div>
    <div>
        <label class="admin-label">Diskon (%)</label>
        <input type="number" name="discount_percent" value="{{ old('discount_percent', $package->discount_percent) }}" min="0" max="99" class="admin-input font-mono">
    </div>
    <div>
        <label class="admin-label">Periode (Bulan)</label>
        <input type="number" name="billing_period_months" value="{{ old('billing_period_months', $package->billing_period_months ?: 48) }}" min="1" max="60" class="admin-input font-mono">
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
    <div>
        <label class="admin-label">Storage</label>
        <input type="text" name="storage" value="{{ old('storage', $package->storage) }}" placeholder="100 GB NVMe" class="admin-input">
    </div>
    <div>
        <label class="admin-label">Bandwidth</label>
        <input type="text" name="bandwidth" value="{{ old('bandwidth', $package->bandwidth) }}" placeholder="Unlimited / 4 TB" class="admin-input">
    </div>
    <div>
        <label class="admin-label">Jumlah Website</label>
        <input type="text" name="websites_limit" value="{{ old('websites_limit', $package->websites_limit) }}" placeholder="Hingga 100 Website" class="admin-input">
    </div>
    <div>
        <label class="admin-label">Email</label>
        <input type="text" name="email_accounts" value="{{ old('email_accounts', $package->email_accounts) }}" class="admin-input">
    </div>
    <div>
        <label class="admin-label">SSL</label>
        <input type="text" name="ssl_info" value="{{ old('ssl_info', $package->ssl_info) }}" class="admin-input">
    </div>
    <div>
        <label class="admin-label">Backup</label>
        <input type="text" name="backup_info" value="{{ old('backup_info', $package->backup_info) }}" class="admin-input">
    </div>
    <div>
        <label class="admin-label">Database</label>
        <input type="text" name="database_info" value="{{ old('database_info', $package->database_info) }}" class="admin-input">
    </div>
    <div>
        <label class="admin-label">CPU</label>
        <input type="text" name="cpu_info" value="{{ old('cpu_info', $package->cpu_info) }}" class="admin-input">
    </div>
    <div>
        <label class="admin-label">RAM</label>
        <input type="text" name="ram_info" value="{{ old('ram_info', $package->ram_info) }}" class="admin-input">
    </div>
</div>

<div>
    <label class="admin-label">Fitur Unggulan (satu baris per fitur)</label>
    <textarea name="features_text" rows="4" class="admin-textarea">{{ old('features_text', implode("\n", $package->features ?? [])) }}</textarea>
</div>

<div class="space-y-2">
    <label class="admin-label">Rekomendasi Penggunaan</label>
    <div class="flex flex-wrap gap-3">
        @php $selectedUses = old('recommended_for', $package->recommended_for ?? []); @endphp
        @foreach($useCases as $uKey => $uLabel)
            <label class="inline-flex items-center gap-2 text-xs text-slate-700 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-lg cursor-pointer">
                <input type="checkbox" name="recommended_for[]" value="{{ $uKey }}" {{ in_array($uKey, (array) $selectedUses, true) ? 'checked' : '' }}>
                <span>{{ $uLabel }}</span>
            </label>
        @endforeach
    </div>
    <input type="text" name="use_case_summary" value="{{ old('use_case_summary', $package->use_case_summary) }}" placeholder="Ringkasan rekomendasi penggunaan..." class="admin-input mt-2">
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
    <div>
        <label class="admin-label">Tautan Affiliate Link Terkait</label>
        <select name="affiliate_link_id" class="admin-select">
            <option value="">-- Gunakan Default Affiliate Settings --</option>
            @foreach($affiliateLinks as $al)
                <option value="{{ $al->id }}" {{ (string) old('affiliate_link_id', $package->affiliate_link_id) === (string) $al->id ? 'selected' : '' }}>{{ $al->name }} (/go/{{ $al->slug }})</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="admin-label">Custom Referral URL Resmi Hostinger (Opsional)</label>
        <input type="url" name="custom_referral_url" value="{{ old('custom_referral_url', $package->custom_referral_url) }}" placeholder="https://www.hostinger.com/..." class="admin-input">
    </div>
    <div>
        <label class="admin-label">SEO Meta Title</label>
        <input type="text" name="seo_title" value="{{ old('seo_title', $package->seo_title) }}" class="admin-input">
    </div>
    <div>
        <label class="admin-label">Urutan Tampil</label>
        <input type="number" name="sort_order" value="{{ old('sort_order', $package->sort_order ?? 10) }}" min="0" class="admin-input font-mono">
    </div>
</div>

<div>
    <label class="admin-label">SEO Meta Description</label>
    <textarea name="seo_description" rows="2" class="admin-textarea">{{ old('seo_description', $package->seo_description) }}</textarea>
</div>

<div class="flex flex-wrap items-center gap-6 pt-2">
    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $package->is_active ?? true) ? 'checked' : '' }}>
        <span>Aktif di Website</span>
    </label>
    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
        <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $package->is_featured) ? 'checked' : '' }}>
        <span>Tampil di Featured Marketplace</span>
    </label>
    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
        <input type="checkbox" name="is_recommended" value="1" {{ old('is_recommended', $package->is_recommended) ? 'checked' : '' }}>
        <span>Badge Rekomendasi Utama</span>
    </label>
</div>
