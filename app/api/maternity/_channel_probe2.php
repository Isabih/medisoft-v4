<?php http_response_code(410); header("Content-Type: application/json"); echo json_encode(["ok"=>false,"error"=>"Gone: use _channel_probe.php"]);
