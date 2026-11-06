<?php
/* auto_prepend for the test server: a signed-in Medisoft user whose post comes from the `post` cookie (none = anonymous). */
session_start();
$_SESSION = [];
if (isset($_COOKIE['post']) && $_COOKIE['post'] !== 'anon') {
    $_SESSION['user_id'] = 7; $_SESSION['name'] = 'Test Nurse'; $_SESSION['post'] = $_COOKIE['post'];
}
