<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

http_response_code(410);

echo json_encode([
    'status' => 'error',
    'message' => 'IremboPay callbacks are processed by the central Medisoft payment server.',
], JSON_THROW_ON_ERROR);
