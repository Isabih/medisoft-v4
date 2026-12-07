<?php
/* HMIS monthly report body. 25 Nov 2026: manager/hmis.php embeds it inside the Manager layout
   (define('HMIS_EMBED', true) before including): then only the report is printed, not a second
   <html> page. Opened on its own it is still a complete page. Section files are included by absolute
   path; injuries.php / postnatal_care.php / malaria_summary.php never existed (sections IV and VIII were
   silently missing): IV and VIII now use injury.php and Postnatal.php, and the malaria summary is
   already part of malaria.php. */
if (!defined('BASE_URL')) include __DIR__ . '/../link_base_url.php';
$hmisEmbed = defined('HMIS_EMBED') && HMIS_EMBED;
if (!$hmisEmbed):
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>MONTHLY HMIS REPORT</title>
  <style>
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }

    td,
    th {
      padding: 3px;
      border: 1px solid #000;
    }

    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    .container {
      background-color: white;
      width: auto;
      padding: 20px;
      margin: 20px;
    }

    h2 {
      margin-top: 5px;
      text-align: center;
    }

    th {
      background-color: #f0f0f0;
      font-weight: bold;
    }

    tr.header-row th {
      background-color: #d0d0d0;
      text-align: center;
    }
  </style>
</head>

<body>
  <div class="container rounded">
<?php endif; ?>
    <h2>HMIS Monthly Reports</h2>

    <!-- Section I: Identification -->
    <?php include __DIR__ . '/components/identifcation.php'; ?>
    <!-- Section II: Outpatient Consultations -->
    <?php include __DIR__ . '/components/outpatient.php'; ?>
    <!-- Section E: Priority Health Problems -->
    <?php include __DIR__ . '/components/general_opd.php'; ?>
    <!-- Section F: Eye, Oral and Ear Diseases -->
    <?php include __DIR__ . '/components/eye.php'; ?>
    <!-- Section III: Malaria -->
    <?php include __DIR__ . '/components/malaria.php'; ?>
    <!-- Section IV: Injuries -->
    <?php include __DIR__ . '/components/injury.php'; ?>
    <!-- Section V: Hospitalizations -->
    <?php include __DIR__ . '/components/hospitalizations.php'; ?>
    <!-- Section VI: Surgery -->
    <?php include __DIR__ . '/components/surgery.php'; ?>
    <!-- Section VII: Obstetrical Complications -->
    <?php include __DIR__ . '/components/obstetrical_complications.php'; ?>
    <?php include __DIR__ . '/components/deliveries.php'; ?>
    <!-- Section VIII: Postnatal Care -->
    <?php include __DIR__ . '/components/Postnatal.php'; ?>

    <!-- Section IX: Vaccination -->
    <?php include __DIR__ . '/components/vaccination.php'; ?>
    <!-- family planning -->
    <?php include __DIR__ . '/components/family.php'; ?>
    <!-- Laboratory Services -->
    <?php include __DIR__ . '/components/laboratory.php'; ?>
    <!-- financeal section -->
    <?php include __DIR__ . '/components/Financial.php'; ?>
    <!-- staffing information -->
    <?php include __DIR__ . '/components/staffing.php'; ?>
<?php if (!$hmisEmbed): ?>
  </div>
</body>

</html>
<?php endif; ?>
