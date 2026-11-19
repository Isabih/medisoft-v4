<?php
require_once __DIR__ . '/../../config/app_paths.php';
$response = file_get_contents(app_local_url('app/api/process_upids.php'));
echo $response;
