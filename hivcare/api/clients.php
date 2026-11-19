<?php
require_once __DIR__ . '/common.php';

$store = hiv_read_store();
$clients = array_map('hiv_enrich_client', $store['clients']);

$q = strtolower(trim((string) ($_GET['q'] ?? '')));
$status = strtolower(trim((string) ($_GET['status'] ?? 'all')));
$medication = trim((string) ($_GET['medication'] ?? 'all'));
$dsdm = trim((string) ($_GET['dsdm'] ?? 'all'));
$line = trim((string) ($_GET['line'] ?? 'all'));

$filtered = array_values(array_filter($clients, function ($client) use ($q, $status, $medication, $dsdm, $line) {
    if ($q !== '') {
        $haystack = strtolower(implode(' ', [
            $client['code'] ?? '',
            $client['fullName'] ?? '',
            $client['phone'] ?? '',
            $client['district'] ?? '',
            $client['facility'] ?? '',
            $client['regimen'] ?? '',
            $client['medicationText'] ?? ''
        ]));
        if (strpos($haystack, $q) === false) {
            return false;
        }
    }

    if ($status !== 'all') {
        $statusLabel = strtolower($client['statusLabel'] ?? '');
        $rawStatus = strtolower($client['status'] ?? '');
        if ($status === 'active' && $rawStatus !== 'active') {
            return false;
        }
        if ($status === 'missed' && $statusLabel !== 'missed visit') {
            return false;
        }
        if ($status === 'unsuppressed' && !in_array(strtolower($client['viralLoadStatus'] ?? ''), ['unsuppressed', 'failed'], true)) {
            return false;
        }
        if ($status === 'exited' && $rawStatus !== 'exited') {
            return false;
        }
    }

    if ($medication !== '' && $medication !== 'all' && !in_array($medication, $client['currentMedications'] ?? [], true)) {
        return false;
    }

    if ($dsdm !== '' && $dsdm !== 'all' && ($client['dsdmGroup'] ?? '') !== $dsdm) {
        return false;
    }

    if ($line !== '' && $line !== 'all' && ($client['regimenLine'] ?? '') !== $line) {
        return false;
    }

    return true;
}));

usort($filtered, function ($a, $b) {
    return strcmp((string) ($a['nextAppointmentDate'] ?? ''), (string) ($b['nextAppointmentDate'] ?? ''));
});

hiv_json([
    'ok' => true,
    'generatedAt' => date('d-M-Y H:i'),
    'summary' => hiv_summary($clients),
    'options' => hiv_options($clients),
    'clients' => $filtered
]);
