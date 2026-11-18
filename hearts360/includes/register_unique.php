<?php
/**
 * One row per register member (pid) with person_id = the lowest pid of all the
 * files that belong to the same person (2026-10-01). COUNT(DISTINCT person_id)
 * is the register without duplicates.
 *
 * Same person = same name key AND (same phone OR same sex + same birth year).
 *   name key   : words of the name, lower case, sorted (so "Bazarama Anne Marie"
 *                = "Anne Marie Bazarama"), compared accent-insensitive
 *   phone      : last 9 digits; ignored when shorter or a dummy (6+ equal digits)
 *   birth year : from a date of birth, or this year minus a plain age
 * Files are linked in 3 passes (phone -> sex/year -> phone), so a chain such as
 * A=B by phone and B=C by birth year ends in one person.
 * Needs MySQL 8 (JSON_TABLE, window functions, REGEXP_REPLACE).
 */
declare(strict_types=1);

function ncd_register_persons_sql(): string
{
    $md = MEDISOFT_DB;
    $ci = 'utf8mb4_0900_ai_ci';
    /* view_ncd_clients differs by site - use only the columns it has */
    static $vc = null;
    if ($vc === null) {
        $st = db()->prepare("SELECT LOWER(column_name) FROM information_schema.columns WHERE table_schema = ? AND table_name = 'view_ncd_clients'");
        $st->execute([$md]);
        $vc = array_flip($st->fetchAll(PDO::FETCH_COLUMN));
    }
    $pick = static function (array $names) use ($vc): string {
        foreach ($names as $n) { if (isset($vc[$n])) { return "NULLIF(TRIM(MAX(v.`$n`)), '')"; } }
        return 'NULL';
    };
    $vName = $pick(['patient_name', 'name']);
    $vTel  = $pick(['telephone', 'phone']);
    $vSex  = $pick(['gender', 'sex']);
    $vAge  = $pick(['age', 'date_of_birth', 'dob']);
    $base = "SELECT r.pid,
                COALESCE($vName, NULLIF(TRIM(mp.beneficiary), ''),
                         NULLIF(TRIM(CONCAT_WS(' ', mp.family_name, mp.given_name)), '')) AS nm,
                RIGHT(REGEXP_REPLACE(COALESCE($vTel, mp.tel, ''), '[^0-9]', ''), 9) AS ph,
                LOWER(LEFT(COALESCE($vSex, CASE mp.sex WHEN 1 THEN 'm' WHEN 2 THEN 'f' END), 1)) AS sx,
                COALESCE($vAge, NULLIF(TRIM(mp.age), '')) AS ag
           FROM (" . ncd_register_pids_sql() . ") r
           LEFT JOIN `$md`.patients mp ON mp.patient_id = r.pid   /* keep a pid with no patients row */
           LEFT JOIN `$md`.view_ncd_clients v ON v.patient_id = r.pid
          GROUP BY r.pid, mp.beneficiary, mp.family_name, mp.given_name, mp.tel, mp.sex, mp.age";

    $keys = "SELECT b.pid,
                (SELECT GROUP_CONCAT(w.word ORDER BY w.word SEPARATOR ' ')
                   FROM JSON_TABLE(CONCAT('[\"', REPLACE(TRIM(REGEXP_REPLACE(LOWER(CONVERT(b.nm USING utf8mb4)), '[^[:alpha:]]+', ' ')), ' ', '\",\"'), '\"]'),
                                   '$[*]' COLUMNS (word VARCHAR(100) CHARACTER SET utf8mb4 PATH '$')) w
                  WHERE w.word <> '') AS nk,
                CASE WHEN LENGTH(b.ph) = 9 AND b.ph NOT REGEXP '([0-9])\\\\1{5}' THEN b.ph END AS ph,
                b.sx,
                CASE WHEN b.ag REGEXP '^[0-9]{4}-' THEN YEAR(LEFT(b.ag, 10))
                     WHEN b.ag REGEXP '^[0-9]{1,3}$' THEN YEAR(CURDATE()) - CAST(b.ag AS UNSIGNED) END AS yb
           FROM ($base) b";

    $k1 = "CASE WHEN k.nk <> '' AND k.ph IS NOT NULL THEN CONCAT(k.nk, '|', k.ph) END COLLATE $ci";
    $k2 = "CASE WHEN k.nk <> '' AND k.sx IN ('m','f') AND k.yb IS NOT NULL THEN CONCAT(k.nk, '|', k.sx, '|', k.yb) END COLLATE $ci";
    $p1 = "SELECT k.*, MIN(k.pid) OVER (PARTITION BY COALESCE($k1, CONCAT('#', k.pid))) AS g FROM ($keys) k";
    $p2 = "SELECT k.pid, k.nk, k.ph, k.sx, k.yb, MIN(k.g) OVER (PARTITION BY COALESCE($k2, CONCAT('#', k.pid))) AS g FROM ($p1) k";
    $p3 = "SELECT k.pid, MIN(k.g) OVER (PARTITION BY COALESCE($k1, CONCAT('#', k.pid))) AS person_id FROM ($p2) k";
    return $p3;
}
