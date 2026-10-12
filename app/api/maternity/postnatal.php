<?php
/** Newborn postnatal checks, one row per check — see _child_api.php for the contract.
 *  Replaces labour-guide/{fetch-postnatal,save-postnatal}.php (Phase 4). */
require_once __DIR__ . '/_child_api.php';
require_once __DIR__ . '/../../models/maternity/PostnatalModel.php';
childApi(PostnatalModel::class);
