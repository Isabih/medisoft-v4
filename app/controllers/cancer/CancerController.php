<?php
require_once __DIR__ . '/../../models/cancer/CancerAccess.php';
require_once __DIR__ . '/../../models/cancer/CancerRules.php';
require_once __DIR__ . '/../../models/cancer/CancerVisitModel.php';
require_once __DIR__ . '/../../models/cancer/CancerReportModel.php';
require_once __DIR__ . '/../../models/cancer/CancerService.php';

class CancerDenied extends RuntimeException
{
    public function __construct(string $message = 'Your role may not record cancer screening data')
    {
        parent::__construct($message);
    }
}

class CancerController
{
    private PDO $db;
    private int $userId;
    private string $role;
    private CancerVisitModel $visits;
    private CancerReportModel $reports;

    public function __construct(PDO $db, int $userId, string $role)
    {
        $this->db = $db;
        $this->userId = $userId;
        $this->role = strtolower($role);
        $this->visits = new CancerVisitModel($db);
        $this->reports = new CancerReportModel($db);
    }

    public function visitGet(array $q): array
    {
        [$pid, $date] = $this->key($q);
        $bundle = $this->visits->loadBundle($pid, $date);

        return $bundle + [
            'queued' => $this->visits->queued($pid, $date),
            'can_write' => CancerAccess::canWrite($this->role),
            'warnings' => [],
            'service_id' => CancerService::id($this->db),
        ];
    }

    public function visitSave(array $in): array
    {
        $this->guardWrite();
        [$pid, $date] = $this->key($in);
        $fields = [];
        foreach (['programme', 'entry_mode', 'service_unit', 'disposition', 'next_appointment', 'payload', 'payload_json'] as $f) {
            if (array_key_exists($f, $in)) {
                $fields[$f === 'payload' ? 'payload_json' : $f] = $in[$f];
            }
        }
        $row = $this->tx(function () use ($pid, $date, $fields) {
            $id = $this->visits->ensure($pid, $date, $this->userId);
            return $this->visits->saveHeader($id, $fields, $this->userId);
        });

        return ['visit' => CancerVisitModel::presentVisit($row), 'can_write' => true];
    }

    public function cervicalSave(array $in): array
    {
        $this->guardWrite();
        [$pid, $date] = $this->key($in);
        $followup = !empty($in['followup']);
        $payload = is_array($in['payload'] ?? null) ? $in['payload'] : [];
        $warnings = $followup
            ? CancerRules::cervicalWarnings($payload + ['entry_mode' => 'followup', 'followup_reason' => $in['followup_reason'] ?? ($payload['followup_reason'] ?? null)])
            : CancerRules::cervicalWarnings($payload);
        $section = $this->tx(function () use ($pid, $date, $in, $followup) {
            $id = $this->visits->ensure($pid, $date, $this->userId);
            $prog = $followup ? 'cervical' : ($in['programme'] ?? 'cervical');
            $this->visits->saveHeader($id, [
                'programme' => $prog,
                'entry_mode' => $in['entry_mode'] ?? ($in['payload']['entry_mode'] ?? null),
                'service_unit' => $in['service_unit'] ?? ($in['payload']['service_unit'] ?? null),
                'disposition' => $in['disposition'] ?? ($in['payload']['disposition'] ?? null),
                'next_appointment' => $in['next_appointment'] ?? ($in['payload']['next_appointment'] ?? null),
            ], $this->userId);

            return $this->visits->upsertCervical($id, $in, $followup);
        });

        return [
            $followup ? 'cervical_followup' : 'cervical' => $section,
            'warnings' => $warnings,
            'can_write' => true,
        ];
    }

    public function breastSave(array $in): array
    {
        $this->guardWrite();
        [$pid, $date] = $this->key($in);
        $payload = is_array($in['payload'] ?? null) ? $in['payload'] : [];
        $warnings = CancerRules::breastWarnings($payload + [
            'entry_mode' => $in['entry_mode'] ?? ($payload['entry_mode'] ?? null),
            'followup_reason' => $in['followup_reason'] ?? ($payload['followup_reason'] ?? null),
            'referral_in_reason' => $payload['referral_in_reason'] ?? null,
            'service_unit' => $in['service_unit'] ?? ($payload['service_unit'] ?? null),
            'exam_reason' => $in['exam_reason'] ?? ($payload['exam_reason'] ?? null),
            'cbe_finding' => $in['cbe_finding'] ?? ($payload['cbe_finding'] ?? null),
            'clinical_diagnosis' => $in['clinical_diagnosis'] ?? ($payload['clinical_diagnosis'] ?? null),
            'disposition' => $in['disposition'] ?? ($payload['disposition'] ?? null),
            'hiv_status' => $payload['hiv_status'] ?? null,
        ]);
        $section = $this->tx(function () use ($pid, $date, $in) {
            $id = $this->visits->ensure($pid, $date, $this->userId);
            $this->visits->saveHeader($id, [
                'programme' => 'breast',
                'entry_mode' => $in['entry_mode'] ?? ($in['payload']['entry_mode'] ?? null),
                'service_unit' => $in['service_unit'] ?? ($in['payload']['service_unit'] ?? null),
                'disposition' => $in['disposition'] ?? ($in['payload']['disposition'] ?? null),
                'next_appointment' => $in['next_appointment'] ?? ($in['payload']['next_appointment'] ?? null),
            ], $this->userId);

            return $this->visits->upsertBreast($id, $in);
        });

        return ['breast' => $section, 'warnings' => $warnings, 'can_write' => true];
    }

