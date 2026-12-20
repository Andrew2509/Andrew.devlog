@php
    $disclosureText = $disclosure ?? app(\App\Services\AffiliateService::class)->getDisclosure();
@endphp
<div class="rounded-2xl border border-slate-200/90 bg-white px-5 py-4 text-xs sm:text-[13px] text-[#475569] flex items-start gap-3.5 shadow-2xs" role="note" aria-label="Pengungkapan Afiliasi">
    <span class="w-8 h-8 rounded-xl bg-[#EFF6FF] border border-[#BFDBFE] text-[#2563EB] flex items-center justify-center shrink-0 mt-0.5">
        <i data-lucide="info" class="w-4 h-4"></i>
    </span>
    <div class="space-y-1 leading-relaxed">
        <p class="font-semibold text-[#0F172A] text-[11px] uppercase tracking-wider font-mono">
            Transparansi &amp; Pengungkapan Afiliasi
        </p>
        <p>{{ $disclosureText }}</p>
        <p class="text-[11px] text-[#64748B]">
            Andrew.DevLog adalah platform digital &amp; jasa teknologi independen, bukan anak perusahaan maupun reseller resmi Hostinger. Transaksi domain &amp; hosting diselesaikan langsung di website resmi Hostinger; jasa teknis Andrew.DevLog ditagihkan terpisah.
        </p>
    </div>
</div>
