<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)
            ->by((string) ($request->user()->id ?? $request->ip())));

        RateLimiter::for('login', function (Request $request): Limit {
            $identifier = Str::lower((string) $request->input('nome_utilizador', '')).'|'.$request->ip();

            return Limit::perMinute(5)
                ->by('login:'.$identifier)
                ->response(fn () => response()->json([
                    'message' => 'Demasiadas tentativas. Tente novamente mais tarde.',
                ], 429));
        });
    }
}
