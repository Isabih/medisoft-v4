<?php

require_once __DIR__ . '/../controllers/DashboardController.php';

/**
 * Refreshes dashboard snapshot cache (read-only aggregation).
 */
final class RhieDashboardCache
{
    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? require dirname(__DIR__) . '/config/services.php';
        if (!is_dir($this->config['cache_dir'])) {
            mkdir($this->config['cache_dir'], 0755, true);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function refresh(?PDO $db = null, ?array $hieConfig = null): array
    {
        if ($db === null) {
            require_once $this->config['project_root'] . '/link2.php';
            $db = (new Database())->connect();
        }
        if (!$db instanceof PDO) {
            throw new RuntimeException('Database::connect() returned null (MySQL unreachable for PDO)');
        }
        if ($hieConfig === null) {
            $hieConfig = require dirname(__DIR__) . '/config/hie_client.php';
        }

        require_once __DIR__ . '/RhieServiceStatus.php';
        $controller = new DashboardController($db, $hieConfig);
        $snapshot = $controller->getFullDashboard();
        $snapshot['services'] = (new RhieServiceStatus($this->config))->readAll();
        $snapshot['cache'] = [
            'generated_at' => date('c'),
            'source' => 'RhieDashboardCache',
        ];

        file_put_contents(
            $this->config['dashboard_cache_file'],
            json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        return $snapshot;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function readCached(): ?array
    {
        $file = $this->config['dashboard_cache_file'];
        if (!is_readable($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
}
