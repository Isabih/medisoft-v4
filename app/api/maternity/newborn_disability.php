<?php
/** Newborn disability screen, one row per baby — see _child_api.php, plus GET ?newborn_id=N. */
require_once __DIR__ . '/_child_api.php';
require_once __DIR__ . '/../../controllers/maternity/NewbornDisabilityController.php';
require_once __DIR__ . '/../../models/maternity/NewbornDisabilityModel.php';
childApi(NewbornDisabilityModel::class, NewbornDisabilityController::class);
