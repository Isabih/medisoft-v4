<?php
/* app/models/hmis/OutpatientCaseVisits.php - 28 Nov 2026.
   The outpatient consultations of one month, each marked New case (NC) or Old case (AC), for HMIS
   section II (A: NC/AC by <5 / 5+ and sex; B/C/D: new cases by insurance and zone).

   A consultation = one patient on one day (client|date), counted once.
   Where they come from:
     1. Visits flagged NC / AC by the clinician:
          evaluations, evaluations_yellow, evaluations_red  pcmid 2 or 214 = NC, 3 or 213 = AC (PCIME)
          evaluations_old                                   indicator_id 2 = NC, 3 = AC
     2. Consultations with a diagnosis (diag_client, not deleted) that carry no NC/AC flag - most
        under-5 consultations are recorded this way. They are classified with the usual HMIS rule:
          Old case (AC) if the same patient had a consultation in the 30 days before, otherwise New case (NC).
   Age band = whole years on the day of the visit (patients.age = date of birth), whatever table the
   record is in. Patients with no usable date of birth cannot be banded and are left out (counted in no_dob). */

final class OutpatientCaseVisits
{
    public const EPISODE_DAYS = 30;

    private static array $cache = [];

    /** @return array{visits: array<int, array{client:int, d:string, type:string, sex:int, age:?int}>, no_dob:int} */
    public static function forMonth(PDO $db, ?string $month): array
    {
        if (!preg_match('/^\d{4}-\d{2}$/', (string) $month)) $month = date('Y-m');
        $key = $month;   // same database for every connection of one request
        if (!isset(self::$cache[$key])) self::$cache[$key] = (new self($db))->build($month);
        return self::$cache[$key];
    }

    private function __construct(private PDO $db) {}

    private function rows(string $sql, array $p = []): array
    {
        try {
            $st = $this->db->prepare($sql);
            $st->execute($p);
            return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[OutpatientCaseVisits] ' . $e->getMessage());
            return [];
        }
    }

    private function hasTable(string $t): bool
    {
        return (bool) $this->rows('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$t]);
    }

    private function hasColumn(string $t, string $c): bool
    {
        return (bool) $this->rows('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?', [$t, $c]);
    }

    private function build(string $month): array
    {
        $from = $month . '-01';
        $next = date('Y-m-d', strtotime($from . ' +1 month'));
        $look = date('Y-m-d', strtotime($from . ' -' . self::EPISODE_DAYS . ' days'));

        $flag = [];      // "client|date" => nc|ac   (visits of the month flagged by the clinician)
        $contacts = [];  // client => [date => true] (every consultation from $look, for the 30-day rule)

        // 1. flagged NC / AC
        $sources = [];
        foreach (['evaluations', 'evaluations_yellow', 'evaluations_red'] as $t)
            if ($this->hasTable($t)) $sources[] = "SELECT client_id, DATE(date) d, CASE WHEN pcmid IN (2, 214) THEN 'nc' ELSE 'ac' END t
                                                    FROM `$t` WHERE pcmid IN (2, 3, 213, 214) AND date >= ? AND date < ?";
        if ($this->hasTable('evaluations_old'))
            $sources[] = "SELECT client_id, DATE(date) d, CASE WHEN indicator_id = 2 THEN 'nc' ELSE 'ac' END t
                            FROM evaluations_old WHERE indicator_id IN (2, 3) AND date >= ? AND date < ?";
        foreach ($sources as $sql) {
            foreach ($this->rows($sql, [$look, $next]) as $r) {
                $c = (int) $r['client_id'];
                $d = (string) $r['d'];
                if ($c <= 0 || $d === '') continue;
                $contacts[$c][$d] = true;
                if ($d < $from) continue;
                $k = "$c|$d";
                if (!isset($flag[$k]) || $r['t'] === 'nc') $flag[$k] = $r['t'];   // NC wins when both were ticked
            }
        }

        // 2. consultations with a diagnosis
        $diagVisits = [];
        if ($this->hasTable('diag_client')) {
            $del = $this->hasColumn('diag_client', 'deleted') ? ' AND (deleted IS NULL OR deleted = 0)' : '';
            foreach ($this->rows("SELECT DISTINCT client_id, DATE(date) d FROM diag_client WHERE date >= ? AND date < ?$del", [$look, $next]) as $r) {
                $c = (int) $r['client_id'];
                $d = (string) $r['d'];
                if ($c <= 0 || $d === '') continue;
                $contacts[$c][$d] = true;
                if ($d >= $from) $diagVisits["$c|$d"] = [$c, $d];
            }
        }

        $type = $flag;
        foreach ($diagVisits as $k => [$c, $d]) {
            if (isset($type[$k])) continue;
            $old = false;
            $limit = date('Y-m-d', strtotime($d . ' -' . self::EPISODE_DAYS . ' days'));
            foreach ($contacts[$c] as $cd => $_) {
                if ($cd >= $limit && $cd < $d) { $old = true; break; }
            }
            $type[$k] = $old ? 'ac' : 'nc';
        }

        // patients: sex + age on the visit day
        $ids = [];
        foreach ($type as $k => $_) $ids[(int) strstr($k, '|', true)] = true;
        $pat = [];
        foreach (array_chunk(array_keys($ids), 800) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            foreach ($this->rows("SELECT patient_id, sex, age FROM patients WHERE patient_id IN ($in)", $chunk) as $r)
                $pat[(int) $r['patient_id']] = [(int) $r['sex'], self::dob((string) $r['age'])];
        }

        $visits = [];
        $noDob = 0;
        foreach ($type as $k => $t) {
            [$c, $d] = explode('|', $k, 2);
            $c = (int) $c;
            if (!isset($pat[$c])) continue;
            [$sex, $dob] = $pat[$c];
            $age = null;
            if ($dob !== null && $dob <= $d) $age = (int) (new DateTime($dob))->diff(new DateTime($d))->y;
            if ($age === null) $noDob++;
            $visits[] = ['client' => $c, 'd' => $d, 'type' => $t, 'sex' => $sex, 'age' => $age];
        }
        return ['visits' => $visits, 'no_dob' => $noDob];
    }

    /** patients.age holds the date of birth as YYYY-MM-DD or DD-MM-YYYY (optionally with a time) */
    private static function dob(string $v): ?string
    {
        $v = trim($v);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) return "$m[1]-$m[2]-$m[3]";
        if (preg_match('/^(\d{2})[-\/](\d{2})[-\/](\d{4})/', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) return "$m[3]-$m[2]-$m[1]";
        return null;
    }

    /** NC or AC counts: u5_m, u5_f, o5_m, o5_f, total */
    public static function breakdown(PDO $db, ?string $month, string $type): array
    {
        $out = ['u5_m' => 0, 'u5_f' => 0, 'o5_m' => 0, 'o5_f' => 0];
        foreach (self::forMonth($db, $month)['visits'] as $v) {
            if ($v['type'] !== $type || $v['age'] === null || !in_array($v['sex'], [1, 2], true)) continue;
            $out[($v['age'] < 5 ? 'u5_' : 'o5_') . ($v['sex'] === 1 ? 'm' : 'f')]++;
        }
        $out['total'] = array_sum($out);
        return $out;
    }
}
