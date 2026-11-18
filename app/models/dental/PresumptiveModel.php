<?php
/**
 * dn_visit_presumptive — host diagnosis ids noted as presumptive before investigation
 * (spec §2.6, D6). Kept apart from the final diagnosis: nothing here reads or writes the host
 * diagnosis tables (diag_client), and nothing is ever prefilled into the Diagnosis step.
 * Ids are those of host `diags` (the table the Diagnosis step searches through get_diagnostic.php).
 */
class PresumptiveModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function forVisit(int $visitId): array
    {
        $s = $this->db->prepare('SELECT p.diag_id, d.english, d.french FROM dn_visit_presumptive p LEFT JOIN diags d ON d.id = p.diag_id WHERE p.visit_id = ? ORDER BY p.id');
        $s->execute([$visitId]);
        return array_map(fn($r) => ['diag_id' => (int) $r['diag_id'],
            'name' => trim((string) ($r['english'] ?: $r['french'])) ?: null], $s->fetchAll(PDO::FETCH_ASSOC));
    }

    public function diagExists(int $diagId): bool
    {
        $s = $this->db->prepare('SELECT 1 FROM diags WHERE id = ?');
        $s->execute([$diagId]); return (bool) $s->fetchColumn();
    }

    public function add(int $visitId, int $diagId, int $userId): array
    {
        if (!$this->diagExists($diagId)) throw new InvalidArgumentException('No such diagnosis');
        $this->db->prepare('INSERT IGNORE INTO dn_visit_presumptive (visit_id, diag_id, user_id) VALUES (?,?,?)')->execute([$visitId, $diagId, $userId ?: null]);
        return $this->forVisit($visitId);
    }

    public function remove(int $visitId, int $diagId): array
    {
        $this->db->prepare('DELETE FROM dn_visit_presumptive WHERE visit_id = ? AND diag_id = ?')->execute([$visitId, $diagId]);
        return $this->forVisit($visitId);
    }
}
