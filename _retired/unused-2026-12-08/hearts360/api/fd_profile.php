<?php
/**
 * RETIRED probe (performance plan step 3, 2026-09-05). Safe to delete.
 * Findings in claude/performance-step3.md. In summary:
 *  - MySQL 8.0.37 confirmed: a TEMPORARY table cannot be opened twice in one
 *    statement ("Can't reopen table"), so per-request scratch tables are
 *    regular MEMORY tables, dropped in finally, swept if older than 10 min.
 *  - facility-dashboard: cohort blocks built once per request. Analytics now
 *    1-139 ms each; InnoDB DDL cost 1.2 s/request, MEMORY removed it.
 *    2.2 s -> 0.82 s cold, byte-identical output.
 */
http_response_code(410);
header('Content-Type: application/json');
echo json_encode(['ok' => false, 'error' => 'Probe retired. See claude/performance-step3.md']);
