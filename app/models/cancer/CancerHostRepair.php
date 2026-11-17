<?php
/**
 * Host-table repairs needed for Cancer Screening queueing (reception → clientts).
 * clientts.mouvement_id must be AUTO_INCREMENT PRIMARY KEY or add_service fails
 * with: Field 'mouvement_id' doesn't have a default value.
 */
final class CancerHostRepair
{
    /** @return array{ok:bool,exists:bool,auto_increment:bool,primary_key:bool,max_id:?int,detail:string,can_repair:bool} */
    public static function clienttsMouvementStatus(PDO $db): array
    {
        $s = $db->prepare(
            "SELECT COLUMN_KEY, EXTRA FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientts' AND COLUMN_NAME = 'mouvement_id'"
        );
        $s->execute();
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return [
                'ok' => false,
                'exists' => false,
                'auto_increment' => false,
                'primary_key' => false,
                'max_id' => null,
                'detail' => 'clientts.mouvement_id column is missing',
                'can_repair' => false,
            ];
        }
        $ai = stripos((string) $row['EXTRA'], 'auto_increment') !== false;
        $pk = strtoupper((string) $row['COLUMN_KEY']) === 'PRI';
        $max = null;
        try {
            $max = (int) $db->query('SELECT COALESCE(MAX(mouvement_id), 0) FROM clientts')->fetchColumn();
        } catch (Throwable $e) {
            $max = null;
        }
        $ok = $ai && $pk;
        $detail = $ok
            ? 'AUTO_INCREMENT primary key (next ≈ ' . (($max ?? 0) + 1) . ')'
            : ('needs repair: ' . (!$ai ? 'no AUTO_INCREMENT' : '') . (!$ai && !$pk ? ' and ' : '') . (!$pk ? 'no PRIMARY KEY' : ''));

        return [
            'ok' => $ok,
            'exists' => true,
            'auto_increment' => $ai,
            'primary_key' => $pk,
            'max_id' => $max,
            'detail' => $detail,
            'can_repair' => true,
        ];
    }

    /**
     * Restore AUTO_INCREMENT + PRIMARY KEY on clientts.mouvement_id when safe.
     * @return array{ok:bool,repaired:bool,status:array,log:string[]}
     */
    public static function repairClienttsMouvement(PDO $db): array
    {
        $log = [];
        $before = self::clienttsMouvementStatus($db);
        if ($before['ok']) {
            return ['ok' => true, 'repaired' => false, 'status' => $before, 'log' => ['already OK: ' . $before['detail']]];
        }
        if (!$before['exists']) {
            throw new DomainException($before['detail']);
        }

        $dup = (int) $db->query(
            'SELECT COUNT(*) FROM (SELECT mouvement_id FROM clientts GROUP BY mouvement_id HAVING COUNT(*) > 1) d'
        )->fetchColumn();
        if ($dup > 0) {
            throw new DomainException("Cannot repair: $dup duplicate mouvement_id value(s) in clientts");
        }
        $zeros = (int) $db->query(
            'SELECT COUNT(*) FROM clientts WHERE mouvement_id IS NULL OR mouvement_id = 0'
        )->fetchColumn();
        if ($zeros > 0) {
            throw new DomainException("Cannot repair: $zeros row(s) have null/zero mouvement_id");
        }

        $max = (int) ($before['max_id'] ?? 0);
        $next = max(1, $max + 1);
        $log[] = "max mouvement_id=$max; setting AUTO_INCREMENT=$next";

        if (!$before['primary_key']) {
            $db->exec('ALTER TABLE clientts ADD PRIMARY KEY (mouvement_id)');
            $log[] = 'added PRIMARY KEY (mouvement_id)';
        }
        if (!$before['auto_increment']) {
            $db->exec('ALTER TABLE clientts MODIFY COLUMN mouvement_id INT(11) NOT NULL AUTO_INCREMENT');
            $log[] = 'set AUTO_INCREMENT on mouvement_id';
        }
        $db->exec('ALTER TABLE clientts AUTO_INCREMENT = ' . $next);
        $log[] = "AUTO_INCREMENT = $next";

        $after = self::clienttsMouvementStatus($db);
        if (!$after['ok']) {
            throw new DomainException('Repair ran but status is still: ' . $after['detail']);
        }

        return ['ok' => true, 'repaired' => true, 'status' => $after, 'log' => $log];
    }
}
