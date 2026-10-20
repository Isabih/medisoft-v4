<?php
/* /api/catalogue.php - the question banks (config/eye-catalogue.json), the same file the PHP validation reads. */
require __DIR__ . '/config.php';
require_method('GET');
json_ok(EyeRules::catalogue());
