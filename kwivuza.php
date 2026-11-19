<?php include(__DIR__ . '/head.php'); ?>
<title>.::KWIVUZA RECEPTION::.</title>
<link rel="stylesheet" href="kwivuza/kwivuza.css">
<?php include(__DIR__ . '/navbar.php'); ?>
<style>
/* top-bar buttons: one row of equal rounded icon buttons, white on the navy bar, evenly spaced and centred */
.navbar .navbar-nav { align-items: center; gap: 8px; flex-direction: row; }
.navbar .navbar-nav .nav-item { margin: 0 !important; display: flex; align-items: center; }
.navbar .nav-link.text-dark { width: 38px; height: 38px; padding: 0 !important; display: inline-flex; align-items: center; justify-content: center; position: relative; border-radius: 10px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.28); color: #fff !important; transition: background .15s, border-color .15s; }
.navbar .nav-link.text-dark i, .navbar .nav-link.text-dark span.fas { color: #fff !important; font-size: 16px !important; line-height: 1; margin: 0; padding: 0 !important; border: 0 !important; }
.navbar .nav-link.text-dark:hover { background: rgba(255,255,255,.24); border-color: #FFC857; }
.navbar .nav-link.text-dark:hover i, .navbar .nav-link.text-dark:hover span.fas { color: #FFC857 !important; }
.navbar .nav-link.text-dark[href="logout.php"]:hover { background: #dc3545; border-color: #dc3545; }
.navbar .nav-link.text-dark[href="logout.php"]:hover i { color: #fff !important; }
.navbar .nav-link.text-dark .badge { position: absolute; top: -6px; right: -6px; min-width: 18px; padding: 2px 5px; font-size: 10px; color: #000; }
</style>

<script type="text/javascript" src="script.js"></script>

<div class="logo"><b>MEDISOFT LOGO</b></div>
<div class="containor" style="display:flex">

    <iframe id="rssb" src="kwivuza/tabs_kwivuza.php" class="iframe_rssb"></iframe>
    <iframe id="rssb" src="kwivuza/showReception.php" class="iframe_form"></iframe>

</div>


<?php //include(__DIR__ . '/foot.php'); 
?>