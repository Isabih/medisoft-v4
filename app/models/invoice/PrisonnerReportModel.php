<?php
// app/models/invoice/PrisonnerReportModel.php
declare(strict_types=1);

final class PrisonnerReportModel
{
    public function __construct(private PDO $pdo) {}

    public function fetchSummaryByPeriod(string $period, int $insuId = 18): array
    {
        $sql = "
            SELECT
                o.period AS period,
                p.insurance_code AS beneficiary_affiliation_number,
                p.age AS beneficiary_age,
                p.sex AS beneficiary_sex,
                p.beneficiary AS beneficiary_names,
                p.tel AS phone_number,

                COALESCE(SUM(CASE WHEN o.type = 'consultation'     THEN (o.unityp * o.quantity) ELSE 0 END), 0) AS cost_consultation,
                COALESCE(SUM(CASE WHEN o.type = 'laboratoire'      THEN (o.unityp * o.quantity) ELSE 0 END), 0) AS cost_laboratory_tests,
                COALESCE(SUM(CASE WHEN o.type = 'TM'               THEN (o.unityp * o.quantity) ELSE 0 END), 0) AS cost_medical_imaging,
                COALESCE(SUM(CASE WHEN o.type = 'hospitalization'  THEN (o.unityp * o.quantity) ELSE 0 END), 0) AS cost_hospitalisation,
                COALESCE(SUM(CASE WHEN o.type = 'soins'            THEN (o.unityp * o.quantity) ELSE 0 END), 0) AS cost_procedures_materials,
                COALESCE(SUM(CASE WHEN o.type = 'ambulance'        THEN (o.unityp * o.quantity) ELSE 0 END), 0) AS cost_ambulance,
                COALESCE(SUM(CASE WHEN o.type = 'consommable'      THEN (o.unityp * o.quantity) ELSE 0 END), 0) AS cost_other_consumables,
                COALESCE(SUM(CASE WHEN o.type = 'med'              THEN (o.unityp * o.quantity) ELSE 0 END), 0) AS cost_medicines,

                COALESCE(SUM(o.unityp * o.quantity), 0) AS total_amount
            FROM orders o
            INNER JOIN patients p
                ON p.patient_id = o.client_id
            INNER JOIN insurance_patients ip
                ON ip.id = p.insurance_id
            INNER JOIN insurances i
                ON i.id = ip.insu_id
            WHERE i.id = ?
              AND o.period = ?
            GROUP BY
                o.period,
                p.patient_id,
                p.insurance_code,
                p.age,
                p.sex,
                p.beneficiary,
                p.tel
            ORDER BY p.beneficiary ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$insuId, $period]);

        return $stmt->fetchAll();
    }

    public function computeTotals(array $rows): array
    {
        $totals = [
            "cost_consultation" => 0.0,
            "cost_laboratory_tests" => 0.0,
            "cost_medical_imaging" => 0.0,
            "cost_hospitalisation" => 0.0,
            "cost_procedures_materials" => 0.0,
            "cost_ambulance" => 0.0,
            "cost_other_consumables" => 0.0,
            "cost_medicines" => 0.0,
            "total_amount" => 0.0,
        ];

        foreach ($rows as $r) {
            $totals["cost_consultation"] += (float)$r["cost_consultation"];
            $totals["cost_laboratory_tests"] += (float)$r["cost_laboratory_tests"];
            $totals["cost_medical_imaging"] += (float)$r["cost_medical_imaging"];
            $totals["cost_hospitalisation"] += (float)$r["cost_hospitalisation"];
            $totals["cost_procedures_materials"] += (float)$r["cost_procedures_materials"];
            $totals["cost_ambulance"] += (float)$r["cost_ambulance"];
            $totals["cost_other_consumables"] += (float)$r["cost_other_consumables"];
            $totals["cost_medicines"] += (float)$r["cost_medicines"];
            $totals["total_amount"] += (float)$r["total_amount"];
        }

        return $totals;
    }
}