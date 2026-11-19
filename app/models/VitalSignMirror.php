<?php
/**
 * app/models/VitalSignMirror.php - copies the vital signs of a module that keeps its own table into `vital_sign`
 * (16 Nov 2026).
 *
 * Why: Medisoft reads a patient's vitals from `vital_sign` (Previous Vital Signs, the Diagnosis / Treatment gate, the
 * nutrition and growth screens, reports). The ANC module saves its vitals in `anc_vitals` and HEARTS360 (NCDs) in
 * `ncd_vitals`, so those visits were missing from the hospital-wide history. Both modules now call this, at the moment
 * they save, so the same reading lands in `vital_sign` too.
 *
 * The codes are the ones the care window and app/api/opd/save_input_vitals.php write (checked against the data:
 * 30 averages 76 = pulse, 5 averages 21 = breathing rate):
 *   1 BMI, 2 height cm, 3 weight kg, 5 respiratory rate, 11 systolic, 12 diastolic, 13 blood sugar, 20 SpO2,
 *   27 MUAC cm, 28 pain, 29 temperature, 30 pulse.
 * (The `vital` table's own names for 5 and 30 are the other way round; the numbers are what every screen uses.)
 *
 * Rules:
 *   - A value outside the range save_input_vitals.php accepts is not copied (the module keeps it in its own table).
 *   - A reading already in `vital_sign` for the same patient, day and vital with the same value is not copied again, so
 *     saving a form twice, or a value the care window already recorded, never makes duplicate rows.
 *   - It never throws and never stops the module's own save: any problem is written to the error log.
 */
class VitalSignMirror
{
    /** the accepted range of each vital (same limits as app/api/opd/save_input_vitals.php) */
    private const RANGE = [
        1  => [5, 80],    2  => [30, 300], 3  => [1, 500],  5  => [0, 100],  11 => [50, 250], 12 => [30, 150],
        20 => [50, 100],  27 => [5, 60],   28 => [0, 10],   29 => [25, 45],  30 => [30, 200],
    ];
    public const SERVICE_CPN  = 2;    // ANC is the CPN service
    public const SERVICE_NCDS = 10;

    /**
     * @param array<int,float|int|string|null> $byVitalId  vital_id => value (null / '' are skipped)
     * @return array{inserted:int, skipped:int, invalid:int}
     */
    public static function insert(PDO $pdo, int $patientId, string $date, int $service, ?int $userId, array $byVitalId): array
    {
        $out = ['inserted' => 0, 'skipped' => 0, 'invalid' => 0];
        try {
            if ($patientId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return $out;
            }
            $userId = ($userId && $userId > 0) ? $userId : 1;
            $has = $pdo->prepare('SELECT 1 FROM vital_sign WHERE patient_id = ? AND `date` = ? AND vital_id = ? AND ABS(`value` - ?) < 0.01 LIMIT 1');
            $ins = $pdo->prepare('INSERT INTO vital_sign (patient_id, vital_id, `value`, `date`, service, user_id) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($byVitalId as $vid => $raw) {
                if ($raw === null || $raw === '' || !is_numeric($raw)) {
                    continue;
                }
                $vid = (int) $vid;
                $val = (float) $raw;
                if (isset(self::RANGE[$vid]) && ($val < self::RANGE[$vid][0] || $val > self::RANGE[$vid][1])) {
                    $out['invalid']++;
                    continue;
                }
                $has->execute([$patientId, $date, $vid, $val]);
                if ($has->fetchColumn()) {
                    $out['skipped']++;
                    continue;
                }
                $ins->execute([$patientId, $vid, $val, $date, $service, $userId]);
                $out['inserted']++;
            }
        } catch (Throwable $e) {
            error_log('[VitalSignMirror] ' . $e->getMessage());
        }
        return $out;
    }

    /** One `anc_vitals` row (by id) -> vital_sign, service CPN, on the date of its consultation. */
    public static function fromAnc(PDO $pdo, int $ancVitalsId, ?int $userId = null): array
    {
        $none = ['inserted' => 0, 'skipped' => 0, 'invalid' => 0];
        try {
            $st = $pdo->prepare('SELECT v.*, c.visit_date AS consult_date FROM anc_vitals v
                                   LEFT JOIN anc_consultation c ON c.anc_consultation_id = v.consultation_id
                                  WHERE v.anc_vitals_id = ?');
            $st->execute([$ancVitalsId]);
            $r = $st->fetch(PDO::FETCH_ASSOC);
            if (!$r) {
                return $none;
            }
            $date = substr((string) ($r['consult_date'] ?: $r['created_at'] ?: date('Y-m-d')), 0, 10);
            $map = [
                29 => $r['temperature'], 2 => $r['height_cm'], 3 => $r['weight_kg'], 1 => $r['bmi'], 27 => $r['muac_cm'],
                5  => $r['rr'],          30 => $r['hr'],
            ];
            if (preg_match('/^\s*(\d{2,3})\s*\/\s*(\d{2,3})\s*$/', (string) $r['bp'], $m)) {   // "systolic/diastolic"
                $map[11] = (int) $m[1];
                $map[12] = (int) $m[2];
            }
            if ($userId === null && session_status() === PHP_SESSION_ACTIVE) {
                $userId = (int) ($_SESSION['user_id'] ?? 0);
            }
            return self::insert($pdo, (int) $r['patient_id'], $date, self::SERVICE_CPN, $userId, $map);
        } catch (Throwable $e) {
            error_log('[VitalSignMirror::fromAnc] ' . $e->getMessage());
            return $none;
        }
    }
}
