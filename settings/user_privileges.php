<?php
/* settings/user_privileges.php - moved 9 Dec 2026 to User Control -> User Privileges (usercontrolx.php#privileges).
   Kept so old links and bookmarks still land on the right place. Previous page: user_privileges.php.2026-12-09s.bak */
require_once __DIR__ . '/../config/app_paths.php';
$u = isset($_GET['user']) ? '?user=' . (int) $_GET['user'] : '';
header('Location: ' . app_href('usercontrolx.php') . $u . '#privileges', true, 302);
exit;
