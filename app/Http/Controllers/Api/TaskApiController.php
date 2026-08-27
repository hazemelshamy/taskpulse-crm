<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskApiController extends Controller
{
    /**
     * Get list of tasks with filters and stats summary.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Task::with(['assignee:id,name,email,avatar,role', 'creator:id,name,email'])
            ->latest('created_at');

        // Filter by Priority
        if ($request->filled('priority') && $request->priority !== 'all') {
            $query->where('priority', $request->priority);
        }

        // Filter by Type
        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        // Filter by Status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by Assignee
        if ($request->filled('assigned_to') && $request->assigned_to !== 'all') {
            if ($request->assigned_to === 'unassigned') {
                $query->whereNull('assigned_to');
            } else {
                $query->where('assigned_to', $request->assigned_to);
            }
        }

        // Search in title, description, or URL
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('url', 'like', "%{$search}%");
            });
        }

        $tasks = $query->get();

        // Calculate KPI metrics
        $metrics = [
            'total_tasks' => Task::count(),
            'todo_count' => Task::where('status', Task::STATUS_TODO)->count(),
            'in_progress_count' => Task::where('status', Task::STATUS_IN_PROGRESS)->count(),
            'done_count' => Task::where('status', Task::STATUS_DONE)->count(),
            'critical_errors_count' => Task::where('type', Task::TYPE_ERROR)->where('priority', Task::PRIORITY_CRITICAL)->where('status', '!=', Task::STATUS_DONE)->count(),
            'high_errors_count' => Task::where('type', Task::TYPE_ERROR)->where('priority', Task::PRIORITY_HIGH)->where('status', '!=', Task::STATUS_DONE)->count(),
            'auto_logs_today_count' => Task::where('type', Task::TYPE_AUTO_LOG)->whereDate('created_at', today())->count(),
        ];

        return response()->json([
            'tasks' => $tasks,
            'metrics' => $metrics,
        ]);
    }

    /**
     * Create a manual task.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'in:todo,in_progress,done'],
            'priority' => ['nullable', 'in:low,medium,high,critical'],
            'type' => ['nullable', 'in:manual,auto_log,error'],
            'url' => ['nullable', 'string', 'max:500'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $task = Task::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'] ?? Task::STATUS_TODO,
            'priority' => $validated['priority'] ?? Task::PRIORITY_MEDIUM,
            'type' => $validated['type'] ?? Task::TYPE_MANUAL,
            'url' => $validated['url'] ?? null,
            'source' => 'crm_manual',
            'assigned_to' => $validated['assigned_to'] ?? null,
            'created_by' => $request->user()?->id,
            'resolved_at' => ($validated['status'] ?? '') === Task::STATUS_DONE ? now() : null,
        ]);

        $task->load(['assignee', 'creator']);

        try {
            broadcast(new \App\Events\TaskUpdatedEvent($task, 'created'));
        } catch (\Throwable $e) {}

        return response()->json([
            'status' => 'success',
            'message' => 'Task created successfully.',
            'task' => $task,
        ], 201);
    }

    /**
     * Get single task details.
     */
    public function show(Task $task): JsonResponse
    {
        $task->load(['assignee', 'creator']);
        return response()->json(['task' => $task]);
    }

    /**
     * Update task status (Drag & Drop handler).
     */
    public function updateStatus(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:todo,in_progress,done'],
        ]);

        $previousStatus = $task->status;
        $task->updateStatus($validated['status']);
        $task->load(['assignee:id,name,email,avatar,role', 'creator:id,name,email']);

        // Fire two-way sync event to WordPress
        try {
            event(new \App\Events\TaskStatusUpdated($task, $previousStatus));
        } catch (\Throwable $e) {}

        // Broadcast real-time update to all collaborative dashboards
        try {
            broadcast(new \App\Events\TaskUpdatedEvent($task, 'status_changed'));
        } catch (\Throwable $e) {}

        return response()->json([
            'status' => 'success',
            'message' => "Task status changed to {$task->status}.",
            'task' => $task,
        ]);
    }

    /**
     * Assign user to task (triggers auto-status workflow if error task in 'todo').
     */
    public function assignUser(Request $request, Task $task): JsonResponse
    {
        $userId = $request->input('user_id');
        if (empty($userId) || $userId === 'unassigned' || $userId === 'null') {
            $userId = null;
        } else {
            $userId = (int) $userId;
            if (!User::where('id', $userId)->exists()) {
                $userId = null;
            }
        }

        $task->assigned_to = $userId;
        
        // Auto-Status Workflow Rule:
        // When an Error Task is opened and assigned to a user, its status automatically shifts to In Progress.
        if ($userId && $task->type === Task::TYPE_ERROR && $task->status === Task::STATUS_TODO) {
            $task->status = Task::STATUS_IN_PROGRESS;
        }

        $task->save();
        $task->load(['assignee:id,name,email,avatar,role', 'creator:id,name,email']);

        // Broadcast real-time assignment update
        try {
            broadcast(new \App\Events\TaskUpdatedEvent($task, 'assigned'));
        } catch (\Throwable $e) {}

        return response()->json([
            'status' => 'success',
            'message' => 'Task assignment updated.',
            'task' => $task,
        ]);
    }

    /**
     * Delete a task.
     */
    public function destroy(Task $task): JsonResponse
    {
        $taskId = $task->id;
        $task->delete();

        // Broadcast real-time deletion
        try {
            broadcast(new \App\Events\TaskUpdatedEvent(['id' => $taskId], 'deleted'));
        } catch (\Throwable $e) {}

        return response()->json([
            'status' => 'success',
            'message' => 'Task removed successfully.',
            'task_id' => $taskId,
        ]);
    }

    /**
     * Get list of developers/team members for assignee dropdowns.
     */
    public function teamMembers(): JsonResponse
    {
        $users = User::select('id', 'name', 'email', 'avatar', 'role')->get();
        return response()->json(['users' => $users]);
    }

    /**
     * Reset and clear all tasks from the database (delete dummy/default data).
     */
    public function resetTasks(): JsonResponse
    {
        Task::query()->delete();
        return response()->json([
            'status' => 'success',
            'message' => 'All tasks deleted successfully. Database is now reset.',
        ]);
    }

    /**
     * Sync users from WordPress website into the CRM users table.
     */
    public function syncWordPressUsers(Request $request): JsonResponse
    {
        $usersData = $request->input('users', []);

        // If users array was not provided directly in request, fetch from WordPress REST API
        if (empty($usersData)) {
            $wpApiUrl = $request->input('wp_url', 'https://example.com') . '/wp-json/wp/v2/users?per_page=100';
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(10)->withoutVerifying()->get($wpApiUrl);
                if ($response->successful()) {
                    $rawUsers = $response->json();
                    foreach ($rawUsers as $u) {
                        $usersData[] = [
                            'name'   => $u['name'] ?? 'WP User',
                            'email'  => $u['email'] ?? ($u['slug'] ?? 'user') . '@example.com',
                            'role'   => 'team_member',
                            'avatar' => $u['avatar_urls']['96'] ?? ($u['avatar_urls']['48'] ?? null),
                        ];
                    }
                }
            } catch (\Throwable $e) {
                // If remote fetch failed, log notice
                \Illuminate\Support\Facades\Log::warning('WordPress REST user fetch failed: ' . $e->getMessage());
            }
        }

        $syncedCount = 0;
        foreach ($usersData as $userData) {
            if (empty($userData['email']) && empty($userData['name'])) {
                continue;
            }

            $email = $userData['email'] ?? strtolower(str_replace(' ', '.', $userData['name'])) . '@example.com';
            $name = $userData['name'] ?? explode('@', $email)[0];
            $role = $userData['role'] ?? 'team_member';
            $avatar = $userData['avatar'] ?? null;

            User::updateOrCreate(
                ['email' => $email],
                [
                    'name'     => $name,
                    'password' => \Illuminate\Support\Facades\Hash::make('TaskPulse@' . date('Y')),
                    'role'     => $role,
                    'avatar'   => $avatar,
                ]
            );
            $syncedCount++;
        }

        $allUsers = User::select('id', 'name', 'email', 'avatar', 'role')->get();

        return response()->json([
            'status'  => 'success',
            'message' => "Synced {$syncedCount} users from WordPress successfully.",
            'count'   => $syncedCount,
            'users'   => $allUsers,
        ]);
    }
}
