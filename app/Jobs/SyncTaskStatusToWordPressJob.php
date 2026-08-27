<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncTaskStatusToWordPressJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * 3-tier exponential backoff retry intervals in seconds.
     */
    public array $backoff = [5, 30, 120];

    /**
     * The task instance.
     */
    public Task $task;

    /**
     * Create a new job instance.
     */
    public function __construct(Task $task)
    {
        $this->task = $task;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $wpBaseUrl = (string) config('services.wordpress.api_url', env('WP_SITE_URL', 'https://example.com'));
        $secret = (string) config('services.wordpress.webhook_secret', env('WP_WEBHOOK_SECRET', 'taskpulse-webhook-secret-key-2026'));

        if (empty($wpBaseUrl)) {
            Log::info("SyncTaskStatusToWordPressJob skipped: WP_SITE_URL not configured.");
            return;
        }

        $this->task->loadMissing('assignee');

        // Extract associated WordPress post ID if stored in payload data
        $payloadData = is_array($this->task->payload_data) ? $this->task->payload_data : [];
        $externalPostId = $payloadData['post_id'] ?? null;

        $body = [
            'task_id'          => $this->task->id,
            'external_post_id' => $externalPostId ? (int) $externalPostId : null,
            'status'           => $this->task->status,
            'priority'         => $this->task->priority,
            'title'            => $this->task->title,
            'type'             => $this->task->type,
            'resolved_at'      => $this->task->resolved_at?->toIso8601String() ?? ($this->task->status === Task::STATUS_DONE ? now()->toIso8601String() : null),
            'assignee_name'    => $this->task->assignee?->name ?? 'Unassigned',
            'assignee_email'   => $this->task->assignee?->email ?? null,
            'crm_url'          => url("/?task={$this->task->id}"),
            'synced_at'        => now()->toIso8601String(),
        ];

        $jsonBody = (string) json_encode($body);
        $timestamp = time();
        $signature = hash_hmac('sha256', $jsonBody, $secret);

        $endpoint = rtrim($wpBaseUrl, '/') . '/wp-json/wp-task-logger/v1/task-status';

        try {
            $response = Http::withHeaders([
                'X-Signature-SHA256'   => $signature,
                'X-Request-Timestamp'  => (string) $timestamp,
                'X-TaskPulse-Signature'    => $signature,
                'Content-Type'         => 'application/json',
                'Accept'               => 'application/json',
                'User-Agent'           => 'TaskPulseCRM-SyncEngine/1.0',
            ])
            ->timeout(10)
            ->withOptions(['verify' => false]) // Compatible with local/staging self-signed certs
            ->withBody($jsonBody, 'application/json')
            ->post($endpoint);

            if ($response->successful()) {
                Log::info("Task #{$this->task->id} status '{$this->task->status}' synced to WordPress successfully.", [
                    'endpoint' => $endpoint,
                    'response' => $response->json(),
                ]);
            } else {
                Log::warning("WordPress returned error on task status sync for Task #{$this->task->id}", [
                    'status_code' => $response->status(),
                    'response'    => $response->body(),
                ]);
                $this->release($this->backoff[$this->attempts() - 1] ?? 120);
            }
        } catch (\Throwable $e) {
            Log::error("Failed to connect to WordPress REST API for task status sync: " . $e->getMessage(), [
                'task_id'  => $this->task->id,
                'attempt'  => $this->attempts(),
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure (dead-letter logging).
     */
    public function failed(\Throwable $exception): void
    {
        Log::critical("SyncTaskStatusToWordPressJob permanently failed after {$this->tries} attempts for Task #{$this->task->id}.", [
            'task_id'   => $this->task->id,
            'status'    => $this->task->status,
            'exception' => $exception->getMessage(),
            'trace'     => $exception->getTraceAsString(),
        ]);
    }
}
