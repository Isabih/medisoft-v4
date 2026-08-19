<?php
/**
 * ANC — seed the database with the demo register.
 *
 *   php db/seed.php                (command line)
 *   http://localhost/ANC/db/seed.php?confirm=1   (browser)
 *
 * Wipes every register table and rewrites it from db/demo_data.php. Reference
 * rows (facility, providers, users) are re-created too. Follow-up actions, CHW
 * assignments and queued SMS are cleared, because they reference patients.
 *
 * Safe to run repeatedly — it is a reset, not an append.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/demo_data.php';

use ANC\Database;

$isCli = PHP_SAPI === 'cli';

if (!$isCli) {
    header('Content-Type: text/plain; charset=utf-8');
    if (($_GET['confirm'] ?? '') !== '1') {
        exit(
            "Refusing to run.\n\n"
            . "Seeding DELETES every patient, pregnancy, visit and follow-up record\n"
            . "in the database and replaces them with demo data.\n\n"
            . "If that is what you want, add ?confirm=1 to the URL.\n"
        );
    }
}

$say = static function (string $line): void {
    echo $line, PHP_EOL;
    if (PHP_SAPI !== 'cli') {
        flush();
    }
};

$startedAt = microtime(true);
$data = anc_demo_dataset();

try {
    $counts = Database::transaction(static function (PDO $pdo) use ($data, $say): array {
        // ------------------------------------------------------------------
        //  Clear (children first; FK checks stay on so mistakes surface here)
        //
        //  DELETE, not TRUNCATE: TRUNCATE and ALTER TABLE are DDL and would
        //  implicitly commit, breaking the all-or-nothing guarantee below.
        // ------------------------------------------------------------------
        $say('Clearing existing data…');
        foreach ([
            'anc_sms_messages', 'anc_chw_assignments', 'anc_followup_actions',
            'anc_deliveries', 'anc_hbv', 'anc_screenings', 'anc_tt_doses',
            'anc_visit_danger_signs', 'anc_visits', 'anc_pregnancies', 'anc_patients',
            'anc_providers', 'anc_users', 'anc_facilities',
        ] as $table) {
            $pdo->exec("DELETE FROM {$table}");
        }

        // ------------------------------------------------------------------
        //  Reference data
        // ------------------------------------------------------------------
        $facilityId = Database::insert(
            'INSERT INTO anc_facilities (code, name, province, district)
             VALUES (:code, :name, :province, :district)',
            $data['facility']
        );

        // Explicit ids: config/config.php refers to a user by id
        // (current_user_id), so seeding must not depend on AUTO_INCREMENT
        // happening to start at 1.
        $userIds = [];
        foreach (array_values($data['users']) as $i => $user) {
            $id = $i + 1;
            Database::run(
                'INSERT INTO anc_users (id, username, full_name, role, facility_id)
                 VALUES (:id, :username, :full_name, :role, :fid)',
                $user + ['id' => $id, 'fid' => $facilityId]
            );
            $userIds[$user['username']] = $id;
        }

        $providerIds = [];
        foreach ($data['providers'] as $provider) {
            $providerIds[$provider['name']] = Database::insert(
                'INSERT INTO anc_providers (name, cadre, facility_id) VALUES (:name, :cadre, :fid)',
                $provider + ['fid' => $facilityId]
            );
        }

        // ------------------------------------------------------------------
        //  Register
        // ------------------------------------------------------------------
        $insPatient = $pdo->prepare(
            'INSERT INTO anc_patients
                (id, name, dob, phone, national_id, insurance, facility_id, disability,
                 partner_name, partner_phone,
                 province, district, sector, cell, village, location_raw, location_cleaned)
             VALUES
                (:id, :name, :dob, :phone, :nid, :insurance, :fid, :disability,
                 :partner_name, :partner_phone,
                 :province, :district, :sector, :cell, :village, :raw, :cleaned)'
        );
        $insPregnancy = $pdo->prepare(
            'INSERT INTO anc_pregnancies
                (patient_id, gravida, para, lmp, edd, registration_date, previous_scar,
                 scar_referral_date, tt_complete_date, ifa_full_course_date, mms_given_date,
                 itn_given_date, ultrasound_date, is_active)
             VALUES
                (:pid, :gravida, :para, :lmp, :edd, :reg, :scar, :scar_ref, :tt_complete,
                 :ifa, :mms, :itn, :ultrasound, 1)'
        );
        $insVisit = $pdo->prepare(
            'INSERT INTO anc_visits
                (pregnancy_id, visit_date, contact_no, status, weight_kg, muac_cm, sbp, dbp,
                 hb_value, hb_unit, glucose_value, glucose_unit, glucose_type,
                 proteinuria, partner_present, next_visit, provider_id, facility_id)
             VALUES
                (:preg, :date, :contact, :status, :weight, :muac, :sbp, :dbp,
                 :hb_value, :hb_unit, :glu_value, :glu_unit, :glu_type,
                 :proteinuria, :partner, :next_visit, :provider, :facility)'
        );
        $insDanger     = $pdo->prepare('INSERT INTO anc_visit_danger_signs (visit_id, sign) VALUES (:vid, :sign)');
        $insTt         = $pdo->prepare('INSERT INTO anc_tt_doses (pregnancy_id, dose_no, given_date) VALUES (:preg, :no, :date)');
        $insScreening  = $pdo->prepare('INSERT INTO anc_screenings (pregnancy_id, test_type, test_date, positive) VALUES (:preg, :type, :date, :positive)');
        $insHbv        = $pdo->prepare(
            'INSERT INTO anc_hbv
                (pregnancy_id, screen_date, positive, vl_test_date, vl_detectable, eligible, treat_start_date)
             VALUES (:preg, :screen, :positive, :vl_date, :vl_detectable, :eligible, :treat)'
        );
        $insDelivery = $pdo->prepare(
            'INSERT INTO anc_deliveries
                (pregnancy_id, delivery_date, place, infant_hbv_exposed, infant_hbv_vaccinated_24h)
             VALUES (:preg, :date, :place, :exposed, :vaccinated)'
        );

        $n = ['patients' => 0, 'visits' => 0, 'tt' => 0, 'screenings' => 0, 'hbv' => 0, 'deliveries' => 0];

        foreach ($data['patients'] as $patient) {
            $loc = $patient['location'];
            $insPatient->execute([
                'id'            => $patient['id'],
                'name'          => $patient['name'],
                'dob'           => $patient['dob'],
                'phone'         => $patient['phone'],
                'nid'           => $patient['nid'],
                'insurance'     => $patient['insurance'],
                'fid'           => $facilityId,
                'disability'    => !empty($patient['disability']) ? 1 : 0,
                'partner_name'  => $patient['partner']['name'] ?? null,
                'partner_phone' => $patient['partner']['phone'] ?? null,
                'province'      => $loc['province'] ?? null,
                'district'      => $loc['district'] ?? null,
                'sector'        => $loc['sector'] ?? null,
                'cell'          => $loc['cell'] ?? null,
                'village'       => $loc['village'] ?? null,
                'raw'           => $loc['raw'] ?? null,
                'cleaned'       => !empty($loc['cleaned']) ? 1 : 0,
            ]);
            $n['patients']++;

            $preg = $patient['pregnancy'];
            $insPregnancy->execute([
                'pid'         => $patient['id'],
                'gravida'     => $preg['gravida'],
                'para'        => $preg['para'],
                'lmp'         => $preg['lmp'],
                'edd'         => $preg['edd'],
                'reg'         => $preg['registrationDate'],
                'scar'        => !empty($preg['previousScar']) ? 1 : 0,
                'scar_ref'    => $preg['scarReferral'] ?? null,
                'tt_complete' => $preg['ttComplete'] ?? null,
                'ifa'         => $preg['ifaFullCourse'] ?? null,
                'mms'         => $preg['mmsGiven'] ?? null,
                'itn'         => $preg['itnGiven'] ?? null,
                'ultrasound'  => $preg['ultrasound'] ?? null,
            ]);
            $pregnancyId = (int) $pdo->lastInsertId();

            foreach ($patient['visits'] as $visit) {
                $insVisit->execute([
                    'preg'        => $pregnancyId,
                    'date'        => $visit['date'],
                    'contact'     => $visit['contactNo'],
                    'status'      => $visit['status'],
                    'weight'      => $visit['weightKg'],
                    'muac'        => $visit['muacCm'],
                    'sbp'         => $visit['sbp'],
                    'dbp'         => $visit['dbp'],
                    'hb_value'    => $visit['hb']['value'] ?? null,
                    'hb_unit'     => $visit['hb']['unit'] ?? null,
                    'glu_value'   => $visit['glucose']['value'] ?? null,
                    'glu_unit'    => $visit['glucose']['unit'] ?? null,
                    'glu_type'    => $visit['glucose']['type'] ?? null,
                    'proteinuria' => !empty($visit['proteinuria']) ? 1 : 0,
                    'partner'     => !empty($visit['partnerPresent']) ? 1 : 0,
                    'next_visit'  => $visit['nextVisit'],
                    'provider'    => $providerIds[$visit['provider']['name'] ?? ''] ?? null,
                    'facility'    => $facilityId,
                ]);
                $visitId = (int) $pdo->lastInsertId();
                $n['visits']++;

                foreach ($visit['dangerSigns'] ?? [] as $sign) {
                    $insDanger->execute(['vid' => $visitId, 'sign' => $sign]);
                }
            }

            foreach ($preg['ttDoses'] ?? [] as $dose) {
                $insTt->execute(['preg' => $pregnancyId, 'no' => $dose['no'], 'date' => $dose['date']]);
                $n['tt']++;
            }

            // A screening row exists only for tests that were actually done.
            foreach (['hiv' => 'hivTest', 'syphilis' => 'syphilisTest'] as $type => $key) {
                if (!in_array($type, $preg['screen'] ?? [], true)) {
                    continue;
                }
                $test = $preg[$key] ?? null;
                $insScreening->execute([
                    'preg'     => $pregnancyId,
                    'type'     => $type,
                    'date'     => $test['date'] ?? null,
                    'positive' => !empty($test['positive']) ? 1 : 0,
                ]);
                $n['screenings']++;
            }

            if (!empty($preg['hbv'])) {
                $hbv = $preg['hbv'];
                $insHbv->execute([
                    'preg'          => $pregnancyId,
                    'screen'        => $hbv['screenDate'] ?? null,
                    'positive'      => !empty($hbv['positive']) ? 1 : 0,
                    'vl_date'       => $hbv['vlTestDate'] ?? null,
                    'vl_detectable' => !empty($hbv['vlDetectable']) ? 1 : 0,
                    'eligible'      => !empty($hbv['eligible']) ? 1 : 0,
                    'treat'         => $hbv['treatStartDate'] ?? null,
                ]);
                $n['hbv']++;
            }

            if (!empty($preg['delivery'])) {
                $del = $preg['delivery'];
                $insDelivery->execute([
                    'preg'       => $pregnancyId,
                    'date'       => $del['date'],
                    'place'      => $del['place'],
                    'exposed'    => !empty($del['infant']['hbvExposed']) ? 1 : 0,
                    'vaccinated' => $del['infant']['hbvVaccinated24h'] === null
                        ? null
                        : (!empty($del['infant']['hbvVaccinated24h']) ? 1 : 0),
                ]);
                $n['deliveries']++;
            }
        }

        // ------------------------------------------------------------------
        //  A couple of follow-up records so the Follow-up tab is not empty
        // ------------------------------------------------------------------
        $festus = $userIds['festus'] ?? null;
        $seedAction = static function (string $pid, string $type, string $outcome, string $note, int $daysAgo) use ($pdo, $festus): void {
            $exists = Database::one('SELECT id FROM anc_patients WHERE id = :id', ['id' => $pid]);
            if ($exists === null) {
                return;
            }
            $stmt = $pdo->prepare(
                'INSERT INTO anc_followup_actions
                    (patient_id, action_type, outcome, note, performed_by_user_id, performed_at)
                 VALUES (:pid, :type, :outcome, :note, :uid, DATE_SUB(NOW(), INTERVAL :d DAY))'
            );
            $stmt->execute([
                'pid' => $pid, 'type' => $type, 'outcome' => $outcome,
                'note' => $note, 'uid' => $festus, 'd' => $daysAgo,
            ]);
        };

        $seedAction('ANC-2026-0012', 'call', 'No answer', 'Called twice in the afternoon', 3);
        $seedAction('ANC-2026-0012', 'chw', 'Not found',
            'CHW visited Gasharu village — house closed, neighbours say she travelled', 1);
        $seedAction('ANC-2026-0201', 'call', 'Reached — will attend',
            'Severe anemia — asked to come fasting for repeat Hb', 2);

        if (Database::one('SELECT id FROM anc_patients WHERE id = :id', ['id' => 'ANC-2026-0012']) !== null) {
            $stmt = $pdo->prepare(
                'INSERT INTO anc_chw_assignments (patient_id, chw_name, note, assigned_by_user_id, assigned_at)
                 VALUES (:pid, :chw, :note, :uid, DATE_SUB(NOW(), INTERVAL 2 DAY))'
            );
            $stmt->execute([
                'pid'  => 'ANC-2026-0012',
                'chw'  => 'Josephine Mukamana — Gasharu',
                'note' => 'Trace urgently — past EDD',
                'uid'  => $festus,
            ]);
        }

        return $n;
    });
} catch (Throwable $e) {
    $say('');
    $say('SEED FAILED: ' . $e->getMessage());
    $say('Nothing was written — the transaction was rolled back.');
    exit(1);
}

$say('');
$say('Seeded ' . $data['facility']['name']);
$say(sprintf('  patients ............ %d', $counts['patients']));
$say(sprintf('  ANC visits .......... %d', $counts['visits']));
$say(sprintf('  TT doses ............ %d', $counts['tt']));
$say(sprintf('  screenings .......... %d', $counts['screenings']));
$say(sprintf('  HBV records ......... %d', $counts['hbv']));
$say(sprintf('  deliveries .......... %d', $counts['deliveries']));
$say('');
$say(sprintf('Done in %.2fs.', microtime(true) - $startedAt));
