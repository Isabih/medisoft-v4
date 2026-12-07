<?php
/**
 * ChildRecordModel — base for the maternity child tables that hold many rows per woman
 * (surveillance, gynecology, …): list / find / save (insert or update) / delete / latest.
 * A subclass declares TABLE and FIELDS (its allow-list, THE definition of what the form
 * may write — the selftest checks it against the live table) and may override
 * normalise() for per-table rules (e.g. clearing rupture details when membranes are intact).
 * Phase 1, 28 Sep 2026.
 */
abstract class ChildRecordModel
{
    const TABLE = '';
    const FIELDS = [];
    const NULL_IF_EMPTY = [];        // every field is stored NULL when blank; this list is documentation for dates
    const ORDER = 'id DESC';

    protected PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public static function isAllowed(string $field): bool { return in_array($field, static::FIELDS, true); }

    public function listByPatient(int $patientId): array
    {
        $s = $this->db->prepare("SELECT * FROM `" . static::TABLE . "` WHERE patient_id = ? ORDER BY " . static::ORDER);
        $s->execute([$patientId]);
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare("SELECT * FROM `" . static::TABLE . "` WHERE id = ? LIMIT 1");
        $s->execute([$id]);
        $r = $s->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    /** most recent row for the woman (by done_on / created_at when the table has one, else id) */
    public function latest(int $patientId): ?array
    {
        $rows = $this->listByPatient($patientId);
        return $rows[0] ?? null;
    }

    /** Per-table clean-up of the incoming data (already reduced to FIELDS). */
    protected function normalise(array $data): array { return $data; }

    /**
     * Insert (id null) or update one row. Unknown keys are ignored, blanks become NULL.
     * @return array ['id' => int, 'op' => 'insert'|'update']
     */
    public function save(int $patientId, array $data, ?int $id, int $userId): array
    {
        $clean = [];
        foreach (static::FIELDS as $f) {
            if (!array_key_exists($f, $data)) continue;
            $v = $data[$f];
            if (is_array($v)) $v = implode(',', $v);
            $v = $v === null ? null : trim((string) $v);
            $clean[$f] = ($v === '' ? null : $v);
        }
        $clean = $this->normalise($clean);
        if (!$clean) throw new InvalidArgumentException('No known fields in the request');

        if ($id) {
            $row = $this->find($id);
            if (!$row || (int) $row['patient_id'] !== $patientId) throw new RuntimeException("Record $id not found for this patient");
            $set = implode(', ', array_map(fn($f) => "`$f` = :$f", array_keys($clean)));
            $s = $this->db->prepare("UPDATE `" . static::TABLE . "` SET $set, user_id = :user_id WHERE id = :id AND patient_id = :pid");
            $s->execute($this->bind($clean + [':user_id' => $userId, ':id' => $id, ':pid' => $patientId]));
            return ['id' => $id, 'op' => 'update'];
        }
        $cols = array_keys($clean);
        $s = $this->db->prepare("INSERT INTO `" . static::TABLE . "` (patient_id, user_id, `" . implode('`, `', $cols) . "`) VALUES (:pid, :user_id, :" . implode(', :', $cols) . ")");
        $s->execute($this->bind($clean + [':pid' => $patientId, ':user_id' => $userId]));
        return ['id' => (int) $this->db->lastInsertId(), 'op' => 'insert'];
    }

    public function delete(int $id, int $patientId): bool
    {
        $s = $this->db->prepare("DELETE FROM `" . static::TABLE . "` WHERE id = ? AND patient_id = ?");
        $s->execute([$id, $patientId]);
        return $s->rowCount() > 0;
    }

    /** Same information_schema lookup as MigrationModel::tableExists — for cascade deletes
     *  into tables a migration may not have created on this site yet. */
    protected function tableExists(string $t): bool
    {
        $s = $this->db->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
        $s->execute([$t]);
        return (int) $s->fetchColumn() > 0;
    }

    private function bind(array $params): array
    {
        $out = [];
        foreach ($params as $k => $v) $out[$k[0] === ':' ? $k : ":$k"] = $v;
        return $out;
    }
}
