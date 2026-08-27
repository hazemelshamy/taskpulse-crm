<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Events\TaskUpdatedEvent;
use App\Models\Task;
use App\Models\User;
use App\Notifications\CriticalErrorNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class ProcessWordPressWebhookJob implements ShouldQueue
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
     * The raw webhook payload array.
     *
     * @var array<string, mixed>
     */
    public array $payload;

    /**
     * The source client IP address.
     */
    public ?string $sourceIp;

    /**
     * Create a new job instance.
     *
     * @param array<string, mixed> $payload
     */
    public function __construct(array $payload, ?string $sourceIp = null)
    {
        $this->payload = $payload;
        $this->sourceIp = $sourceIp;
    }

    /**
     * Execute the queued webhook ingestion job.
     */
    public function handle(): void
    {
        $data = $this->payload;
        $eventType = strtolower((string) ($data['event_type'] ?? 'unknown'));

        // 1. Determine task classification (error vs operational log)
        $isError = $this->isErrorEvent($eventType, $data);
        $type = $data['type'] ?? ($isError ? Task::TYPE_ERROR : Task::TYPE_AUTO_LOG);

        // Operational tasks default to 'done' for analytical log archiving.
        // Errors default to 'todo' for immediate triage.
        $status = ($type === Task::TYPE_AUTO_LOG) ? Task::STATUS_DONE : Task::STATUS_TODO;

        // Auto-assign priority based on severity
        $priority = $data['priority'] ?? $this->determinePriority($eventType, $isError, $data);

        // Generate descriptive title
        $title = $data['title'] ?? $this->generateTitle($eventType, $data, $isError);

        // Parse error trace if present
        $errorTrace = $this->formatErrorTrace($data['error_trace'] ?? null);

        // 2. User Resolution / Dynamic Auto-Registration
        $payloadData = is_array($data['payload_data'] ?? null) ? $data['payload_data'] : [];
        $userEmail = $payloadData['user_email'] ?? ($payloadData['email'] ?? null);
        $userName = $payloadData['user_name'] ?? ($payloadData['modified_by'] ?? ($payloadData['user'] ?? null));
        $userAvatar = $payloadData['user_avatar'] ?? null;
        $userRole = $payloadData['user_role'] ?? 'team_member';

        $assignedUser = null;
        if (!empty($userEmail)) {
            $assignedUser = User::firstOrCreate(
                ['email' => $userEmail],
                [
                    'name'     => $userName ?: explode('@', $userEmail)[0],
                    'password' => Hash::make('TaskPulse@' . date('Y')),
                    'role'     => $userRole,
                    'avatar'   => $userAvatar,
                ]
            );
        } elseif (!empty($userName) && strtolower($userName) !== 'unknown' && strtolower($userName) !== 'system') {
            $generatedEmail = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '.', trim($userName))) . '@example.com';
            $assignedUser = User::firstOrCreate(
                ['name' => $userName],
                [
                    'email'    => $generatedEmail,
                    'password' => Hash::make('TaskPulse@' . date('Y')),
                    'role'     => $userRole,
                    'avatar'   => $userAvatar,
                ]
            );
        }

        $assignedUserId = $assignedUser?->id;

        // 3. Deduplication Pipeline
        if ($isError) {
            // Deduplication for active errors: refresh existing without bloating DB
            $existingError = Task::where('type', Task::TYPE_ERROR)
                ->where('status', '!=', Task::STATUS_DONE)
                ->where('title', $title)
                ->first();

            if ($existingError) {
                $existingError->touch();
                Log::info("ProcessWordPressWebhookJob: Deduplicated existing active error Task #{$existingError->id}.");
                try {
                    broadcast(new TaskUpdatedEvent($existingError, 'updated'));
                } catch (\Throwable $e) {}
                return;
            }
        } else {
            // Deduplication for auto-logs within 5 minutes
            $recentLog = Task::where('type', Task::TYPE_AUTO_LOG)
                ->where('title', $title)
                ->where('created_at', '>=', now()->subMinutes(5))
                ->first();

            if ($recentLog) {
                Log::info("ProcessWordPressWebhookJob: Duplicate auto-log within 5m ignored.");
                return;
            }
        }

        // 4. Persistence
        $task = Task::create([
            'title'        => $title,
            'description'  => $data['description'] ?? ($isError ? 'Automated exception report from WordPress website.' : 'Automated operational activity log.'),
            'status'       => $status,
            'priority'     => $priority,
            'type'         => $type,
            'url'          => $data['source_url'] ?? null,
            'source'       => $data['source'] ?? 'wp_web',
            'error_trace'  => $errorTrace,
            'payload_data' => $payloadData,
            'assigned_to'  => $assignedUserId,
            'created_by'   => $assignedUserId,
            'resolved_at'  => ($status === Task::STATUS_DONE) ? now() : null,
        ]);

        $task->load(['assignee:id,name,email,avatar,role', 'creator:id,name,email']);

        Log::info("ProcessWordPressWebhookJob: Ingested Task #{$task->id} [{$type} - {$priority}] for event '{$eventType}' (Assignee: " . ($assignedUser?->name ?? 'Unassigned') . ")");

        // 5. Critical Error Alert Dispatch
        if ($priority === Task::PRIORITY_CRITICAL && $type === Task::TYPE_ERROR) {
            try {
                $leadUsers = User::whereIn('role', ['admin', 'lead_developer'])->get();
                if ($leadUsers->isNotEmpty()) {
                    Notification::send($leadUsers, new CriticalErrorNotification($task));
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to dispatch critical notification email: " . $e->getMessage());
            }
        }

        // 6. Real-Time Multi-User Collaboration Broadcast
        try {
            broadcast(new TaskUpdatedEvent($task, 'created'));
        } catch (\Throwable $e) {
            Log::debug("Broadcast skipped or offline: " . $e->getMessage());
        }
    }

    /**
     * Handle job failure (dead-letter logging).
     */
    public function failed(\Throwable $exception): void
    {
        Log::critical("ProcessWordPressWebhookJob permanently failed to ingest payload.", [
            'payload'   => $this->payload,
            'source_ip' => $this->sourceIp,
            'exception' => $exception->getMessage(),
            'trace'     => $exception->getTraceAsString(),
        ]);
    }

    private function isErrorEvent(string $eventType, array $data): bool
    {
        if (isset($data['error_trace']) && !empty($data['error_trace'])) {
            return true;
        }

        $errorKeywords = ['error', 'exception', 'fatal', 'failed', 'failure', 'die', 'warning', '500', '502', '503'];
        foreach ($errorKeywords as $keyword) {
            if (str_contains($eventType, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function determinePriority(string $eventType, bool $isError, array $data): string
    {
        if ($isError) {
            if (str_contains($eventType, 'fatal') || str_contains($eventType, 'uncaught') || str_contains($eventType, 'critical')) {
                return Task::PRIORITY_CRITICAL;
            }
            if (str_contains($eventType, '500') || str_contains($eventType, 'wp_die')) {
                return Task::PRIORITY_HIGH;
            }
            return Task::PRIORITY_MEDIUM;
        }

        if (str_contains($eventType, 'price') || str_contains($eventType, 'published') || str_contains($eventType, 'menu')) {
            return Task::PRIORITY_MEDIUM;
        }

        return Task::PRIORITY_LOW;
    }

    private function generateTitle(string $eventType, array $data, bool $isError): string
    {
        $prefix = $isError ? '[Error]' : '[Auto Log]';
        $sourceUrl = $data['source_url'] ?? '';
        $urlPath = $sourceUrl ? parse_url($sourceUrl, PHP_URL_PATH) : '';

        $cleanEvent = ucwords(str_replace(['_', '-'], ' ', $eventType));

        if ($urlPath) {
            return "{$prefix} {$cleanEvent} on {$urlPath}";
        }

        return "{$prefix} {$cleanEvent}";
    }

    private function formatErrorTrace(mixed $trace): ?array
    {
        if (empty($trace)) {
            return null;
        }

        if (is_array($trace)) {
            return $trace;
        }

        if (is_string($trace)) {
            $decoded = json_decode($trace, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }

            return ['raw_trace' => $trace];
        }

        return ['raw_trace' => (string) $trace];
    }
}
