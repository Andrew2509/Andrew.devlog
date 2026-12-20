<?php

namespace App\Http\Controllers;

use App\Models\AffiliateLink;
use App\Models\HostingPackage;
use App\Services\AffiliateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AffiliateRedirectController extends Controller
{
    public function go(Request $request, string $slug, AffiliateService $affiliate): RedirectResponse
    {
        $link = AffiliateLink::with('campaign')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $targetUrl = $affiliate->resolveTargetUrl($link->product_type, $link->product_ref, $link);

        $affiliate->recordClick(
            request: $request,
            productType: $link->product_type,
            productName: $link->name,
            targetUrl: $targetUrl,
            link: $link,
            campaign: $link->campaign
        );

        return redirect()->away($targetUrl, 302);
    }

    public function goProduct(
        Request $request,
        AffiliateService $affiliate,
        string $type,
        ?string $ref = null
    ): RedirectResponse {
        $cleanType = in_array(strtolower($type), ['domain', 'hosting', 'vps', 'promo', 'general'], true)
            ? strtolower($type)
            : 'general';

        $package = null;
        $productName = $ref ?: ('Hostinger ' . ucfirst($cleanType));

        if (in_array($cleanType, ['hosting', 'vps'], true) && $ref) {
            $package = HostingPackage::with('affiliateLink.campaign')->where('slug', $ref)->first();
            if ($package) {
                $productName = $package->name;
            }
        }

        $targetUrl = $affiliate->resolveTargetUrl($cleanType, $ref, $package?->affiliateLink, $package);

        // When redirecting to Hostinger domain search with a specific domain name and no custom affiliate URL overrides it,
        // preserve the domain query parameter cleanly without touching Hostinger referral cookies.
        if (
            $cleanType === 'domain'
            && $ref
            && str_contains($ref, '.')
            && !str_contains($targetUrl, 'domain=')
            && str_contains(strtolower($targetUrl), 'hostinger.com/domain')
        ) {
            $sep = str_contains($targetUrl, '?') ? '&' : '?';
            $targetUrl .= $sep . 'domain=' . rawurlencode(strtolower($ref));
        }

        $affiliate->recordClick(
            request: $request,
            productType: $cleanType,
            productName: $productName,
            targetUrl: $targetUrl,
            link: $package?->affiliateLink,
            campaign: $package?->affiliateLink?->campaign,
            package: $package
        );

        return redirect()->away($targetUrl, 302);
    }
}
