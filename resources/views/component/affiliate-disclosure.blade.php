@php
    $disclosureText = $disclosure ?? app(\App\Services\AffiliateService::class)->getDisclosure();
@endphp
<div class="rounded-2xl border border-slate-200 bg-white/95 px-5 py-4 text-xs sm:text-[13px] text-slate-600 flex items-start gap-3 shadow-2xs" role="note" aria-label="Pengungkapan Afiliasi">
    <span class="w-8 h-8 rounded-xl bg-[#FFF3EB] text-[#FF5A00] flex items-center justify-center shrink-0 mt-0.5">
        <i data-lucide="info" class="w-4 h-4"></i>
    </span>
    <div class="space-y-1 leading-relaxed">
        <p class="font-semibold text-[#111827] text-xs uppercase tracking-wider font-mono">
            Transparansi &amp; Pengungkapan Afiliasi
        </p>
        <p>{{ $disclosureText }}</p>
        <p class="text-[11px] text-slate-500">
            Andrew.DevLog adalah platform digital &amp; jasa teknologi independen, bukan anak perusahaan maupun reseller resmi Hostinger. Transaksi domain &amp; hosting diselesaikan langsung di website resmi Hostinger; jasa teknis Andrew.DevLog ditagihkan terpisah.
        </p>
    </div>
</div>
