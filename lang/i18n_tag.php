<?php
require_once __DIR__ . '/../config/idle_timeout.php';   // 13 Nov 2026: sign out after 15 minutes without activity (all pages)
/**
 * lang/i18n_tag.php - prints the two tags that put the EN / FR / RW switch on a page.
 *
 *   <?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>      (any page or shell, inside <head> or just before </body>)
 *
 * Works wherever Medisoft is installed (/medisoft/, /hie/medisoft/, a virtual
 * host...): the web path of the lang/ folder is worked out from the running
 * script, so no path is configured. Prints nothing twice if included twice.
 * It never throws: if anything is odd it simply prints nothing.
 */
if (!defined('MS_I18N_TAG_DONE')) {
    define('MS_I18N_TAG_DONE', true);
    try {
        $msRoot = str_replace('\\', '/', dirname(__DIR__));                       // .../medisoft
        $msFile = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $msName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $msBase = null;
        if ($msFile !== '' && $msName !== '' && stripos($msFile, $msRoot . '/') === 0) {
            $rel = substr($msFile, strlen($msRoot));                                // /opd/opd-adult.php
            if ($rel !== '' && substr($msName, -strlen($rel)) === $rel) {
                $msBase = substr($msName, 0, strlen($msName) - strlen($rel)) . '/';
            }
        }
        if ($msBase === null && function_exists('app_href')) { $msBase = rtrim((string) app_href(), '/') . '/'; }
        if ($msBase === null) {
            $dr = rtrim(str_replace('\\', '/', (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
            if ($dr !== '' && stripos($msRoot, $dr) === 0) { $msBase = substr($msRoot, strlen($dr)) . '/'; }
        }
        if ($msBase !== null) {
            $v = @filemtime(__DIR__ . '/i18n.js') ?: 1;
            $h = static function ($s) { return htmlspecialchars($s, ENT_QUOTES); };
            echo '<link rel="stylesheet" href="' . $h($msBase . 'lang/lang-switch.css?v=' . $v) . '">' . "\n";
            echo '<script src="' . $h($msBase . 'lang/i18n.js?v=' . $v) . '" defer></script>' . "\n";
        }
    } catch (Throwable $e) { /* print nothing */ }
}
