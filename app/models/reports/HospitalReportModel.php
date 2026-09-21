<?php
//app/models/reports/HospitalReportModel.php

final class HospitalReportModel
{
    public function __construct(private PDO $db) {}

    private function fetchAll(string $sql, array $params = []): array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function visitKey($clientId, $date): string
    {
        return $clientId . '|' . $date;
    }

    public function getReport(string $period): array
    {
        // 🔹 MAIN PATIENT LIST
        $visits = $this->fetchAll("
    SELECT 
        o.client_id,
        o.date,
        o.period,
        p.beneficiary,
        p.age,
        i.insurance,
        ip.categorie
    FROM orders o
    JOIN patients p ON o.client_id = p.patient_id
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id
    WHERE TRIM(LOWER(o.period)) = :period
      AND o.type = 'hospitalisation'
    ORDER BY o.date ASC
", [
    ':period' => strtolower(trim($period))
]);

        if (!$visits) return [];

        $clientIds = array_unique(array_column($visits, 'client_id'));

        // 🔹 DIAGNOSTICS (optimized)
        $diagnostics = [];
        $diagRows = $this->fetchAll("
            SELECT dc.client_id, dc.date, d.english
            FROM diag_client dc
            JOIN diags d ON dc.diag_id = d.id
            WHERE dc.client_id IN (" . implode(',', $clientIds) . ")
        ");

        foreach ($diagRows as $row) {
            $key = $this->visitKey($row['client_id'], $row['date']);
            $diagnostics[$key][] = $row['english'];
        }

        // 🔹 PLAINTES (simplified unified)
       $plaintes = [];

$plainteRows = $this->fetchAll("
    SELECT
        v.patient_id,
        DATE(v.date) AS date,
        pl.plainte
    FROM vital_sign v
    INNER JOIN plaintes pl
        ON pl.id = v.value
    WHERE v.patient_id IN (" . implode(',', array_map('intval', $clientIds)) . ")
      AND v.vital_id = 9
    ORDER BY pl.plainte DESC
");

foreach ($plainteRows as $row) {

    $key = $this->visitKey(
        $row['patient_id'],
        $row['date']
    );

    $plaintes[$key][] = $row['plainte'];
}

        // 🔹 AMBULANCE
        $ambulance = [];
        $ambRows = $this->fetchAll("
            SELECT o.client_id, o.date, a.act
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            WHERE o.type = 'ambulance'
              AND o.client_id IN (" . implode(',', $clientIds) . ")
        ");

        foreach ($ambRows as $row) {
            $key = $this->visitKey($row['client_id'], $row['date']);
            $ambulance[$key][] = $row['act'];
        }

        // 🔹 HOSPITAL DATES
        $hospital = [];
        $hospitalRows = $this->fetchAll("
            SELECT client_id, date, entry_date, exit_date
            FROM hospitals
            WHERE client_id IN (" . implode(',', $clientIds) . ")
        ");

        foreach ($hospitalRows as $row) {
            $key = $this->visitKey($row['client_id'], $row['date']);
            $hospital[$key] = [
                'entry' => $row['entry_date'],
                'exit'  => $row['exit_date']
            ];
        }

        // 🔹 FINAL BUILD
        $rows = [];

        foreach ($visits as $i => $v) {

            $key = $this->visitKey($v['client_id'], $v['date']);

            $rows[] = [
                'no'          => $i + 1,
                'client_id'   => $v['client_id'],
                'name'        => $v['beneficiary'],
                'insurance'   => $v['insurance'],
                'age'         => $v['age'],
                'date'        => $v['date'],

                'plaintes'    => $plaintes[$key] ?? [],
                'diagnostics' => $diagnostics[$key] ?? [],
                'ambulance'   => $ambulance[$key] ?? [],
                'hospital'    => $hospital[$key] ?? [],
            ];
        }

        return $rows;
    }
}