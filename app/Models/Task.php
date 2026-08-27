<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_TODO = 'todo';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_DONE = 'done';

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';
    public const PRIORITY_CRITICAL = 'critical';

    public const TYPE_MANUAL = 'manual';
    public const TYPE_AUTO_LOG = 'auto_log';
    public const TYPE_ERROR = 'error';

    protected $fillable = [
        'title',
        'description',
        'status',
        'priority',
        'type',
        'url',
        'source',
        'error_trace',
        'payload_data',
        'assigned_to',
        'created_by',
        'resolved_at',
    ];

    protected $casts = [
        'error_trace' => 'array',
        'payload_data' => 'array',
        'resolved_at' => 'datetime',
    ];

    /**
     * Relationship: Developer assigned to task.
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Relationship: User who created the task (if manual).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Boot model events for automated workflow triggers.
     */
    protected static function booted(): void
    {
        static::updating(function (Task $task) {
            // Auto-Status Update: When an Error Task in 'todo' is assigned to a user,
            // shift status automatically to 'in_progress'.
            if ($task->isDirty('assigned_to') && $task->assigned_to !== null) {
                if ($task->type === self::TYPE_ERROR && $task->status === self::STATUS_TODO) {
                    $task->status = self::STATUS_IN_PROGRESS;
                }
            }

            // Auto-record resolved_at timestamp when marked as done
            if ($task->isDirty('status') && $task->status === self::STATUS_DONE && is_null($task->resolved_at)) {
                $task->resolved_at = now();
            }
        });
    }

    /**
     * Assign a user and trigger workflow status change.
     */
    public function assignTo(int|User $user): self
    {
        $userId = $user instanceof User ? $user->id : $user;
        $this->assigned_to = $userId;

        if ($this->type === self::TYPE_ERROR && $this->status === self::STATUS_TODO) {
            $this->status = self::STATUS_IN_PROGRESS;
        }

        $this->save();
        return $this;
    }

    /**
     * Mark task status.
     */
    public function updateStatus(string $status): self
    {
        $this->status = $status;
        if ($status === self::STATUS_DONE && is_null($this->resolved_at)) {
            $this->resolved_at = now();
        }
        $this->save();
        return $this;
    }

    /**
     * Scope for filtering by type.
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Scope for filtering error tasks.
     */
    public function scopeErrors(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_ERROR);
    }

    /**
     * Scope for filtering automated operational logs.
     */
    public function scopeAutoLogs(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_AUTO_LOG);
    }

    /**
     * Scope for filtering by priority.
     */
    public function scopeByPriority(Builder $query, string $priority): Builder
    {
        return $query->where('priority', $priority);
    }

    /**
     * Scope for filtering by status.
     */
    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
