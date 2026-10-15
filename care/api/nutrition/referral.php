<?php
/**
 * POST care/api/nutrition/referral.php — a referral note to the nutrition programme (requirements §2.7, D7).
 * Body: patient_id, referred_from_service, referral_date, weight, height, muac, recumbent, diagnosis, degree, notes.
 * The patient then shows on the programme page as "referred, not enrolled" until an episode is opened.
 */
require_once __DIR__ . '/_init.php';
nut_method('POST');

$b = hz_body();
$date = nut_date($b['referral_date'] ?? null);
$from = nut_int($b['referred_from_service'] ?? null);
if (!$date) hz_fail('Referral date is required');
if (!$from) hz_fail('Referred from is required');
if (who_pos($b['weight'] ?? null) === null || who_pos($b['height'] ?? null) === null) hz_fail('Weight and height are required');
$p = nut_require_patient($dbh, $b['patient_id'] ?? 0, $date);
$notes = nut_str($b['notes'] ?? null, 5000);
if (!$notes) hz_fail('Clinical notes are required');

$dbh->beginTransaction();
[$aid, $r] = nut_save_anthro($dbh, $p, $b + ['measured_at' => $date], nut_user());
$dx = nut_str($b['diagnosis'] ?? null) ?? $r['dx_overall'];
$deg = nut_str($b['degree'] ?? null, 20) ?? $r['deg_overall'];
if (!$dx || !$deg) { $dbh->rollBack(); hz_fail('Diagnosis and malnutrition degree are required'); }
$open = nut_open_enrolment($dbh, $p['patient_id']);
$dbh->prepare('INSERT INTO nut_referral (patient_id, referred_from_service, referral_date, anthro_id, diagnosis, degree, notes, enrolment_id, user_id)
               VALUES (?,?,?,?,?,?,?,?,?)')
    ->execute([$p['patient_id'], $from, $date, $aid, $dx, $deg, $notes, $open['id'] ?? null, nut_user()]);
$id = (int) $dbh->lastInsertId();
$dbh->commit();
hz_ok(['id' => $id, 'assessment' => $r, 'already_enrolled' => (bool) $open]);
