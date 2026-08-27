<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Task;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskUpdatedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The task instance or task payload array.
     */
    public Task|array $task;

    /**
     * The specific action type (created, updated, status_changed, assigned, deleted).
     */
    public string $action;

    /**
     * Create a new event instance.
     */
    public function __construct(Task|array $task, string $action = 'updated')
    {
        $this->task = $task;
        $this->action = $action;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('tasks-board'),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'TaskUpdatedEvent';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        if (is_array($this->task)) {
            return [
                'action' => $this->action,
                'task' => $this->task,
                'broadcast_time' => now()->toIso8601String(),
            ];
        }

        $this->task->loadMissing(['assignee:id,name,email,avatar,role', 'creator:id,name,email']);

        return [
            'action' => $this->action,
            'task' => [
                'id' => $this->task->id,
                'title' => $this->task->title,
                'description' => $this->task->description,
                'status' => $this->task->status,
                'priority' => $this->task->priority,
                'type' => $this->task->type,
                'url' => $this->task->url,
                'source' => $this->task->source,
                'error_trace' => $this->task->error_trace,
                'payload_data' => $this->task->payload_data,
                'assigned_to' => $this->task->assigned_to,
                'created_by' => $this->task->created_by,
                'resolved_at' => $this->task->resolved_at?->toIso8601String(),
                'created_at' => $this->task->created_at?->toIso8601String(),
                'updated_at' => $this->task->updated_at?->toIso8601String(),
                'assignee' => $this->task->assignee ? [
                    'id' => $this->task->assignee->id,
                    'name' => $this->task->assignee->name,
                    'email' => $this->task->assignee->email,
                    'avatar' => $this->task->assignee->avatar_url ?? $this->task->assignee->avatar,
                    'role' => $this->task->assignee->role,
                ] : null,
                'creator' => $this->task->creator ? [
                    'id' => $this->task->creator->id,
                    'name' => $this->task->creator->name,
                    'email' => $this->task->creator->email,
                ] : null,
            ],
            'broadcast_time' => now()->toIso8601String(),
        ];
    }
}
