<?php
/**
 * Pharmacy > Dispensing: lazy trigger for the daily RMS auto-sync (2026-09-28).
 *
 * Pharmacists log in straight into Dispensing (authentificating.php routes the pharmacist role
 * here, not to Stock), and may rarely open Stock's own RMS > Sync panel - which, until now, was
 * the only place the daily consumption/stock-level catch-up ever fired from (receive-rms.js's
 * autoTick(), itself only wired to fire when that specific tab is opened). This is a thin
 * duplicate of Stock's own action=auto_tick (pharmacy/stock/api/rms_consumption.php): it requires
 * Stock's schema/config/logic files directly rather than copying them, matching this codebase's
 * existing convention for cross-module reuse (see pharmacy/dispense/api/stock_count.php, which
 * requires the same _rms_tables.php/_rms_sync_lib.php for the same reason).
 *
 * Any logged-in user may call this - it is read-mostly and self-throttling
 * (rms_auto_tick() in _rms_sync_lib.php only actually runs a sync once an hour, and only when
 * automatic sync is switched on), so calling it once per page load is safe and cheap.
 */
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/../../stock/api/_rms_tables.php';
require __DIR__ . '/../../stock/api/_rms_sync_lib.php';
ensure_rms_tables($pdo);
rms_cons_tables($pdo);
$CFG = require __DIR__ . '/../../stock/api/_rms_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') fail('Unknown action');
ignore_user_abort(true);
set_time_limit(300);
ok(rms_auto_tick($pdo, $CFG, 'page'));
