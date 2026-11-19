<?php

require_once __DIR__ . '/../../config/Database.php';

class ServiceMetricsModel
{
    private $db;

    public function __construct($db = null)
    {
        if ($db) {
            $this->db = $db;
            return;
        }

        $database = new Database();
        $this->db = $database->connect();
        if (!$this->db) {
            throw new RuntimeException('DB connection failed');
        }
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    // Base WHERE clause for all queries
    private function baseWhere(): string
    {
        return "c.discharge = 0 AND p.patient_id IS NOT NULL AND p.beneficiary IS NOT NULL AND p.beneficiary <> ''";
    }

    // Map services into service groups
    //
    // FIXED: the OPHTALMOLOGY branch below used to compare against
    // 'OPHTALMOLOGY' (P-H), but the services table / patient-routing
    // dropdown (client_servicesx.php option value=3) actually stores this
    // service as 'OPTHALMOLOGY' (P-T) - the same spelling already used in
    // app/models/reports/ReportconsxModel.php's service_id map. The P-H
    // spelling never matched any real row, so this dashboard's Ophthalmology
    // KPI silently showed 0 regardless of actual activity. Only the
    // compared-against string is corrected; the output group name stays
    // 'OPHTALMOLOGY' so $serviceKeys below and manager/dashboard.php's
    // serviceKeyMap don't need to change.
    private function serviceCase(): string
    {
        return "CASE
        WHEN s.service IN ('OPD ADULTS') THEN 'OPD'
        WHEN s.service IN ('CPN') THEN 'ANC'
        WHEN s.service IN ('PF') THEN 'FAMILY PLANNING'
        WHEN s.service IN ('PCIME KIDS') THEN 'IMCI'
        WHEN s.service IN ('MATERNITY') THEN 'MATERNITY'
        WHEN s.service IN ('MENTAL HEALTH') THEN 'MENTAL HEALTH'
        WHEN s.service IN ('NCDs') THEN 'NCDS MANAGEMENT'
        WHEN s.service IN ('DENTISTRY') THEN 'DENTISTRY'
        WHEN s.service IN ('TRANSFER') THEN 'TRANSFER'
        WHEN s.service IN ('OPTHALMOLOGY', 'OPHTALMOLOGY', 'EYE CARE') THEN 'OPHTALMOLOGY'
        WHEN s.service IN ('ARV') THEN 'ARV'
        WHEN s.service IN ('EMERGENCY') THEN 'EMERGENCY'
        WHEN s.service IN ('PHYSIOTHERAPY') THEN 'PHYSIOTHERAPY'
        WHEN s.service IN ('SURGERY') THEN 'SURGERY'
        WHEN s.service IN ('ECHOGRAPHY') THEN 'ECHOGRAPHY'
        WHEN s.service IN ('RECEPTION') THEN 'RECEPTION'
        ELSE NULL
        END";
    }

    // Get service stats including lab metrics
    public function getServiceStats(?string $fromDate, ?string $toDate, string $today, ?int $serviceId): array
    {
        $useRange = ($fromDate && $toDate) ? 1 : 0;
        $serviceWhere = '';
        $params = [
            ':today' => $today,
            ':use_range' => $useRange,
            ':from_date' => $fromDate ?? $today,
            ':to_date' => $toDate ?? $today
        ];

        if ($serviceId !== null) {
            $serviceWhere = " AND c.service_id = :service_id";
            $params[':service_id'] = $serviceId;
        }

        // Fetch normal service stats (excluding lab, pharmacy handled separately)
        $stmt = $this->db->prepare(
            "SELECT
                {$this->serviceCase()} AS service_group,
                COUNT(DISTINCT c.client_id) AS total_all,
                COUNT(DISTINCT CASE WHEN c.date = :today THEN c.client_id END) AS total_today,
                COUNT(DISTINCT CASE WHEN :use_range = 1 AND c.date BETWEEN :from_date AND :to_date THEN c.client_id END) AS total_range
             FROM clientts c
             INNER JOIN patients p ON p.patient_id = c.client_id
             LEFT JOIN services s ON s.id = c.service_id
             WHERE {$this->baseWhere()}{$serviceWhere}
             GROUP BY service_group
             HAVING service_group IS NOT NULL"
        );

        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Define all service keys (including Laboratory)
        $serviceKeys = [
            'OPD',
            'Laboratory',
            'PHARMACY',
            'IMCI',
            'MATERNITY',
            'ANC',
            'FAMILY PLANNING',
            'MENTAL HEALTH',
            'NCDS MANAGEMENT',
            'SURGERY',
            'ECHOGRAPHY',
            'IPD',
            'DENTISTRY',
            'TRANSFER',
            'OPHTALMOLOGY',
            'SALES INVOICES',
            'IREMBO TRANSACTIONS',
            'E-TRANSFER',
            'E-TRANSFER SHARED',
            'E-TRANSFER NOT SHARED',
        ];
        // Initialize service stats with 0
        $serviceStats = [];
        foreach ($serviceKeys as $key) {
            $serviceStats[$key] = [
                'service' => $key,
                'total_patients' => 0,
                'total_patients_today' => 0,
                'total_patients_range' => 0
            ];
        }

        // Fill normal services from clientts
        foreach ($rows as $row) {
            $key = $row['service_group'];
            if (!isset($serviceStats[$key])) continue;

            $serviceStats[$key]['total_patients'] = (int)$row['total_all'];
            $serviceStats[$key]['total_patients_today'] = (int)$row['total_today'];
            $serviceStats[$key]['total_patients_range'] = (int)$row['total_range'];
        }

        // Add laboratory metrics (independent of service)
        $lab = $this->getLabMetrics($fromDate ?? $today, $toDate ?? $today, $today);
        $serviceStats['Laboratory']['total_patients'] = (int)$lab['total_range'];
        $serviceStats['Laboratory']['total_patients_today'] = (int)$lab['total_today'];
        $serviceStats['Laboratory']['total_patients_range'] = (int)$lab['total_range'];
        // pharmacy handled separately
        $pharmacy = $this->getPharmacyMetrics($fromDate ?? $today, $toDate ?? $today, $today);
        $serviceStats['PHARMACY']['total_patients'] = (int)$pharmacy['total_range'];
        $serviceStats['PHARMACY']['total_patients_today'] = (int)$pharmacy['total_today'];
        $serviceStats['PHARMACY']['total_patients_range'] = (int)$pharmacy['total_range'];
        // IPD metrics (independent metric)
        $ipd = $this->getIPDMetrics($fromDate ?? $today, $toDate ?? $today, $today);

        $serviceStats['IPD']['total_patients'] =
            (int)$ipd['total_range'];

        $serviceStats['IPD']['total_patients_today'] =
            (int)$ipd['total_today'];

        $serviceStats['IPD']['total_patients_range'] =
            (int)$ipd['total_range'];

        // Sales invoices (independent metric)
        $sales = $this->getSalesInvoiceMetrics($fromDate ?? $today, $toDate ?? $today, $today);

        $serviceStats['SALES INVOICES']['total_patients'] =
            (int)$sales['total_range'];

        $serviceStats['SALES INVOICES']['total_patients_today'] =
            (int)$sales['total_today'];

        $serviceStats['SALES INVOICES']['total_patients_range'] =
            (int)$sales['total_range'];
        // IREMBO transactions (independent metric)
        $irembo = $this->getIremboMetrics($fromDate ?? $today, $toDate ?? $today, $today);
        $serviceStats['IREMBO TRANSACTIONS']['total_patients'] = (int)$irembo['total_range'];
        $serviceStats['IREMBO TRANSACTIONS']['total_patients_today'] = (int)$irembo['total_today'];
        $serviceStats['IREMBO TRANSACTIONS']['total_patients_range'] = (int)$irembo['total_range'];

        // E-TRANSFER metrics (independent metric)
        $etransfer = $this->getETransferMetrics($fromDate ?? $today, $toDate ?? $today, $today);
        $serviceStats['E-TRANSFER']['total_patients'] = (int)$etransfer['total_range'];
        $serviceStats['E-TRANSFER']['total_patients_today'] = (int)$etransfer['total_today'];
        $serviceStats['E-TRANSFER']['total_patients_range'] = (int)$etransfer['total_range'];

        // E-TRANSFER shared metrics
        $serviceStats['E-TRANSFER SHARED']['total_patients'] = (int)$etransfer['shared_range'];
        $serviceStats['E-TRANSFER SHARED']['total_patients_today'] = (int)$etransfer['shared_today'];
        $serviceStats['E-TRANSFER SHARED']['total_patients_range'] = (int)$etransfer['shared_range'];
        // E-TRANSFER not shared metrics
        $serviceStats['E-TRANSFER NOT SHARED']['total_patients'] = (int)$etransfer['not_shared_range'];
        $serviceStats['E-TRANSFER NOT SHARED']['total_patients_today'] = (int)$etransfer['not_shared_today'];
        $serviceStats['E-TRANSFER NOT SHARED']['total_patients_range'] = (int)$etransfer['not_shared_range'];

        // IPD / Hospitalized patients
        $ipd = $this->getIpdMetrics($fromDate ?? $today, $toDate ?? $today, $today);

        $serviceStats['IPD']['total_patients'] = (int)$ipd['total_range'];
        $serviceStats['IPD']['total_patients_today'] = (int)$ipd['total_today'];
        $serviceStats['IPD']['total_patients_range'] = (int)$ipd['total_range'];

        // If no range specified, total_range = total_patients
        if (!$useRange) {
            foreach ($serviceStats as $key => $stats) {
                $serviceStats[$key]['total_patients_range'] = $stats['total_patients'];
            }
        }

        return array_values($serviceStats);
    }

    // Get lab metrics independently of services
    //
    // FIXED: this used to count DISTINCT patients from `orders` where
    // type='laboratoire' - i.e. exams ORDERED, which can include exams
    // later cancelled or never actually run. Switched to `lab_results`
    // (a row only exists once a lab technician submits a result via
    // laboratory/process.php - the same table the OPD page's "Lab Results"
    // button counts from), so "Total Lab Exams" means exams actually
    // COMPLETED, consistent with "Total Pharmacy Dispensed" meaning
    // medication actually dispensed rather than just prescribed.
    public function getLabMetrics(string $fromDate, string $toDate, string $today): array
    {
        $sql = "SELECT
        COUNT(DISTINCT lr.client_id) AS total_range,
        COUNT(DISTINCT CASE WHEN lr.date = :today THEN lr.client_id END) AS total_today
        FROM lab_results lr
        INNER JOIN patients p ON lr.client_id = p.patient_id
        WHERE lr.date BETWEEN :from AND :to
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':from' => $fromDate,
            ':to' => $toDate,
            ':today' => $today
        ]);

