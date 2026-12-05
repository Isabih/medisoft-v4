<?php
/**
 * The complaints this facility actually records, most used first, so the
 * nurse can click instead of retyping. Read-only.
 *
 * Counted from the host's own data: vital_sign rows of id 9 (the complaint
 * row the host writes, value = plaintes.id) over the last 90 days. Scoped to
 * one service when asked, because what an eye clinic hears is not what
 * general OPD hears; falls back to every service when that queue is too new
 * to have a history of its own.
 *
 *   GET service  optional, the queue to learn from
 *   GET limit    1-20, default 10
 */

header('Content-Type: application/json; charset=utf-8');
session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'code' => 'auth', 'message' => 'Not logged in']);
    exit;
}
require_once __DIR__ . '/../../link.php';   // supplies $dbh (PDO); never hardcode the database

$service = isset($_GET['service']) ? (int) $_GET['service'] : 0;
$limit   = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;
if ($limit < 1 || $limit > 20) $limit = 10;
$DAYS = 90;

/* A complaint long enough to be a sentence is somebody's free text, not a
   reusable button: those are left out of the quick picks (they are still
   searchable and still savable as free text). */
$MAXLEN = 48;

/* 4 Dec 2026: the list is the same for every patient of a service and changes slowly, but counting 90 days of
   complaints took 1-2 s on every patient opened. It is now kept for 30 minutes (one small file per service). */
$cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'medisoft_plaintes_top_' . md5(__DIR__) . '_' . $service . '_' . $limit . '.json';
if (is_file($cacheFile) && filemtime($cacheFile) > time() - 1800 && ($cached = @file_get_contents($cacheFile)) !== false && $cached !== '') {
    echo $cached;
    exit;
}

try {
    $sql = "
        SELECT TRIM(p.plainte) AS plainte, COUNT(*) AS n
        FROM vital_sign vs
        INNER JOIN plaintes p ON p.id = vs.`value`
        WHERE vs.vital_id = 9
          AND vs.`date` >= DATE_SUB(CURDATE(), INTERVAL $DAYS DAY)
          AND CHAR_LENGTH(TRIM(p.plainte)) BETWEEN 2 AND $MAXLEN
          %s
        GROUP BY TRIM(p.plainte)
        ORDER BY n DESC, plainte ASC
        LIMIT $limit
    ";

    $rows = [];
    if ($service > 0) {
        $st = $dbh->prepare(sprintf($sql, 'AND vs.service = :svc'));
        $st->execute([':svc' => $service]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    }
    $scope = 'service';
    if (count($rows) < 4) {          // a new or quiet queue: learn from the whole facility instead
        $st = $dbh->query(sprintf($sql, ''));
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $scope = 'facility';
    }

    $out = [];
    foreach ($rows as $r) {
        $t = trim((string) $r['plainte']);
        if ($t === '') continue;
        $out[] = ['plainte' => $t, 'n' => (int) $r['n']];
    }
    $json = json_encode(['status' => 'success', 'scope' => $scope, 'days' => $DAYS, 'rows' => $out], JSON_UNESCAPED_UNICODE);
    @file_put_contents($cacheFile, $json, LOCK_EX);
    echo $json;
} catch (Throwable $e) {
    /* the quick picks are a convenience: the widget hides the row and the
       nurse types as before, so this never blocks the visit */
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Could not read the frequent complaints']);
}
