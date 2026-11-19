<?php
// app/models/reports/PcmiYellowReportModel.php

declare(strict_types=1);

/**
 * PCMI Yellow report model.
 *
 * Main logic:
 * - Visits are identified from evaluations_yellow
 * - Date filtering is applied on evaluations_yellow.date
 * - Medicines are fetched from orders only for the same client and same day
 * - Therefore, orders.date must match evaluations_yellow.date for a visit
 */
final class PcmiYellowReportModel
{
    public function __construct(private PDO $db) {}

    /**
     * Execute a query and return all rows.
     */
    private function fetchAll(string $sql, array $params = []): array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Execute a query and return one row.
     */
    private function fetchOne(string $sql, array $params = []): ?array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Normalize input date into Y-m-d format.
     */
    private function normalizeDate(?string $date): ?string
    {
        if (!$date) {
            return null;
        }

        $ts = strtotime($date);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    /**
     * Build the beginning timestamp of a given date.
     */
    private function dayStart(string $date): string
    {
        return $date . ' 00:00:00';
    }

    /**
     * Build the next day's beginning timestamp.
     * Used for fast "same day" filtering without DATE(column).
     */
    private function nextDayStart(string $date): string
    {
        return date('Y-m-d 00:00:00', strtotime($date . ' +1 day'));
    }

    /**
     * Calculate age in months from stored age/birth date.
     */
    private function calculateAgeInMonths(?string $ageDate): ?int
    {
        if (!$ageDate) {
            return null;
        }

        $birthTs = strtotime($ageDate);
        if (!$birthTs) {
            return null;
        }

        $todayTs = strtotime(date('Y-m-d'));
        return (int) round(($todayTs - $birthTs) / 60 / 60 / 24 / 30);
    }

    /**
     * Get visit keys from evaluations_yellow.
     *
     * This is the main report source.
     * Each visit is one distinct client_id + day from evaluations_yellow.
     */
    private function getVisitKeys(?string $dateFrom = null, ?string $dateTo = null, ?int $clientId = null): array
    {
        $sql = "
            SELECT DISTINCT ey.client_id, DATE(ey.date) AS report_date
            FROM evaluations_yellow ey
            WHERE 1 = 1
        ";
        $params = [];

        if ($dateFrom !== null) {
            $sql .= " AND ey.date >= :date_from_start";
            $params[':date_from_start'] = $this->dayStart($dateFrom);
        }

        if ($dateTo !== null) {
            $sql .= " AND ey.date < :date_to_next";
            $params[':date_to_next'] = $this->nextDayStart($dateTo);
        }

        if ($clientId !== null) {
            $sql .= " AND ey.client_id = :client_id";
            $params[':client_id'] = $clientId;
        }

        $sql .= " ORDER BY report_date ASC, ey.client_id ASC";

        return $this->fetchAll($sql, $params);
    }

    /**
     * Load patient details for one client.
     */
    private function getPatient(int $clientId): ?array
    {
        return $this->fetchOne(
            "SELECT patient_id, beneficiary, chef, age, sex
             FROM patients
             WHERE patient_id = :patient_id
             LIMIT 1",
            [':patient_id' => $clientId]
        );
    }

    /**
     * Load all yellow evaluations for one client on one exact day.
     *
     * Returned as a map indexed by pcmid for fast lookups later.
     */
    private function getEvaluationMap(int $clientId, string $date): array
    {
        $rows = $this->fetchAll(
            "SELECT pcmid, value, comment
             FROM evaluations_yellow
             WHERE client_id = :client_id
               AND date >= :date_start
               AND date < :date_next",
            [
                ':client_id'  => $clientId,
                ':date_start' => $this->dayStart($date),
                ':date_next'  => $this->nextDayStart($date),
            ]
        );

        $map = [];

        foreach ($rows as $row) {
            $pcmid = (int) ($row['pcmid'] ?? 0);
            if ($pcmid <= 0) {
                continue;
            }

            if (!isset($map[$pcmid])) {
                $map[$pcmid] = [
                    'exists'  => true,
                    'value'   => $row['value'] ?? null,
                    'comment' => $row['comment'] ?? null,
                    'rows'    => [],
                ];
            }

            $map[$pcmid]['rows'][] = $row;

            if (($map[$pcmid]['value'] === null || $map[$pcmid]['value'] === '') && isset($row['value'])) {
                $map[$pcmid]['value'] = $row['value'];
            }

            if (($map[$pcmid]['comment'] === null || $map[$pcmid]['comment'] === '') && isset($row['comment'])) {
                $map[$pcmid]['comment'] = $row['comment'];
            }
        }

        return $map;
    }

    /**
     * Check if a PCMID exists in the evaluation map.
     */
    private function hasPcmid(array $evalMap, int $pcmid): bool
    {
        return isset($evalMap[$pcmid]);
    }

    /**
     * Get the first value stored for a PCMID.
     */
    private function getPcmidValue(array $evalMap, int $pcmid): ?string
    {
        return isset($evalMap[$pcmid]['value']) ? (string) $evalMap[$pcmid]['value'] : null;
    }

    /**
     * Get the first comment stored for a PCMID.
     */
    private function getPcmidComment(array $evalMap, int $pcmid): ?string
    {
        return isset($evalMap[$pcmid]['comment']) ? (string) $evalMap[$pcmid]['comment'] : null;
    }

    /**
     * Convert a PCMID=>label list into a boolean item list.
     */
    private function getBooleanItems(array $evalMap, array $labels): array
    {
        $items = [];

        foreach ($labels as $pcmid => $label) {
            $items[] = [
                'pcmid'   => (int) $pcmid,
                'label'   => $label,
                'checked' => $this->hasPcmid($evalMap, (int) $pcmid),
            ];
        }

        return $items;
    }

    /**
     * Load all posologies for one client on one day.
     *
     * Important:
     * Posologies are filtered by the same date window as the yellow visit.
     */
    private function getPosologyMap(int $clientId, string $date): array
    {
        $rows = $this->fetchAll(
            "SELECT item, posologie
             FROM posologies
             WHERE client_id = :client_id
               AND date >= :date_start
               AND date < :date_next",
            [
                ':client_id'  => $clientId,
                ':date_start' => $this->dayStart($date),
                ':date_next'  => $this->nextDayStart($date),
            ]
        );

        $map = [];

        foreach ($rows as $row) {
            $item = trim((string) ($row['item'] ?? ''));
            if ($item === '') {
                continue;
            }

            if (!isset($map[$item])) {
                $map[$item] = (string) ($row['posologie'] ?? '');
            }
        }

        return $map;
    }

    /**
     * Load medicines for one client on the exact same day as the yellow evaluation.
     *
     * Important:
     * This enforces the rule that orders.date must match evaluations_yellow.date.
     */
    private function getMedicines(int $clientId, string $date): array
    {
        $rows = $this->fetchAll(
            "SELECT p.description
             FROM orders o
             INNER JOIN products p ON o.item = p.prod_id
             WHERE o.client_id = :client_id
               AND o.type = 'med'
               AND o.date >= :date_start
               AND o.date < :date_next
             ORDER BY p.description ASC",
            [
                ':client_id'  => $clientId,
                ':date_start' => $this->dayStart($date),
                ':date_next'  => $this->nextDayStart($date),
            ]
        );

        $posologyMap = $this->getPosologyMap($clientId, $date);

        $data = [];
        $i = 0;

        foreach ($rows as $row) {
            $description = trim((string) ($row['description'] ?? ''));
            if ($description === '') {
                continue;
            }

            $i++;

            $data[] = [
                'index'       => $i,
                'description' => $description,
                'posology'    => $posologyMap[$description] ?? null,
            ];
        }

        return $data;
    }

    /**
     * Build the full PCMI Yellow report.
     *
     * Filters:
     * - date_from and date_to are applied on evaluations_yellow.date
     * - client_id is optional
     * - medicines are included only when orders.date matches that same visit day
     */
    public function getReport(?string $dateFrom = null, ?string $dateTo = null, ?int $clientId = null): array
    {
        $dateFrom = $this->normalizeDate($dateFrom);
        $dateTo   = $this->normalizeDate($dateTo);

        $visitKeys = $this->getVisitKeys($dateFrom, $dateTo, $clientId);

        /**
         * Evaluation and classification labels.
         */
        $rmgigbLabels = [
            310 => "Convulsion",
            311 => "Incapable de s'alimenter",
            312 => "Respiration rapide (60 resp/min)",
            313 => "Tirage sous-costal grave",
            314 => "Geignement expiratoire",
            315 => "Movement si stimulation",
            316 => "Pas de mouvement même à la stimulation",
            317 => "Température > 37,5°C",
            318 => "Température < 35,5°C",
            319 => "Rougeur omblical s'étendants à la peau",
            320 => "Pustules cutanées",
            321 => "Infection bactérienne grave ou maladie grave",
            322 => "Infection bactérienne locale",
            323 => "Hypothermie modérée",
            324 => "Infection bactérienne peu probable et pas d'hypothérmie",
        ];

        /**
         * Petit poids section.
         */
        $rppLabels = [
            325 => "< 1500g",
            326 => "Entre 1500g et 2500g",
            327 => "> 2500g",
            328 => "Très Petit Poids",
            329 => "Petit Poids",
            330 => "Pas de Petit Poids",
        ];

        /**
         * Infection oculaire section.
         */
        $rioLabels = [
            331 => "Yeux anflés",
            332 => "Yeux pulerents",
            333 => "Pas d'Yeux enflés ni pulurents",
            334 => "Gonococcie Oculaire Probable",
            335 => "Conjoctivite",
            336 => "Pas d'infection occulaire",
        ];

        /**
         * Ictère néonatal section.
         */
        $rinLabels = [
            337 => "< 24h de vie",
            338 => "> 24h de vie",
            339 => "Mains & pieds",
            340 => "Ictère grave",
            341 => "Ictère",
            342 => "Pas d'Ictère",
        ];

        /**
         * VIH/SIDA section.
         */
        $vihLabels = [
            343 => "Mère et/ou Père séropositif",
            344 => "Sérologie des 2 parents inconue",
            345 => "Un parent séronégatif, l'autre Inconnu",
            346 => "Sérologie des 2 parents négative",
            347 => "Transmission VIH Possible",
            348 => "Transmission VIH Probable",
            349 => "Transmission VIH Peu Probable",
        ];

        /**
         * Difficultés d'alimentation section.
         */
        $daLabels = [
            350 => "Incapable de se nourrir",
            351 => "Incapable de têter",
            352 => "Mauvaise prise de sein",
            353 => "Pas de succion",
            354 => "Succion non efficace",
            355 => "Reçoit d'autres aliments ou liquides",
            356 => "Muguet",
            357 => "Malformation au niveau de la bouche",
            358 => "Maladie ou infection bactérienne grave",
            359 => "Problème d'alimentation",
            360 => "Pas de problème d'alimentation",
        ];

        /**
         * Évaluer l'allaitement section.
         */
        $eaLabels = [
            361 => "Le menton touche le sein",
            362 => "La bouche grandement ouverte",
            363 => "Lèvre inferieur éversé",
            364 => "L'aréole plus visible au dessus",
            365 => "Prise de sein: Bonne",
            366 => "Prise de sein: Mauvaise",
            367 => "Prise de sein: Pas du tout",
            368 => "Succion: Efficace",
            369 => "Succion: Non-Efficace",
            370 => "Succion: Pas du tout",
        ];

        /**
         * Vaccination section.
         */
        $vaccinationLabels = [
            371 => "BCG",
            372 => "Polio 0",
            373 => "Vaccination pas à jour",
        ];

        /**
         * Conseiller la mère section.
         */
        $cmLabels = [
            375 => "Allaitement",
            376 => "Garde le nouveau-né à",
            377 => "Espacement des naissances",
            378 => "Soins du nouveau-né à domicile",
            379 => "Quand revenir",
        ];

        /**
         * Quand revenir immédiatement section.
         */
        $qriLabels = [
            380 => "S'alimente difficilement",
            381 => "Devient plus malade",
            382 => "Développe de la fièvre",
            383 => "Respire rapidement",
            384 => "Respire Léthargique",
            385 => "Respiration difficile",
            386 => "L'abdomen semble froid",
        ];

        /**
         * Suivi results section.
         */
        $suiviStatusLabels = [
            390 => "Amélioré",
            391 => "Détélioré",
            392 => "Stationaire",
            393 => "Non documenté",
            394 => "Décédé",
        ];

        $result = [];
        $i = 0;

        foreach ($visitKeys as $visit) {
            $code = (int) ($visit['client_id'] ?? 0);
            $date = (string) ($visit['report_date'] ?? '');

            if ($code <= 0 || $date === '') {
                continue;
            }

            /**
             * Load patient details for the visit.
             */
            $patient = $this->getPatient($code);
            if (!$patient) {
                continue;
            }

            /**
             * Load all yellow evaluations for the same visit day.
             */
            $evalMap = $this->getEvaluationMap($code, $date);

            $i++;

            $result[] = [
                'serial_no' => $i,
                'date'      => $date,

                'client' => [
                    'code'        => $code,
                    'beneficiary' => $patient['beneficiary'] ?? null,
                    'address'     => $patient['chef'] ?? null,
                    'age_date'    => $patient['age'] ?? null,
                    'age_months'  => $this->calculateAgeInMonths($patient['age'] ?? null),
                    'sex'         => $patient['sex'] ?? null,
                ],

                'measurements' => [
                    'poids'       => $this->getPcmidValue($evalMap, 307),
                    'taille'      => $this->getPcmidValue($evalMap, 211),
                    'temperature' => $this->getPcmidValue($evalMap, 308),
                ],

                'plaintes_actuelles' => $this->getPcmidComment($evalMap, 309),

                'evaluation' => [
                    'maladie_grave_ou_infection_bacterienne_grave' => $this->getBooleanItems($evalMap, $rmgigbLabels),
                    'petit_poids'                                  => $this->getBooleanItems($evalMap, $rppLabels),
                    'infection_oculaire'                           => $this->getBooleanItems($evalMap, $rioLabels),
                    'ictere_neonatal'                              => $this->getBooleanItems($evalMap, $rinLabels),
                    'vih_sida'                                     => $this->getBooleanItems($evalMap, $vihLabels),
                    'difficultes_alimentation'                     => $this->getBooleanItems($evalMap, $daLabels),
                    'allaitement'                                  => $this->getBooleanItems($evalMap, $eaLabels),
                ],

                'vaccination' => $this->getBooleanItems($evalMap, $vaccinationLabels),

                'autres_problemes' => $this->getPcmidComment($evalMap, 374),

                'traitement' => [
                    'medicaments' => $this->getMedicines($code, $date),
                ],

                'conseiller_la_mere' => $this->getBooleanItems($evalMap, $cmLabels),

                'quand_revenir_immediatement' => $this->getBooleanItems($evalMap, $qriLabels),

                'refere_a' => $this->getPcmidComment($evalMap, 387),

                'suivi' => [
                    'rendez_vous_suivi_date' => $this->getPcmidComment($evalMap, 388),
                    'fait_le_date'           => $this->getPcmidComment($evalMap, 389),
                    'resultats'              => $this->getBooleanItems($evalMap, $suiviStatusLabels),
                ],
            ];
        }

        return $result;
    }
}