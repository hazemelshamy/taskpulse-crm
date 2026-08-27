<?php

namespace Tests\Unit;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_model_casts_error_trace_and_payload_data(): void
    {
        $task = Task::create([
            'title' => 'Test trace JSON',
            'type' => Task::TYPE_ERROR,
            'error_trace' => ['code' => 500, 'msg' => 'Fatal Error'],
            'payload_data' => ['key' => 'value'],
        ]);

        $this->assertIsArray($task->error_trace);
        $this->assertEquals(500, $task->error_trace['code']);
        $this->assertIsArray($task->payload_data);
    }

    public function test_retention_prune_filters_only_completed_auto_logs(): void
    {
        // 1. Old auto_log (Done) -> should be eligible
        $oldAutoLog = Task::create([
            'title' => 'Old Property Update',
            'type' => Task::TYPE_AUTO_LOG,
            'status' => Task::STATUS_DONE,
            'created_at' => now()->subDays(200),
        ]);

        // 2. Old Error (Done) -> should NOT be pruned (keep error history)
        $oldError = Task::create([
            'title' => 'Old Fatal Error',
            'type' => Task::TYPE_ERROR,
            'status' => Task::STATUS_DONE,
            'created_at' => now()->subDays(200),
        ]);

        // 3. Recent auto_log (Done) -> should NOT be pruned
        $recentAutoLog = Task::create([
            'title' => 'Recent Property Update',
            'type' => Task::TYPE_AUTO_LOG,
            'status' => Task::STATUS_DONE,
            'created_at' => now()->subDays(30),
        ]);

        $this->artisan('tasks:prune-logs --days=180 --force')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('tasks', ['id' => $oldAutoLog->id]);
        $this->assertDatabaseHas('tasks', ['id' => $oldError->id]);
        $this->assertDatabaseHas('tasks', ['id' => $recentAutoLog->id]);
    }
}
