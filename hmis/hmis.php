<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<?php
include __DIR__ . '/../link_base_url.php';
?>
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

<div>

    <!-- ROW 1 (5 buttons) -->
    <div class="dashboard-row">

        <div class="option">
            <div class="mb-2"><strong> WEEKLY HMIS REPORT </strong></div>
            <div class="circle" onclick="openReport('hmis.php')">
                <div class="inner blue">
                    <i class="fa-solid fa-stethoscope"></i>
                </div>
            </div>
        </div>

        <div class="option">
            <div class="mb-2"><strong> HMIS INDICATOR </strong></div>
            <div class="circle" onclick="openReport('hmis_indicator(diags).php')">
                <div class="inner orange">
                    <i class="fa-solid fa-child"></i>
                </div>
            </div>
        </div>

    </div>


</div>

<script>
function openReport(url) {
    window.open(url, '_blank');
}
</script>

</body>

</html>