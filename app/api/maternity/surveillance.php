<?php
/** Labour surveillance observations (WHO LCG rows) — see _child_api.php for the contract. */
require_once __DIR__ . '/_child_api.php';
require_once __DIR__ . '/../../models/maternity/SurveillanceModel.php';
childApi(SurveillanceModel::class);
