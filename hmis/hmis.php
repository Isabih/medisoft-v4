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
    <class="container">
        <h2>HMIS Monthly Reports</h2>

        <!-- Section I: Identification -->
        <?php include 'components/identifcation.php'; ?>
        <!-- Section II: Outpatient Consultations -->
        <?php include 'components/outpatient.php'; ?>
        <!-- Section E: Priority Health Problems -->
        <?php include 'components/general_opd.php'; ?>
        <!-- Section F: Eye, Oral and Ear Diseases -->
        <?php include 'components/eye.php'; ?>
        <!-- Section III: Malaria -->
        <?php include 'components/malaria.php'; ?>
        <!-- Malaria Cases Summary -->
        <?php include 'components/malaria_summary.php'; ?>
        <!-- Section IV: Injuries -->
        <?php include 'components/injuries.php'; ?>
        <!-- Section V: Hospitalizations -->
        <?php include 'components/hospitalizations.php'; ?>
        <!-- Section VI: Surgery -->
        <?php include 'components/surgery.php'; ?>
        <!-- Section VII: Obstetrical Complications -->
        <?php include 'components/obstetrical_complications.php'; ?>
        <?php include 'components/deliveries.php'; ?>
        <!-- Section VIII: Postnatal Care -->
        <?php include 'components/postnatal_care.php'; ?>

        <!-- Section IX: Vaccination -->
        <?php include 'components/vaccination.php'; ?>
        <!-- family planning -->
        <?php include 'components/family.php'; ?>
        <!-- Laboratory Services -->
        <?php include 'components/laboratory.php'; ?>
        <!-- financeal section -->
        <?php include 'components/financial.php'; ?>
        <!-- staffing information -->
        <?php include 'components/staffing.php'; ?>
        </div>
        </class>
</body>

</html>