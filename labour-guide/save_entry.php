<?php
// save_entry.php
require __DIR__ . '/../api_auth_guard.php';
require __DIR__ . '/../link2.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: index.php');
  exit;
}

try {
  $db = (new Database())->connect();

  $sql = "INSERT INTO labour_care_entries (
    patient_id, patient_name, ruptured_membranes_date, time_of_entry, labour_onset,
    active_labour_date, gravida, para, live_children, abortions, stillbirths,
    companions, pain_relief, oral_fluid, posture,
    baseline_fhr, fhr_accdec, amniotic_fluid, fetal_position, caput, moulding,
    pulse, respirations, systolic_bp, diastolic_bp, temperature, urine_findings, urine_volume,
    contractions_10min, contraction_duration,
    oxytocin, medicine, iv_fluids, assessment, plan, notes
  ) VALUES (
    :patient_id, :patient_name, :rmd, :time_of_entry, :labour_onset,
    :active_labour_date, :gravida, :para, :live_children, :abortions, :stillbirths,
    :companions, :pain_relief, :oral_fluid, :posture,
    :baseline_fhr, :fhr_accdec, :amniotic_fluid, :fetal_position, :caput, :moulding,
    :pulse, :respirations, :systolic_bp, :diastolic_bp, :temperature, :urine_findings, :urine_volume,
    :contractions_10min, :contraction_duration,
    :oxytocin, :medicine, :iv_fluids, :assessment, :plan, :notes
  )";

  $stmt = $db->prepare($sql);

  $cb = fn($k) => isset($_POST[$k]) ? 1 : null;

  $stmt->execute([
    ':patient_id'           => trim($_POST['patient_id'] ?? ''),
    ':patient_name'         => trim($_POST['patient_name'] ?? ''),
    ':rmd'                  => ($_POST['ruptured_membranes_date'] ?? '') ?: null,
    ':time_of_entry'        => ($_POST['time_of_entry'] ?? '') ?: null,
    ':labour_onset'         => trim($_POST['labour_onset'] ?? ''),
    ':active_labour_date'   => ($_POST['active_labour_date'] ?? '') ?: null,
    ':gravida'              => $_POST['gravida'] !== '' ? (int)$_POST['gravida'] : null,
    ':para'                 => $_POST['para'] !== '' ? (int)$_POST['para'] : null,
    ':live_children'        => $_POST['live_children'] !== '' ? (int)$_POST['live_children'] : null,
    ':abortions'            => $_POST['abortions'] !== '' ? (int)$_POST['abortions'] : null,
    ':stillbirths'          => $_POST['stillbirths'] !== '' ? (int)$_POST['stillbirths'] : null,

    ':companions'           => $cb('companions'),
    ':pain_relief'          => $cb('pain_relief'),
    ':oral_fluid'           => $cb('oral_fluid'),
    ':posture'              => trim($_POST['posture'] ?? ''),

    ':baseline_fhr'         => trim($_POST['baseline_fhr'] ?? ''),
    ':fhr_accdec'           => trim($_POST['fhr_accdec'] ?? ''),
    ':amniotic_fluid'       => trim($_POST['amniotic_fluid'] ?? ''),
    ':fetal_position'       => trim($_POST['fetal_position'] ?? ''),
    ':caput'                => trim($_POST['caput'] ?? ''),
    ':moulding'             => trim($_POST['moulding'] ?? ''),

    ':pulse'                => trim($_POST['pulse'] ?? ''),
    ':respirations'         => trim($_POST['respirations'] ?? ''),
    ':systolic_bp'          => trim($_POST['systolic_bp'] ?? ''),
    ':diastolic_bp'         => trim($_POST['diastolic_bp'] ?? ''),
    ':temperature'          => trim($_POST['temperature'] ?? ''),
    ':urine_findings'       => trim($_POST['urine_findings'] ?? ''),
    ':urine_volume'         => trim($_POST['urine_volume'] ?? ''),

    ':contractions_10min'   => trim($_POST['contractions_10min'] ?? ''),
    ':contraction_duration' => trim($_POST['contraction_duration'] ?? ''),

    ':oxytocin'             => trim($_POST['oxytocin'] ?? ''),
    ':medicine'             => trim($_POST['medicine'] ?? ''),
    ':iv_fluids'            => trim($_POST['iv_fluids'] ?? ''),

    ':assessment'           => trim($_POST['assessment'] ?? ''),
    ':plan'                 => trim($_POST['plan'] ?? ''),
    ':notes'                => trim($_POST['notes'] ?? ''),
  ]);

  $_SESSION['flash'] = ['type'=>'success','msg'=>'Entry saved successfully.'];
} catch (Throwable $e) {
  $_SESSION['flash'] = ['type'=>'danger','msg'=>'Save failed: '.$e->getMessage()];
}

header('Location: index.php');
