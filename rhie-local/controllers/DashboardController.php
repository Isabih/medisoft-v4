<?php

require_once __DIR__ . '/../models/DashboardMetricsModel.php';
require_once __DIR__ . '/../lib/DashboardLogReader.php';
require_once __DIR__ . '/../lib/DashboardHealthChecker.php';
require_once __DIR__ . '/../lib/RhieServiceStatus.php';
require_once __DIR__ . '/../lib/RhieLiveExecutionReader.php';

/**
 * Operations dashboard controller — aggregates live metrics (read-only).
 */
final class DashboardController
{
    private DashboardMetricsModel $metrics;
    private DashboardLogReader $logs;
    private DashboardHealthChecker $health;
    private RhieServiceStatus $serviceStatus;
    private RhieLiveExecutionReader $liveReader;
    private array $hieConfig;

    public function __construct(PDO $db, array $hieConfig)
    {
        $this->metrics = new DashboardMetricsModel($db);
        $this->logs = new DashboardLogReader();
        $this->health = new DashboardHealthChecker($db, $hieConfig);
        $this->serviceStatus = new RhieServiceStatus();
        $this->liveReader = new RhieLiveExecutionReader();
        $this->hieConfig = $hieConfig;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFullDashboard(?array $filters = null): array
    {
        $hieHealth = $this->health->checkHieConnectivity();
        $stats = $this->logs->getUploadStatistics();

        return [
            'meta' => [
                'generated_at'      => date('c'),
                'facility'          => $this->metrics->getFacilityInfo(),
                'connection_status' => $hieHealth['connection_status'],
                'environment'       => $this->metrics->getFacilityInfo()['environment'],
            ],
            'topbar' => [
                'title'             => 'RHIE Integration Platform',
                'facility'          => $this->metrics->getFacilityInfo()['facility_name'],
                'environment'       => $this->metrics->getFacilityInfo()['environment'],
                'current_time'      => date('c'),
                'last_refresh'      => date('c'),
                'connection_status' => $hieHealth['connection_status'],
                'latency_ms'        => $hieHealth['latency_ms'],
            ],
            'overview'       => $this->metrics->getOverviewCards(),
            'pipeline'       => $this->metrics->getPipeline(),
            'fhir_resources' => $this->metrics->getFhirResourceStatus(),
            'batch_engine'   => $this->health->getBatchEngineStatus(),
            'hie_api'        => [
                'avg_response_ms'  => $stats['avg_response_time_ms'] ?: $hieHealth['avg_response_ms'],
                'last_response_ms' => $hieHealth['last_response_ms'],
                'current_latency'  => $hieHealth['latency_ms'],
                'http_status'      => $hieHealth['http_status'],
            ],
            'system_health'  => $this->health->getSystemHealth(),
            'statistics'     => array_merge($stats, $this->metrics->getChartData()),
            'upload_queue'   => array_merge(
                $this->logs->readRecentUploads(30, $filters),
                $this->metrics->getUploadQueue(20, $filters)
            ),
            'errors'         => $this->logs->readErrors(30),
            'activity'       => $this->logs->readRecentActivity(25),
            'reconciliation' => $this->metrics->getReconciliation(),
            'batch_history'  => $this->logs->getBatchHistory(),
            'services'       => $this->getServicesPanel(),
            'alerts'         => $this->readAlerts(),
            'live'           => $this->getLivePanel(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSection(string $section, ?array $filters = null): array
    {
        return match ($section) {
            'overview'       => ['overview' => $this->metrics->getOverviewCards()],
            'pipeline'       => ['pipeline' => $this->metrics->getPipeline()],
            'queue'          => ['upload_queue' => array_merge($this->logs->readRecentUploads(50, $filters), $this->metrics->getUploadQueue(30))],
            'health'         => ['system_health' => $this->health->getSystemHealth(), 'hie' => $this->health->checkHieConnectivity()],
            'statistics'     => ['statistics' => array_merge($this->logs->getUploadStatistics(), $this->metrics->getChartData())],
            'fhir'           => ['fhir_resources' => $this->metrics->getFhirResourceStatus()],
            'errors'         => ['errors' => $this->logs->readErrors(50)],
            'activity'       => ['activity' => $this->logs->readRecentActivity(40)],
            'reconciliation' => ['reconciliation' => $this->metrics->getReconciliation()],
            'batches'        => ['batch_history' => $this->logs->getBatchHistory()],
            'services'       => $this->getServicesPanel(),
            'alerts'         => ['alerts' => $this->readAlerts()],
            'live'           => $this->getLivePanel(),
            default          => $this->getFullDashboard($filters),
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getDetail(string $resourceId, ?string $resourceKey = null): ?array
    {
        $logDetail = $this->logs->getUploadDetail($resourceId);
        $dbDetail = $resourceKey !== null
            ? $this->metrics->getResourceDetail($resourceKey, $resourceId)
            : null;

        if ($logDetail === null && $dbDetail === null) {
            return null;
        }

        return [
            'resource_id'       => $resourceId,
            'request_payload'   => $logDetail['request_json'] ?? null,
            'response_payload'  => $logDetail['response_json'] ?? null,
            'http_status'       => $logDetail['http_status'] ?? null,
            'operation_outcome' => $logDetail['operation_outcome'] ?? null,
            'database'          => $dbDetail['db'] ?? null,
            'resource_type'     => $dbDetail['resource'] ?? ($logDetail['channel'] ?? null),
            'status_before'     => $logDetail['status_before'] ?? null,
            'status_after'      => $logDetail['status_after'] ?? null,
            'errors'            => $logDetail['errors'] ?? [],
            'log'               => $logDetail,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getLivePanel(): array
    {
        return $this->liveReader->getLivePanel($this->metrics->getOverviewCards());
    }

    /**
     * @return array{services: list<array<string, mixed>>, summary: array<string, int>}
     */
    public function getServicesPanel(): array
    {
        $services = $this->serviceStatus->readAll();
        $summary = ['running' => 0, 'stopped' => 0, 'failed' => 0, 'restarting' => 0];

        foreach ($services as $svc) {
            $state = strtolower((string) ($svc['state'] ?? 'stopped'));
            if (isset($summary[$state])) {
                $summary[$state]++;
            } else {
                $summary['stopped']++;
            }
        }

        return ['services' => $services, 'summary' => $summary];
    }

    /**
     * @return array<string, mixed>
     */
    private function readAlerts(): array
    {
        $config = require dirname(__DIR__) . '/config/services.php';
        $file = $config['alerts_file'];
        if (!is_readable($file)) {
            return ['alert_count' => 0, 'alerts' => []];
        }
        $data = json_decode((string) file_get_contents($file), true);

        return is_array($data) ? $data : ['alert_count' => 0, 'alerts' => []];
    }
}
