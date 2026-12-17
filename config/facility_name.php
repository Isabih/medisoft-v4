<?php
/**
 * config/facility_name.php - the health centre shown at the foot of every module sidebar (17 Dec 2026).
 *
 * medisoft_facility_label()     "REMERA MEDICALIZED - 0023": address.hc and address.fosaid, as in the Reception top bar.
 * medisoft_facility_foot_html() the same, as a small <span> for a sidebar footer ('' when nothing can be read).
 * Uses the page's PDO ($dbh / $pdo) or mysqli ($link) when there is one, otherwise the DB_* constants of the link
 * files; never throws and never prints an error, so a footer can never break a page. Read once per request.
 * The HTML-only modules (fp/index.html, cbhi/cbhiclaims.html) get it from app/api/facility_name.php.
 */
if (!function_exists('medisoft_facility_label')) {
    function medisoft_facility_label(): string
    {
        static $label = null;
        if ($label !== null) return $label;
        $label = '';
        $sql = "SELECT hc, fosaid FROM address ORDER BY address_id LIMIT 1";
        $row = null;
        try {
            foreach (['dbh', 'pdo', 'conn', 'db'] as $g) {
                if (isset($GLOBALS[$g]) && $GLOBALS[$g] instanceof PDO) { $row = $GLOBALS[$g]->query($sql)->fetch(PDO::FETCH_ASSOC); break; }
            }
            if ($row === null && isset($GLOBALS['link']) && $GLOBALS['link'] instanceof mysqli) {
                $r = $GLOBALS['link']->query($sql); $row = $r ? $r->fetch_assoc() : null;
            }
            if ($row === null && defined('DB_HOST') && defined('DB_NAME')) {
                $p = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8', defined('DB_USER') ? DB_USER : 'root', defined('DB_PASS') ? DB_PASS : '',
                             [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
                $row = $p->query($sql)->fetch(PDO::FETCH_ASSOC);
            }
        } catch (Throwable $e) {
            $row = null;
        }
        if (is_array($row)) {
            $hc = trim((string) ($row['hc'] ?? ''));
            $fosa = trim((string) ($row['fosaid'] ?? ''));
            $label = $hc !== '' && $fosa !== '' ? $hc . ' - ' . $fosa : ($hc !== '' ? $hc : $fosa);
        }
        return $label;
    }

    /** $tone 'yellow' for the dark HEARTS sidebars (as Reception), 'inherit' for the others. */
    function medisoft_facility_foot_html(string $tone = 'inherit', bool $lineBreak = true): string
    {
        $l = medisoft_facility_label();
        if ($l === '') return '';
        $color = $tone === 'yellow' ? 'color:#fff;' : 'color:inherit;';   // 17 Dec 2026: white on the dark HEARTS sidebars (was yellow #FFC857)
        return ($lineBreak ? '<br>' : '') . '<span class="ms-foot-hc" style="display:inline-block;margin-top:2px;font-weight:700;text-transform:uppercase;letter-spacing:.2px;' . $color . '">'
            . htmlspecialchars($l, ENT_QUOTES, 'UTF-8') . '</span>';
    }
}
