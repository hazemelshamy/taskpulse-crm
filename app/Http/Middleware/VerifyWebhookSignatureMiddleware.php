<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebhookSignatureMiddleware
{
    /**
     * Maximum allowed request age / clock drift in seconds (5 minutes).
     */
    private const MAX_DRIFT_SECONDS = 300;

    /**
     * Handle an incoming request and verify the HMAC-SHA256 signature and timestamp.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.wordpress.webhook_secret', env('WP_WEBHOOK_SECRET', ''));

        // If secret is explicitly configured, enforce strict HMAC-SHA256 signature & replay attack verification
        if (!empty($secret)) {
            $timestampHeader = $request->header('X-Request-Timestamp');
            $signatureHeader = $request->header('X-Signature-SHA256') 
                ?? $request->header('X-TaskPulse-Signature') ?? $request->header('X-Signature') 
                ?? $request->header('X-Hub-Signature-256');

            // 1. Replay Attack & Timestamp Expiration Check
            if (empty($timestampHeader) || !is_numeric($timestampHeader)) {
                Log::warning('Webhook rejected: Missing or invalid X-Request-Timestamp header.', [
                    'ip' => $request->ip(),
                    'path' => $request->path(),
                ]);

                return new JsonResponse([
                    'status' => 'error',
                    'code' => 401,
                    'message' => 'Missing or invalid X-Request-Timestamp header.',
                ], 401);
            }

            $timestamp = (int) $timestampHeader;
            $currentTime = time();
            $age = abs($currentTime - $timestamp);

            if ($age > self::MAX_DRIFT_SECONDS) {
                Log::warning('Webhook rejected: Request timestamp expired (Replay attack defense).', [
                    'ip' => $request->ip(),
                    'timestamp' => $timestamp,
                    'current_time' => $currentTime,
                    'drift_seconds' => $age,
                ]);

                return new JsonResponse([
                    'status' => 'error',
                    'code' => 401,
                    'message' => "Webhook timestamp expired. Request age ({$age}s) exceeds maximum allowed drift of " . self::MAX_DRIFT_SECONDS . "s.",
                ], 401);
            }

            // 2. HMAC-SHA256 Signature Verification
            if (empty($signatureHeader)) {
                Log::warning('Webhook rejected: Missing X-Signature-SHA256 header.', [
                    'ip' => $request->ip(),
                ]);

                return new JsonResponse([
                    'status' => 'error',
                    'code' => 403,
                    'message' => 'Missing X-Signature-SHA256 authentication header.',
                ], 403);
            }

            // Strip optional prefix like "sha256=" if present
            $providedSignature = str_starts_with($signatureHeader, 'sha256=')
                ? substr($signatureHeader, 7)
                : $signatureHeader;

            $rawPayload = $request->getContent();
            $computedSignature = hash_hmac('sha256', $rawPayload, $secret);

            if (!hash_equals($computedSignature, $providedSignature)) {
                Log::warning('Webhook rejected: HMAC-SHA256 signature mismatch.', [
                    'ip' => $request->ip(),
                    'provided_signature' => substr($providedSignature, 0, 10) . '...',
                ]);

                return new JsonResponse([
                    'status' => 'error',
                    'code' => 403,
                    'message' => 'HMAC-SHA256 signature verification failed.',
                ], 403);
            }
        }

        return $next($request);
    }
}
