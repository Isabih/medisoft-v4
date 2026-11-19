<?php
function json_out($data, $code = 200) {
  header('Content-Type: application/json; charset=utf-8');
  http_response_code($code);
  echo json_encode($data);
  exit;
}

function body_json() {
  $raw = file_get_contents("php://input");
  return $raw ? json_decode($raw, true) : [];
}

function require_fields(array $src, array $fields) {
  foreach ($fields as $f) {
    if (!isset($src[$f]) || $src[$f] === '') {
      json_out(["error"=>"Missing field: $f"], 400);
    }
  }
}
