<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Observabilité minimale : trace les requêtes lentes (>= 1 s) et les exceptions
 * non gérées, avec un contexte JSON exploitable par un agrégateur de logs.
 */
class LogSlowRequests
{
    public function handle(Request $request, Closure $next, int $seuilMs = 1000): Response
    {
        $debut = microtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            Log::error('http.exception', [
                'method' => $request->method(),
                'path' => $request->path(),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'user_id' => $request->user()?->getAuthIdentifier(),
            ]);

            throw $exception;
        }

        $duree = (int) round((microtime(true) - $debut) * 1000);

        if ($duree >= $seuilMs) {
            Log::warning('http.slow', [
                'method' => $request->method(),
                'path' => $request->path(),
                'status' => $response->getStatusCode(),
                'duration_ms' => $duree,
                'user_id' => $request->user()?->getAuthIdentifier(),
            ]);
        }

        return $response;
    }
}
