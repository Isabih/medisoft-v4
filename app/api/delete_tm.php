<?php
require_once __DIR__ . '/../../link2.php';
// require_once 'Complete.php';  // Make sure path is correct
require_once __DIR__ . '/../models/UpdateComplete.php';


header('Content-Type: application/json');

$complete = new Complete();
echo json_encode($complete->deleteTm());
