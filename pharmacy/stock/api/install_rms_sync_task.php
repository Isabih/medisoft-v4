<?php
/**
 * Cross-platform installer for the daily RMS sync job (the scheduled run of rms_sync_run.php).
 *
 * Detects the operating system and hands over to the right installer:
 *   Windows -> install_rms_sync_task.bat  (Windows Task Scheduler, daily 00:00, runs as SYSTEM)
 *   Linux   -> install_rms_sync_task.sh   (cron.d entry, daily 00:00, runs as the folder's owner)
 * Anything else (macOS, BSD...) is not supported: it prints what to schedule by hand.
 *
 * Run it from a command line, as Administrator on Windows / with sudo on Linux:
 *   Windows (elevated Command Prompt):  C:\xampp\php\php.exe install_rms_sync_task.php
 *   Ubuntu:                             sudo php install_rms_sync_task.php
 * Options are passed on to the Linux installer: --dry-run  --no-run  --user NAME  --uninstall
 *
 * The PHP that runs this file is also the PHP the scheduled job will use (passed on as RMS_PHP).
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); echo "Command line only.\n"; exit(1); }

$dir  = __DIR__;
$args = array_slice($argv, 1);
$os   = PHP_OS_FAMILY;   // 'Windows', 'Linux', 'Darwin', 'BSD', 'Solaris', 'Unknown'
$dry  = in_array('--dry-run', $args, true);

echo "Detected operating system: $os\n";
putenv('RMS_PHP=' . PHP_BINARY);

if ($os === 'Windows') {
    $bat = $dir . '\\install_rms_sync_task.bat';
    if (!is_file($bat)) { fwrite(STDERR, "Missing $bat\n"); exit(2); }
    if ($dry) { echo "[dry run] would run $bat (Windows Task Scheduler, daily 00:00, PHP: " . PHP_BINARY . ")\n"; exit(0); }
    echo "Using install_rms_sync_task.bat (needs an elevated / Administrator prompt)\n";
    passthru('"' . $bat . '"', $rc);   // PHP wraps this in cmd /c "..." itself
    exit($rc);
}

if ($os === 'Linux') {
    $sh = $dir . '/install_rms_sync_task.sh';
    if (!is_file($sh)) { fwrite(STDERR, "Missing $sh\n"); exit(2); }
    echo "Using install_rms_sync_task.sh (needs root: run with sudo)\n";
    $cmd = 'bash ' . escapeshellarg($sh);
    foreach ($args as $a) $cmd .= ' ' . escapeshellarg($a);
    passthru($cmd, $rc);
    exit($rc);
}

fwrite(STDERR, "Automatic installation is only provided for Windows and Linux (this is $os).\n"
    . "Schedule this command to run once a day at 00:00 yourself:\n"
    . '  "' . PHP_BINARY . '" "' . $dir . DIRECTORY_SEPARATOR . "rms_sync_run.php\"\n");
exit(3);
