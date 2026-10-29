<?php
/**
 * order_date_guard.php - one rule for dates that end up in orders.date / orders.period.
 * A date is accepted only if it is a real calendar date, year 2000 or later,
 * and not after today (server date). Added 2026-09-27 after 'May-0010' and
 * future-dated periods were found in orders.
 */
if (!function_exists('ms_order_date_ok')) {
    function ms_order_date_ok($date)
    {
        $date = trim((string) $date);
        $ts = strtotime($date);
        if ($date === '' || $ts === false) return false;
        $y = (int) date('Y', $ts);
        if ($y < 2000) return false;
        return date('Y-m-d', $ts) <= date('Y-m-d');
    }
}
