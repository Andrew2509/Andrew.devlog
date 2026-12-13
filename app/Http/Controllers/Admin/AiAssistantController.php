<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiKnowledgeItem;
use App\Models\AiMessage;
use App\Models\Setting;
use App\Services\AiKnowledgeContextService;
use App\Services\OpenRouterService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiAssistantController extends Controller
{
    public function __construct(
        private readonly OpenRouterService $openRouter,
    ) {}

    public function settings()
    {
        $hasDbKey = trim((string) setting('ai_openrouter_api_key', '')) !== '';
        $hasEnvKey = $this->openRouter->hasEnvApiKey();

        return view('admin.ai.settings', [
            'enabled' => $this->openRouter->isEnabled(),
            'provider' => $this->openRouter->getProvider(),
            'providerLabel' => $this->openRouter->getProviderLabel(),
            'model' => $this->openRouter->getModel(),
            'welcomeMessage' => $this->openRouter->getWelcomeMessage(),
            'maxTokens' => $this->openRouter->getMaxTokens(),
            'temperature' => $this->openRouter->getTemperature(),
            'rateLimitPerMin' => $this->openRouter->getRateLimitPerMinute(),
            'baseUrl' => $this->openRouter->getBaseUrl(),
            'endpointUrl' => $this->openRouter->getCompletionsEndpoint(),
            'siteUrl' => $this->openRouter->getSiteUrl(),
            'appName' => $this->openRouter->getAppName(),
            'hasDbKey' => $hasDbKey,
            'hasEnvKey' => $hasEnvKey,
            'hasAnyKey' => $hasDbKey || $hasEnvKey,
            'lastHealth' => $this->openRouter->getLastHealth(),
            'allowPaidOpenRouter' => $this->openRouter->isAllowPaidOpenRouterModels(),
            'recommendedAicodingModels' => OpenRouterService::RECOMMENDED_AICODING_MODELS,
            'recommendedModels' => OpenRouterService::RECOMMENDED_FREE_MODELS,
            'fallbackOpenRouterCatalog' => $this->openRouter->buildFallbackOpenRouterCatalog(),
        ]);
    }

    public function openRouterModels(Request $request)
    {
        return response()->json(
            $this->openRouter->fetchOpenRouterModels($request->boolean('refresh'))
        );
    }

    public function updateSettings(Request $request)
    {
        $selectedProvider = (string) $request->input('ai_provider', OpenRouterService::PROVIDER_AICODING);
        $allowPaid = $request->boolean('ai_openrouter_allow_paid');

        $request->validate([
            'ai_provider' => 'required|in:aicoding,openrouter',
            'ai_openrouter_model' => [
                'required',
                'string',
                'max:120',
                function (string $attribute, mixed $value, \Closure $fail) use ($selectedProvider, $allowPaid) {
                    if ($selectedProvider === OpenRouterService::PROVIDER_OPENROUTER && !OpenRouterService::isAllowedOpenRouterModel((string) $value, $allowPaid)) {
                        $fail('Untuk OpenRouter mode aman, pilih model gratis (openrouter/free atau :free), router (openrouter/auto, openrouter/auto-code), atau centang opsi "Izinkan model berbayar OpenRouter".');
                    }
                },
            ],
            'ai_openrouter_base_url' => 'required|url|max:255',
            'ai_openrouter_site_url' => 'nullable|url|max:255',
            'ai_openrouter_app_name' => 'nullable|string|max:120',
            'ai_welcome_message' => 'required|string|max:1000',
            'ai_max_tokens' => 'required|integer|min:120|max:1000',
            'ai_temperature' => 'required|numeric|min:0|max:1',
            'ai_rate_limit_per_min' => 'required|integer|min:3|max:60',
            'ai_openrouter_api_key' => 'nullable|string|max:255',
        ]);

        Setting::setValue('ai_chat_enabled', $request->boolean('ai_chat_enabled') ? '1' : '0', 'ai');
        Setting::setValue('ai_provider', $selectedProvider, 'ai');
        Setting::setValue('ai_openrouter_allow_paid', $allowPaid ? '1' : '0', 'ai');
        Setting::setValue('ai_openrouter_model', trim((string) $request->input('ai_openrouter_model')), 'ai');
        Setting::setValue('ai_openrouter_base_url', rtrim(trim((string) $request->input('ai_openrouter_base_url')), '/'), 'ai');
        Setting::setValue('ai_openrouter_site_url', trim((string) $request->input('ai_openrouter_site_url', '')), 'ai');
        Setting::setValue('ai_openrouter_app_name', trim((string) $request->input('ai_openrouter_app_name', '')) ?: setting('site_name', 'Andrew.DevLog Studio'), 'ai');
        Setting::setValue('ai_welcome_message', trim((string) $request->input('ai_welcome_message')), 'ai');
        Setting::setValue('ai_max_tokens', (string) $request->integer('ai_max_tokens'), 'ai');
        Setting::setValue('ai_temperature', number_format((float) $request->input('ai_temperature'), 2, '.', ''), 'ai');
        Setting::setValue('ai_rate_limit_per_min', (string) $request->integer('ai_rate_limit_per_min'), 'ai');

        if ($request->boolean('clear_ai_openrouter_api_key')) {
            Setting::setValue('ai_openrouter_api_key', '', 'ai');
        } elseif (trim((string) $request->input('ai_openrouter_api_key', '')) !== '') {
            Setting::setValue('ai_openrouter_api_key', trim((string) $request->input('ai_openrouter_api_key')), 'ai');
        }

        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.ai.settings')->with('success', 'Konfigurasi Provider & Andrew AI Assistant berhasil disimpan.');
    }

    public function testConnection()
    {
        $res = $this->openRouter->testConnection();
        $providerLabel = $this->openRouter->getProviderLabel();

        if ($res['ok']) {
            return redirect()->route('admin.ai.settings')->with(
                'success',
                "Koneksi {$providerLabel} berhasil! Model aktif: {$res['model']} ({$res['latency_ms']} ms)."
            );
        }

        $reason = $res['health']['message'] ?? "Gagal terhubung ke {$providerLabel}.";
        $code = $res['error_code'] ? " [{$res['error_code']}]" : '';

        return redirect()->route('admin.ai.settings')->with('error', "Uji koneksi gagal{$code}: {$reason}");
    }

    // ---------------------------------------------------------
    // Knowledge Base CRUD
    // ---------------------------------------------------------
    public function knowledgeIndex(Request $request)
    {
        $query = AiKnowledgeItem::query();

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($category = trim((string) $request->query('category', ''))) {
            $query->where('category', $category);
        }

        if ($request->query('status') === '1') {
            $query->where('is_active', true);
        } elseif ($request->query('status') === '0') {
            $query->where('is_active', false);
        }

        $items = $query->orderBy('sort_order')->latest('updated_at')->paginate(15)->withQueryString();
        $categories = AiKnowledgeItem::categories();
        $activeCount = AiKnowledgeItem::where('is_active', true)->count();
        $totalCount = AiKnowledgeItem::count();

        return view('admin.ai.knowledge.index', compact('items', 'categories', 'activeCount', 'totalCount'));
    }

    public function knowledgeCreate()
    {
        $categories = AiKnowledgeItem::categories();
        return view('admin.ai.knowledge.create', compact('categories'));
    }

    public function knowledgeStore(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:60',
            'content' => 'required|string|max:4000',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable',
        ]);

        AiKnowledgeItem::create([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'content' => $validated['content'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.ai.knowledge.index')->with('success', 'Item pengetahuan AI berhasil ditambahkan.');
    }

    public function knowledgeEdit(AiKnowledgeItem $knowledge)
    {
        $categories = AiKnowledgeItem::categories();
        return view('admin.ai.knowledge.edit', compact('knowledge', 'categories'));
    }

    public function knowledgeUpdate(Request $request, AiKnowledgeItem $knowledge)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:60',
            'content' => 'required|string|max:4000',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable',
        ]);

        $knowledge->update([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'content' => $validated['content'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        AiKnowledgeContextService::forgetCache();

        return redirect()->route('admin.ai.knowledge.index')->with('success', 'Item pengetahuan AI berhasil diperbarui.');
    }

    public function knowledgeToggle(AiKnowledgeItem $knowledge)
    {
        $knowledge->update(['is_active' => !$knowledge->is_active]);
        AiKnowledgeContextService::forgetCache();

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => (bool) $knowledge->is_active,
            ]);
        }

        return back()->with('success', 'Status pengetahuan AI diperbarui.');
    }

    public function knowledgeDestroy(AiKnowledgeItem $knowledge)
    {
        $knowledge->delete();
        AiKnowledgeContextService::forgetCache();
        return redirect()->route('admin.ai.knowledge.index')->with('success', 'Item pengetahuan AI berhasil dihapus.');
    }

    // ---------------------------------------------------------
    // Chat History Management
    // ---------------------------------------------------------
    public function conversationsIndex(Request $request)
    {
        $status = $request->query('status', 'all');
        $query = AiConversation::withCount('messages');

        if (in_array($status, ['active', 'cleared'], true)) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('id', $search);
            });
        }

        $conversations = $query->orderByDesc('last_message_at')->latest('id')->paginate(15)->withQueryString();
        $totalCount = AiConversation::count();
        $activeCount = AiConversation::where('status', 'active')->count();
        $clearedCount = AiConversation::where('status', 'cleared')->count();

        return view('admin.ai.conversations.index', compact(
            'conversations',
            'status',
            'totalCount',
            'activeCount',
            'clearedCount'
        ));
    }

    public function conversationShow(AiConversation $conversation)
    {
        $conversation->load('messages');
        return view('admin.ai.conversations.show', compact('conversation'));
    }

    public function conversationDestroy(AiConversation $conversation)
    {
        $conversation->delete();
        return redirect()->route('admin.ai.conversations.index')->with('success', 'Riwayat percakapan berhasil dihapus.');
    }

    // ---------------------------------------------------------
    // Real Usage Statistics (Zero Dummy Data)
    // ---------------------------------------------------------
    public function usage()
    {
        $totalConversations = AiConversation::count();
        $totalMessages = AiMessage::count();
        $assistantMessages = AiMessage::where('role', 'assistant')->count();
        $completedResponses = AiMessage::where('role', 'assistant')->where('status', 'completed')->count();
        $fallbackResponses = AiMessage::where('role', 'assistant')->where('status', '!=', 'completed')->count();

        $totalPromptTokens = (int) AiMessage::where('role', 'assistant')->sum('prompt_tokens');
        $totalCompletionTokens = (int) AiMessage::where('role', 'assistant')->sum('completion_tokens');
        $totalTokens = (int) AiMessage::where('role', 'assistant')->sum('total_tokens');
        $avgLatencyMs = (int) round((float) (AiMessage::where('role', 'assistant')->whereNotNull('latency_ms')->avg('latency_ms') ?? 0));

        $successRate = $assistantMessages > 0
            ? round(($completedResponses / $assistantMessages) * 100, 1)
            : null;

        // Real 7-day daily message count
        $dailyTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::now()->subDays($i);
            $dailyTrend[] = [
                'label' => $day->format('d M'),
                'messages' => AiMessage::whereDate('created_at', $day->toDateString())->count(),
                'conversations' => AiConversation::whereDate('created_at', $day->toDateString())->count(),
            ];
        }

        $modelBreakdown = AiMessage::where('role', 'assistant')
            ->whereNotNull('model')
            ->select('model', DB::raw('COUNT(*) as total'), DB::raw('SUM(COALESCE(total_tokens, 0)) as tokens'))
            ->groupBy('model')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $recentErrors = AiMessage::with('conversation')
            ->where('role', 'assistant')
            ->where('status', '!=', 'completed')
            ->latest('id')
            ->limit(10)
            ->get();

        $lastHealth = $this->openRouter->getLastHealth();

        return view('admin.ai.usage', compact(
            'totalConversations',
            'totalMessages',
            'assistantMessages',
            'completedResponses',
            'fallbackResponses',
            'totalPromptTokens',
            'totalCompletionTokens',
            'totalTokens',
            'avgLatencyMs',
            'successRate',
            'dailyTrend',
            'modelBreakdown',
            'recentErrors',
            'lastHealth'
        ));
    }
}
