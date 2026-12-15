<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyMiddleware
{
    /**
     * Handle an incoming request and enforce idempotency on state-mutating requests.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only apply idempotency to mutating HTTP methods
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $idempotencyKey = $request->header('Idempotency-Key') ?? $request->header('X-Idempotency-Key');

        // If no idempotency key was supplied, proceed normally
        if (empty($idempotencyKey)) {
            return $next($request);
        }

        $cacheKey = 'idempotency:' . md5((string)$request->user()?->id . ':' . $idempotencyKey);

        // Check if an existing response was cached for this key
        $cached = Cache::get($cacheKey);
        if ($cached !== null) {
            if ($cached === 'processing') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'هذه العملية قيد المعالجة حالياً. يرجى الانتظار لتفادي التكرار.',
                ], 409);
            }

            if (is_array($cached)) {
                return response()->json(
                    $cached['body'],
                    $cached['status'],
                    array_merge($cached['headers'] ?? [], ['X-Idempotent-Replay' => 'true'])
                );
            }
        }

        // Mark request as processing (lock for 60 seconds)
        Cache::put($cacheKey, 'processing', 60);

        try {
            $response = $next($request);

            // Cache 2xx and 4xx responses for 24 hours
            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 500) {
                $body = json_decode($response->getContent(), true) ?? $response->getContent();
                Cache::put($cacheKey, [
                    'status' => $response->getStatusCode(),
                    'body' => $body,
                    'headers' => [
                        'Content-Type' => 'application/json',
                    ],
                ], 86400);
            } else {
                // Remove lock on 5xx server errors so client can safely retry
                Cache::forget($cacheKey);
            }

            return $response;
        } catch (\Throwable $e) {
            Cache::forget($cacheKey);
            throw $e;
        }
    }
}
