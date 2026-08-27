<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
if (file_exists(__DIR__.'/../vendor/autoload.php')) {
    require __DIR__.'/../vendor/autoload.php';
} else {
    die('<h1>Server Setup Error</h1><p>The <code>vendor/</code> directory is missing. Please verify the complete <code>vendor/</code> folder is uploaded.</p>');
}

// Bootstrap Laravel and handle the request...
try {
    (require_once __DIR__.'/../bootstrap/app.php')
        ->handleRequest(Request::capture());
} catch (\Throwable $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html><head><title>TaskPulse CRM Error</title><style>body{font-family:sans-serif;background:#0B163D;color:#FFF;padding:40px;}pre{background:#070F2B;padding:16px;border-radius:8px;color:#FCA5A5;overflow:auto;}</style></head><body>';
    echo '<h2>⚠️ TaskPulse CRM - Application Bootstrap Error</h2>';
    echo '<p><strong>Message:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p><strong>File:</strong> ' . htmlspecialchars($e->getFile()) . ':' . $e->getLine() . '</p>';
    echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    echo '<p><a href="/health.php" style="color:#93C5FD;">Run Server Diagnostics (/health.php)</a> | <a href="/deploy.php?token=taskpulse2026" style="color:#93C5FD;">Run Deployment Helper (/deploy.php)</a></p>';
    echo '</body></html>';
}
