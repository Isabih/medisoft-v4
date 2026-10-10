<?php
error_reporting(E_ERROR | E_PARSE);
include(__DIR__ . '/../link.php');
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: ../login.php");
  exit;
}

include(__DIR__ . '/../sections/html_functions.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MEDICAMENTS</title>

<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
    font-size: 15px;
}

.page-title {
    font-weight: 600;
    color: #2c3e50;
}

.card-modern {
    border: none;
    border-radius: 16px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
}

.btn-darkblue {
    background-color: #0b3d91;
    color: #fff;
    padding: 8px 20px;
}

.btn-darkblue:hover {
    background-color: #082c6c;
    color: #fff;
}
</style>
</head>

<body>

<div class="container py-5">

    <div class="text-center mb-4">
        <h4 class="page-title">Les copies des fiches par jour</h4>
        <hr class="w-25 mx-auto">
    </div>

    <div class="card card-modern p-4 mx-auto" style="max-width:600px;">

        <form action="form-copies.php" method="post" target="_blank" class="row g-3 align-items-center">

            <div class="col-md-5">
                <select class="form-select" name="item">
                    <option value="souche">COPIES DES FICHES</option>
                </select>
            </div>

            <div class="col-md-2 text-md-end">
                <label class="form-label mb-0">Date</label>
            </div>

            <div class="col-md-3">
                <?php date_picker('date'); ?>
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-darkblue w-100">
                    OK
                </button>
            </div>

        </form>

    </div>

</div>

</body>
</html>