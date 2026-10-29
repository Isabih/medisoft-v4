<?php
session_start();
if (!$_SESSION['valid_user']) {
    header("Location: ./hie/medisoft/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>

<head>
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />

</head>

<body>

    <?php
    // remove all session variables
    session_unset();

    // destroy the session
    session_destroy();

    // include(__DIR__ . '/scrape_logout/start.php');

    header("Location: ./hie/medisoft/login.php");
    exit;
    ?>

</body>

</html>