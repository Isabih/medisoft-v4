<?php
include __DIR__ . '/link_base_url.php';
// base URL is now available as BASE_URL

$logFile = __DIR__ . '/webhook.log';
file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] Webhook received.\n", FILE_APPEND);

// Change to your project directory
$projectDir = __DIR__;  // project root = this file's folder (BASE_URL is a URL, not a directory)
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
