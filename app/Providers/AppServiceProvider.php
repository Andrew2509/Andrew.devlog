<?php

namespace App\Providers;

use App\Services\OpenRouterService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind('path.public', function () {
            // Jika folder public_html ada, gunakan itu sebagai public path (untuk hosting)
            if (file_exists(base_path('public_html'))) {
                return base_path('public_html');
            }

            // Jika tidak, gunakan default (untuk Laragon/Lokal)
            return base_path('public');
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('ai-chat', function (Request $request) {
            $perMinute = 12;
            try {
                $perMinute = app(OpenRouterService::class)->getRateLimitPerMinute();
            } catch (\Throwable $e) {
                // Safe fallback if settings table is not migrated yet
            }

            $ip = $request->ip() ?? 'unknown';
            $key = 'ai-chat:' . sha1($ip);

            $tooManyResponse = function () {
                return response()->json([
                    'message' => 'Terlalu banyak pesan dalam waktu singkat. Mohon tunggu sebentar atau hubungi admin kami melalui WhatsApp.',
                    'whatsapp_url' => whatsapp_url('Halo Andrew.DevLog Studio, saya ingin berkonsultasi langsung dengan admin.'),
                ], 429);
            };

            return [
                Limit::perMinute($perMinute)->by($key)->response($tooManyResponse),
                Limit::perDay(max(60, $perMinute * 10))->by($key . ':day')->response($tooManyResponse),
            ];
        });

        RateLimiter::for('admin-ai-autofill', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier() ?? $request->ip() ?? 'unknown';
            $key = 'admin-ai-autofill:' . sha1((string) $userId);

            return [
                Limit::perMinute(20)->by($key)->response(function () {
                    return response()->json([
                        'ok' => false,
                        'error_code' => 'RATE_LIMITED',
                        'message' => 'Terlalu banyak permintaan AI Auto-Fill dalam 1 menit. Tunggu beberapa detik lalu coba lagi.',
                    ], 429);
                }),
            ];
        });

        RateLimiter::for('domain-checker', function (Request $request) {
            $ip = $request->ip() ?? 'unknown';
            $key = 'domain-checker:' . sha1($ip);

            $tooMany = function () {
                return response()->json([
                    'ok' => false,
                    'error_code' => 'RATE_LIMITED',
                    'message' => 'Terlalu banyak permintaan pengecekan domain dalam waktu singkat. Mohon tunggu sebentar lalu coba lagi.',
                ], 429);
            };

            return [
                Limit::perMinute(25)->by($key)->response($tooMany),
                Limit::perDay(250)->by($key . ':day')->response($tooMany),
            ];
        });

        RateLimiter::for('hosting-recommend', function (Request $request) {
            $ip = $request->ip() ?? 'unknown';
            $key = 'hosting-recommend:' . sha1($ip);

            $tooMany = function () {
                return response()->json([
                    'ok' => false,
                    'error_code' => 'RATE_LIMITED',
                    'message' => 'Terlalu banyak permintaan rekomendasi hosting. Mohon tunggu sebentar lalu coba lagi.',
                ], 429);
            };

            return [
                Limit::perMinute(15)->by($key)->response($tooMany),
                Limit::perDay(120)->by($key . ':day')->response($tooMany),
            ];
        });
    }
}
