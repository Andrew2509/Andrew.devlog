@props(['pkg'])

@php
    $isPopular = (bool) ($pkg['is_popular'] ?? false);
    $isRedirect = (bool) ($pkg['is_category_redirect'] ?? false);
    $isJoki = (bool) ($pkg['is_joki'] ?? false);
@endphp

<article
    id="package-{{ $pkg['id'] }}"
    x-show="matchesPackage(@js($pkg['search_haystack']), @js($pkg['category_slug']))"
    x-transition
    class="rounded-2xl flex flex-col justify-between transition-all duration-200 {{ $isPopular ? 'bg-[#0F172A] text-white border border-blue-500/40 shadow-[0_24px_60px_-24px_rgba(15,23,42,0.5)] ring-1 ring-[#2563EB]/30' : 'bg-white text-[#0F172A] border border-slate-200/90 hover:border-[#2563EB]/45 shadow-[0_2px_10px_-4px_rgba(15,23,42,0.06)] hover:shadow-[0_18px_40px_-22px_rgba(37,99,235,0.22)]' }}"
>
    <div class="p-6 sm:p-7 flex-1 flex flex-col">
        <!-- Top Row: Group Tag + Optional Single Badge -->
        <div class="flex items-center justify-between gap-2 mb-3.5">
            <span class="font-mono text-[11px] font-semibold uppercase tracking-wider truncate {{ $isPopular ? 'text-[#22D3EE]' : 'text-[#2563EB]' }}">
                {{ $pkg['group_label'] }}
            </span>
            @if($pkg['badge'])
                <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] font-semibold uppercase tracking-wider shrink-0 {{ $isPopular ? 'bg-[#2563EB] text-white' : 'bg-blue-50 text-[#2563EB] border border-blue-100' }}">
                    {{ $pkg['badge'] }}
                </span>
            @endif
        </div>

        <!-- Package Title & Short Description -->
        <h3 class="font-display text-xl font-bold tracking-tight leading-snug {{ $isPopular ? 'text-white' : 'text-[#0F172A]' }}">
            {{ $pkg['name'] }}
        </h3>

        @if($pkg['description'])
            <p class="mt-2 text-xs sm:text-[13px] leading-relaxed {{ $isPopular ? 'text-slate-300' : 'text-[#64748B]' }}">
                {{ $pkg['description'] }}
            </p>
        @endif

        <!-- Price Display -->
        <div class="mt-5 pb-5 border-b {{ $isPopular ? 'border-slate-800' : 'border-slate-100' }}">
            <p class="font-mono text-[10px] font-semibold uppercase tracking-wider {{ $isPopular ? 'text-slate-400' : 'text-[#64748B]' }}">
                {{ $pkg['price_prefix'] }}
            </p>
            <div class="mt-1 flex items-baseline flex-wrap gap-x-2 gap-y-1">
                <span class="font-display text-2xl sm:text-3xl font-bold tracking-tight tabular-nums {{ $isPopular ? 'text-white' : 'text-[#0F172A]' }}">
                    {{ $pkg['price_formatted'] }}
                </span>
                @if($pkg['billing_label'])
                    <span class="text-xs font-medium {{ $isPopular ? 'text-slate-400' : 'text-[#64748B]' }}">
                        {{ $pkg['billing_label'] }}
                    </span>
                @endif
            </div>

            <!-- Verified Meta Pills (Timeline / Warranty) -->
            @if($pkg['timeline'] || $pkg['warranty'])
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @if($pkg['timeline'])
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium {{ $isPopular ? 'bg-white/10 text-slate-200' : 'bg-[#F8FAFC] border border-slate-200 text-[#64748B]' }}">
                            <i data-lucide="clock" class="w-3 h-3 {{ $isPopular ? 'text-[#22D3EE]' : 'text-[#2563EB]' }}"></i>
                            <span>{{ $pkg['timeline'] }}</span>
                        </span>
                    @endif
                    @if($pkg['warranty'])
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium {{ $isPopular ? 'bg-white/10 text-slate-200' : 'bg-[#F8FAFC] border border-slate-200 text-[#64748B]' }}">
                            <i data-lucide="shield-check" class="w-3 h-3 {{ $isPopular ? 'text-[#22D3EE]' : 'text-[#2563EB]' }}"></i>
                            <span>{{ $pkg['warranty'] }}</span>
                        </span>
                    @endif
                </div>
            @endif
        </div>

        <!-- Main Included Features (Compact — top 5 shown directly) -->
        @if(!empty($pkg['primary_inclusions']))
            <div class="mt-5 flex-1">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider mb-3 {{ $isPopular ? 'text-slate-400' : 'text-[#64748B]' }}">
                    Fitur Utama
                </p>
                <ul class="space-y-2.5">
                    @foreach($pkg['primary_inclusions'] as $feat)
                        <li class="flex items-start gap-2.5 text-[13px] leading-snug {{ $isPopular ? 'text-slate-200' : 'text-slate-700' }}">
                            <i data-lucide="check" class="w-4 h-4 shrink-0 mt-0.5 {{ $isPopular ? 'text-[#22D3EE]' : 'text-[#2563EB]' }}"></i>
                            <span>{{ $feat }}</span>
                        </li>
                    @endforeach
                </ul>

                @if($pkg['hidden_inclusions_count'] > 0)
                    <button
                        type="button"
                        @click="openDetailModalById({{ $pkg['id'] }})"
                        class="mt-3 inline-flex items-center gap-1 text-xs font-semibold cursor-pointer transition-colors {{ $isPopular ? 'text-[#22D3EE] hover:text-white' : 'text-[#2563EB] hover:text-[#1D4ED8]' }}"
                    >
                        <span>+ {{ $pkg['hidden_inclusions_count'] }} fitur lainnya · Lihat Detail Paket</span>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                    </button>
                @endif
            </div>
        @endif

        <!-- Compact Exclusions / Important Notes -->
        @if(!empty($pkg['exclusions']))
            <div class="mt-4 pt-3.5 border-t {{ $isPopular ? 'border-slate-800' : 'border-slate-100' }}">
                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider mb-1.5 {{ $isPopular ? 'text-slate-400' : 'text-slate-400' }}">
                    Catatan / Belum Termasuk
                </p>
                <ul class="space-y-1">
                    @foreach(array_slice($pkg['exclusions'], 0, 2) as $exc)
                        <li class="flex items-start gap-2 text-xs {{ $isPopular ? 'text-slate-400' : 'text-[#64748B]' }}">
                            <i data-lucide="minus" class="w-3.5 h-3.5 shrink-0 mt-0.5 text-slate-400"></i>
                            <span>{{ $exc }}</span>
                        </li>
                    @endforeach
                    @if(count($pkg['exclusions']) > 2)
                        <li class="text-[11px] {{ $isPopular ? 'text-slate-400' : 'text-slate-400' }} pl-5">
                            + {{ count($pkg['exclusions']) - 2 }} ketentuan lainnya di detail paket
                        </li>
                    @endif
                </ul>
            </div>
        @endif
    </div>

    <!-- Card Actions Footer -->
    <div class="px-6 sm:px-7 pb-6 sm:pb-7 pt-2 flex flex-col gap-2">
        @if($isJoki || $isRedirect)
            <a href="{{ $pkg['resolved_link'] }}"
               class="inline-flex items-center justify-center gap-2 w-full py-3 px-4 rounded-xl text-sm font-semibold transition-colors {{ $isPopular ? 'bg-[#2563EB] hover:bg-[#1D4ED8] text-white' : 'bg-[#0F172A] hover:bg-[#2563EB] text-white' }}">
                <span>{{ $pkg['button_text'] }}</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </a>
        @else
            <button
                type="button"
                @click="openOrderModalById({{ $pkg['id'] }})"
                class="inline-flex items-center justify-center gap-2 w-full py-3 px-4 rounded-xl text-sm font-semibold transition-colors cursor-pointer {{ $isPopular ? 'bg-[#2563EB] hover:bg-[#1D4ED8] text-white shadow-[0_10px_24px_-10px_rgba(37,99,235,0.7)]' : 'bg-[#0F172A] hover:bg-[#2563EB] text-white' }}"
            >
                <span>{{ $pkg['button_text'] }}</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </button>

            @if(count($pkg['inclusions']) > 0 || count($pkg['exclusions']) > 0)
                <button
                    type="button"
                    @click="openDetailModalById({{ $pkg['id'] }})"
                    class="inline-flex items-center justify-center gap-1.5 w-full py-2.5 px-4 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $isPopular ? 'bg-white/5 hover:bg-white/10 text-slate-300 border border-white/10' : 'bg-[#F8FAFC] hover:bg-slate-100 text-[#0F172A] border border-slate-200' }}"
                >
                    <i data-lucide="list-checks" class="w-3.5 h-3.5"></i>
                    <span>Lihat Detail Paket</span>
                </button>
            @endif
        @endif
    </div>
</article>
