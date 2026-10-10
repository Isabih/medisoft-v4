<?php
/** Maternity transfer notes, one row per transfer out — see _child_api.php for the contract. Phase 5. */
require_once __DIR__ . '/_child_api.php';
require_once __DIR__ . '/../../models/maternity/TransferModel.php';
childApi(TransferModel::class);