    public function hpvSave(array $in): array
    {
        $this->guardWrite();
        [$pid, $date] = $this->key($in);
        $section = $this->tx(function () use ($pid, $date, $in) {
            $id = $this->visits->ensure($pid, $date, $this->userId);

            return $this->visits->upsertHpv($id, $in);
        });

        return ['hpv_lab' => $section, 'can_write' => true];
    }

    public function usRequestSave(array $in): array
    {
        $this->guardWrite();
        [$pid, $date] = $this->key($in);
        $section = $this->tx(function () use ($pid, $date, $in) {
            $id = $this->visits->ensure($pid, $date, $this->userId);
            $bundle = $this->visits->loadBundle($pid, $date);
            $prev = is_array($bundle['breast']['payload'] ?? null) ? $bundle['breast']['payload'] : [];
            $prev['us_requested'] = 1;
            $this->visits->upsertBreast($id, [
                'us_requested' => 1,
                'exam_reason' => $bundle['breast']['exam_reason'] ?? ($prev['exam_reason'] ?? null),
                'cbe_finding' => $bundle['breast']['cbe_finding'] ?? ($prev['cbe_finding'] ?? null),
                'clinical_diagnosis' => $bundle['breast']['clinical_diagnosis'] ?? ($prev['clinical_diagnosis'] ?? null),
                'disposition' => $bundle['breast']['disposition'] ?? ($prev['disposition'] ?? null),
                'next_appointment' => $bundle['breast']['next_appointment'] ?? ($prev['next_appointment'] ?? null),
                'payload' => $prev,
            ]);

            return $this->visits->upsertUsRequest($id, $in);
        });

        return ['us_request' => $section, 'can_write' => true];
    }

    public function usReportSave(array $in): array
    {
        $this->guardWrite();
        [$pid, $date] = $this->key($in);
        $section = $this->tx(function () use ($pid, $date, $in) {
            $id = $this->visits->ensure($pid, $date, $this->userId);

            return $this->visits->upsertUsReport($id, $in);
        });

        return ['us_report' => $section, 'can_write' => true];
    }

    public function worklist(array $q): array
    {
        $date = $q['date'] ?? '';
        if (!CancerRules::validDate(is_string($date) ? $date : '')) {
            throw new InvalidArgumentException('date must be YYYY-MM-DD');
        }
        $service = (int) ($q['service'] ?? 0);
        $sid = CancerService::id($this->db);
        if ($sid === null || $service !== $sid) {
            throw new InvalidArgumentException('Not a cancer screening service');
        }
        $r = $this->reports->worklist($date);

        return ['date' => $date, 'available' => $r['available'], 'rows' => $r['rows']];
    }

    private function key(array $in): array
    {
        $pid = $in['patient_id'] ?? ($in['client_id'] ?? null);
        $date = $in['date'] ?? null;
        if (is_bool($pid) || !is_scalar($pid) || !ctype_digit((string) $pid) || (int) $pid <= 0) {
            throw new InvalidArgumentException('patient_id is required');
        }
        if (!CancerRules::validDate(is_string($date) ? $date : null)) {
            throw new InvalidArgumentException('date must be YYYY-MM-DD');
        }

        return [(int) $pid, (string) $date];
    }

    private function guardWrite(): void
    {
        if (!CancerAccess::canWrite($this->role)) {
            throw new CancerDenied();
        }
    }

    private function tx(callable $fn)
    {
        $own = !$this->db->inTransaction();
        if ($own) {
            $this->db->beginTransaction();
        }
        try {
            $result = $fn();
            if ($own) {
                $this->db->commit();
            }

            return $result;
        } catch (Throwable $e) {
            if ($own && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
