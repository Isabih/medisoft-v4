<?php
require_once __DIR__ . '/ChildRecordModel.php';

/**
 * TransferModel — the maternity transfer note (`maternity_transfer`, migration 060), one
 * row per transfer out. Phase 5, 6 Oct 2026. A transfer needs a time, a destination and
 * a reason; everything else is recorded as given. Codes are documented in the migration.
 */
class TransferModel extends ChildRecordModel
{
    const TABLE = 'maternity_transfer';
    const ORDER = 'transfer_datetime DESC, id DESC';

    const FIELDS = [
        'transfer_datetime', 'transfer_from', 'transfer_to', 'receiving_department', 'reason',
        'diagnosis', 'treatment_received', 'transport_type', 'transport_other',
        'monitoring_required', 'accompanied_by', 'consent', 'notes',
    ];
    const NULL_IF_EMPTY = ['transfer_datetime'];

    const REQUIRED = ['transfer_datetime' => 'Date & time of transfer is required', 'transfer_to' => 'Say where she is transferred to', 'reason' => 'A reason for the transfer is required'];

    /** A new transfer must carry the three required fields; an update may touch any subset. */
    public function save(int $patientId, array $data, ?int $id, int $userId): array
    {
        if (!$id) {
            foreach (self::REQUIRED as $f => $msg) {
                if (!isset($data[$f]) || trim((string) $data[$f]) === '') throw new InvalidArgumentException($msg);
            }
        }
        return parent::save($patientId, $data, $id, $userId);
    }

    protected function normalise(array $data): array
    {
        foreach (self::REQUIRED as $f => $msg) {
            if (array_key_exists($f, $data) && $data[$f] === null) throw new InvalidArgumentException($msg);   // an update may not blank them either
        }
        foreach (['transport_type' => ['1', '2', '3', '4', '5'], 'monitoring_required' => ['1', '2'], 'consent' => ['1', '2', '3']] as $f => $ok) {
            if (isset($data[$f]) && !in_array((string) $data[$f], $ok, true)) throw new InvalidArgumentException("Invalid value for $f");
        }
        if (isset($data['transport_type']) && (string) $data['transport_type'] !== '5' && array_key_exists('transport_other', $data)) $data['transport_other'] = null;
        return $data;
    }
}
