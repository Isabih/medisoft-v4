<?php
/**
 * 006 - every module foreign key is named ncd_fk_* (2026-10-01).
 *
 * db/selftest.php warns "N module foreign key(s) not named ncd_fk_* (name clash
 * risk with host constraints)". Foreign-key names are unique per DATABASE in
 * MySQL, and the module lives inside the facility's Medisoft database, so a
 * module constraint called e.g. `fk_patient` could one day collide with a host
 * constraint of the same name (or block a host upgrade that adds one).
 *
 * This renames each such constraint. MySQL has no "RENAME FOREIGN KEY", so each
 * one is dropped and re-added under its new name IN THE SAME ALTER statement -
 * the same columns, the same referenced table and columns, the same ON DELETE /
 * ON UPDATE rules. Nothing else changes; no data is touched.
 *   - only module tables (ncd_*) referencing module tables are renamed; a key
 *     that crosses into a host table is left alone (selftest reports those
 *     separately as FAIL);
 *   - FOREIGN_KEY_CHECKS is off for this connection while it runs, so the
 *     re-added key is not re-validated row by row (the rows did not change) and
 *     an old orphan row cannot block the rename;
 *   - new name: ncd_fk_<table without prefix>_<columns>, cut to MySQL's 64
 *     characters, with a numeric suffix if that name is already taken.
 * Idempotent: a second run finds nothing to rename. GTID-safe (plain ALTER TABLE).
 */
declare(strict_types=1);

return [
    'name' => 'name_module_foreign_keys',
    'owns' => [],

    'up' => function (array $ctx): ?string {
        /** @var PDO $pdo */
        $pdo = $ctx['pdo'];

        $fks = $pdo->query(
            "SELECT rc.CONSTRAINT_NAME AS name, rc.TABLE_NAME AS tbl, rc.REFERENCED_TABLE_NAME AS ref,
                    rc.UPDATE_RULE AS upd, rc.DELETE_RULE AS del
               FROM information_schema.REFERENTIAL_CONSTRAINTS rc
              WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
                AND rc.TABLE_NAME LIKE 'ncd\\_%'
                AND rc.CONSTRAINT_NAME NOT LIKE 'ncd\\_fk\\_%'
              ORDER BY rc.TABLE_NAME, rc.CONSTRAINT_NAME"
        )->fetchAll(PDO::FETCH_ASSOC);
        if (!$fks) { return 'every module foreign key is already named ncd_fk_* - nothing to do'; }

        $taken = array_flip(array_map('strtolower', $pdo->query(
            "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()"
        )->fetchAll(PDO::FETCH_COLUMN)));

        $colsSt = $pdo->prepare(
            "SELECT COLUMN_NAME AS c, REFERENCED_COLUMN_NAME AS rc
               FROM information_schema.KEY_COLUMN_USAGE
              WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?
              ORDER BY ORDINAL_POSITION"
        );
        $q = static fn(string $id): string => '`' . str_replace('`', '``', $id) . '`';
        $rule = static function (string $r): string {
            $r = strtoupper(trim($r));
            return in_array($r, ['CASCADE', 'SET NULL', 'SET DEFAULT', 'RESTRICT', 'NO ACTION'], true) ? $r : 'RESTRICT';
        };

        $done = []; $skipped = [];
        $pdo->exec('SET SESSION FOREIGN_KEY_CHECKS = 0');
        try {
            $reserved = array_flip(array_map('strtolower', (array) ($ctx['reserved'] ?? [])));
            foreach ($fks as $fk) {
                /* host tables that merely start with ncd_ (e.g. Medisoft's ncd_diagnoses) are not the module's */
                if (isset($reserved[strtolower((string) $fk['tbl'])]) || isset($reserved[strtolower((string) $fk['ref'])])) {
                    $skipped[] = $fk['tbl'] . '.' . $fk['name'] . ' (host table)';
                    continue;
                }
                if (stripos((string) $fk['ref'], NCD_PREFIX) !== 0) {   // crosses into the host: not ours to rewrite
                    $skipped[] = $fk['tbl'] . '.' . $fk['name'] . ' -> ' . $fk['ref'];
                    continue;
                }
                $colsSt->execute([$fk['tbl'], $fk['name']]);
                $cols = $colsSt->fetchAll(PDO::FETCH_ASSOC);
                if (!$cols) { $skipped[] = $fk['tbl'] . '.' . $fk['name'] . ' (no columns found)'; continue; }

                $base = 'ncd_fk_' . substr((string) $fk['tbl'], strlen(NCD_PREFIX)) . '_' . implode('_', array_column($cols, 'c'));
                $base = substr(preg_replace('/[^A-Za-z0-9_]/', '_', $base), 0, 60);
                $new = $base; $n = 2;
                while (isset($taken[strtolower($new)])) { $new = substr($base, 0, 60) . '_' . $n++; }
                $taken[strtolower($new)] = true;

                $sql = 'ALTER TABLE ' . $q($fk['tbl'])
                     . ' DROP FOREIGN KEY ' . $q($fk['name'])
                     . ', ADD CONSTRAINT ' . $q($new) . ' FOREIGN KEY (' . implode(', ', array_map($q, array_column($cols, 'c'))) . ')'
                     . ' REFERENCES ' . $q($fk['ref']) . ' (' . implode(', ', array_map($q, array_column($cols, 'rc'))) . ')'
                     . ' ON DELETE ' . $rule((string) $fk['del']) . ' ON UPDATE ' . $rule((string) $fk['upd']);
                if (($why = guard_statement($sql, $ctx['reserved'])) !== null) { throw new RuntimeException('GUARD refused: ' . $why); }
                $pdo->exec($sql);
                $done[] = $fk['tbl'] . '.' . $fk['name'] . ' -> ' . $new;
            }
        } finally {
            $pdo->exec('SET SESSION FOREIGN_KEY_CHECKS = 1');
        }

        return 'renamed ' . count($done) . ($done ? ': ' . implode('; ', $done) : '')
             . ($skipped ? ' | left alone (not module-to-module): ' . implode('; ', $skipped) : '');
    },

    /* "is this centre already in this state" - used by migrate.php?action=adopt */
    'verify' => fn(PDO $pdo) => (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
          WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME LIKE 'ncd\\_%' AND CONSTRAINT_NAME NOT LIKE 'ncd\\_fk\\_%'
            AND REFERENCED_TABLE_NAME LIKE 'ncd\\_%'"
    )->fetchColumn() === 0,
];
