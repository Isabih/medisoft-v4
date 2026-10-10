<?php
/** Newborn records, one row per baby — see _child_api.php for the contract.
 *  Replaces labour-guide/{fetch_newborns,get-newborn,save_newborn,delete_newborn}.php. */
require_once __DIR__ . '/_child_api.php';
require_once __DIR__ . '/../../models/maternity/NewbornModel.php';
childApi(NewbornModel::class);
