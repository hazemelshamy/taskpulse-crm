<?php
/**
 * TaskPulse CRM - Comprehensive Server Environment & Health Diagnostic Tool
 * Visit: https://your-domain.com/health.php
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');

header('Content-Type: text/html; charset=utf-8');

$phpVersion = PHP_VERSION;
$phpVersionOk = version_compare($phpVersion, '8.2.0', '>=');

$requiredExtensions = [
    'pdo' => 'PDO Extension',
    'pdo_mysql' => 'MySQL PDO Driver',
    'mbstring' => 'Multibyte String',
    'openssl' => 'OpenSSL Encryption',
    'tokenizer' => 'PHP Tokenizer',
    'xml' => 'XML Parser',
    'ctype' => 'Ctype Functionality',
    'json' => 'JSON Parser',
    'curl' => 'cURL Client',
    'fileinfo' => 'File Information',
];

$extResults = [];
foreach ($requiredExtensions as $ext => $label) {
    $extResults[$label] = extension_loaded($ext);
}

$dirsToCheck = [
    'storage' => __DIR__ . '/storage',
    'storage/app' => __DIR__ . '/storage/app',
    'storage/framework' => __DIR__ . '/storage/framework',
    'storage/framework/cache' => __DIR__ . '/storage/framework/cache',
    'storage/framework/sessions' => __DIR__ . '/storage/framework/sessions',
    'storage/framework/views' => __DIR__ . '/storage/framework/views',
    'storage/logs' => __DIR__ . '/storage/logs',
    'bootstrap/cache' => __DIR__ . '/bootstrap/cache',
];

$dirResults = [];
foreach ($dirsToCheck as $name => $path) {
    $exists = is_dir($path);
    $writable = $exists && is_writable($path);
    $dirResults[$name] = [
        'exists' => $exists,
        'writable' => $writable,
        'perms' => $exists ? substr(sprintf('%o', fileperms($path)), -4) : 'N/A'
    ];
}

$envExists = file_exists(__DIR__ . '/.env');
$vendorExists = file_exists(__DIR__ . '/vendor/autoload.php');
$bootstrapExists = file_exists(__DIR__ . '/bootstrap/app.php');

// Try Bootstrapping Laravel
$laravelStatus = 'Not Attempted';
$laravelError = null;

if ($vendorExists && $bootstrapExists) {
    try {
        require_once __DIR__ . '/vendor/autoload.php';
        $app = require_once __DIR__ . '/bootstrap/app.php';
        $laravelStatus = 'Success - Laravel Bootstrapped!';
    } catch (\Throwable $e) {
        $laravelStatus = 'Bootstrapping Error';
        $laravelError = $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaskPulse CRM Server Diagnostic</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #0B163D; color: #F8FAFC; padding: 24px; margin: 0; }
        .box { max-width: 800px; margin: 0 auto; background: #14235A; border-radius: 16px; padding: 24px; border: 1px solid #1E306E; box-shadow: 0 10px 25px rgba(0,0,0,0.3); }
        h1 { margin-top: 0; color: #FFF; font-size: 22px; display: flex; align-items: center; justify-content: space-between; }
        .row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #1E306E; font-size: 14px; }
        .badge { padding: 4px 10px; border-radius: 20px; font-weight: bold; font-size: 12px; }
        .ok { background: #059669; color: #FFF; }
        .fail { background: #DC2626; color: #FFF; }
        .warn { background: #D97706; color: #FFF; }
        pre { background: #070F2B; padding: 16px; border-radius: 8px; font-family: monospace; font-size: 12px; color: #FCA5A5; overflow-x: auto; white-space: pre-wrap; }
        .action-btn { display: inline-block; background: #0073E1; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: bold; margin-top: 16px; }
    </style>
</head>
<body>
    <div class="box">
        <h1>
            <span>🩺 TaskPulse CRM Server Diagnostic</span>
            <span class="badge <?php echo ($phpVersionOk && $vendorExists && empty($laravelError)) ? 'ok' : 'fail'; ?>">
                <?php echo ($phpVersionOk && $vendorExists && empty($laravelError)) ? 'ALL SYSTEMS OK' : 'ATTENTION REQUIRED'; ?>
            </span>
        </h1>

        <div class="row">
            <span>PHP Version (Requires &gt;= 8.2)</span>
            <span class="badge <?php echo $phpVersionOk ? 'ok' : 'fail'; ?>"><?php echo htmlspecialchars($phpVersion); ?></span>
        </div>

        <div class="row">
            <span>Production .env File</span>
            <span class="badge <?php echo $envExists ? 'ok' : 'fail'; ?>"><?php echo $envExists ? 'Found' : 'Missing (.env)'; ?></span>
        </div>

        <div class="row">
            <span>Vendor Directory (Composer Autoload)</span>
            <span class="badge <?php echo $vendorExists ? 'ok' : 'fail'; ?>"><?php echo $vendorExists ? 'Found (Installed)' : 'Missing (vendor/autoload.php)'; ?></span>
        </div>

        <h3 style="color: #93C5FD; margin-top: 20px; font-size: 16px;">Required PHP Extensions</h3>
        <?php foreach ($extResults as $name => $ok): ?>
            <div class="row">
                <span><?php echo htmlspecialchars($name); ?></span>
                <span class="badge <?php echo $ok ? 'ok' : 'fail'; ?>"><?php echo $ok ? 'Enabled' : 'Disabled / Missing'; ?></span>
            </div>
        <?php endforeach; ?>

        <h3 style="color: #93C5FD; margin-top: 20px; font-size: 16px;">Directory Write Permissions</h3>
        <?php foreach ($dirResults as $name => $data): ?>
            <div class="row">
                <span><code><?php echo htmlspecialchars($name); ?></code> (Perms: <?php echo $data['perms']; ?>)</span>
                <span class="badge <?php echo ($data['exists'] && $data['writable']) ? 'ok' : 'fail'; ?>">
                    <?php echo ($data['exists'] && $data['writable']) ? 'Writable (OK)' : (!$data['exists'] ? 'Directory Missing' : 'Not Writable'); ?>
                </span>
            </div>
        <?php endforeach; ?>

        <h3 style="color: #93C5FD; margin-top: 20px; font-size: 16px;">Laravel Bootstrap Test</h3>
        <div class="row">
            <span>Framework Initialization</span>
            <span class="badge <?php echo empty($laravelError) ? 'ok' : 'fail'; ?>"><?php echo htmlspecialchars($laravelStatus); ?></span>
        </div>

        <?php if (!empty($laravelError)): ?>
            <div style="margin-top: 12px;">
                <strong style="color: #FCA5A5;">Error Trace:</strong>
                <pre><?php echo htmlspecialchars($laravelError); ?></pre>
            </div>
        <?php endif; ?>

        <div style="margin-top: 24px; display: flex; gap: 12px;">
            <a href="/deploy.php?token=taskpulse2026" class="action-btn" style="background: #059669;">Go to Deployment Helper &rarr;</a>
            <a href="/" class="action-btn">Go to CRM Home &rarr;</a>
        </div>
    </div>
</body>
</html>
