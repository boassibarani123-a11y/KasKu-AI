<?php

namespace App\Providers;

use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\Ocr\HttpOcr;
use App\Services\Ai\Ocr\NullOcr;
use App\Services\Ai\Ocr\OcrEngine;
use App\Services\Ai\Ocr\TesseractOcr;
use App\Services\Ai\Providers\ClaudeProvider;
use App\Services\Ai\Providers\NullProvider;
use App\Services\Ai\Providers\OllamaProvider;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // scoped: direset tiap request / tiap job queue.
        $this->app->scoped(CurrentWorkspace::class);

        // Driver AI dipilih lewat config/ai.php. Tidak ada pemanggilan model di luar interface ini.
        $this->app->bind(AiProvider::class, fn () => match (config('ai.driver')) {
            'ollama' => new OllamaProvider,
            'claude' => new ClaudeProvider,
            default => new NullProvider,
        });

        $this->app->bind(OcrEngine::class, fn () => match (config('ai.ocr.driver')) {
            'tesseract' => $this->app->make(TesseractOcr::class),
            'http' => new HttpOcr,
            default => new NullOcr,
        });
    }

    public function boot(): void
    {
        if (filled($proxies = config('kasku.trusted_proxies'))) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }

        RateLimiter::for('ai', function (Request $request) {
            return Limit::perMinute((int) config('ai.per_minute'))->by('ai|'.($request->user()?->id ?: $request->ip()))
                ->response(fn () => response()->json(['message' => 'Terlalu banyak permintaan AI. Tunggu sebentar.'], 429));
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Login/daftar via API: 5 percobaan per menit per email+IP, 20 per menit per IP.
        RateLimiter::for('auth-api', function (Request $request) {
            return [
                Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });
    }
}
