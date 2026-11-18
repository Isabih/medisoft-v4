<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

error_reporting(E_ERROR | E_PARSE);
session_start();

////////////////////////
$idletime=900;
if(isset($_SESSION['timeout'])){
    $session_life = time() - $_SESSION['timeout'];
    if($session_life > $idletime){
         header("Location: logout.php");
    }
}
$_SESSION['timeout'] = time();    
/////////////////////
$id=$_GET['id'];
$insu=$_GET['insu'];
$date=$_GET['date'];     
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Period Selection</title>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body {
    background: #f4f6f9;
    font-family: Arial, sans-serif;
}

.card-modern {
    border-radius: 12px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
    background: #fff;
    padding: 20px;
    margin-top: 30px;
}

.btn-blue {
    background-color: #0b3d91;
    color: #fff;
}

.btn-blue:hover {
    background-color: #082c6c;
    color: #fff;
}
</style>
</head>
<body>

<div class="container">

    <?php if(empty($p1)) { ?>
    <div class="card-modern text-center">
        <h5 class="mb-4">Select Data Period</h5>
        <form action="rssb_test_night.php" method="POST" class="row g-3 justify-content-center align-items-center">

            <input type="hidden" value="<?= $id ?>" name="id" />
            <input type="hidden" value="<?= $insu ?>" name="insu" />
            <input type="hidden" value="<?= $date ?>" name="date" />

            <div class="col-auto">
                <label class="form-label">From</label>
                <input type="date" class="form-control" name="p1" value="<?= date('Y-m-d') ?>">
            </div>

            <div class="col-auto">
                <label class="form-label">To</label>
                <input type="date" class="form-control" name="p2" value="<?= date('Y-m-d') ?>">
            </div>

            <div class="col-auto">
                <button class="btn btn-blue mt-4">OK</button>
            </div>

        </form>
    </div>
    <hr class="my-4">
    <?php } ?>

    <div class="text-center">
    <?php 
        include('../link.php');
        if(isset($_POST['p1']) && isset($_POST['p2'])) { 
            $service = 7;
            $color = $_POST['color'];
            $p1 = $_POST['p1'];
            $p2 = $_POST['p2'];
            echo '<h3 class="mt-4">Data From <i>'.$p1.'</i> To <i>'.$p2.'</i> Collected</h3>';
            include('../kwivuza/php/test_night.php');
            echo '<p class="mt-3 fs-4 text-success">Successfully!</p>';
        }
    ?> 
    </div>

</div>

</body>
</html>