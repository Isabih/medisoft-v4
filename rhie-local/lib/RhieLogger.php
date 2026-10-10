<?php

require_once __DIR__ . '/../config/rebuild.php';

/**
 * Structured JSON-lines logger for RHIE upload debugging.
 */
final class RhieLogger
{
    private string $channel;
    private string $logFile;

    public function __construct(?string $channel = null)
    {
        $config = require __DIR__ . '/../config/rebuild.php';
        $batchConfig = require __DIR__ . '/../config/batch_config.php';

        $this->channel = $channel ?? $config['log_channel'];
        $dir = $batchConfig['log_dir'];

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $this->logFile = rtrim($dir, '/') . '/' . $this->channel . '.jsonl';
    }

    public function info(string $event, array $context = []): void
    {
        $this->write('info', $event, $context);
    }

    public function error(string $event, array $context = []): void
    {
        $this->write('error', $event, $context);
    }

    public function upload(array $payload): void
    {
        $this->write('upload', 'hie_request', $payload);
    }

    private function write(string $level, string $event, array $context): void
    {
        $entry = array_merge([
            'ts'      => date('c'),
            'level'   => $level,
            'channel' => $this->channel,
            'event'   => $event,
        ], $context);

        file_put_contents(
            $this->logFile,
            json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}
