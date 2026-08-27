<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_ingest_operational_event_as_done_auto_log(): void
    {
        $payload = [
            'event_type' => 'property_price_updated',
            'source_url' => 'https://example.com/properties/villa-99',
            'title' => 'Villa 99 price changed',
            'description' => 'Price updated to 12,000,000 EGP',
            'payload_data' => ['property_id' => 99, 'new_price' => 12000000],
        ];

        $response = $this->postJson('/api/v1/webhooks/wordpress', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'task' => [
                    'type' => Task::TYPE_AUTO_LOG,
                    'status' => Task::STATUS_DONE,
                ]
            ]);

        $this->assertDatabaseHas('tasks', [
            'url' => 'https://example.com/properties/villa-99',
            'type' => Task::TYPE_AUTO_LOG,
            'status' => Task::STATUS_DONE,
        ]);
    }

    public function test_can_ingest_website_exception_as_todo_error_with_high_priority(): void
    {
        $payload = [
            'event_type' => 'uncaught_exception',
            'source_url' => 'https://example.com/checkout',
            'description' => 'Payment gateway connection reset by peer',
            'error_trace' => [
                'exception_class' => 'GuzzleHttp\\Exception\\ConnectException',
                'file' => '/wp-content/plugins/custom-gateway/client.php',
                'line' => 77,
            ]
        ];

        $response = $this->postJson('/api/v1/webhooks/wordpress', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'task' => [
                    'type' => Task::TYPE_ERROR,
                    'status' => Task::STATUS_TODO,
                    'priority' => Task::PRIORITY_HIGH,
                ]
            ]);

        $this->assertDatabaseHas('tasks', [
            'type' => Task::TYPE_ERROR,
            'status' => Task::STATUS_TODO,
        ]);
    }

    public function test_assigning_error_task_automatically_moves_it_to_in_progress(): void
    {
        $user = User::factory()->create();

        $task = Task::create([
            'title' => 'Critical Memory Exhaustion',
            'status' => Task::STATUS_TODO,
            'type' => Task::TYPE_ERROR,
            'priority' => Task::PRIORITY_CRITICAL,
        ]);

        $this->assertEquals(Task::STATUS_TODO, $task->status);

        // Assign user
        $response = $this->patchJson("/api/v1/tasks/{$task->id}/assign", [
            'user_id' => $user->id,
        ]);

        $response->assertStatus(200);
        $task->refresh();

        $this->assertEquals($user->id, $task->assigned_to);
        $this->assertEquals(Task::STATUS_IN_PROGRESS, $task->status);
    }
}
