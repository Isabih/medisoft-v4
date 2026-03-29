<?php
// app/models/reports/PcmiRedReportModel.php

declare(strict_types=1);

final class PcmiRedReportModel
{
    public function __construct(private PDO $db) {}

    /**
     * Fetch multiple rows safely.
     */
    private function fetchAll(string $sql, array $params = []): array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Fetch single row safely.
     */
    private function fetchOne(string $sql, array $params = []): ?array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Fetch single scalar safely.
     */
    private function fetchColumn(string $sql, array $params = []): mixed
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchColumn();
    }

    /**
     * Convert truthy existence of a pcmid row to boolean.
     */
    private function hasPcmid(array $evals, int $pcmid): bool
    {
        return isset($evals[$pcmid]);
    }

    /**
     * Get value field for a given pcmid.
     */
    private function getValue(array $evals, int $pcmid, mixed $default = null): mixed
    {
        return $evals[$pcmid]['value'] ?? $default;
    }

    /**
     * Get comment field for a given pcmid.
     */
    private function getComment(array $evals, int $pcmid, mixed $default = null): mixed
    {
        return $evals[$pcmid]['comment'] ?? $default;
    }

    /**
     * Calculate age in months from patients.age date value.
     */
    private function ageInMonths(?string $birthDate): ?int
    {
        if (!$birthDate) {
            return null;
        }

        try {
            $dob = new DateTime($birthDate);
            $now = new DateTime();
            $diff = $dob->diff($now);
            return ($diff->y * 12) + $diff->m;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Load all evaluations for one consultation into a pcmid-indexed array.
     */
    private function getEvaluationsForVisit(int|string $clientId, string $date): array
    {
        $rows = $this->fetchAll(
            "SELECT pcmid, value, comment, user_id
             FROM evaluations_red
             WHERE client_id = :client_id
               AND DATE(date) = :visit_date",
            [
                ':client_id' => $clientId,
                ':visit_date' => $date,
            ]
        );

        $mapped = [];
        foreach ($rows as $row) {
            $mapped[(int) $row['pcmid']] = $row;
        }

        return $mapped;
    }

    /**
     * Get provider full name from any evaluation row's user_id.
     */
    private function getProviderName(array $evals): ?string
    {
        $userId = null;

        foreach ($evals as $row) {
            if (!empty($row['user_id'])) {
                $userId = (int) $row['user_id'];
                break;
            }
        }

        if (!$userId) {
            return null;
        }

        return $this->fetchColumn(
            "SELECT fullname FROM users WHERE id = :id LIMIT 1",
            [':id' => $userId]
        ) ?: null;
    }

    /**
     * Get medicines prescribed on the same consultation date.
     * orders.date must equal consultation date.
     */
    private function getMedicines(int|string $clientId, string $date): array
    {
        $rows = $this->fetchAll(
            "SELECT
                p.description AS medicine_name,
                (
                    SELECT po.posologie
                    FROM posologies po
                    WHERE po.item = p.description
                      AND po.client_id = :client_id
                      AND DATE(po.date) = :visit_date
                    LIMIT 1
                ) AS posologie
             FROM orders o
             INNER JOIN products p ON o.item = p.prod_id
             WHERE o.client_id = :client_id
               AND o.type = 'med'
               AND DATE(o.date) = :visit_date
             ORDER BY o.order_id ASC",
            [
                ':client_id' => $clientId,
                ':visit_date' => $date,
            ]
        );

        return array_map(
            static fn(array $r): array => [
                'medicine_name' => $r['medicine_name'],
                'posologie'     => $r['posologie'],
            ],
            $rows
        );
    }

    /**
     * Main public report method.
     * Filtering is based only on date_from and date_to.
     */
    public function getReport(?string $dateFrom = null, ?string $dateTo = null): array
    {
        $where = [];
        $params = [];

        if (!empty($dateFrom)) {
            $where[] = "DATE(er.date) >= :date_from";
            $params[':date_from'] = $dateFrom;
        }

        if (!empty($dateTo)) {
            $where[] = "DATE(er.date) <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $sql = "
            SELECT DISTINCT er.client_id, DATE(er.date) AS visit_date
            FROM evaluations_red er
        ";

        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $sql .= " ORDER BY DATE(er.date) ASC, er.client_id ASC";

        $visits = $this->fetchAll($sql, $params);

        $report = [];
        $index = 0;

        foreach ($visits as $visit) {
            $clientId = $visit['client_id'];
            $visitDate = $visit['visit_date'];

            $patient = $this->fetchOne(
                "SELECT patient_id, beneficiary, chef, age, sex
                 FROM patients
                 WHERE patient_id = :patient_id
                 LIMIT 1",
                [':patient_id' => $clientId]
            );

            if (!$patient) {
                continue;
            }

            $evals = $this->getEvaluationsForVisit($clientId, $visitDate);
            $providerName = $this->getProviderName($evals);
            $medicines = $this->getMedicines($clientId, $visitDate);

            $index++;

            $report[] = [
                'row_number' => $index,
                'client_id' => $clientId,
                'visit_date' => $visitDate,

                'patient' => [
                    'beneficiary'   => $patient['beneficiary'] ?? null,
                    'chef'          => $patient['chef'] ?? null,
                    'birth_date'    => $patient['age'] ?? null,
                    'age_in_months' => $this->ageInMonths($patient['age'] ?? null),
                    'sex'           => $patient['sex'] ?? null,
                ],

                'measurements' => [
                    'poids'       => $this->getValue($evals, 218),
                    'taille'      => $this->getValue($evals, 211),
                    'temperature' => $this->getValue($evals, 219),
                ],

                'flags' => [
                    'nc' => $this->hasPcmid($evals, 220),
                    'ac' => $this->hasPcmid($evals, 221),
                ],

                'plaintes' => $this->getComment($evals, 222),

                'evaluation' => [
                    'danger_signs' => [
                        'incapacite_de_se_nourrir'        => $this->hasPcmid($evals, 223),
                        'convulsion'                      => $this->hasPcmid($evals, 224),
                        'frequence_respiratoire'          => $this->getValue($evals, 225),
                        'respiration_rapide'              => $this->hasPcmid($evals, 226),
                        'tirage_sous_costal_grave'        => $this->hasPcmid($evals, 227),
                        'battements_ailes_nez'            => $this->hasPcmid($evals, 228),
                        'geignements'                     => $this->hasPcmid($evals, 229),
                        'fontanelle_bombee'               => $this->hasPcmid($evals, 230),
                        'pus_oreille'                     => $this->hasPcmid($evals, 231),
                        'rougeur_ombilicale'              => $this->hasPcmid($evals, 232),
                        'temperature_anormale'            => $this->hasPcmid($evals, 233),
                        'pustules_cutanees'               => $this->hasPcmid($evals, 234),
                        'lethargique_ou_inconscient'      => $this->hasPcmid($evals, 235),
                        'mouvements_inferieurs_normale'   => $this->hasPcmid($evals, 236),
                        'classification' => [
                            'infection_bacterienne_grave_ou_maladie_grave' => $this->hasPcmid($evals, 237),
                            'infection_bacterienne_locale'                  => $this->hasPcmid($evals, 238),
                            'infection_bacterienne_peu_probable'            => $this->hasPcmid($evals, 239),
                        ],
                    ],

                    'diarrhee' => [
                        'has_diarrhee'                  => $this->hasPcmid($evals, 240),
                        'jours'                         => $this->getValue($evals, 241),
                        'plus_de_14_jours'              => $this->hasPcmid($evals, 242),
                        'sang_dans_les_selles'          => $this->hasPcmid($evals, 243),
                        'lethargique_ou_inconscient'    => $this->hasPcmid($evals, 244),
                        'agite_irritable'               => $this->hasPcmid($evals, 245),
                        'yeux_enfonces'                 => $this->hasPcmid($evals, 246),
                        'boit_avidement'                => $this->hasPcmid($evals, 247),
                        'pli_cutane_tres_lent'          => $this->hasPcmid($evals, 248),
                        'pli_cutane_lent'               => $this->hasPcmid($evals, 249),
                        'classification' => [
                            'deshydratation_severe'          => $this->hasPcmid($evals, 250),
                            'signes_evidents_deshydratation' => $this->hasPcmid($evals, 251),
                            'pas_de_deshydratation'          => $this->hasPcmid($evals, 252),
                            'diarrhee_persistante_grave'     => $this->hasPcmid($evals, 253),
                            'diarrhee_sanglante'             => $this->hasPcmid($evals, 254),
                        ],
                    ],

                    'alimentation_poids' => [
                        'tetees_24h'                  => $this->getValue($evals, 255),
                        'allaitement_moins_8_fois'    => $this->hasPcmid($evals, 256),
                        'autres_aliments_ou_liquides' => $this->hasPcmid($evals, 257),
                        'poids_faible_pour_age'       => $this->hasPcmid($evals, 258),
                        'lesions_buccales_muguet'     => $this->hasPcmid($evals, 259),
                        'classification' => [
                            'infection_bacterienne_grave_ou_maladie_grave' => $this->hasPcmid($evals, 260),
                            'probleme_alimentation_et_poids_faible'         => $this->hasPcmid($evals, 261),
                            'pas_de_probleme_alimentation_pas_poids_faible' => $this->hasPcmid($evals, 262),
                        ],
                        'prise_de_sein' => [
                            'menton_touche_sein'             => $this->hasPcmid($evals, 263),
                            'bouche_grandement_ouverte'     => $this->hasPcmid($evals, 264),
                            'levre_inferieure_eversee'      => $this->hasPcmid($evals, 265),
                            'areole_plus_visible_au_dessus' => $this->hasPcmid($evals, 266),
                            'bonne'                         => $this->hasPcmid($evals, 267),
                            'mauvaise'                      => $this->hasPcmid($evals, 268),
                            'pas_du_tout'                   => $this->hasPcmid($evals, 269),
                        ],
                        'succion' => [
                            'efficace'     => $this->hasPcmid($evals, 270),
                            'non_efficace' => $this->hasPcmid($evals, 271),
                            'pas_du_tout'  => $this->hasPcmid($evals, 272),
                        ],
                    ],

                    'vih' => [
                        'pcr_confirmation_positive'            => $this->hasPcmid($evals, 273),
                        'serologie_mere_ou_pere_positive'      => $this->hasPcmid($evals, 274),
                        'pcr_ou_serologie_nourrisson_positive' => $this->hasPcmid($evals, 275),
                        'serologie_parents_inconnue'           => $this->hasPcmid($evals, 276),
                        'serologie_parents_negative'           => $this->hasPcmid($evals, 277),
                        'classification' => [
                            'infection_vih_confirmee'    => $this->hasPcmid($evals, 278),
                            'infection_vih_possible'     => $this->hasPcmid($evals, 279),
                            'infection_vih_probable'     => $this->hasPcmid($evals, 280),
                            'infection_vih_peu_probable' => $this->hasPcmid($evals, 281),
                        ],
                    ],

                    'etat_vaccinal' => [
                        'bcg'                    => $this->hasPcmid($evals, 282),
                        'polio_0'                => $this->hasPcmid($evals, 283),
                        'polio_1'                => $this->hasPcmid($evals, 284),
                        'pentavalent_1'          => $this->hasPcmid($evals, 285),
                        'pcv_1'                  => $this->hasPcmid($evals, 286),
                        'rotavirus_1'            => $this->hasPcmid($evals, 287),
                        'vaccination_pas_a_jour' => $this->hasPcmid($evals, 288),
                    ],

                    'autres_problemes' => $this->getComment($evals, 289),

                    'conseiller_la_mere' => [
                        'allaitement'                    => $this->hasPcmid($evals, 290),
                        'chauffer_enfant'                => $this->hasPcmid($evals, 291),
                        'conseil_alimentation_traitement'=> $this->hasPcmid($evals, 292),
                        'espacement_des_naissances'      => $this->hasPcmid($evals, 396),
                    ],

                    'quand_revenir_immediatement' => [
                        'ne_s_alimente_pas_bien' => $this->hasPcmid($evals, 293),
                        'devient_plus_malade'    => $this->hasPcmid($evals, 294),
                        'developpe_fievre'       => $this->hasPcmid($evals, 295),
                        'respire_rapidement'     => $this->hasPcmid($evals, 296),
                        'respire_difficilement'  => $this->hasPcmid($evals, 297),
                        'sang_dans_les_selles'   => $this->hasPcmid($evals, 298),
                    ],

                    'refere_a' => $this->getComment($evals, 299),

                    'suivi' => [
                        'visite_de_suivi' => $this->getComment($evals, 300),
                        'fait_le'         => $this->getComment($evals, 301),
                        'ameliore'        => $this->hasPcmid($evals, 302),
                        'deteliore'       => $this->hasPcmid($evals, 303),
                        'stationaire'     => $this->hasPcmid($evals, 304),
                        'non_documente'   => $this->hasPcmid($evals, 305),
                        'decede'          => $this->hasPcmid($evals, 306),
                    ],
                ],

                'treatment' => [
                    'medicines' => $medicines,
                ],

                'provider' => [
                    'fullname' => $providerName,
                ],
            ];
        }

        return $report;
    }
}