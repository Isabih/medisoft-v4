<?php include "../html/header.php" ?>

<head>
    <link href="../dist/css/css.css" rel="stylesheet" type="text/css" media="screen" />
    <link href="../dist/css/home.css" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="../dist/css/highslide.css" />
    <link href="../dist/css/style.min.css" rel="stylesheet">
    <script type="text/javascript" src="../dist/script/highslide-with-html.js"></script>
    <link rel="icon" type="image/png" sizes="16x16" href="../img/favicon.ico">
    <title>.::Home::.</title>
    <?php
    include(__DIR__ . '/../link.php');
    include(__DIR__ . '/../php/select_user.php');
    include(__DIR__ . '/../php/inventory-home.php');
    ?>

</head>

<body>
    <img src="../img/31.jpg" id="bg" alt="">
    <div class="img1"></div>
    <iframe src="iframe.php" class="iframe"></iframe>
    <?php include(__DIR__ . '/../menu/menu.php'); ?>
</body>

</html>