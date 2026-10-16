<?php
return [
    'app_name' => 'HIV Care Module',
    'env' => getenv('APP_ENV') ?: 'local',
    'timezone' => getenv('APP_TIMEZONE') ?: 'Africa/Kigali',
    'debug' => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    // Comma-separated allowed origins for CORS, or '*' . Empty = same-origin only.
    'cors_origins' => getenv('APP_CORS_ORIGINS') ?: '',
];
