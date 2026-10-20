<?php
/* /api/session.php - the logged-in Medisoft user and role, for display and to decide whether the screen can write. */
require __DIR__ . '/config.php';
require_method('GET');

json_ok([
    'userId'  => current_provider_id(),
    'name'    => current_provider_name(),
    'post'    => $_SESSION['post'] ?? null,
    'role'    => eye_role(),
    'canWrite'=> eye_role() === 'full',
]);
