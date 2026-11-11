<?php
/**
 * Kwivuza (RSSB/MUSA vouchers): the data behind the "List of Clients" and "No Diagnostic" tabs.
 *
 * One query per tab, however many patients the day has. The tabs used to run five queries for every patient
 * row (name, diagnostic, printed, completed, service), which meant hundreds of round trips to the database
 * for a busy day; with a database on another machine each trip costs tens of milliseconds, so the page crawled.
 * The per-patient flags are now computed inside the one query, using the existing indexes on orders (date,
 * client_id) and diag_client (date, client_id). Same rules as before:
 *   printed   : some order line of that patient that day has printed = 0          (deleted lines included, as before)
 *   completed : no order line of that patient that day has cache = 0 or 2          (deleted lines included, as before)
 *   diagnostic: the patient has a diagnosis with an English name recorded that day
 * Host tables are only read.
 */

/* a Y-m-d date from user input, today when it is missing or not a real date */
function kwivuza_date($raw) {
    $raw = is_string($raw) ? trim($raw) : '';
    $d = DateTime::createFromFormat('Y-m-d', $raw);
    return ($d && $d->format('Y-m-d') === $raw) ? $raw : date('Y-m-d');
}

function kwivuza_fetch(mysqli $link, $sql, array $dates) {
    $st = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($st, str_repeat('s', count($dates)), ...$dates);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($st);
    return $rows;
}

/* "List of Clients": patients received that day on MUSA (voucher, name, diagnostic available, printed, completed) */
function kwivuza_musa_list(mysqli $link, $date) {
    $sql = "SELECT d.client_id, d.voucher_rssb, p.beneficiary,
                   COALESCE(f.not_printed, 0)   AS not_printed,
                   COALESCE(f.not_completed, 0) AS not_completed,
                   (g.client_id IS NOT NULL)    AS has_diag
            FROM (SELECT DISTINCT client_id, voucher_rssb FROM orders WHERE date = ? AND deleted = 0) d
            JOIN patients p            ON p.patient_id = d.client_id AND p.insurance_id IN (1,2,3)
            JOIN insurance_patients ip ON ip.id = p.insurance_id
            JOIN insurances i          ON i.id = ip.insu_id AND UPPER(TRIM(i.insurance)) = 'MUSA'
            LEFT JOIN (SELECT client_id, MAX(printed = 0) AS not_printed, MAX(cache IN (0,2)) AS not_completed
                       FROM orders WHERE date = ? GROUP BY client_id) f ON f.client_id = d.client_id
            LEFT JOIN (SELECT DISTINCT dc.client_id FROM diag_client dc JOIN diags dg ON dg.id = dc.diag_id
                       WHERE dc.date = ? AND dg.english IS NOT NULL AND dg.english <> '') g ON g.client_id = d.client_id
            ORDER BY d.voucher_rssb, d.client_id";
    return kwivuza_fetch($link, $sql, [$date, $date, $date]);
}

/* "No Diagnostic": MUSA patients received that day with no diagnosis recorded (plus service, printed, completed) */
function kwivuza_no_diag_list(mysqli $link, $date) {
    $sql = "SELECT d.client_id, d.voucher_rssb, p.beneficiary,
                   (SELECT o2.service FROM orders o2 WHERE o2.client_id = d.client_id AND o2.date = ? ORDER BY o2.order_id LIMIT 1) AS service,
                   COALESCE(f.not_printed, 0)   AS not_printed,
                   COALESCE(f.not_completed, 0) AS not_completed
            FROM (SELECT DISTINCT client_id, voucher_rssb FROM orders WHERE date = ? AND deleted = 0) d
            JOIN patients p            ON p.patient_id = d.client_id
            JOIN insurance_patients ip ON ip.id = p.insurance_id
            JOIN insurances i          ON i.id = ip.insu_id AND UPPER(TRIM(i.insurance)) = 'MUSA'
            LEFT JOIN (SELECT client_id, MAX(printed = 0) AS not_printed, MAX(cache IN (0,2)) AS not_completed
                       FROM orders WHERE date = ? GROUP BY client_id) f ON f.client_id = d.client_id
            WHERE NOT EXISTS (SELECT 1 FROM diag_client dc WHERE dc.client_id = d.client_id AND dc.date = ?)
            ORDER BY d.voucher_rssb, d.client_id";
    return kwivuza_fetch($link, $sql, [$date, $date, $date, $date]);
}
