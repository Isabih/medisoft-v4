<?php
/** Session and database for the inpatient pages. Does not run a migration. */
error_reporting(E_ALL);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['valid_user'])) { header('Location: ../login.php'); exit; }
require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/../link_base_url.php';
require_once __DIR__ . '/../app/models/ipd/IpdAccess.php';
require_once __DIR__ . '/../app/models/ipd/IpdCatalogue.php';
$date = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['date']) ? $_GET['date'] : date('Y-m-d');
$hz_ipd_nav = true;
$hz_module = 'Inpatient';
$hz_ipd_write = IpdAccess::canWrite();
$hz_ipd_manage = IpdAccess::canManage();
$hz_ipd_user = (int) ($_SESSION['user_id'] ?? 0);

function ipd_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function ipd_options(array $group, $selected): string
{
    $html = '';
    foreach ($group as $code => $label) {
        $on = (string) $selected === (string) $code ? ' selected' : '';
        $html .= '<option value="' . ipd_h($code) . '"' . $on . '>' . ipd_h($label) . '</option>';
    }
    return $html;
}
