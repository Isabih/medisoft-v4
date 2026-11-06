<?php
/* Forwarder, 6 Oct 2026. The per-field autosave of the `maternity` record now lives in
 * app/models/maternity/MaternityRecordModel.php (one allow-list, checked by the selftest)
 * behind app/api/maternity/save_field.php. This file is kept — rather than retired — because
 * the pre-promotion labour-guide sections still post here; it forwards to the same
 * controller so there is only ever one implementation. Same request and response shape:
 *   POST {patient_id, field, value[, id]} -> {ok, id, op} | {ok:false, error}  */
require __DIR__ . '/../app/api/maternity/save_field.php';
