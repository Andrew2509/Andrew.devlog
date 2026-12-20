<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DigitalService;
use App\Models\ServiceOrder;
use App\Models\ServicePayment;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DigitalServiceAdminController extends Controller
{
    public function index()
    {
        $services = DigitalService::withCount('orders')->ordered()->get();
        $categories = DigitalService::CATEGORIES;

        return view('admin.digital-services.index', compact('services', 'categories'));
    }

    public function create()
    {
        $service = new DigitalService(['category' => 'website', 'is_active' => true, 'sort_order' => 10]);
        $categories = DigitalService::CATEGORIES;

        return view('admin.digital-services.create', compact('service', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateService($request);
        $data['slug'] = $this->uniqueServiceSlug($data['slug'] ?: $data['name']);
        DigitalService::create($data);

        return redirect()->route('admin.digital_services.index')->with('success', 'Layanan digital berhasil ditambahkan.');
    }

    public function edit(DigitalService $digitalService)
    {
        $categories = DigitalService::CATEGORIES;

        return view('admin.digital-services.edit', [
            'service' => $digitalService,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request, DigitalService $digitalService): RedirectResponse
    {
        $data = $this->validateService($request);
        $data['slug'] = $this->uniqueServiceSlug($data['slug'] ?: $data['name'], $digitalService->id);
        $digitalService->update($data);

        return redirect()->route('admin.digital_services.index')->with('success', 'Layanan digital diperbarui.');
    }

    public function destroy(DigitalService $digitalService): RedirectResponse
    {
        $digitalService->delete();

        return redirect()->route('admin.digital_services.index')->with('success', 'Layanan digital dihapus.');
    }

    public function toggleService(DigitalService $digitalService): RedirectResponse
    {
        $digitalService->update(['is_active' => !$digitalService->is_active]);

        return back()->with('success', 'Status layanan digital diperbarui.');
    }

    // === SERVICE ORDERS ===
    public function ordersIndex(Request $request)
    {
        $statusFilter = $request->query('status');
        $orders = ServiceOrder::with(['service', 'latestPayment'])
            ->when($statusFilter && isset(ServiceOrder::STATUSES[$statusFilter]), fn ($q) => $q->where('status', $statusFilter))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total' => ServiceOrder::count(),
            'pending_payment' => ServiceOrder::where('status', 'pending_payment')->count(),
            'in_progress' => ServiceOrder::whereIn('status', ['paid', 'in_progress'])->count(),
            'completed' => ServiceOrder::where('status', 'completed')->count(),
            'paid_revenue' => (int) ServiceOrder::whereIn('status', ['paid', 'in_progress', 'completed'])->sum('total_amount'),
        ];

        return view('admin.service-orders.index', [
            'orders' => $orders,
            'summary' => $summary,
            'statuses' => ServiceOrder::STATUSES,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function orderShow(ServiceOrder $order)
    {
        $order->load(['service', 'payments']);
        $statuses = ServiceOrder::STATUSES;

        return view('admin.service-orders.show', compact('order', 'statuses'));
    }

    public function updateOrderStatus(Request $request, ServiceOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(ServiceOrder::STATUSES)),
        ]);

        $order->update(['status' => $validated['status']]);

        if ($validated['status'] === 'paid' && $order->latestPayment && $order->latestPayment->status !== 'paid') {
            $order->latestPayment->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        return back()->with('success', "Status pesanan {$order->order_code} diperbarui menjadi {$order->status_label}.");
    }

    public function exportOrdersCsv(): StreamedResponse
    {
        $filename = 'andrewdevlog-service-orders-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order Code', 'Tanggal', 'Layanan', 'Customer', 'Email', 'WhatsApp', 'Domain', 'Total (IDR)', 'Metode', 'Status']);

            ServiceOrder::with('service')->orderByDesc('created_at')->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->order_code,
                        $row->created_at?->toDateTimeString(),
                        $row->service?->name ?? '-',
                        $row->customer_name,
                        $row->customer_email,
                        $row->customer_phone,
                        $row->domain_name ?? '-',
                        $row->total_amount,
                        $row->payment_method,
                        $row->status,
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // === CUSTOMERS ===
    public function customersIndex()
    {
        $customers = ServiceOrder::select(
            'customer_email',
            DB::raw('MAX(customer_name) as customer_name'),
            DB::raw('MAX(customer_phone) as customer_phone'),
            DB::raw('COUNT(*) as orders_count'),
            DB::raw('SUM(total_amount) as total_spend'),
            DB::raw('MAX(created_at) as last_order_at')
        )
            ->groupBy('customer_email')
            ->orderByDesc('last_order_at')
            ->paginate(25);

        return view('admin.customers.index', compact('customers'));
    }

    // === PAYMENTS ===
    public function paymentsIndex()
    {
        $payments = ServicePayment::with('order.service')->latest()->paginate(25);
        $paymentConfig = [
            'mode' => setting('payment_gateway_mode') ?: config('services.payment.mode', 'sandbox'),
            'default_gateway' => setting('payment_default_gateway') ?: config('services.payment.default_gateway', 'manual_transfer'),
            'bank_instructions' => setting('payment_bank_instructions') ?: '',
            'webhook_secret_configured' => trim((string) config('services.payment.webhook_secret')) !== '',
            'midtrans_configured' => trim((string) config('services.payment.midtrans_server_key')) !== '',
            'xendit_configured' => trim((string) config('services.payment.xendit_secret_key')) !== '',
        ];

        return view('admin.payments.index', compact('payments', 'paymentConfig'));
    }

    public function updatePaymentStatus(Request $request, ServicePayment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(ServicePayment::STATUSES)),
        ]);

        $payment->update([
            'status' => $validated['status'],
            'paid_at' => $validated['status'] === 'paid' ? ($payment->paid_at ?? now()) : $payment->paid_at,
        ]);

        if ($validated['status'] === 'paid' && $payment->order && $payment->order->status === 'pending_payment') {
            $payment->order->update(['status' => 'paid']);
        }

        return back()->with('success', 'Status pembayaran diperbarui.');
    }

    public function updatePaymentSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payment_gateway_mode' => 'required|in:sandbox,production',
            'payment_default_gateway' => 'required|in:manual_transfer,midtrans,xendit',
            'payment_bank_instructions' => 'nullable|string|max:1500',
        ]);

        foreach ($validated as $key => $val) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) ($val ?? '')]);
        }

        return back()->with('success', 'Pengaturan pembayaran jasa Andrew.DevLog diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateService(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:140',
            'slug' => 'nullable|string|max:140',
            'category' => 'required|in:' . implode(',', array_keys(DigitalService::CATEGORIES)),
            'short_description' => 'nullable|string|max:240',
            'description' => 'nullable|string|max:3000',
            'price' => 'required|integer|min:0',
            'price_label' => 'nullable|string|max:60',
            'estimated_days' => 'nullable|string|max:60',
            'deliverables_text' => 'nullable|string|max:4000',
            'requirements_text' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0|max:999',
            'seo_title' => 'nullable|string|max:160',
            'seo_description' => 'nullable|string|max:320',
        ]);

        $splitLines = static fn (?string $txt): array => collect(preg_split('/\r\n|\r|\n/', (string) $txt))
            ->map(static fn ($l) => trim(ltrim((string) $l, "-•* \t")))
            ->filter()
            ->values()
            ->all();

        return [
            'name' => trim($validated['name']),
            'slug' => Str::slug((string) ($validated['slug'] ?: $validated['name'])),
            'category' => $validated['category'],
            'short_description' => $validated['short_description'] ?: null,
            'description' => $validated['description'] ?: null,
            'price' => (int) $validated['price'],
            'price_label' => $validated['price_label'] ?: 'Mulai dari',
            'estimated_days' => $validated['estimated_days'] ?: '3-5 Hari Kerja',
            'deliverables' => $splitLines($validated['deliverables_text'] ?? ''),
            'requirements' => $splitLines($validated['requirements_text'] ?? ''),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'seo_title' => $validated['seo_title'] ?: null,
            'seo_description' => $validated['seo_description'] ?: null,
        ];
    }

    private function uniqueServiceSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug($base) ?: 'jasa-digital';
        $candidate = $slug;
        $i = 2;

        while (
            DigitalService::withTrashed()
                ->where('slug', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $slug . '-' . $i++;
        }

        return $candidate;
    }
}
