<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Services\AiKnowledgeContextService;
use App\Services\OpenRouterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiChatController extends Controller
{
    private const SESSION_TOKEN_KEY = 'ai_chat_visitor_token';
    private const MAX_HISTORY_PAIRS_FOR_LLM = 2;
    private const MAX_HISTORY_FOR_UI = 40;

    public function __construct(
        private readonly OpenRouterService $openRouter,
        private readonly AiKnowledgeContextService $knowledgeContext,
    ) {}

    public function history(Request $request): JsonResponse
    {
        $visitorToken = $this->resolveVisitorToken($request);

        $conversation = AiConversation::where('visitor_token', $visitorToken)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        $messages = [];
        if ($conversation) {
            $messages = $conversation->messages()
                ->latest('id')
                ->take(self::MAX_HISTORY_FOR_UI)
                ->get()
                ->reverse()
                ->values()
                ->map(fn (AiMessage $msg) => $this->formatMessage($msg))
                ->all();
        }

        return response()->json([
            'enabled' => $this->openRouter->isEnabled(),
            'welcome_message' => $this->openRouter->getWelcomeMessage(),
            'whatsapp_url' => whatsapp_url('Halo Andrew.DevLog Studio, saya ingin berkonsultasi mengenai proyek saya.'),
            'conversation_id' => $conversation?->id,
            'messages' => $messages,
        ]);
    }

    public function message(Request $request): JsonResponse
    {
        if (!$this->openRouter->isEnabled()) {
            return response()->json([
                'message' => 'Layanan AI Assistant sedang dinonaktifkan sementara. Silakan hubungi admin melalui WhatsApp.',
                'whatsapp_url' => whatsapp_url('Halo Andrew.DevLog Studio, saya ingin berkonsultasi mengenai layanan Anda.'),
            ], 503);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:800'],
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 800 karakter agar respon tetap cepat dan akurat.',
        ]);

        // Strip unsafe control characters (preserving newlines/tabs)
        $cleanMessage = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $validated['message']));
        if ($cleanMessage === '') {
            return response()->json([
                'message' => 'Silakan tulis pertanyaan terlebih dahulu.',
            ], 422);
        }

        $visitorToken = $this->resolveVisitorToken($request);

        $conversation = AiConversation::where('visitor_token', $visitorToken)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if (!$conversation) {
            $conversation = AiConversation::create([
                'visitor_token' => $visitorToken,
                'title' => Str::limit($cleanMessage, 90),
                'status' => 'active',
                'message_count' => 0,
                'last_message_at' => now(),
            ]);
        }

        $userMsg = AiMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $cleanMessage,
            'status' => 'completed',
        ]);

        // Standalone greetings don't need prior topic history — keeps replies 100% on-topic & sub-second fast
        if ($this->isStandaloneGreeting($cleanMessage)) {
            $recentHistory = [[
                'role' => 'user',
                'content' => $cleanMessage,
            ]];
        } else {
            // Build strictly alternating completed (user -> assistant) prior turns, ending with the current user message.
            // This prevents orphaned unanswered user turns (from prior fallbacks) from confusing the AI into answering older prompts.
            $priorMessages = $conversation->messages()
                ->where('id', '<', $userMsg->id)
                ->latest('id')
                ->take(16)
                ->get()
                ->reverse()
                ->values();

            $cleanPairs = [];
            $pendingUser = null;
            foreach ($priorMessages as $m) {
                if ($m->role === 'user' && $m->status === 'completed') {
                    $pendingUser = $m->content;
                } elseif ($m->role === 'assistant' && $m->status === 'completed' && $pendingUser !== null) {
                    $cleanPairs[] = ['role' => 'user', 'content' => $pendingUser];
                    $cleanPairs[] = ['role' => 'assistant', 'content' => $m->content];
                    $pendingUser = null;
                } else {
                    // Any fallback/interrupted turn resets the pending user so orphaned prompts never leak
                    $pendingUser = null;
                }
            }

            $boundedPrior = array_slice($cleanPairs, -(self::MAX_HISTORY_PAIRS_FOR_LLM * 2));
            $recentHistory = array_merge($boundedPrior, [[
                'role' => 'user',
                'content' => $cleanMessage,
            ]]);
        }

        $payload = array_merge(
            [[
                'role' => 'system',
                'content' => $this->knowledgeContext->buildSystemPrompt(),
            ]],
            $recentHistory
        );

        $result = $this->openRouter->chat($payload);

        if (!$result['ok']) {
            $userMsg->update(['status' => 'fallback']);
        }

        $assistantMsg = AiMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $result['reply'],
            'model' => $result['model'],
            'prompt_tokens' => $result['prompt_tokens'],
            'completion_tokens' => $result['completion_tokens'],
            'total_tokens' => $result['total_tokens'],
            'latency_ms' => $result['latency_ms'],
            'status' => $result['status'],
            'error_code' => $result['error_code'],
        ]);

        $conversation->update([
            'title' => $conversation->title ?: Str::limit($cleanMessage, 90),
            'message_count' => $conversation->messages()->count(),
            'last_message_at' => now(),
        ]);

        return response()->json([
            'conversation_id' => $conversation->id,
            'user_message' => $this->formatMessage($userMsg),
            'assistant_message' => $this->formatMessage($assistantMsg),
            'degraded' => !$result['ok'],
        ]);
    }

    public function clear(Request $request): JsonResponse
    {
        $visitorToken = $this->resolveVisitorToken($request);

        AiConversation::where('visitor_token', $visitorToken)
            ->where('status', 'active')
            ->update(['status' => 'cleared']);

        return response()->json([
            'success' => true,
            'message' => 'Riwayat percakapan telah dibersihkan.',
            'welcome_message' => $this->openRouter->getWelcomeMessage(),
        ]);
    }

    private function resolveVisitorToken(Request $request): string
    {
        $token = (string) $request->session()->get(self::SESSION_TOKEN_KEY, '');
        if ($token === '' || strlen($token) < 32) {
            $token = Str::random(48);
            $request->session()->put(self::SESSION_TOKEN_KEY, $token);
        }

        return $token;
    }

    private function isStandaloneGreeting(string $message): bool
    {
        $normalized = Str::lower(trim((string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $message)));
        $normalized = (string) preg_replace('/\s+/', ' ', $normalized);

        if ($normalized === '' || mb_strlen($normalized) > 36) {
            return false;
        }

        return (bool) preg_match(
            '/^(?:ha+l+o+|he+l+o+|ha+i+|h+i+|hey|p+|permisi|tes|test|ass?alam\w*(?:\s+alaikum)?|salam|(?:sela?ma?t|slmt|met)\s+(?:pagi|siang|sore|malam)|pagi|siang|sore|malam|good\s+(?:morning|afternoon|evening))(?:\s+(?:min|admin|kak|bang|mas|mbak|bro|andrew|ai|studio))?$/u',
            $normalized
        );
    }

    private function formatMessage(AiMessage $msg): array
    {
        return [
            'id' => $msg->id,
            'role' => $msg->role,
            'content' => $msg->content,
            'status' => $msg->status,
            'time' => $msg->created_at ? $msg->created_at->format('H:i') : now()->format('H:i'),
        ];
    }
}
