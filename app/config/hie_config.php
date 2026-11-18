<?php
require_once __DIR__ . '/../../config/app_paths.php';
require_once __DIR__ . '/../../config/hie.php'; // Adjust as needed

return [
  'url' => $hie_url,
  'username' =>  $hie_username,
  'password' => $hie_password,
  'local_api_url' => app_local_url('app/api/view_upid_data.php')
];
