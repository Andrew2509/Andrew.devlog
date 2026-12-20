<?php

namespace App\Http\Controllers;

use App\Models\DigitalService;
use App\Models\SeoPage;
use App\Models\ServiceOrder;
use App\Services\AffiliateService;
use App\Services\DigitalServiceOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DigitalServiceCheckoutController extends Controller
{
    public function index(AffiliateService $affiliateService)
    {
        $services = DigitalService::active()->ordered()->get();
        $categories = DigitalService::CATEGORIES;
        $disclosure = $affiliateService->getDisclosure();
        $seo = SeoPage::forKey('jasa.website', [
            'meta_title' => 'Jasa Pembuatan Website, Setup Hosting & Optimasi | Andrew.DevLog',
            'meta_description' => 'Pesan jasa pembuatan website, instalasi WordPress, konfigurasi domain/hosting, migrasi, dan optimasi kecepatan langsung bersama Andrew.DevLog Studio.',
        ]);

        return view('page.digital-services', compact('services', 'categories', 'disclosure', 'seo'));
    }

    public function checkoutForm(string $slug, AffiliateService $affiliateService)
    {
        $service = DigitalService::active()->where('slug', $slug)->firstOrFail();
        $paymentMethods = ServiceOrder::PAYMENT_METHODS;
        $paymentMode = setting('payment_gateway_mode') ?: config('services.payment.mode', 'sandbox');
        $disclosure = $affiliateService->getDisclosure();

        return view('page.service-checkout', compact('service', 'paymentMethods', 'paymentMode', 'disclosure'));
    }

    public function storeOrder(Request $request, DigitalServiceOrderService $orderService)
    {
        $validated = $request->validate([
            'digital_service_id' => 'required|integer|exists:digital_services,id',
            'customer_name' => 'required|string|max:150',
            'customer_email' => 'required|email|max:160',
            'customer_phone' => 'required|string|min:8|max:40',
            'domain_name' => 'nullable|string|max:180',
            'hosting_provider' => 'nullable|string|max:80',
            'project_notes' => 'nullable|string|max:2000',
            'payment_method' => 'required|in:' . implode(',', array_keys(ServiceOrder::PAYMENT_METHODS)),
            'agree_separation' => 'accepted',
        ], [
            'agree_separation.accepted' => 'Mohon centang persetujuan bahwa pembayaran ini khusus untuk jasa Andrew.DevLog (terpisah dari pembelian produk Hostinger).',
        ]);

        $service = DigitalService::active()->findOrFail($validated['digital_service_id']);
        $order = $orderService->createOrder($service, $validated, auth()->id());

        return redirect()
            ->route('client.order.show', ['orderCode' => $order->order_code, 'token' => $order->tracking_token])
            ->with('success', "Pesanan jasa {$order->order_code} berhasil dibuat. Silakan selesaikan pembayaran jasa Andrew.DevLog.");
    }

    public function clientArea(Request $request)
    {
        $lookupError = null;
        $myOrders = collect();

        if (auth()->check()) {
            $myOrders = ServiceOrder::with(['service', 'latestPayment'])
                ->where(function ($q) {
                    $q->where('user_id', auth()->id())
                        ->orWhere('customer_email', auth()->user()->email);
                })
                ->latest()
                ->take(20)
                ->get();
        }

        if ($request->filled('order_code') && $request->filled('email')) {
            $code = strtoupper(trim((string) $request->query('order_code')));
            $email = strtolower(trim((string) $request->query('email')));
            $found = ServiceOrder::where('order_code', $code)
                ->where('customer_email', $email)
                ->first();

            if ($found) {
                return redirect()->route('client.order.show', [
                    'orderCode' => $found->order_code,
                    'token' => $found->tracking_token,
                ]);
            }
            $lookupError = 'Pesanan tidak ditemukan. Pastikan kode pesanan (ADL-...) dan email sesuai saat checkout.';
        }

        return view('page.client-area', compact('myOrders', 'lookupError'));
    }

    public function showOrder(Request $request, string $orderCode)
    {
        $order = ServiceOrder::with(['service', 'latestPayment', 'payments'])
            ->where('order_code', strtoupper(trim($orderCode)))
            ->firstOrFail();

        $token = trim((string) $request->query('token', ''));
        $authorized = ($token !== '' && hash_equals($order->tracking_token, $token))
            || (auth()->check() && (auth()->id() === $order->user_id || strtolower((string) auth()->user()->email) === $order->customer_email));

        if (!$authorized) {
            return redirect()
                ->route('client.area')
                ->with('error', 'Masukkan Kode Pesanan dan Email Anda untuk mengakses detail pesanan.');
        }

        $paymentInstructions = setting('payment_bank_instructions')
            ?: 'Hubungi admin Andrew.DevLog melalui WhatsApp resmi dengan menyertakan kode pesanan Anda untuk menerima nomor rekening/QRIS resmi.';

        return view('page.client-order-detail', compact('order', 'paymentInstructions'));
    }

    public function submitPaymentProof(Request $request, string $orderCode)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'proof_note' => 'required|string|min:5|max:500',
        ]);

        $order = ServiceOrder::with('latestPayment')
            ->where('order_code', strtoupper(trim($orderCode)))
            ->firstOrFail();

        if (!hash_equals($order->tracking_token, $validated['token'])) {
            abort(403);
        }

        if ($order->latestPayment && $order->latestPayment->status === 'pending') {
            $order->latestPayment->update([
                'status' => 'waiting_verification',
                'proof_note' => trim($validated['proof_note']),
            ]);
        }

        return redirect()
            ->route('client.order.show', ['orderCode' => $order->order_code, 'token' => $order->tracking_token])
            ->with('success', 'Konfirmasi pembayaran telah dicatat dan menunggu verifikasi tim Andrew.DevLog.');
    }

    public function paymentCallback(Request $request, string $gateway, DigitalServiceOrderService $orderService): JsonResponse
    {
        $signature = $request->header('X-AndrewDevLog-Signature')
            ?: $request->header('X-Callback-Token')
            ?: (string) $request->input('signature', '');

        $res = $orderService->handleGatewayCallback($gateway, $request->all(), $signature);

        return response()->json([
            'ok' => $res['ok'],
            'message' => $res['message'],
            'order_code' => ($res['order'] ?? null)?->order_code,
            'status' => ($res['order'] ?? null)?->status,
        ], $res['status_code']);
    }
}
