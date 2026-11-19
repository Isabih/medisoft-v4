<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Content-Type: application/json");
// app/api/lab_results/check_nfs_exam_api.php

// include database
require_once __DIR__ . "/../../../link2.php";
require_once __DIR__ . "/../../controllers/lab_results/CheckNFSExamController.php";

$dbInstance = new Database();
$db = $dbInstance->connect();

$controller = new CheckNFSExamController($db);
$response = $controller->handleRequest();

echo json_encode($response);
