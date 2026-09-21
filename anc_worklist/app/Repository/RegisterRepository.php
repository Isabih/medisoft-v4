<?php

declare(strict_types=1);

namespace ANC\Repository;

use ANC\Database;

/**
 * Reads the ANC register and emits it in the exact shape the browser expects.
 *
 * The JSON produced here is the contract with assets/js/logic.js: same keys,
 * same units, same nullability as the old assets/js/data.js. If you change a
 * key name, change it in logic.js too — nowhere else knows about these names.
 *
 * Loading strategy: eight bulk queries, then stitched in PHP. Never one query
 * per patient — the register is a few hundred women and grows.
 */
final class RegisterRepository
{
    /**
     * The whole active register for the configured facility.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function allPatients(): array
    {
        $facilityId = FacilityRepository::currentId();

        $rows = Database::all(
            'SELECT p.*,
                    pr.id                   AS pregnancy_id,
                    pr.gravida, pr.para, pr.lmp, pr.edd, pr.registration_date,
                    pr.previous_scar, pr.scar_referral_date, pr.tt_complete_date,
                    pr.ifa_full_course_date, pr.mms_given_date, pr.itn_given_date,
                    pr.ultrasound_date,
                    f.name                  AS facility_name
               FROM anc_patients p
               JOIN anc_pregnancies pr ON pr.patient_id = p.id AND pr.is_active = 1
               JOIN anc_facilities  f  ON f.id = p.facility_id
              WHERE p.facility_id = :fid
              ORDER BY p.name',
            ['fid' => $facilityId]
        );

        if ($rows === []) {
            return [];
        }

        $pregnancyIds = array_map(static fn (array $r): int => (int) $r['pregnancy_id'], $rows);

        $visitsByPregnancy = self::visits($pregnancyIds);
        $ttByPregnancy     = self::groupBy(self::ttDoses($pregnancyIds), 'pregnancy_id');
        $screenByPregnancy = self::groupBy(self::screenings($pregnancyIds), 'pregnancy_id');
        $hbvByPregnancy    = self::keyBy(self::hbv($pregnancyIds), 'pregnancy_id');
        $delByPregnancy    = self::keyBy(self::deliveries($pregnancyIds), 'pregnancy_id');

        $patients = [];
        foreach ($rows as $row) {
            $pid = (int) $row['pregnancy_id'];
            $patients[] = self::hydratePatient(
                $row,
                $visitsByPregnancy[$pid] ?? [],
                $ttByPregnancy[$pid] ?? [],
                $screenByPregnancy[$pid] ?? [],
                $hbvByPregnancy[$pid] ?? null,
                $delByPregnancy[$pid] ?? null
            );
        }

        return $patients;
    }

    // -----------------------------------------------------------------------
    //  Hydration — DB rows to the browser's shapes
    // -----------------------------------------------------------------------

    /**
     * @param array<string,mixed>            $row
     * @param array<int,array<string,mixed>> $visits
     * @param array<int,array<string,mixed>> $ttDoses
     * @param array<int,array<string,mixed>> $screenings
     * @return array<string,mixed>
     */
    private static function hydratePatient(
        array $row,
        array $visits,
        array $ttDoses,
        array $screenings,
        ?array $hbv,
        ?array $delivery
    ): array {
        $screenTypes = [];
        $hivTest     = null;
        $syphilisTest = null;
        foreach ($screenings as $s) {
            $type = (string) $s['test_type'];
            $screenTypes[] = $type;
            $result = ['date' => $s['test_date'], 'positive' => (bool) $s['positive']];
            if ($type === 'hiv') {
                $hivTest = $result;
            } else {
                $syphilisTest = $result;
            }
        }

        return [
            'id'        => (string) $row['id'],
            'name'      => (string) $row['name'],
            'dob'       => $row['dob'],
            'phone'     => $row['phone'],
            'nid'       => $row['national_id'],
            'insurance' => $row['insurance'],
            'facility'  => (string) $row['facility_name'],
            'disability' => (bool) $row['disability'],
            'partner'   => $row['partner_name'] === null ? null : [
                'name'  => (string) $row['partner_name'],
                'phone' => $row['partner_phone'],
            ],
            'location'  => [
                'province' => $row['province'],
                'district' => $row['district'],
                'sector'   => $row['sector'],
                'cell'     => $row['cell'],
                'village'  => $row['village'],
                'raw'      => $row['location_raw'],
                'cleaned'  => (bool) $row['location_cleaned'],
            ],
            'pregnancy' => [
                'gravida'          => self::int($row['gravida']),
                'para'             => self::int($row['para']),
                'lmp'              => $row['lmp'],
                'edd'              => $row['edd'],
                'registrationDate' => $row['registration_date'],
                'screen'           => $screenTypes,
                'previousScar'     => (bool) $row['previous_scar'],
                'scarReferral'     => $row['scar_referral_date'],
                'ttDoses'          => array_map(static fn (array $d): array => [
                    'no'   => (int) $d['dose_no'],
                    'date' => $d['given_date'],
                ], $ttDoses),
                'ttComplete'       => $row['tt_complete_date'],
                'ifaFullCourse'    => $row['ifa_full_course_date'],
                'mmsGiven'         => $row['mms_given_date'],
                'itnGiven'         => $row['itn_given_date'],
                'ultrasound'       => $row['ultrasound_date'],
                'hivTest'          => $hivTest,
                'syphilisTest'     => $syphilisTest,
                'hbv'              => $hbv === null ? null : self::hydrateHbv($hbv),
                'delivery'         => $delivery === null ? null : self::hydrateDelivery($delivery),
            ],
            'visits'    => $visits,
        ];
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private static function hydrateVisit(array $row, array $dangerSigns): array
    {
        $visit = [
            'date'      => $row['visit_date'],
            'contactNo' => (int) $row['contact_no'],
            'status'    => (string) $row['status'],
            'weightKg'  => self::float($row['weight_kg']),
            'muacCm'    => self::float($row['muac_cm']),
            'sbp'       => self::int($row['sbp']),
            'dbp'       => self::int($row['dbp']),
            'hb'        => null,
            'glucose'   => null,
            'proteinuria'    => (bool) $row['proteinuria'],
            'partnerPresent' => (bool) $row['partner_present'],
            'dangerSigns'    => $dangerSigns,
            'nextVisit'      => $row['next_visit'],
            'facility'       => $row['visit_facility_name'],
            'provider'       => $row['provider_name'] === null ? null : [
                'name'  => (string) $row['provider_name'],
                'cadre' => (string) $row['provider_cadre'],
            ],
        ];

        // Labs are omitted entirely when not done, so `if (visit.hb)` in the
        // clinical engine stays the "was it measured?" test.
        if ($row['hb_value'] !== null) {
            $visit['hb'] = ['value' => self::float($row['hb_value']), 'unit' => $row['hb_unit']];
        }
        if ($row['glucose_value'] !== null) {
            $visit['glucose'] = [
                'value' => self::float($row['glucose_value']),
                'unit'  => $row['glucose_unit'],
                'type'  => $row['glucose_type'] ?? 'fasting',
            ];
        }

        return $visit;
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private static function hydrateHbv(array $row): array
    {
        $hbv = [
            'screenDate' => $row['screen_date'],
            'positive'   => (bool) $row['positive'],
        ];
        // The cascade only carries the steps that actually happened, so a key
        // being absent means "not reached", not "no".
        if ($row['vl_test_date'] !== null) {
            $hbv['vlTestDate']   = $row['vl_test_date'];
            $hbv['vlDetectable'] = (bool) $row['vl_detectable'];
            if ((bool) $row['vl_detectable']) {
                $hbv['eligible'] = (bool) $row['eligible'];
            }
        }
        if ($row['treat_start_date'] !== null) {
            $hbv['treatStartDate'] = $row['treat_start_date'];
        }

        return $hbv;
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private static function hydrateDelivery(array $row): array
    {
        return [
            'date'   => $row['delivery_date'],
            'place'  => (string) $row['place'],
            'infant' => [
                'hbvExposed'       => (bool) $row['infant_hbv_exposed'],
                'hbvVaccinated24h' => $row['infant_hbv_vaccinated_24h'] === null
                    ? null
                    : (bool) $row['infant_hbv_vaccinated_24h'],
            ],
        ];
    }

    // -----------------------------------------------------------------------
    //  Bulk loaders
    // -----------------------------------------------------------------------

    /**
     * @param array<int,int> $pregnancyIds
     * @return array<int,array<int,array<string,mixed>>> pregnancy id => visits
     */
    private static function visits(array $pregnancyIds): array
    {
        [$in, $params] = self::inClause($pregnancyIds);

        $rows = Database::all(
            "SELECT v.*,
                    pv.name AS provider_name,
                    pv.cadre AS provider_cadre,
                    vf.name AS visit_facility_name
               FROM anc_visits v
          LEFT JOIN anc_providers  pv ON pv.id = v.provider_id
          LEFT JOIN anc_facilities vf ON vf.id = v.facility_id
              WHERE v.pregnancy_id IN ($in)
              ORDER BY v.pregnancy_id, v.visit_date, v.contact_no",
            $params
        );

        $visitIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $signs    = self::dangerSigns($visitIds);

        $byPregnancy = [];
        foreach ($rows as $row) {
            $byPregnancy[(int) $row['pregnancy_id']][] =
                self::hydrateVisit($row, $signs[(int) $row['id']] ?? []);
        }

        return $byPregnancy;
    }

    /**
     * @param array<int,int> $visitIds
     * @return array<int,array<int,string>> visit id => list of signs
     */
    private static function dangerSigns(array $visitIds): array
    {
        if ($visitIds === []) {
            return [];
        }
        [$in, $params] = self::inClause($visitIds);
        $rows = Database::all(
            "SELECT visit_id, sign FROM anc_visit_danger_signs WHERE visit_id IN ($in) ORDER BY id",
            $params
        );

        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['visit_id']][] = (string) $row['sign'];
        }

        return $out;
    }

    /** @param array<int,int> $ids @return array<int,array<string,mixed>> */
    private static function ttDoses(array $ids): array
    {
        [$in, $params] = self::inClause($ids);

        return Database::all(
            "SELECT pregnancy_id, dose_no, given_date FROM anc_tt_doses
              WHERE pregnancy_id IN ($in) ORDER BY pregnancy_id, dose_no",
            $params
        );
    }

    /** @param array<int,int> $ids @return array<int,array<string,mixed>> */
    private static function screenings(array $ids): array
    {
        [$in, $params] = self::inClause($ids);

        return Database::all(
            "SELECT pregnancy_id, test_type, test_date, positive FROM anc_screenings
              WHERE pregnancy_id IN ($in) ORDER BY pregnancy_id, test_type",
            $params
        );
    }

    /** @param array<int,int> $ids @return array<int,array<string,mixed>> */
    private static function hbv(array $ids): array
    {
        [$in, $params] = self::inClause($ids);

        return Database::all("SELECT * FROM anc_hbv WHERE pregnancy_id IN ($in)", $params);
    }

    /** @param array<int,int> $ids @return array<int,array<string,mixed>> */
    private static function deliveries(array $ids): array
    {
        [$in, $params] = self::inClause($ids);

        return Database::all("SELECT * FROM anc_deliveries WHERE pregnancy_id IN ($in)", $params);
    }

    // -----------------------------------------------------------------------
    //  Helpers
    // -----------------------------------------------------------------------

    /**
     * Build a safe placeholder list for an IN (...) clause.
     *
     * @param array<int,int> $ids
     * @return array{0:string,1:array<string,int>}
     */
    private static function inClause(array $ids): array
    {
        if ($ids === []) {
            return ['NULL', []];
        }
        $placeholders = [];
        $params = [];
        foreach (array_values(array_unique($ids)) as $i => $id) {
            $placeholders[] = ':id' . $i;
            $params['id' . $i] = $id;
        }

        return [implode(',', $placeholders), $params];
    }

    /** @param array<int,array<string,mixed>> $rows @return array<int|string,array<int,array<string,mixed>>> */
    private static function groupBy(array $rows, string $key): array
    {
        $out = [];
        foreach ($rows as $row) {
            $out[$row[$key]][] = $row;
        }

        return $out;
    }

    /** @param array<int,array<string,mixed>> $rows @return array<int|string,array<string,mixed>> */
    private static function keyBy(array $rows, string $key): array
    {
        $out = [];
        foreach ($rows as $row) {
            $out[$row[$key]] = $row;
        }

        return $out;
    }

    /** MySQL returns DECIMAL as a string; the browser needs a number. */
    private static function float(mixed $v): ?float
    {
        return $v === null ? null : (float) $v;
    }

    private static function int(mixed $v): ?int
    {
        return $v === null ? null : (int) $v;
    }
}
