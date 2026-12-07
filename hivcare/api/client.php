<?php
require_once __DIR__ . '/common.php';

$id = trim((string) ($_GET['id'] ?? ''));
if ($id === '') {
    hiv_fail('Client id is required.');
}

$store = hiv_read_store();
$index = hiv_find_client_index($store, $id);
if ($index < 0) {
    hiv_fail('Client was not found.', 404);
}

$events = array_values(array_filter($store['events'], function ($event) use ($id) {
    return ($event['clientId'] ?? '') === $id;
}));
usort($events, function ($a, $b) {
    return strcmp((string) ($b['date'] ?? ''), (string) ($a['date'] ?? ''));
});

hiv_json([
    'ok' => true,
    'client' => hiv_enrich_client($store['clients'][$index]),
    'events' => $events
]);
