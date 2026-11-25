<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class EnsureServiceIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('killswitch.enabled')) {
            return $next($request);
        }

        if (! $this->serviceIsActive()) {
            abort(404);
        }

        return $next($request);
    }

    private function serviceIsActive(): bool
    {
        $cacheSeconds = (int) config('killswitch.cache_seconds');

        if ($cacheSeconds <= 0) {
            return $this->fetchStatusFromApi();
        }

        return Cache::remember(
            'kill-switch:service-status',
            $cacheSeconds,
            fn (): bool => $this->fetchStatusFromApi(),
        );
    }

    private function fetchStatusFromApi(): bool
    {
        try {
            $response = Http::timeout((int) config('killswitch.timeout'))
                ->get(config('killswitch.url'));

            return $response->successful() && $response->json('status') === 'ok';
        } catch (\Throwable) {
            return false;
        }
    }
}
