<?php
/** Gynecological / vaginal examinations — see _child_api.php for the contract. */
require_once __DIR__ . '/_child_api.php';
require_once __DIR__ . '/../../models/maternity/GynecologyModel.php';
childApi(GynecologyModel::class);
