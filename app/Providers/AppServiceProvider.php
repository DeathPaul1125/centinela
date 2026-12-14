<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Limite de la API de licencias. Responde 503 y no 429: el programa
        // toma cualquier 4xx como "licencia rechazada" y la desactivaria.
        RateLimiter::for('licenses', function (Request $request) {
            return Limit::perMinute(config('licenses.api_rate_limit'))
                ->by($request->ip())
                ->response(fn () => response()->json(
                    ['message' => 'Demasiadas solicitudes. Intenta de nuevo en un minuto.'],
                    503,
                    ['Retry-After' => 60],
                ));
        });
    }
}
