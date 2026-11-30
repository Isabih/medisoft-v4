<?php
class AuditController
{
    public function index()
    {
        $store = HivDatabase::read();
        $audits = $store['audits'] ?? [];
        usort($audits, fn($a, $b) => strcmp((string) ($b['timestamp'] ?? ''), (string) ($a['timestamp'] ?? '')));
        HivDatabase::json([
            'ok' => true,
            'audits' => array_slice($audits, 0, 100)
        ]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $event = hiv_text($data, 'event', 'Delete Action');
        HivDatabase::audit($store, $event, [
            'details' => $data['details'] ?? $data,
            'fullDetails' => true
        ], hiv_text($data, 'clientId') ?: null);
        HivDatabase::write($store);
        HivDatabase::json(['ok' => true, 'message' => 'Audit event recorded.']);
    }
}
