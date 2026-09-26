<?php
$logFile = __DIR__ . '/webhook.log';
file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] Webhook received.\n", FILE_APPEND);

// The project's filesystem directory — BASE_URL (from link_base_url.php) is a
// URL, not a path, and chdir() needs a real filesystem directory, so this
// uses __DIR__ instead. That also makes it work from any install location.
$projectDir = __DIR__;
$branch = 'main'; // ← Your specific branch

chdir($projectDir);

// Pull specific branch from origin
exec("git pull origin $branch 2>&1", $output, $status);

// Log output
file_put_contents($logFile, implode("\n", $output) . "\n", FILE_APPEND);

if ($status === 0) {
    echo "✅ Pulled branch $branch successfully.";
} else {
    http_response_code(500);
    echo "❌ Pull from $branch failed.";
}
