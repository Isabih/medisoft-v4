<?php

require_once __DIR__ . '/../models/UploadManagerModel.php';
require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';
require_once __DIR__ . '/../models/FullTransferEncounterUploadModel.php';
require_once __DIR__ . '/../controllers/UploadFullTransferEncounterController.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieTransferUploadPolicy.php';
require_once __DIR__ . '/../lib/RhieServiceStatus.php';
require_once __DIR__ . '/../lib/RhieLiveExecutionReader.php';
require_once __DIR__ . '/../lib/DashboardHealthChecker.php';

/**
 * HIE Transfer Upload Manager — queue, preview, resync, service controls.
 */
final class UploadManagerController
{
    private PDO $db;
    private array $hieConfig;
    private UploadManagerModel $model;
    private array $servicesConfig;

    public function __construct(PDO $db, array $hieConfig)
    {
        $this->db = $db;
        $this->hieConfig = $hieConfig;
        $this->model = new UploadManagerModel($db);
        $this->servicesConfig = require dirname(__DIR__) . '/config/services.php';
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverview(): array
    {
        $serviceStatus = new RhieServiceStatus($this->servicesConfig);
        $live = new RhieLiveExecutionReader($this->servicesConfig);

        $today = date('Y-m-d');

        // Fast local-only overview. HIE ping is deferred (see action=hie_ping) so a slow/down
        // HIE endpoint cannot block the Upload Manager page for minutes.
        // Keep overview snappy: today-only summary, cheap health lookup, no all-time scan.
        return [
            'summary' => $this->model->getSummaryCounts($today, $today),
            'summary_all_pending' => [
                'pending' => null,
                'uploaded' => null,
                'deferred' => true,
            ],
            'referral_bridge' => $this->model->getReferralBridgeStats($today, $today, true),
            'upload_health' => $this->model->getUploadHealth(),
            'sync_tail' => $this->readLogTail('sync.log', 15),
            'errors_tail' => $this->readLogTail('errors.log', 10),
            'live_sync' => $this->readLiveSyncBrief(),
            'default_from' => $today,
            'default_to' => $today,
            'migration' => [
                'sync_columns' => $this->model->hasSyncColumns(),
                'sync_log' => $this->model->hasSyncLogTable(),
            ],
            'hie' => [
                'connection_status' => 'checking',
                'reachable' => null,
                'deferred' => true,
            ],
            'services' => $serviceStatus->readAll(),
            'live' => $live->getLivePanel(),
            'hie_paused' => is_readable($this->servicesConfig['hie_pause_flag'] ?? ''),
            'pause_reason' => $this->readPauseReason(),
            'generated_at' => date('c'),
        ];
    }

    /**
     * Short HIE connectivity probe (non-blocking companion to overview).
     *
     * @return array<string, mixed>
     */
    public function pingHie(): array
    {
        $health = new DashboardHealthChecker($this->db, $this->hieConfig);

        return $health->checkHieConnectivity(4);
    }

    public function referralBridge(?string $from = null, ?string $to = null): array
    {
        $fromDay = ($from !== null && $from !== '') ? $from : date('Y-m-d');
        $toDay = ($to !== null && $to !== '') ? $to : date('Y-m-d');

        return $this->model->getReferralBridgeStats($fromDay, $toDay, false);
    }

    /**
     * @return array<string, mixed>
     */
    public function listQueue(array $filters, int $limit = 50, int $offset = 0): array
    {
        $from = isset($filters['from']) ? (string) $filters['from'] : null;
        $to = isset($filters['to']) ? (string) $filters['to'] : null;
        $fromDay = ($from !== null && $from !== '') ? $from : date('Y-m-d');
        $toDay = ($to !== null && $to !== '') ? $to : date('Y-m-d');

        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $status = strtolower(trim((string) ($filters['status'] ?? '')));

        $unstaged = [];
        if ($status === '' || $status === 'not_staged') {
            // Show Dashboard referrals that never staged, with per-row gap reasons.
            if ($offset === 0 || $status === 'not_staged') {
                $unstaged = $this->model->listUnstagedReferrals($filters, $status === 'not_staged' ? $limit : 100);
            }
        }

        if ($status === 'not_staged') {
            $items = $unstaged;
            $total = count($unstaged);
        } else {
            $items = $this->model->listTransfers($filters, $limit, $offset);
            if ($unstaged !== []) {
                $items = array_merge($unstaged, $items);
            }
            $summaryForTotal = $this->model->getSummaryCounts($from, $to);
            $total = (int) ($summaryForTotal['total'] ?? 0);
        }

        $summary = $this->model->getSummaryCounts($from, $to);
        $wantBridge = !empty($filters['include_bridge']);
        $bridge = $wantBridge
            ? $this->model->getReferralBridgeStats($fromDay, $toDay, false)
            : [
                'referrals' => null,
                'staged' => null,
                'not_staged' => null,
                'from' => $fromDay,
                'to' => $toDay,
                'deferred' => true,
            ];

        return [
            'items' => $items,
            'summary' => $summary,
            'referral_bridge' => $bridge,
            'unstaged_count' => count($unstaged),
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'page' => (int) floor($offset / max(1, $limit)) + 1,
            'pages' => max(1, (int) ceil($total / max(1, $limit))),
            'filters' => [
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
                'status' => $filters['status'] ?? '',
                'q' => $filters['q'] ?? '',
            ],
        ];
    }

    /**
     * Checklist + fix deep-links for one unstaged EMR referral.
     *
     * @return array<string, mixed>
     */
    public function unstagedFix(int $referralId): array
    {
        return $this->model->getUnstagedReferralDetail($referralId);
    }

    /**
     * @return array<string, mixed>
     */
    public function preview(string $encountId): array
    {
        try {
            $this->db->exec('SET SESSION max_statement_time = 20');
        } catch (Throwable $ignored) {
        }

        $controller = $this->makeUploadController(true);
        $result = $controller->previewPayload($encountId);

        require_once __DIR__ . '/../lib/RhieExternalTransferFormView.php';
        $payload = is_array($result['payload'] ?? null) ? $result['payload'] : null;
        $formView = RhieExternalTransferFormView::fromPayload($payload);

        return [
            'encount_id' => $encountId,
            'success' => (bool) ($result['success'] ?? false),
            'stage' => $result['stage'] ?? null,
            'errors' => $result['errors'] ?? [],
            'sync_action' => $result['sync_action'] ?? 'preview',
            'content_hash' => $result['content_hash'] ?? null,
            'payload_summary' => $result['payload_summary'] ?? null,
            'validation' => $result['validation'] ?? null,
            'payload' => $payload,
            'form_view' => $formView,
            'warnings' => $result['warnings'] ?? [],
            'prerequisites' => $this->prerequisiteStatus($encountId),
        ];
    }

    /**
     * Upload chain for one transfer (transfer-first):
     * FULL_E_TRANSFER → patient client registry → same-day clinical encounters.
     * $withClinical=false defers the clinical encounters to the sync daemon
     * (used by the dashboard bulk push so each transfer leaves immediately).
     *
     * @return array<string, mixed>
     */
    public function uploadOne(string $encountId, bool $dryRun = false, bool $withClinical = true): array
    {
        if ($dryRun) {
            $controller = $this->makeUploadController(true);
            return $controller->processFullTransfer($encountId);
        }

        $chain = $this->runUploadChain($encountId, $withClinical);
        if (isset($chain['payload'])) {
            $chain['payload_preview'] = $chain['payload_summary'] ?? null;
            unset($chain['payload']);
        }

        return $chain;
    }

    /**
     * @return array<string, mixed>
     */
    private function runUploadChain(string $encountId, bool $withClinical = true): array
    {
        require_once __DIR__ . '/../services/RealtimeTransferService.php';
        require_once dirname(__DIR__, 2) . '/config/hie_link.php';

        $read = new GetFullTransferEncounterModel($this->db);
        $row = $read->getTransfer($encountId);
        if ($row === null) {
            return [
                'encount_id' => $encountId,
                'success' => false,
                'stage' => 'fetch',
                'errors' => ['FULL_E_TRANSFER not found'],
                'steps' => [],
            ];
        }

        $clientId = (int) ($row['client_id'] ?? 0);
        $date = (string) ($row['date'] ?? $row['visit_date'] ?? '');
        if ($clientId <= 0 || $date === '') {
            return [
                'encount_id' => $encountId,
                'success' => false,
                'stage' => 'fetch',
                'errors' => ['Missing client_id/date on FULL_E_TRANSFER'],
                'steps' => [],
            ];
        }

        $referralId = 0;
        try {
            $stmt = $this->db->prepare(
                'SELECT id FROM referral
                 WHERE client_id = ? AND DATE(referral_date) = ? AND deleted = 0
                 ORDER BY id DESC LIMIT 1'
            );
            $stmt->execute([$clientId, $date]);
            $referralId = (int) ($stmt->fetchColumn() ?: 0);
        } catch (Throwable $ignored) {
        }

        $facilityId = (int) (function_exists('resolveFacilityIdFromDbName')
            ? (resolveFacilityIdFromDbName() ?? 0)
            : 0);
        if ($facilityId <= 0) {
            $facilityId = 1;
        }

        $service = new RealtimeTransferService();
        $hieResult = $service->processAfterReferralSave(
            $this->db,
            $facilityId,
            $clientId,
            $date,
            $referralId,
            false,
            true,
            true
        );

        $steps = $hieResult['steps'] ?? [];
        $ok = !empty($hieResult['success']);

        if (!$ok) {
            $patientOk = false;
            $visitOk = false;
            foreach ($steps as $step) {
                if (($step['step'] ?? '') === 'ensure_patient' && !empty($step['ok'])) {
                    $patientOk = true;
                }
                if (($step['step'] ?? '') === 'visit_status_after_upload'
                    && (int) ($step['status'] ?? 0) === RhieStatus::UPLOADED) {
                    $visitOk = true;
                }
                if (($step['step'] ?? '') === 'visit_status'
                    && (int) ($step['status'] ?? 0) === RhieStatus::UPLOADED) {
                    $visitOk = true;
                }
            }
            // In independent (transfer-first) mode there is no visit gate, so a
            // direct transfer attempt is allowed without a visit status step.
            $visitRequired = RhieTransferUploadPolicy::requireVisitForUpload();
            if ($patientOk && ($visitOk || !$visitRequired)) {
                $direct = $this->makeUploadController(false)->processFullTransfer($encountId);
                $steps[] = ['step' => 'upload_full_transfer_direct', 'response' => $direct];
                $ok = !empty($direct['success']);
                $hieResult['message'] = $direct['errors'][0] ?? $hieResult['message'] ?? null;
                if ($ok) {
                    $hieResult['message'] = 'Transfer sent to HIE.';
                }
            }
        }

        // RealtimeTransferService already uploads same-day clinical encounters
        // on its non-immediate path — never run them twice for one transfer.
        $clinicalAlreadyDone = false;
        foreach ($steps as $step) {
            if (($step['step'] ?? '') === 'upload_other_encounters') {
                $clinicalAlreadyDone = true;
                break;
            }
        }
        if ($withClinical && !$clinicalAlreadyDone) {
            $clinical = $this->uploadSameDayClinicalEncounters($clientId, $date);
            $steps[] = ['step' => 'upload_other_encounters', 'response' => $clinical];
        } else {
            $clinical = [
                'attempted' => 0,
                'uploaded' => 0,
                'failed' => 0,
                'details' => [],
                'deferred' => true,
                'note' => $clinicalAlreadyDone
                    ? 'already uploaded by realtime service'
                    : 'deferred to sync hot cycle (bulk push)',
            ];
            $steps[] = ['step' => 'defer_other_encounters', 'response' => $clinical];
        }

        return [
            'encount_id' => $encountId,
            'success' => $ok,
            'stage' => $ok ? 'upload_chain' : 'prerequisites',
            'message' => $hieResult['message']
                ?? ($ok ? 'Upload chain completed' : 'Upload chain failed'),
            'errors' => $ok ? [] : [($hieResult['message'] ?? 'Patient/visit/transfer upload failed')],
            'steps' => $steps,
            'clinical' => $clinical,
            'prerequisites' => $this->prerequisiteStatus($encountId),
            'status_after' => $read->getRhieStatus($encountId),
        ];
    }

    /**
     * Best-effort upload of pending same-day clinical rows for this patient.
     *
     * @return array{attempted:int,uploaded:int,failed:int,details:list<array<string,mixed>>}
     */
    public function uploadSameDayClinicalEncounters(int $clientId, string $date): array
    {
        $out = ['attempted' => 0, 'uploaded' => 0, 'failed' => 0, 'details' => []];
        if ($clientId <= 0 || $date === '') {
            return $out;
        }

        try {
            $stmt = $this->db->prepare(
                "SELECT encount_id, type FROM encounter_patients
                 WHERE client_id = ? AND date = ?
                   AND rhie_status IN (?, ?)
                   AND type IN ('complaint','vital_sign','diagnostic','lab_request','lab','MEDICINE_ENCOUNTER','referral')
                 ORDER BY FIELD(type,'complaint','vital_sign','diagnostic','lab_request','lab','MEDICINE_ENCOUNTER','referral'), encount_id
                 LIMIT 40"
            );
            $stmt->execute([$clientId, $date, RhieStatus::PENDING, RhieStatus::ERROR]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            $out['details'][] = ['error' => $e->getMessage()];
            return $out;
        }

        if ($rows === []) {
            return $out;
        }

        $hieClient = new RhieHieClient($this->hieConfig);
        $map = [
            'complaint' => static function (PDO $db, RhieHieClient $hie) {
                require_once __DIR__ . '/UploadComplaintObservationController.php';
                require_once __DIR__ . '/../models/GetComplaintObservationModel.php';
                require_once __DIR__ . '/../models/ComplaintObservationUploadModel.php';
                return new UploadComplaintObservationController(
                    new GetComplaintObservationModel($db),
                    new ComplaintObservationUploadModel($db),
                    $hie,
                    new RhieLogger('complaint_observation_um'),
                    false
                );
            },
            'vital_sign' => static function (PDO $db, RhieHieClient $hie) {
                require_once __DIR__ . '/UploadVitalSignObservationController.php';
                require_once __DIR__ . '/../models/GetVitalSignObservationModel.php';
                require_once __DIR__ . '/../models/VitalSignObservationUploadModel.php';
                return new UploadVitalSignObservationController(
                    new GetVitalSignObservationModel($db),
                    new VitalSignObservationUploadModel($db),
                    $hie,
                    new RhieLogger('vital_sign_observation_um'),
                    false
                );
            },
            'diagnostic' => static function (PDO $db, RhieHieClient $hie) {
                require_once __DIR__ . '/UploadDiagnosisConditionController.php';
                require_once __DIR__ . '/../models/GetDiagnosisConditionModel.php';
                require_once __DIR__ . '/../models/DiagnosisConditionUploadModel.php';
                return new UploadDiagnosisConditionController(
                    new GetDiagnosisConditionModel($db),
                    new DiagnosisConditionUploadModel($db),
                    $hie,
                    new RhieLogger('diagnosis_condition_um'),
                    false
                );
            },
            'lab_request' => static function (PDO $db, RhieHieClient $hie) {
                require_once __DIR__ . '/UploadLabServiceRequestController.php';
                require_once __DIR__ . '/../models/GetLabServiceRequestModel.php';
                require_once __DIR__ . '/../models/LabServiceRequestUploadModel.php';
                return new UploadLabServiceRequestController(
                    new GetLabServiceRequestModel($db),
                    new LabServiceRequestUploadModel($db),
                    $hie,
                    new RhieLogger('lab_service_request_um'),
                    false
                );
            },
            'lab' => static function (PDO $db, RhieHieClient $hie) {
                require_once __DIR__ . '/UploadLabResultObservationController.php';
                require_once __DIR__ . '/../models/GetLabResultObservationModel.php';
                require_once __DIR__ . '/../models/LabResultObservationUploadModel.php';
                return new UploadLabResultObservationController(
                    new GetLabResultObservationModel($db),
                    new LabResultObservationUploadModel($db),
                    $hie,
                    new RhieLogger('lab_result_observation_um'),
                    false
                );
            },
            'MEDICINE_ENCOUNTER' => static function (PDO $db, RhieHieClient $hie) {
                require_once __DIR__ . '/UploadMedicationController.php';
                require_once __DIR__ . '/../models/GetMedicationModel.php';
                require_once __DIR__ . '/../models/MedicationUploadModel.php';
                return new UploadMedicationController(
                    new GetMedicationModel($db),
                    new MedicationUploadModel($db),
                    $hie,
                    new RhieLogger('medication_um'),
                    false
                );
            },
            'referral' => static function (PDO $db, RhieHieClient $hie) {
                require_once __DIR__ . '/UploadReferralSummaryObservationController.php';
                require_once __DIR__ . '/../models/GetReferralSummaryObservationModel.php';
                require_once __DIR__ . '/../models/ReferralSummaryObservationUploadModel.php';
                return new UploadReferralSummaryObservationController(
                    new GetReferralSummaryObservationModel($db),
                    new ReferralSummaryObservationUploadModel($db),
                    $hie,
                    new RhieLogger('referral_summary_um'),
                    false
                );
            },
        ];

        $controllers = [];
        foreach ($rows as $row) {
            $type = (string) ($row['type'] ?? '');
            $id = (string) ($row['encount_id'] ?? '');
            if ($type === '' || $id === '' || !isset($map[$type])) {
                continue;
            }
            if (!isset($controllers[$type])) {
                try {
                    $controllers[$type] = $map[$type]($this->db, $hieClient);
                } catch (Throwable $e) {
                    $out['details'][] = ['type' => $type, 'error' => $e->getMessage()];
                    continue;
                }
            }

            $out['attempted']++;
            try {
                $ctrl = $controllers[$type];
                $resp = match ($type) {
                    'complaint' => $ctrl->processComplaint($id),
                    'vital_sign' => $ctrl->processVitalSign($id),
                    'diagnostic' => $ctrl->processDiagnosis($id),
                    'lab_request' => $ctrl->processRequest($id),
                    'lab' => $ctrl->processResult($id),
                    'MEDICINE_ENCOUNTER' => $ctrl->processMedication($id),
                    'referral' => $ctrl->processSummary($id),
                    default => ['success' => false, 'errors' => ['Unknown type']],
                };
                $success = !empty($resp['success']);
                if ($success) {
                    $out['uploaded']++;
                } else {
                    $out['failed']++;
                }
                $out['details'][] = [
                    'type' => $type,
                    'encount_id' => $id,
                    'success' => $success,
                    'errors' => $resp['errors'] ?? [],
                ];
            } catch (Throwable $e) {
                $out['failed']++;
                $out['details'][] = [
                    'type' => $type,
                    'encount_id' => $id,
                    'success' => false,
                    'errors' => [$e->getMessage()],
                ];
            }
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function prerequisiteStatus(string $encountId): array
    {
        $read = new GetFullTransferEncounterModel($this->db);
        $row = $read->getTransfer($encountId);
        if ($row === null) {
            return ['found' => false];
        }
        $clientId = (int) ($row['client_id'] ?? 0);
        $date = (string) ($row['visit_date'] ?? $row['date'] ?? '');

        $upidStatus = null;
        $visitStatus = null;
        try {
            $u = $this->db->prepare('SELECT status FROM upid_patients WHERE patient_id = ? LIMIT 1');
            $u->execute([$clientId]);
            $upidStatus = $u->fetchColumn();
            $upidStatus = $upidStatus === false ? null : (int) $upidStatus;

            $v = $this->db->prepare(
                "SELECT rhie_status FROM encounter_main
                 WHERE client_id = ? AND date = ? AND type = 'VISIT_ENCOUNTER' LIMIT 1"
            );
            $v->execute([$clientId, $date]);
            $visitStatus = $v->fetchColumn();
            $visitStatus = $visitStatus === false ? null : (int) $visitStatus;
        } catch (Throwable $ignored) {
        }

        return [
            'found' => true,
            'client_id' => $clientId,
            'date' => $date,
            'patient_uploaded' => $upidStatus === RhieStatus::UPID_UPLOADED,
            'upid_status' => $upidStatus,
            'visit_uploaded' => $visitStatus === RhieStatus::UPLOADED,
            'visit_status' => $visitStatus,
            'transfer_status' => isset($row['rhie_status']) ? (int) $row['rhie_status'] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resetForResync(string $encountId): array
    {
        $write = new FullTransferEncounterUploadModel($this->db);
        $write->rememberAcceptedForResync($encountId);
        $write->markPendingForResync($encountId, 'manual_reset_from_upload_manager');
        $write->logSyncAttempt($encountId, 'reset', true, null, null, 'manual_reset_from_upload_manager');

        return [
            'encount_id' => $encountId,
            'success' => true,
            'message' => 'Marked PENDING for resync (same Encounter id will PUT/update on HIE)',
            'status_after' => (new GetFullTransferEncounterModel($this->db))->getRhieStatus($encountId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resetErrors(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $stmt = $this->db->query(
            "SELECT encount_id FROM encounter_main
             WHERE type = 'FULL_E_TRANSFER' AND rhie_status = " . RhieStatus::ERROR . "
             ORDER BY date DESC LIMIT {$limit}"
        );
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $write = new FullTransferEncounterUploadModel($this->db);
        $count = 0;
        foreach ($ids as $id) {
            $write->markPendingForResync((string) $id, 'bulk_reset_errors');
            $count++;
        }

        return ['success' => true, 'reset_count' => $count];
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyOnHie(string $encountId): array
    {
        $controller = $this->makeUploadController(false);

        return $controller->verifyOnHie($encountId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function syncLog(int $limit = 40, ?string $encountId = null): array
    {
        return $this->model->getSyncLog($limit, $encountId);
    }

    /**
     * @return array<string, mixed>
     */
    public function serviceAction(string $action): array
    {
        $action = strtolower(trim($action));
        $pauseFlag = $this->servicesConfig['hie_pause_flag'] ?? '';

        return match ($action) {
            'status' => $this->getOverview(),
            'pause' => $this->setPause(true, 'Paused from Upload Manager @ ' . date('c')),
            'resume' => $this->setPause(false),
            'restart_sync', 'start_sync' => $this->startOrRestartSyncService(),
            'run_generate' => $this->triggerGenerateBackground(),
            'run_upload' => $this->triggerUploadBackground(),
            default => ['success' => false, 'error' => 'Unknown action: ' . $action],
        };
    }

    private function makeUploadController(bool $dryRun): UploadFullTransferEncounterController
    {
        return new UploadFullTransferEncounterController(
            new GetFullTransferEncounterModel($this->db),
            new FullTransferEncounterUploadModel($this->db),
            new RhieHieClient($this->hieConfig),
            new RhieLogger('full_transfer_encounter'),
            $dryRun
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function setPause(bool $pause, string $reason = ''): array
    {
        $flag = $this->servicesConfig['hie_pause_flag'] ?? '';
        $dir = dirname($flag);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        if ($pause) {
            file_put_contents($flag, $reason !== '' ? $reason : ('Paused @ ' . date('c')));
            return ['success' => true, 'hie_paused' => true, 'message' => 'HIE uploads paused'];
        }

        if (is_file($flag)) {
            @unlink($flag);
        }

        return ['success' => true, 'hie_paused' => false, 'message' => 'HIE uploads resumed'];
    }

    /**
     * Start/restart sync from the web UI.
     * Prefer passwordless helper (after allow-web-control.sh), else spawn as web user.
     *
     * @return array<string, mixed>
     */
    private function startOrRestartSyncService(): array
    {
        $helper = $this->tryWebRestartHelper();
        if (!empty($helper['success'])) {
            return $helper;
        }

        $status = new RhieServiceStatus($this->servicesConfig);
        $current = $this->enrichServiceAlive($status->read('rhie-sync'));
        $pid = isset($current['pid']) ? (int) $current['pid'] : $this->readPidFile();

        // Prefer keeping a healthy sync alive. spawnAllDaemons() stops PIDs first —
        // on XAMPP/macOS the web user often cannot respawn them, which left Start
        // destroying a working pipeline.
        if ($this->pidAlive($pid) || !empty($current['process_alive'])) {
            $nudged = $this->nudgeSyncRunNow();
            $siblings = $this->ensureSiblingDaemonsRunning();

            return [
                'success' => true,
                'message' => $nudged
                    ? 'Sync already running (pid ' . ($pid ?: '?') . ') — requested an immediate cycle'
                    : 'Sync already running (pid ' . ($pid ?: '?') . ')',
                'method' => $nudged ? 'nudge_run_now' : 'already_running',
                'pid' => $pid ?: null,
                'siblings' => $siblings,
            ];
        }

        // Fallback without sudo: spawn all four daemons as the web user
        $all = $this->spawnAllDaemons();
        if (!empty($all['success'])) {
            return $all;
        }

        $hint = 'On the HC server run once: cd rhie-local/deploy && sudo ./allow-web-control.sh';

        return [
            'success' => false,
            'message' => ($all['message'] ?? 'Could not start RHIE services')
                . ' — ' . $hint,
            'hint' => $hint,
            'helper_tried' => $helper['message'] ?? null,
            'details' => $all['details'] ?? null,
        ];
    }

    /**
     * Start missing companion daemons without touching a live rhie-sync.
     *
     * @return array<string, mixed>
     */
    private function ensureSiblingDaemonsRunning(): array
    {
        $map = [
            'rhie-health' => 'health_daemon.php',
            'rhie-monitor' => 'monitor_daemon.php',
            'rhie-dashboard' => 'dashboard_daemon.php',
        ];
        $status = new RhieServiceStatus($this->servicesConfig);
        $out = [];
        foreach ($map as $svc => $file) {
            $cur = $this->enrichServiceAlive($status->read($svc));
            $pid = isset($cur['pid']) ? (int) $cur['pid'] : 0;
            // Treat recent heartbeat as alive — Apache often cannot posix_kill other users' PIDs.
            if (!empty($cur['process_alive']) || ($pid > 0 && $this->pidAlive($pid))) {
                $out[$svc] = [
                    'success' => true,
                    'pid' => $pid ?: null,
                    'message' => 'already running',
                ];
                continue;
            }
            $out[$svc] = $this->spawnNamedDaemon($svc, $file);
        }

        return $out;
    }

    /**
     * Spawn sync + health + monitor + dashboard without systemd.
     *
     * @return array<string, mixed>
     */
    private function spawnAllDaemons(): array
    {
        $map = [
            'rhie-sync' => 'sync_daemon.php',
            'rhie-health' => 'health_daemon.php',
            'rhie-monitor' => 'monitor_daemon.php',
            'rhie-dashboard' => 'dashboard_daemon.php',
        ];
        $details = [];
        $ok = 0;
        foreach ($map as $svc => $file) {
            $one = $this->spawnNamedDaemon($svc, $file);
            $details[$svc] = $one;
            if (!empty($one['success'])) {
                $ok++;
            }
        }

        if ($ok === 0) {
            return [
                'success' => false,
                'message' => 'Could not spawn any RHIE daemon',
                'details' => $details,
            ];
        }

        return [
            'success' => true,
            'message' => "Started {$ok}/" . count($map) . ' RHIE services (web spawn)',
            'method' => 'web_spawn_all',
            'details' => $details,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function spawnNamedDaemon(string $serviceName, string $workerFile): array
    {
        $worker = dirname(__DIR__) . '/workers/' . $workerFile;
        $php = $this->resolvePhpCli();
        $logDir = $this->servicesConfig['log_dir'] ?? (dirname(__DIR__) . '/logs');
        $stateDir = $this->servicesConfig['state_dir'] ?? ($logDir . '/service_state');

        if (!is_readable($worker)) {
            return ['success' => false, 'message' => $workerFile . ' not found'];
        }
        if (!is_dir($logDir) && !@mkdir($logDir, 0755, true)) {
            return ['success' => false, 'message' => 'Cannot create log dir'];
        }
        if (!is_dir($stateDir) && !@mkdir($stateDir, 0755, true)) {
            return ['success' => false, 'message' => 'Cannot create state dir'];
        }

        $status = new RhieServiceStatus($this->servicesConfig);
        $current = $status->read($serviceName);
        $oldPid = isset($current['pid']) ? (int) $current['pid'] : 0;
        if ($oldPid > 0 && $this->pidAlive($oldPid)) {
            if (!$this->tryStopPid($oldPid)) {
                return [
                    'success' => true,
                    'pid' => $oldPid,
                    'message' => $serviceName . ' already running (pid ' . $oldPid . ')',
                ];
            }
            usleep(300000);
        }

        // Always clear stale service locks before spawn (dead pid / recycled pid / leftover file).
        $this->clearStaleServiceLock($serviceName, $stateDir);

        $outLog = rtrim($logDir, '/') . '/' . $serviceName . '_spawn.log';
        $projectRoot = $this->servicesConfig['project_root'] ?? dirname(__DIR__, 2);
        // Absolute paths + explicit cwd so Apache (daemon) spawn matches CLI.
        $cmd = sprintf(
            'cd %s && nohup %s %s >> %s 2>&1 & echo $!',
            escapeshellarg($projectRoot),
            escapeshellarg($php),
            escapeshellarg($worker),
            escapeshellarg($outLog)
        );
        $out = [];
        @exec($cmd, $out);
        $pid = (int) ($out[0] ?? 0);
        if ($pid <= 0) {
            return ['success' => false, 'message' => 'spawn failed for ' . $serviceName, 'php' => $php];
        }

        usleep(400000);
        if (!$this->pidAlive($pid)) {
            return [
                'success' => false,
                'message' => $serviceName . ' exited immediately',
                'log_file' => $outLog,
            ];
        }

        @file_put_contents($pidFile, (string) $pid);
        $status->write($serviceName, [
            'state' => 'running',
            'pid' => $pid,
            'started_at' => date('c'),
            'message' => 'Started from Upload Manager',
        ]);

        return ['success' => true, 'pid' => $pid, 'log_file' => $outLog];
    }

    /**
     * Uses sudo -n on deploy/web-restart-sync.sh (NOPASSWD after allow-web-control.sh).
     *
     * @return array<string, mixed>
     */
    private function tryWebRestartHelper(): array
    {
        $script = getenv('RHIE_WEB_RESTART_SCRIPT')
            ?: (dirname(__DIR__) . '/deploy/web-restart-sync.sh');

        if (!is_readable($script) || !is_executable($script)) {
            return [
                'success' => false,
                'message' => 'web-restart-sync.sh missing or not executable',
            ];
        }

        $cmd = 'sudo -n ' . escapeshellarg($script) . ' 2>&1';
        $out = [];
        $code = 1;
        @exec($cmd, $out, $code);
        $text = trim(implode("\n", $out));

        if ($code === 0) {
            return [
                'success' => true,
                'message' => $text !== '' ? $text : 'All RHIE services restarted (sync + health + monitor + dashboard)',
                'method' => 'web_restart_helper',
            ];
        }

        // sudo needs password / not configured — silent fallback to spawn
        return [
            'success' => false,
            'message' => $text !== '' ? $text : 'sudo helper unavailable',
        ];
    }

    /**
     * Prefer a real PHP CLI (Apache PHP_BINARY is often unusable for nohup).
     */
    private function resolvePhpCli(): string
    {
        $candidates = [
            getenv('RHIE_PHP_BINARY') ?: '',
            $this->servicesConfig['php_binary'] ?? '',
            '/opt/lampp/bin/php',
            '/Applications/XAMPP/xamppfiles/bin/php',
            '/usr/bin/php',
            'php',
        ];

        foreach ($candidates as $bin) {
            $bin = trim((string) $bin);
            if ($bin === '') {
                continue;
            }
            $base = strtolower(basename($bin));
            if (str_contains($base, 'httpd') || str_contains($base, 'apache')) {
                continue;
            }
            if ($bin === 'php' || is_executable($bin)) {
                return $bin;
            }
        }

        return 'php';
    }

    /**
     * @return array<string, mixed>
     */
    private function spawnSyncDaemon(): array
    {
        $worker = dirname(__DIR__) . '/workers/sync_daemon.php';
        $php = $this->resolvePhpCli();
        $logDir = $this->servicesConfig['log_dir'] ?? (dirname(__DIR__) . '/logs');
        $stateDir = $this->servicesConfig['state_dir'] ?? ($logDir . '/service_state');

        if (!is_readable($worker)) {
            return ['success' => false, 'message' => 'sync_daemon.php not found'];
        }
        if (!is_dir($logDir) && !@mkdir($logDir, 0755, true)) {
            return ['success' => false, 'message' => 'Cannot create log dir: ' . $logDir];
        }
        if (!is_writable($logDir)) {
            return [
                'success' => false,
                'message' => 'Cannot write logs dir (run allow-web-control.sh to fix ownership): ' . $logDir,
            ];
        }
        if (!is_dir($stateDir) && !@mkdir($stateDir, 0755, true)) {
            return ['success' => false, 'message' => 'Cannot create state dir: ' . $stateDir];
        }

        $lockPath = rtrim($this->servicesConfig['lock_dir'] ?? sys_get_temp_dir(), '/') . '/rhie-sync.service.lock';
        if (is_file($lockPath)) {
            $lockPidFile = rtrim($stateDir, '/') . '/rhie-sync.pid';
            $oldPid = is_readable($lockPidFile) ? (int) trim((string) file_get_contents($lockPidFile)) : 0;
            if ($oldPid <= 0 || !$this->pidAlive($oldPid)) {
                @unlink($lockPath);
                @unlink($lockPidFile);
            } elseif ($this->pidAlive($oldPid)) {
                return [
                    'success' => true,
                    'pid' => $oldPid,
                    'message' => 'Sync service is already running (pid ' . $oldPid . ')',
                ];
            }
        }

        $outLog = rtrim($logDir, '/') . '/sync_spawn.log';
        $cmd = sprintf(
            'nohup %s %s >> %s 2>&1 & echo $!',
            escapeshellarg($php),
            escapeshellarg($worker),
            escapeshellarg($outLog)
        );
        $out = [];
        $code = 0;
        @exec($cmd, $out, $code);
        $pid = (int) ($out[0] ?? 0);

        if ($pid <= 0) {
            return [
                'success' => false,
                'message' => 'Failed to spawn sync_daemon (exec blocked or bad PHP). PHP: ' . $php
                    . ' — run: sudo rhie-local/deploy/allow-web-control.sh',
            ];
        }

        usleep(500000);
        if (!$this->pidAlive($pid)) {
            $status = new RhieServiceStatus($this->servicesConfig);
            $current = $status->read('rhie-sync');
            $otherPid = isset($current['pid']) ? (int) $current['pid'] : $this->readPidFile();
            if ($otherPid > 0 && $this->pidAlive($otherPid)) {
                return [
                    'success' => true,
                    'pid' => $otherPid,
                    'log_file' => $outLog,
                    'message' => 'Sync service is already running (pid ' . $otherPid . ')',
                ];
            }
            $tail = is_readable($outLog) ? trim((string) @file_get_contents($outLog)) : '';
            $tail = $tail !== '' ? substr($tail, -300) : '';

            return [
                'success' => false,
                'message' => 'sync_daemon exited immediately'
                    . ($tail !== '' ? ': ' . $tail : '')
                    . ' — on HC run: sudo ./allow-web-control.sh',
                'log_file' => $outLog,
            ];
        }

        $status = new RhieServiceStatus($this->servicesConfig);
        $status->write('rhie-sync', [
            'state' => 'running',
            'pid' => $pid,
            'started_at' => date('c'),
            'message' => 'Started from Upload Manager',
        ]);

        return [
            'success' => true,
            'pid' => $pid,
            'log_file' => $outLog,
            'message' => 'Sync service started (pid ' . $pid . ')',
        ];
    }

    /**
     * Stop a process only if this user can signal it (same UID as Apache).
     * Returns false when the process is owned by another user (e.g. systemd).
     */
    private function tryStopPid(int $pid): bool
    {
        if ($pid <= 0 || !$this->pidAlive($pid)) {
            return true;
        }
        if (function_exists('posix_kill')) {
            if (!@posix_kill($pid, 15)) {
                return false;
            }
            usleep(250000);
            if ($this->pidAlive($pid)) {
                @posix_kill($pid, 9);
                usleep(150000);
            }

            return !$this->pidAlive($pid);
        }
        exec('kill -15 ' . $pid . ' 2>/dev/null', $o, $code);
        if ($code !== 0) {
            return false;
        }
        usleep(250000);
        if ($this->pidAlive($pid)) {
            exec('kill -9 ' . $pid . ' 2>/dev/null');
            usleep(150000);
        }

        return !$this->pidAlive($pid);
    }

    private function readPidFile(): int
    {
        $path = rtrim((string) ($this->servicesConfig['state_dir'] ?? ''), '/') . '/rhie-sync.pid';
        if ($path === '/rhie-sync.pid' || !is_readable($path)) {
            return 0;
        }

        return (int) trim((string) file_get_contents($path));
    }

    private function pidAlive(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }
        if (is_dir('/proc/' . $pid)) {
            return true;
        }
        if (function_exists('posix_kill') && @posix_kill($pid, 0)) {
            return true;
        }
        if (!is_dir('/proc')) {
            $out = [];
            $code = 1;
            @exec('ps -p ' . $pid . ' -o pid= 2>/dev/null', $out, $code);
            return $code === 0 && trim(implode('', $out)) !== '';
        }

        return false;
    }

    private function nudgeSyncRunNow(): bool
    {
        $dir = rtrim((string) ($this->servicesConfig['state_dir'] ?? (dirname(__DIR__) . '/logs/service_state')), '/');
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return false;
        }
        $path = $dir . '/rhie-sync.run_now';

        return @file_put_contents($path, date('c') . "\n") !== false;
    }

    /**
     * @deprecated Use startOrRestartSyncService()
     * @return array<string, mixed>
     */
    private function restartSyncService(): array
    {
        return $this->startOrRestartSyncService();
    }

    /**
     * Run generate in background — Apache cannot wait 5–10 minutes for CLI generate.
     *
     * @return array<string, mixed>
     */
    private function triggerGenerateBackground(): array
    {
        $live = $this->readLiveSyncBrief();
        $phase = (string) ($live['phase'] ?? '');
        if ($live['alive'] && (str_contains($phase, 'generate')
            || in_array(($live['current_batch'] ?? ''), ['generate_encounters', 'generate_encounters_backfill'], true))) {
            return [
                'success' => true,
                'message' => 'Generate already running via rhie-sync (' . ($live['display_status'] ?? $phase) . '). Wait 2–5 minutes, then Refresh.',
                'method' => 'already_running',
                'live_sync' => $live,
            ];
        }

        $lockDir = rtrim((string) ($this->servicesConfig['lock_dir'] ?? (dirname(__DIR__) . '/logs/locks')), '/');
        $lockPath = $lockDir . '/rhie_generate_encounters_batch.lock';
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0775, true);
        }

        $fh = @fopen($lockPath, 'c+');
        if ($fh !== false) {
            $got = flock($fh, LOCK_EX | LOCK_NB);
            if (!$got) {
                fclose($fh);
                return [
                    'success' => true,
                    'message' => 'Generate lock is busy — sync is already generating. Wait, then Refresh. Do not click again.',
                    'method' => 'lock_busy',
                ];
            }
            flock($fh, LOCK_UN);
            fclose($fh);
        }

        return $this->spawnBatchBackground(
            'rhie-local/batches/generate_encounters_batch.php',
            'generate_encounters',
            'generate_ui.log',
            ['--scope=hot']
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function triggerUploadBackground(): array
    {
        return $this->spawnBatchBackground(
            'rhie-local/batches/upload_full_transfer_encounters_batch.php',
            'upload_full_transfer',
            'upload_ui.log',
            ['--limit=25']
        );
    }

    /**
     * @param list<string> $extraArgs
     * @return array<string, mixed>
     */
    private function spawnBatchBackground(string $relativeScript, string $label, string $logName, array $extraArgs = []): array
    {
        $root = $this->servicesConfig['project_root'] ?? dirname(__DIR__, 2);
        $script = $root . '/' . ltrim($relativeScript, '/');
        if (!is_readable($script)) {
            return ['success' => false, 'message' => 'Script not found: ' . $relativeScript];
        }

        $php = $this->resolvePhpCli();
        $logDir = $this->servicesConfig['log_dir'] ?? (dirname(__DIR__) . '/logs');
        if (!is_dir($logDir) && !@mkdir($logDir, 0775, true)) {
            return ['success' => false, 'message' => 'Cannot create log dir'];
        }
        $outLog = rtrim($logDir, '/') . '/' . $logName;

        $args = '';
        foreach ($extraArgs as $arg) {
            $args .= ' ' . escapeshellarg($arg);
        }

        $cmd = sprintf(
            'nohup %s %s%s >> %s 2>&1 & echo $!',
            escapeshellarg($php),
            escapeshellarg($script),
            $args,
            escapeshellarg($outLog)
        );
        $out = [];
        @exec($cmd, $out);
        $pid = (int) ($out[0] ?? 0);
        if ($pid <= 0) {
            return [
                'success' => false,
                'message' => 'Failed to start ' . $label . ' (PHP: ' . $php . '). Check exec permissions.',
            ];
        }

        return [
            'success' => true,
            'message' => $label . ' started in background (pid ' . $pid . '). Refresh in 1–3 minutes. Log: rhie-local/logs/' . $logName,
            'method' => 'background',
            'pid' => $pid,
            'log_file' => $outLog,
        ];
    }

    /**
     * Clear service.lock when the holder PID is dead or not our daemon.
     */
    private function clearStaleServiceLock(string $serviceName, ?string $stateDir = null): void
    {
        $lockDir = rtrim((string) ($this->servicesConfig['lock_dir'] ?? sys_get_temp_dir()), '/');
        $stateDir = $stateDir ?? (string) ($this->servicesConfig['state_dir'] ?? ($lockDir . '/../service_state'));
        $lockPath = $lockDir . '/' . $serviceName . '.service.lock';
        $pidFile = rtrim($stateDir, '/') . '/' . $serviceName . '.pid';
        $runtimeLock = dirname(__DIR__) . '/runtime/locks/' . $serviceName . '.service.lock';

        $pids = [];
        foreach ([$lockPath, $runtimeLock] as $path) {
            if (!is_file($path) || !is_readable($path)) {
                continue;
            }
            $raw = (string) file_get_contents($path);
            $meta = json_decode($raw, true);
            if (is_array($meta) && !empty($meta['pid'])) {
                $pids[] = (int) $meta['pid'];
            }
        }
        if (is_readable($pidFile)) {
            $pids[] = (int) trim((string) file_get_contents($pidFile));
        }

        $map = [
            'rhie-sync' => 'workers/sync_daemon.php',
            'rhie-health' => 'workers/health_daemon.php',
            'rhie-monitor' => 'workers/monitor_daemon.php',
            'rhie-dashboard' => 'workers/dashboard_daemon.php',
        ];
        $needle = $map[$serviceName] ?? '';

        $holderAlive = false;
        foreach (array_unique(array_filter($pids)) as $pid) {
            if (!$this->pidAlive((int) $pid)) {
                continue;
            }
            if ($needle !== '' && !$this->pidCommandContains((int) $pid, $needle)) {
                continue;
            }
            $holderAlive = true;
            break;
        }

        if (!$holderAlive) {
            @unlink($lockPath);
            @unlink($runtimeLock);
            @unlink($pidFile);
        }
    }

    private function pidCommandContains(int $pid, string $needle): bool
    {
        if ($pid <= 0 || $needle === '') {
            return false;
        }
        if (is_readable('/proc/' . $pid . '/cmdline')) {
            $cmd = str_replace("\0", ' ', (string) @file_get_contents('/proc/' . $pid . '/cmdline'));
            return str_contains($cmd, $needle);
        }
        $out = [];
        @exec('ps -p ' . $pid . ' -o command= 2>/dev/null', $out);
        return str_contains(trim(implode(' ', $out)), $needle);
    }

    /**
     * @return array<string, mixed>
     */
    private function readLiveSyncBrief(): array
    {
        $status = new RhieServiceStatus($this->servicesConfig);
        $svc = $status->read('rhie-sync');
        $liveFile = $this->servicesConfig['live_execution_file'] ?? '';
        $live = [];
        if (is_readable($liveFile)) {
            $decoded = json_decode((string) file_get_contents($liveFile), true);
            $live = is_array($decoded) ? $decoded : [];
        }
        $svc = $this->enrichServiceAlive($svc, $live);

        return [
            'alive' => !empty($svc['process_alive']),
            'pid' => $svc['pid'] ?? null,
            'state' => $svc['state'] ?? null,
            'phase' => $svc['phase'] ?? ($live['current_stage'] ?? null),
            'display_status' => $live['display_status'] ?? ($svc['message'] ?? null),
            'current_batch' => $live['current_batch'] ?? null,
            'heartbeat_at' => $live['heartbeat_at'] ?? ($svc['last_heartbeat'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $status
     * @param array<string, mixed> $live
     * @return array<string, mixed>
     */
    private function enrichServiceAlive(array $status, array $live = []): array
    {
        $pid = isset($status['pid']) ? (int) $status['pid'] : 0;
        $alive = $pid > 0 && $this->pidAlive($pid);
        if (!$alive) {
            foreach ([$status['last_heartbeat'] ?? null, $status['updated_at'] ?? null, $live['heartbeat_at'] ?? null] as $hb) {
                if (!is_string($hb) || $hb === '') {
                    continue;
                }
                $ts = strtotime($hb);
                if ($ts !== false && (time() - $ts) <= 600) {
                    $alive = true;
                    break;
                }
            }
        }
        $status['process_alive'] = $alive;

        return $status;
    }

    private function readLogTail(string $fileName, int $lines = 40): string
    {
        $dir = rtrim((string) ($this->servicesConfig['log_dir'] ?? (dirname(__DIR__) . '/logs')), '/');
        $path = $dir . '/' . $fileName;
        if (!is_dir($dir)) {
            return '(log folder missing: ' . $dir . ')';
        }
        if (!is_readable($dir) || !is_executable($dir)) {
            return '(web server cannot open log folder: ' . $dir . ')';
        }
        if (!is_file($path)) {
            return '(log not created yet: ' . $path . ')';
        }
        if (!is_readable($path)) {
            return '(web server cannot read: ' . $path . ')';
        }
        $size = filesize($path);
        if ($size === false || $size === 0) {
            return '(empty)';
        }
        $fh = fopen($path, 'rb');
        if ($fh === false) {
            return '(cannot open)';
        }
        $read = (int) min($size, 24000);
        fseek($fh, -$read, SEEK_END);
        $chunk = stream_get_contents($fh) ?: '';
        fclose($fh);
        $parts = preg_split("/\r\n|\n|\r/", $chunk) ?: [];
        $parts = array_values(array_filter($parts, static fn ($l) => $l !== ''));

        return implode("\n", array_slice($parts, -$lines));
    }

    /**
     * @param list<string> $extraArgs
     * @return array<string, mixed>
     */
    private function runBatchScript(string $relativeScript, string $label, array $extraArgs = []): array
    {
        $root = $this->servicesConfig['project_root'] ?? dirname(__DIR__, 2);
        $script = $root . '/' . ltrim($relativeScript, '/');
        if (!is_readable($script)) {
            return ['success' => false, 'message' => 'Script not found: ' . $relativeScript];
        }

        $php = $this->resolvePhpCli();
        $args = '';
        foreach ($extraArgs as $arg) {
            $args .= ' ' . escapeshellarg($arg);
        }

        $cmd = sprintf(
            '%s %s%s 2>&1',
            escapeshellarg($php),
            escapeshellarg($script),
            $args
        );

        @set_time_limit(120);
        $started = microtime(true);
        $output = [];
        $code = 0;
        exec($cmd, $output, $code);
        $duration = round(microtime(true) - $started, 2);

        return [
            'success' => $code === 0,
            'message' => $label . ' exit=' . $code . ' in ' . $duration . 's',
            'label' => $label,
            'exit_code' => $code,
            'duration_seconds' => $duration,
            'output' => implode("\n", array_slice($output, -80)),
        ];
    }

    private function readPauseReason(): ?string
    {
        $flag = $this->servicesConfig['hie_pause_flag'] ?? '';
        if (!is_readable($flag)) {
            return null;
        }

        return trim((string) file_get_contents($flag)) ?: 'Paused';
    }
}