        return $stmt->fetch() ?: ['total_range' => 0, 'total_today' => 0];
    }
    // get IREMBO Transaction metrics (independent of service)
    public function getIremboMetrics(string $fromDate, string $toDate, string $today): array
    {
        $sql = "SELECT COUNT(DISTINCT r.receipt_id) AS total_range,COUNT(DISTINCT CASE
                WHEN DATE(r.receipt_date) = :today
                THEN r.receipt_id
            END) AS total_today
        FROM receipts r
        WHERE  r.irembo_status = 1 AND r.irembo_invoice IS NOT NULL AND r.deleted = 0 AND DATE(r.receipt_date) BETWEEN :from AND :to ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':from'  => $fromDate,
            ':to'    => $toDate,
            ':today' => $today
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total_range' => 0,
            'total_today' => 0
        ];
    }
    // get e-transfer metrics (independent of service)
    //
    // FIXED: "shared" used to require encounter_patients.date to fall on the
    // exact same calendar day as referral.created_at. HIE uploads in this
    // app run as an async/batched pipeline (see rhie_upload_queue etc.), so
    // a referral genuinely shared a day or more after it was created was
    // being miscounted as "not shared". The join below now only checks
    // whether the client was EVER pushed as a referral encounter, dropping
    // the same-day requirement - consistent with every other metric on this
    // dashboard, which counts DISTINCT clients rather than same-day events.
    public function getETransferMetrics(string $fromDate, string $toDate, string $today): array
    {
        $sql = "SELECT
            COUNT(DISTINCT r.client_id) AS total_range,

            COUNT(DISTINCT CASE
                WHEN DATE(r.created_at) = :today
                THEN r.client_id
            END) AS total_today,

            COUNT(DISTINCT CASE
                WHEN ep.client_id IS NOT NULL
                THEN r.client_id
            END) AS shared_range,

            COUNT(DISTINCT CASE
                WHEN ep.client_id IS NOT NULL
                 AND DATE(r.created_at) = :today
                THEN r.client_id
            END) AS shared_today,

            COUNT(DISTINCT r.client_id)
                - COUNT(DISTINCT CASE
                    WHEN ep.client_id IS NOT NULL
                    THEN r.client_id
                  END) AS not_shared_range,

            COUNT(DISTINCT CASE
                WHEN DATE(r.created_at) = :today
                THEN r.client_id
            END)
                - COUNT(DISTINCT CASE
                    WHEN ep.client_id IS NOT NULL
                     AND DATE(r.created_at) = :today
                    THEN r.client_id
                  END) AS not_shared_today

        FROM referral r

        INNER JOIN clientts c
            ON c.client_id = r.client_id

        LEFT JOIN (
            SELECT DISTINCT client_id
            FROM encounter_patients
            WHERE type = 'referral'
        ) ep
            ON ep.client_id = r.client_id

        WHERE DATE(r.created_at) BETWEEN :from AND :to
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':from'  => $fromDate,
            ':to'    => $toDate,
            ':today' => $today
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total_range'      => 0,
            'total_today'      => 0,
            'shared_range'     => 0,
            'shared_today'     => 0,
            'not_shared_range' => 0,
            'not_shared_today' => 0,
        ];
    }
    // pharmacy handled separately
    public function getPharmacyMetrics(string $fromDate, string $toDate, string $today): array
    {
        $sql = "SELECT
            COUNT(DISTINCT o.client_id) AS total_range,
            COUNT(DISTINCT CASE WHEN o.date = :today THEN o.client_id END) AS total_today
        FROM orders o
        LEFT JOIN patients p ON o.client_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        WHERE o.item NOT IN (288)
          AND o.type = 'med'
          AND o.quantity > 0
          AND o.date BETWEEN :from AND :to";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':from' => $fromDate,
            ':to' => $toDate,
            ':today' => $today
        ]);

        return $stmt->fetch() ?: ['total_range' => 0, 'total_today' => 0];
    }
    // IPD metrics can be added similarly based on specific service IDs or other criteria
    public function getIPDMetrics(string $fromDate, string $toDate, string $today): array
    {
        $sql = "    SELECT 
            COUNT(DISTINCT h.client_id) AS total_range,
            COUNT(DISTINCT CASE WHEN DATE(h.date) = :today THEN h.client_id END) AS total_today
        FROM hospitals h
        INNER JOIN clientts c 
            ON c.client_id = h.client_id
            AND DATE(c.date) = DATE(h.date)
        INNER JOIN patients p 
            ON p.patient_id = h.client_id
        WHERE DATE(h.date) BETWEEN :from AND :to
        AND EXISTS (
                SELECT 1
                FROM orders o
                WHERE o.client_id = h.client_id
                AND o.type = 'hospitalisation'
                AND o.deleted = 0
        )
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':from'  => $fromDate,
            ':to'    => $toDate,
            ':today' => $today
        ]);

        return $stmt->fetch() ?: [
            'total_range' => 0,
            'total_today' => 0
        ];
    }

    // sales invoice metrics can be added similarly
    //
    // FIXED: was filtering o.insured = 1, which counts INSURED orders -
    // largely the same population already tracked by the OPD/Irembo/other
    // service cards on this dashboard. "Sales Invoices" is the private/
    // cash-sale line (walk-in purchases not billed to an insurer), so this
    // now filters o.insured = 0 to count that distinct population instead.
    public function getSalesInvoiceMetrics(string $fromDate, string $toDate, string $today): array
    {
        $sql = "SELECT
        COUNT(DISTINCT o.client_id) AS total_range,
        COUNT(DISTINCT CASE WHEN o.date = :today THEN o.client_id END) AS total_today
        FROM orders o
        INNER JOIN patients p ON p.patient_id = o.client_id
        WHERE o.insured = 0
        AND o.deleted = 0
        AND o.quantity > 0
        AND o.date BETWEEN :from AND :to

        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':from'  => $fromDate,
            ':to'    => $toDate,
            ':today' => $today
        ]);

        return $stmt->fetch() ?: [
            'total_range' => 0,
            'total_today' => 0
        ];
    }
    // count ipd / hospitalized patients metrics
    // public function getIpdMetrics(string $fromDate, string $toDate, string $today): array
    // {
    //     $sql = "SELECT
    //         COUNT(DISTINCT h.client_id) AS total_range,
    //         COUNT(DISTINCT CASE
    //             WHEN DATE(h.date) = :today THEN h.client_id
    //         END) AS total_today
    //         FROM hospitals h
    //         INNER JOIN patients p ON h.client_id = p.patient_id
    //         WHERE h.date >= :from
    //         AND h.date < DATE_ADD(:to, INTERVAL 1 DAY)
    //     ";

    //     $stmt = $this->db->prepare($sql);
    //     $stmt->execute([
    //         ':from' => $fromDate,
    //         ':to' => $toDate,
    //         ':today' => $today
    //     ]);

    //     return $stmt->fetch() ?: ['total_range' => 0, 'total_today' => 0];
    // }




    // Count total records for optional service/date range
    public function countRecords(?string $fromDate, ?string $toDate, ?int $serviceId): int
    {
        $dateClause = '';
        $params = [];

        if ($fromDate && $toDate) {
            $dateClause = " AND c.date BETWEEN :from_date AND :to_date";
            $params[':from_date'] = $fromDate;
            $params[':to_date'] = $toDate;
        }

        if ($serviceId !== null) {
            $dateClause .= " AND c.service_id = :service_id";
            $params[':service_id'] = $serviceId;
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total_records
             FROM clientts c
             INNER JOIN patients p ON p.patient_id = c.client_id
             LEFT JOIN services s ON s.id = c.service_id
             WHERE {$this->baseWhere()}{$dateClause}"
        );

        $stmt->execute($params);
        $row = $stmt->fetch();

        return (int) ($row['total_records'] ?? 0);
    }

    // Get paginated records for optional service/date range
    public function getRecords(?string $fromDate, ?string $toDate, ?int $serviceId, int $limit, int $offset): array
    {
        $dateClause = '';
        $params = [];

        if ($fromDate && $toDate) {
            $dateClause = " AND c.date BETWEEN :from_date AND :to_date";
            $params[':from_date'] = $fromDate;
            $params[':to_date'] = $toDate;
        }

        if ($serviceId !== null) {
            $dateClause .= " AND c.service_id = :service_id";
            $params[':service_id'] = $serviceId;
        }

        $stmt = $this->db->prepare(
            "SELECT
                c.mouvement_id,
                c.client_id,
                p.beneficiary AS patient_name,
                c.service_id,
                s.service AS service_name,
                {$this->serviceCase()} AS service_group,
                c.date
             FROM clientts c
             INNER JOIN patients p ON p.patient_id = c.client_id
             LEFT JOIN services s ON s.id = c.service_id
             WHERE {$this->baseWhere()}{$dateClause}
             ORDER BY c.date DESC, c.time DESC, c.mouvement_id DESC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}