<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'provider',
        'endpoint',
        'method',
        'status_code',
        'success',
        'latency_ms',
        'error_code',
        'message',
        'context',
        'created_at',
    ];

    protected $casts = [
        'status_code' => 'integer',
        'success' => 'boolean',
        'latency_ms' => 'integer',
        'context' => 'array',
        'created_at' => 'datetime',
    ];

    public static function record(
        string $provider,
        string $endpoint,
        string $method,
        ?int $statusCode,
        bool $success,
        ?int $latencyMs = null,
        ?string $errorCode = null,
        ?string $message = null,
        array $context = []
    ): void {
        try {
            self::create([
                'provider' => $provider,
                'endpoint' => mb_substr($endpoint, 0, 255),
                'method' => strtoupper(mb_substr($method, 0, 12)),
                'status_code' => $statusCode,
                'success' => $success,
                'latency_ms' => $latencyMs,
                'error_code' => $errorCode ? mb_substr($errorCode, 0, 60) : null,
                'message' => $message ? mb_substr($message, 0, 500) : null,
                'context' => !empty($context) ? $context : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Never disrupt user-facing flow if audit logging fails
        }
    }
}
