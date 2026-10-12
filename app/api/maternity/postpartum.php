<?php
/** Mother's postpartum checks, one row per check — see _child_api.php for the contract.
 *  Replaces labour-guide/{fetch-postpartum,save-postpartum}.php (Phase 4). */
require_once __DIR__ . '/_child_api.php';
require_once __DIR__ . '/../../models/maternity/PostpartumModel.php';
childApi(PostpartumModel::class);
