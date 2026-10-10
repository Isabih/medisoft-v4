<?php
/**
 * lab_view_helpers.php - tiny presentation helpers for the laboratory UI.
 * No business logic lives here: escaping, initials, and one read-only
 * lookup (same SELECT the page already runs) so controls can show saved state.
 */

if (!function_exists('lab_h')) {
    function lab_h($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('lab_initials')) {
    function lab_initials($name)
    {
        $parts = preg_split('/\s+/', trim((string) $name));
        $ini = '';
        foreach ($parts as $p) {
            if ($p === '') continue;
            $ini .= strtoupper(substr($p, 0, 1));
            if (strlen($ini) >= 2) break;
        }
        return $ini !== '' ? $ini : '?';
    }
}

if (!function_exists('lab_date')) {
    /** A YYYY-MM-DD string or $default - the only shape the queries accept. */
    function lab_date($value, $default = null)
    {
        $value = trim((string) $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false) {
            return $value;
        }
        return $default === null ? date('Y-m-d') : $default;
    }
}

if (!function_exists('lab_result_row')) {
    /** First saved result for (patient, date, exam) - same query as result(). */
    function lab_result_row($link, $code, $date, $item)
    {
        $res = mysqli_query($link, "SELECT comment,pos_neg_result,exam_id FROM lab_results WHERE client_id='$code' AND date='$date' AND exam_id=$item");
        if (!$res) return null;
        $row = mysqli_fetch_array($res, MYSQLI_ASSOC);
        return $row ?: null;
    }
}
