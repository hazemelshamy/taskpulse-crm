<?php

declare(strict_types=1);

namespace App\Events;

use App\Jobs\SyncTaskStatusToWordPressJob;
use App\Models\Task;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskStatusUpdated
{
    use Dispatchable, SerializesModels;

    /**
     * The updated task instance.
     */
    public Task $task;

    /**
     * The previous status before update.
     */
    public ?string $previousStatus;

    /**
     * Create a new event instance.
     */
    public function __construct(Task $task, ?string $previousStatus = null)
    {
        $this->task = $task;
        $this->previousStatus = $previousStatus;

        // Auto-dispatch two-way sync job to WordPress
        SyncTaskStatusToWordPressJob::dispatch($this->task);
    }
}
