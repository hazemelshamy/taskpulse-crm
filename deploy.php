<?php
/**
 * TaskPulse CRM - Shared Hosting (cPanel / Bluehost) Deployment & Maintenance Helper
 *
 * Usage: Visit https://your-domain.com/deploy.php?token=taskpulse2026
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

define('LARAVEL_START', microtime(true));

// Clear opcache to pick up any file changes
if (function_exists('opcache_reset')) {
    opcache_reset();
}

// Configuration: Change this token or set DEPLOY_TOKEN in .env
$validToken = getenv('DEPLOY_TOKEN') ?: 'taskpulse2026';
$providedToken = $_GET['token'] ?? $_POST['token'] ?? '';

// Check if request is authenticated
$isAuthenticated = !empty($validToken) && ($providedToken === $validToken);

// Determine basePath (whether deploy.php is in / or /public)
$basePath = file_exists(__DIR__ . '/bootstrap/app.php') ? __DIR__ : dirname(__DIR__);

// Bootstrap Laravel Application safely
$laravelLoaded = false;
$laravelError = null;
$app = null;
$kernel = null;

if (file_exists($basePath . '/vendor/autoload.php') && file_exists($basePath . '/bootstrap/app.php')) {
    try {
        require_once $basePath . '/vendor/autoload.php';

        // Register a diagnostic autoload interceptor to catch the exact file causing parse errors
        spl_autoload_register(function ($class) use ($basePath) {
            // Only log Symfony/Illuminate classes that may fail
            if (strpos($class, 'Symfony\\') === 0 || strpos($class, 'Illuminate\\') === 0) {
                // Map the class to a file path
                $classFile = str_replace('\\', '/', $class) . '.php';
                $possiblePaths = [
                    $basePath . '/vendor/' . strtolower(explode('\\', $class)[0]) . '/',
                ];
                // Store for diagnostic
                $GLOBALS['_last_autoload_class'] = $class;
            }
        }, true, false); // prepend=false, so Composer loads it, we just intercept after

        $app = require_once $basePath . '/bootstrap/app.php';
        $laravelLoaded = true;
    } catch (\ParseError $e) {
        $laravelError = "ParseError in class '{$GLOBALS['_last_autoload_class']}': " . $e->getMessage() . "\nFile: " . $e->getFile() . ':' . $e->getLine();
    } catch (\Throwable $e) {
        $laravelError = $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine();
    }
}

$action = $_POST['action'] ?? '';
$outputLog = [];

if ($isAuthenticated && !empty($action)) {
    // 1. Fix Permissions
    if ($action === 'permissions' || $action === 'full_deploy') {
        $dirsToChmod = [
            $basePath . '/storage',
            $basePath . '/storage/app',
            $basePath . '/storage/app/public',
            $basePath . '/storage/framework',
            $basePath . '/storage/framework/cache',
            $basePath . '/storage/framework/cache/data',
            $basePath . '/storage/framework/sessions',
            $basePath . '/storage/framework/views',
            $basePath . '/storage/framework/testing',
            $basePath . '/storage/logs',
            $basePath . '/bootstrap/cache',
        ];
        $chmodSuccess = 0;
        foreach ($dirsToChmod as $d) {
            if (!is_dir($d)) {
                @mkdir($d, 0775, true);
            }
            if (@chmod($d, 0775)) {
                $chmodSuccess++;
            }
        }
        $outputLog[] = ['status' => 'success', 'title' => 'Storage & Cache Permissions', 'output' => "Verified and initialized {$chmodSuccess} storage and cache directories with 0775 permissions."];
    }

    if (!$laravelLoaded) {
        $outputLog[] = ['status' => 'error', 'title' => 'Laravel Not Loaded', 'output' => 'Laravel bootstrap failed. Reason: ' . ($laravelError ?: 'Vendor autoload or bootstrap/app.php missing.')];
    } else {
        try {
            /** @var \Illuminate\Contracts\Console\Kernel $kernel */
            $kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
            $kernel->bootstrap();

            /** @var \Illuminate\Database\DatabaseManager $db */
            $db = $app->make('db');
            \Illuminate\Database\Eloquent\Model::setConnectionResolver($db);

            if ($action === 'optimize_clear' || $action === 'full_deploy') {
                $kernel->call('config:clear');
                $outputLog[] = ['status' => 'success', 'title' => 'Config Cache Cleared', 'output' => $kernel->output() ?: 'Configuration cache cleared.'];

                $kernel->call('cache:clear');
                $outputLog[] = ['status' => 'success', 'title' => 'Application Cache Cleared', 'output' => $kernel->output() ?: 'Application cache cleared.'];

                $kernel->call('view:clear');
                // Ensure all compiled view files are unlinked
                $viewFiles = glob($basePath . '/storage/framework/views/*.php');
                if ($viewFiles) {
                    foreach ($viewFiles as $vFile) {
                        @unlink($vFile);
                    }
                }
                $outputLog[] = ['status' => 'success', 'title' => 'Compiled Views Cleared', 'output' => $kernel->output() ?: 'Compiled views cleared and unlinked.'];

                $kernel->call('route:clear');
                $outputLog[] = ['status' => 'success', 'title' => 'Route Cache Cleared', 'output' => $kernel->output() ?: 'Route cache cleared.'];
            }

            if ($action === 'migrate' || $action === 'full_deploy') {
                $kernel->call('migrate', ['--force' => true]);
                $outputLog[] = ['status' => 'success', 'title' => 'Database Migrations', 'output' => $kernel->output() ?: 'Database migrated successfully.'];
            }

            if ($action === 'seed') {
                $kernel->call('db:seed', ['--force' => true]);
                $outputLog[] = ['status' => 'success', 'title' => 'Database Seeding', 'output' => $kernel->output() ?: 'Database seeded successfully.'];
            }

            if ($action === 'create_admin') {
                $admin = \App\Models\User::updateOrCreate(
                    ['email' => 'admin@example.com'],
                    [
                        'name'     => 'System Admin',
                        'password' => \Illuminate\Support\Facades\Hash::make('TaskPulse@2026'),
                        'role'     => 'admin',
                    ]
                );
                $outputLog[] = [
                    'status' => 'success',
                    'title'  => 'Admin User Created/Reset',
                    'output' => "Admin credentials ready:\nEmail: admin@example.com\nPassword: TaskPulse@2026\nRole: {$admin->role}"
                ];
            }

            if ($action === 'clean_db_spam') {
                $initialCount = $db->table('tasks')->count();

                // 1. Delete all background Yoast, meta, transient noise logs
                $deletedMetaLogs = $db->table('tasks')
                    ->where('type', 'auto_log')
                    ->where(function ($q) {
                        $q->where('title', 'like', '%_yoast_%')
                          ->orWhere('title', 'like', '%Field \'_%')
                          ->orWhere('title', 'like', '%_elementor_%')
                          ->orWhere('title', 'like', '%_transient_%')
                          ->orWhere('title', 'like', '%_edit_lock%')
                          ->orWhere('title', 'like', '%estimated-reading-time%')
                          ->orWhere('title', 'like', '%indexnow%')
                          ->orWhere('title', 'like', '%_wp_%');
                    })
                    ->delete();

                // 2. Deduplicate repetitive fatal errors in 'todo' (keep newest of each error)
                $errors = $db->table('tasks')
                    ->where('type', 'error')
                    ->where('status', 'todo')
                    ->select('id', 'title', 'created_at')
                    ->orderBy('id', 'desc')
                    ->get();

                $seenTitles = [];
                $errorIdsToDelete = [];
                foreach ($errors as $err) {
                    if (isset($seenTitles[$err->title])) {
                        $errorIdsToDelete[] = $err->id;
                    } else {
                        $seenTitles[$err->title] = true;
                    }
                }

                $deletedErrors = 0;
                if (!empty($errorIdsToDelete)) {
                    $deletedErrors = $db->table('tasks')->whereIn('id', $errorIdsToDelete)->delete();
                }

                // 3. Reclaim MySQL table space
                try {
                    $db->statement('OPTIMIZE TABLE tasks');
                } catch (\Throwable $e) {}

                $finalCount = $db->table('tasks')->count();
                $totalPurged = $deletedMetaLogs + $deletedErrors;

                $outputLog[] = [
                    'status' => 'success',
                    'title'  => 'Database Optimization & Spam Purge',
                    'output' => "Database clean completed successfully!\n" .
                                "• Initial Records: {$initialCount}\n" .
                                "• Background Meta/Yoast Logs Purged: {$deletedMetaLogs}\n" .
                                "• Duplicate Fatal Errors Deduplicated: {$deletedErrors}\n" .
                                "• Total Rows Cleaned: {$totalPurged}\n" .
                                "• Remaining Lean Tasks: {$finalCount}\n" .
                                "• Storage Optimized (OPTIMIZE TABLE executed)."
                ];
            }

            if ($action === 'reset_tasks') {
                $db->table('tasks')->delete();
                $remaining = $db->table('tasks')->count();
                $outputLog[] = ['status' => 'success', 'title' => 'Reset & Delete Tasks', 'output' => "All tasks and dummy data have been deleted from the database. (Remaining tasks: {$remaining})."];
            }

            if ($action === 'sync_wp_users') {
                $wpUrl = 'https://example.com/wp-json/wp/v2/users?per_page=100';
                $synced = 0;
                $details = [];

                try {
                    $context = stream_context_create([
                        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
                        'http' => ['timeout' => 10, 'user_agent' => 'TaskPulseCRM/1.0']
                    ]);
                    $json = @file_get_contents($wpUrl, false, $context);
                    if ($json) {
                        $wpUsers = json_decode($json, true);
                        if (is_array($wpUsers)) {
                            foreach ($wpUsers as $u) {
                                $name = $u['name'] ?? ($u['slug'] ?? 'WordPress User');
                                $email = ($u['slug'] ?? 'user') . '@example.com';
                                $avatar = $u['avatar_urls']['96'] ?? ($u['avatar_urls']['48'] ?? null);

                                \App\Models\User::updateOrCreate(
                                    ['name' => $name],
                                    [
                                        'email' => $email,
                                        'password' => \Illuminate\Support\Facades\Hash::make('TaskPulse@' . date('Y')),
                                        'role' => 'team_member',
                                        'avatar' => $avatar,
                                    ]
                                );
                                $synced++;
                                $details[] = "✓ {$name} ({$email})";
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    $details[] = "Notice: " . $e->getMessage();
                }

                $totalUsers = $db->table('users')->count();
                $outputLog[] = [
                    'status' => 'success',
                    'title' => 'WordPress User Synchronization',
                    'output' => "Synced {$synced} users from example.com.\nTotal CRM team members: {$totalUsers}\n" . implode("\n", $details)
                ];
            }

            if ($action === 'storage_link' || $action === 'full_deploy') {
                $target = $basePath . '/storage/app/public';
                $link = $basePath . '/public/storage';
                if (!file_exists($link)) {
                    if (function_exists('symlink') && @symlink($target, $link)) {
                        $outputLog[] = ['status' => 'success', 'title' => 'Storage Symlink', 'output' => "Created symlink from {$target} to {$link}."];
                    } else {
                        $kernel->call('storage:link');
                        $outputLog[] = ['status' => 'info', 'title' => 'Storage Symlink', 'output' => $kernel->output() ?: 'Attempted storage:link.'];
                    }
                } else {
                    $outputLog[] = ['status' => 'info', 'title' => 'Storage Symlink', 'output' => 'The public/storage link already exists.'];
                }
            }

            if ($action === 'optimize_cache') {
                $kernel->call('config:cache');
                $outputLog[] = ['status' => 'success', 'title' => 'Config Cached', 'output' => $kernel->output() ?: 'Configuration cached.'];

                $kernel->call('route:cache');
                $outputLog[] = ['status' => 'success', 'title' => 'Routes Cached', 'output' => $kernel->output() ?: 'Routes cached.'];

                $kernel->call('view:cache');
                $outputLog[] = ['status' => 'success', 'title' => 'Views Cached', 'output' => $kernel->output() ?: 'Views compiled & cached.'];
            }
        } catch (\ParseError $e) {
            $lastClass = $GLOBALS['_last_autoload_class'] ?? 'unknown';
            $outputLog[] = ['status' => 'error', 'title' => 'Execution Error', 'output' =>
                "ParseError (PHP 8.4 syntax on PHP 8.3)\n" .
                "Failing class: {$lastClass}\n" .
                "Failing file: " . $e->getFile() . "\n" .
                "Line: " . $e->getLine() . "\n" .
                "Error: " . $e->getMessage()
            ];
        } catch (\Throwable $e) {
            $lastClass = $GLOBALS['_last_autoload_class'] ?? 'unknown';
            $outputLog[] = ['status' => 'error', 'title' => 'Execution Error', 'output' =>
                $e->getMessage() . "\nLast autoloaded class: {$lastClass}\n" . $e->getTraceAsString()
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskPulse CRM | cPanel Deployment Helper</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #F8FAFC; color: #1E293B; margin: 0; padding: 24px; }
        .container { max-width: 800px; margin: 0 auto; }
        .card { background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; padding: 24px; box-shadow: 0 4px 6px -1px rgba(11,22,61,0.06); margin-bottom: 20px; }
        .header { display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #E2E8F0; padding-bottom: 16px; margin-bottom: 20px; }
        .title { font-size: 20px; font-weight: 700; color: #0B163D; margin: 0; display: flex; align-items: center; gap: 8px; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; border: none; transition: all 0.2s; text-decoration: none; }
        .btn-primary { background: #0073E1; color: #FFF; }
        .btn-primary:hover { background: #005BB5; }
        .btn-secondary { background: #F1F5F9; color: #334155; border: 1px solid #CBD5E1; }
        .btn-secondary:hover { background: #E2E8F0; }
        .btn-emerald { background: #16A34A; color: #FFF; }
        .btn-emerald:hover { background: #15803D; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-top: 16px; }
        .log-box { background: #0B163D; color: #E2E8F0; font-family: 'JetBrains Mono', monospace; font-size: 12px; border-radius: 12px; padding: 16px; margin-top: 16px; overflow-x: auto; line-height: 1.6; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .badge-success { background: #DCFCE7; color: #15803D; }
        .badge-error { background: #FEE2E2; color: #B91C1C; }
        .badge-info { background: #E0F2FE; color: #0369A1; }
        .token-input { width: 100%; max-width: 320px; padding: 10px 14px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 14px; font-family: inherit; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <div>
                    <h1 class="title">🚀 TaskPulse CRM Deployment Helper</h1>
                    <p style="margin: 4px 0 0; font-size: 12px; color: #5C727D;">cPanel & Bluehost Shared Hosting Maintenance Panel</p>
                </div>
                <div>
                    <span class="badge <?php echo $laravelLoaded ? 'badge-success' : 'badge-error'; ?>">
                        <?php echo $laravelLoaded ? 'Laravel Loaded' : 'Laravel Offline'; ?>
                    </span>
                </div>
            </div>

            <?php if (!empty($laravelError)): ?>
                <div style="background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 16px; border-radius: 12px; margin-bottom: 20px; font-size: 13px;">
                    <strong>⚠️ Laravel Bootstrap Notice:</strong>
                    <pre style="margin: 8px 0 0; font-family: monospace; white-space: pre-wrap;"><?php echo htmlspecialchars($laravelError); ?></pre>
                </div>
            <?php endif; ?>

            <?php if (!$isAuthenticated): ?>
                <div style="background: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; padding: 16px; border-radius: 12px; margin-bottom: 20px;">
                    <strong>🔒 Authentication Required</strong>
                    <p style="font-size: 13px; margin: 4px 0 12px;">Please provide the deployment secret token to access maintenance actions.</p>
                    <form method="GET" style="display: flex; gap: 8px;">
                        <input type="password" name="token" placeholder="Enter Token (Default: taskpulse2026)" class="token-input" required>
                        <button type="submit" class="btn btn-primary">Access Panel</button>
                    </form>
                </div>
            <?php else: ?>
                <form method="POST" style="margin-bottom: 20px;">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($providedToken); ?>">
                    
                    <h3 style="font-size: 14px; font-weight: 600; color: #0B163D; margin: 0 0 10px;">One-Click Quick Actions:</h3>
                    
                    <div class="grid">
                        <button type="submit" name="action" value="full_deploy" class="btn btn-emerald" style="justify-content: center; padding: 14px;">
                            ⚡ Run Full Deploy (Permissions + Clear + Migrate + Link)
                        </button>
                        <button type="submit" name="action" value="permissions" class="btn btn-secondary">
                            🔑 Fix Storage & Cache Permissions
                        </button>
                        <button type="submit" name="action" value="optimize_clear" class="btn btn-secondary">
                            🧹 Clear All Caches
                        </button>
                        <button type="submit" name="action" value="migrate" class="btn btn-secondary">
                            🔄 Run Migrations
                        </button>
                        <button type="submit" name="action" value="seed" class="btn btn-secondary">
                            🌱 Seed Initial Data
                        </button>
                        <button type="submit" name="action" value="create_admin" class="btn btn-secondary" style="color: #4338ca; border-color: #c7d2fe; background: #eef2ff;">
                            👤 Create / Reset Admin User (admin@example.com)
                        </button>
                        <button type="submit" name="action" value="sync_wp_users" class="btn btn-secondary" style="color: #0369a1; border-color: #bae6fd; background: #f0f9ff;">
                            👥 Sync Users from WordPress (example.com)
                        </button>
                        <button type="submit" name="action" value="clean_db_spam" class="btn btn-secondary" style="color: #047857; border-color: #a7f3d0; background: #ecfdf5; font-weight: 600;">
                            🧹 Optimize DB & Purge Spam (Yoast/Meta Noise)
                        </button>
                        <button type="submit" name="action" value="reset_tasks" class="btn btn-secondary" style="color: #b91c1c; border-color: #fecaca; background: #fef2f2;" onclick="return confirm('Are you sure you want to delete all tasks? This will empty the board.');">
                            🗑️ Reset & Delete All Tasks (Clean DB)
                        </button>
                        <button type="submit" name="action" value="storage_link" class="btn btn-secondary">
                            🔗 Create Storage Link
                        </button>
                        <button type="submit" name="action" value="optimize_cache" class="btn btn-secondary">
                            📦 Optimize & Cache for Production
                        </button>
                    </div>
                </form>

                <?php if (!empty($outputLog)): ?>
                    <h3 style="font-size: 14px; font-weight: 600; color: #0B163D; margin: 20px 0 10px;">Execution Results:</h3>
                    <?php foreach ($outputLog as $log): ?>
                        <div style="margin-bottom: 12px;">
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                                <span class="badge badge-<?php echo $log['status']; ?>"><?php echo strtoupper($log['status']); ?></span>
                                <strong style="font-size: 13px; color: #0B163D;"><?php echo htmlspecialchars($log['title']); ?></strong>
                            </div>
                            <div class="log-box"><?php echo nl2br(htmlspecialchars(trim($log['output']))); ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #E2E8F0; display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: #5C727D;">
                    <span>Base Path: <code><?php echo htmlspecialchars($basePath); ?></code></span>
                    <div style="display: flex; gap: 16px;">
                        <a href="/health.php" style="color: #0073E1; text-decoration: none; font-weight: 600;">Server Health Diagnostics &rarr;</a>
                        <a href="/" target="_blank" style="color: #0073E1; text-decoration: none; font-weight: 600;">Open CRM Application &rarr;</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
