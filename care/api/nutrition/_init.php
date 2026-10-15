<?php
/**
 * care/api/nutrition/_init.php — what every nutrition endpoint starts with (15 Oct 2026).
 * The care/ bootstrap (login guard, $dbh, JSON envelope), the nutrition library, and the schema on first use.
 */
declare(strict_types=1);
require_once __DIR__ . '/../lib/bootstrap.php';
require_once __DIR__ . '/../lib/nut.php';

$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->exec("SET NAMES utf8mb4");

set_exception_handler(function (Throwable $e) {
    if ($e instanceof InvalidArgumentException) hz_fail($e->getMessage(), 400);
    error_log('[nutrition] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    hz_fail('The nutrition service failed: ' . $e->getMessage(), 500);
});

if (basename($_SERVER['SCRIPT_NAME']) !== 'migrate.php') nut_ensure_schema($dbh);

function nut_method(string $m): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $m) hz_fail("Use $m", 405);
}

/** The open (active) episode of a patient, or null. */
function nut_open_enrolment(PDO $dbh, int $pid): ?array
{
    $st = $dbh->prepare('SELECT * FROM nut_enrolment WHERE patient_id = ? AND status = 1 ORDER BY id DESC LIMIT 1');
    $st->execute([$pid]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function nut_require_patient(PDO $dbh, $pid, ?string $asOf = null): array
{
    $p = nut_patient($dbh, (int) $pid, $asOf);
    if (!$p) hz_fail('Patient not found', 404);
    return $p;
}

function nut_require_enrolment(PDO $dbh, $id): array
{
    $st = $dbh->prepare('SELECT * FROM nut_enrolment WHERE id = ?');
    $st->execute([(int) $id]);
    $e = $st->fetch(PDO::FETCH_ASSOC);
    if (!$e) hz_fail('Enrolment not found', 404);
    return $e;
}
