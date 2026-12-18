<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAiAutofillService;
use App\Services\AdminAiFormRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AiAutofillController extends Controller
{
    public function __construct(
        private readonly AdminAiAutofillService $autofill,
    ) {}

    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'form_type' => ['required', 'string', Rule::in(AdminAiFormRegistry::supportedForms())],
            'prompt' => ['required', 'string', 'min:5', 'max:2000'],
            'current_values' => ['nullable', 'array'],
            'context' => ['nullable', 'array'],
        ], [
            'prompt.required' => 'Mohon tuliskan instruksi prompt terlebih dahulu.',
            'prompt.min' => 'Instruksi prompt terlalu singkat. Jelaskan minimal 5 karakter.',
            'prompt.max' => 'Instruksi prompt maksimal 2.000 karakter.',
        ]);

        $result = $this->autofill->generate(
            $validated['form_type'],
            trim($validated['prompt']),
            $validated['current_values'] ?? [],
            $validated['context'] ?? []
        );

        if (!$result['ok']) {
            return response()->json([
                'ok' => false,
                'error_code' => $result['error_code'] ?? 'AI_AUTOFILL_ERROR',
                'message' => $result['message'] ?? 'Gagal memproses permintaan AI Auto-Fill.',
                'settings_url' => route('admin.ai.settings'),
            ], $result['http_status'] ?? 503);
        }

        return response()->json([
            'ok' => true,
            'form_type' => $result['form_type'],
            'fields' => $result['fields'],
            'field_labels' => $result['field_labels'],
            'meta' => $result['meta'],
        ]);
    }
}
