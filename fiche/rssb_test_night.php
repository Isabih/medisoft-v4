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
/* 1 Dec 2026: progress of the data collection */
.rssb-prog { max-width: 620px; margin: 22px auto 0; text-align: left; }
.rssb-prog-top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 6px; font-size: 14px; color: #334155; }
.rssb-prog-pct { font-size: 26px; font-weight: 700; color: #0b3d91; }
.rssb-prog-bar { height: 14px; border-radius: 999px; background: #e5e9f2; overflow: hidden; }
.rssb-prog-fill { height: 100%; width: 0; border-radius: 999px; background: linear-gradient(90deg, #0b3d91, #2f6fd6); transition: width .4s ease; }
.rssb-prog.is-done .rssb-prog-fill { background: #198754; }
.rssb-prog.is-done .rssb-prog-pct { color: #198754; }
.rssb-prog-sub { display: flex; justify-content: space-between; margin-top: 6px; font-size: 12.5px; color: #64748b; }
</style>
<script>
/* 1 Dec 2026: the server sends rssbProg(...) after each day it has collected */
var rssbStart = Date.now();
function rssbFmt(s) { s = Math.max(0, Math.round(s)); if (s < 60) return s + ' s'; var m = Math.floor(s / 60), r = s % 60; return m < 60 ? m + ' min ' + (r ? r + ' s' : '') : Math.floor(m / 60) + ' h ' + (m % 60) + ' min'; }
function rssbProg(pct, label, day, days) {
  var box = document.getElementById('rssbProg'); if (!box) return;
  box.style.display = '';
  box.querySelector('.rssb-prog-fill').style.width = pct + '%';
  box.querySelector('.rssb-prog-pct').textContent = pct + '%';
  var el = (Date.now() - rssbStart) / 1000;
  if (pct >= 100) {
    box.classList.add('is-done');
    box.querySelector('.rssb-prog-what').textContent = 'Finished - ' + days + ' day' + (days > 1 ? 's' : '') + ' collected';
    box.querySelector('.rssb-prog-left').textContent = 'Took ' + rssbFmt(el);
    return;
  }
  box.querySelector('.rssb-prog-what').textContent = 'Collecting ' + label + '  (day ' + day + ' of ' + days + ')';
  box.querySelector('.rssb-prog-left').textContent = pct >= 3 && el > 2 ? 'About ' + rssbFmt(el * (100 - pct) / pct) + ' left' : 'Estimating time left...';
  box.querySelector('.rssb-prog-el').textContent = 'Elapsed ' + rssbFmt(el);
}
</script>
</head>
<body>

<div class="container">

    <?php if(empty($p1)) { ?>
    <div class="card-modern text-center">
        <h5 class="mb-4">Select Data Period</h5>
        <form action="rssb_test_night.php" method="POST" class="row g-3 justify-content-center align-items-center" onsubmit="var b=this.querySelector('button'); b.disabled=true; b.textContent='Collecting...';">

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
            echo '<h3 class="mt-4">Data From <i>'.htmlspecialchars($p1).'</i> To <i>'.htmlspecialchars($p2).'</i> Collected</h3>';
            /* 1 Dec 2026: progress bar, filled while the days are collected (the page is sent bit by bit) */
            echo '<div class="rssb-prog" id="rssbProg"><div class="rssb-prog-top"><span class="rssb-prog-what">Starting...</span><span class="rssb-prog-pct">0%</span></div>'
               . '<div class="rssb-prog-bar"><div class="rssb-prog-fill"></div></div>'
               . '<div class="rssb-prog-sub"><span class="rssb-prog-el">Elapsed 0 s</span><span class="rssb-prog-left">Estimating time left...</span></div></div>';
            if (function_exists('apache_setenv')) { @apache_setenv('no-gzip', '1'); }
            @ini_set('zlib.output_compression', '0');
            @ini_set('implicit_flush', '1');
            if (!headers_sent()) { header('X-Accel-Buffering: no'); }
            while (ob_get_level() > 0) { if (!@ob_end_flush()) break; }
            echo str_repeat(' ', 4096), "\n";   // some browsers wait for the first 4 KB before drawing
            flush();
            if (!function_exists('rssb_progress')) {
                function rssb_progress($pct, $label, $day, $days)
                {
                    static $last = -1;
                    if ($pct === $last) return;
                    $last = $pct;
                    echo '<script>rssbProg(' . (int) $pct . ',' . json_encode((string) $label) . ',' . (int) $day . ',' . (int) $days . ')</script>' . "\n";
                    flush();
                }
            }
            session_write_close();   // other Medisoft pages of this user are not blocked while this runs
            include('../kwivuza/php/test_night.php');
            echo '<p class="mt-3 fs-4 text-success">Successfully!</p>';
        }
    ?> 
    </div>

</div>

</body>
</html>