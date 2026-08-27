<?php

use App\Http\Controllers\Api\TaskApiController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Health / Connection Test Ping (WordPress Plugin Diagnostics)
Route::get('/v1/webhooks/ping', [WebhookController::class, 'ping']);
Route::get('/webhooks/ping', [WebhookController::class, 'ping']);

// Webhook Ingestion Routes (From WordPress Website with HMAC-SHA256 & Replay Attack Defense)
Route::middleware([\App\Http\Middleware\VerifyWebhookSignatureMiddleware::class])->group(function () {
    Route::prefix('v1/webhooks')->group(function () {
        Route::post('/wordpress', [WebhookController::class, 'handle']);
        Route::post('/taskpulse', [WebhookController::class, 'handle']);
    });
    Route::prefix('webhooks')->group(function () {
        Route::post('/wordpress', [WebhookController::class, 'handle']);
        Route::post('/taskpulse', [WebhookController::class, 'handle']);
    });
});

// Authenticated / Sanctum Protected CRM API Routes (v1 prefix)
Route::prefix('v1')->group(function () {
    Route::get('/tasks', [TaskApiController::class, 'index']);
    Route::post('/tasks', [TaskApiController::class, 'store']);
    Route::get('/tasks/{task}', [TaskApiController::class, 'show']);
    Route::patch('/tasks/{task}/status', [TaskApiController::class, 'updateStatus']);
    Route::patch('/tasks/{task}/assign', [TaskApiController::class, 'assignUser']);
    Route::delete('/tasks/{task}', [TaskApiController::class, 'destroy']);
    Route::post('/tasks/reset', [TaskApiController::class, 'resetTasks']);
    Route::get('/team-members', [TaskApiController::class, 'teamMembers']);
    Route::post('/sync/wordpress-users', [TaskApiController::class, 'syncWordPressUsers']);
});

// Root API aliases without v1 prefix
Route::get('/tasks', [TaskApiController::class, 'index']);
Route::post('/tasks', [TaskApiController::class, 'store']);
Route::get('/tasks/{task}', [TaskApiController::class, 'show']);
Route::patch('/tasks/{task}/status', [TaskApiController::class, 'updateStatus']);
Route::patch('/tasks/{task}/assign', [TaskApiController::class, 'assignUser']);
Route::delete('/tasks/{task}', [TaskApiController::class, 'destroy']);
Route::post('/tasks/reset', [TaskApiController::class, 'resetTasks']);
Route::get('/team-members', [TaskApiController::class, 'teamMembers']);
Route::post('/sync/wordpress-users', [TaskApiController::class, 'syncWordPressUsers']);
