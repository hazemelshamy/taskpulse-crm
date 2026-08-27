<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\WebhookPayloadRequest;
use App\Jobs\ProcessWordPressWebhookJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    /**
     * Test ping endpoint for WordPress plugin connection diagnostics.
     */
    public function ping(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => 'TaskPulse CRM API connection verified successfully.',
            'server_time' => now()->toIso8601String(),
            'version' => '1.2.0',
            'queue_driver' => config('queue.default'),
            'realtime' => [
                'broadcaster' => config('broadcasting.default'),
                'channel' => 'tasks-board',
            ]
        ], 200);
    }

    /**
     * Ingest webhook payloads from WordPress website into the asynchronous queue pipeline.
     * 
     * Responds immediately with HTTP 202 (Accepted) to guarantee non-blocking execution.
     */
    public function handle(WebhookPayloadRequest $request): JsonResponse
    {
        $payload = $request->validated();
        $sourceIp = $request->ip();

        // Dispatch asynchronous queued ingestion job with 3-tier exponential retry backoff
        ProcessWordPressWebhookJob::dispatch($payload, $sourceIp);

        return response()->json([
            'status' => 'queued',
            'message' => 'Webhook received and queued for asynchronous processing.',
            'event_type' => $payload['event_type'] ?? 'unknown',
            'queued_at' => now()->toIso8601String(),
        ], 202);
    }
}
