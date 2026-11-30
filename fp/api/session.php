<?php
/* =============================================================================
   /api/session.php
   GET - the logged-in Medisoft user, for display and attribution in the UI.
         Reads the shared PHP session (set by authentificating.php).
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

json_ok([
    'userId' => current_provider_id(),
    'name'   => current_provider_name(),
    'post'   => $_SESSION['post'] ?? null,
]);
