<?php
/**
 * MedisoftPortable — the rules that keep the migration runners identical on every operating system and every
 * supported database server (23 Nov 2026). Used by app/models/maternity/MigrationModel.php and
 * app/models/care/ModuleMigrationModel.php (and through them by the schema healers).
 *
 *   Operating systems : Windows (XAMPP), Linux (XAMPP for Linux /opt/lampp, Ubuntu/Debian Apache + PHP-FPM or
 *                       mod_php), macOS (XAMPP, MAMP, Homebrew).
 *   Database servers  : MySQL 5.7, MySQL 8.x, MariaDB 10.2+ (XAMPP ships MariaDB; Ubuntu ships MySQL 8).
 *   PHP               : 7.4 and 8.x (nothing here needs 8.0).
 *
 * 1. checksum()      A migration file's fingerprint is taken after removing a UTF-8 BOM and turning CRLF into LF,
 *                    so a git checkout on Windows (CRLF) and on Linux / macOS (LF) count as the same file.
 *                    sameChecksum() also accepts the older raw sha1_file() fingerprints already in the ledgers, so
 *                    nothing applied before today shows "file edited".
 * 2. portableSql()   ALTER TABLE ... RENAME COLUMN a TO b needs MySQL 8.0 / MariaDB 10.5.2. On older servers it is
 *                    rewritten to the equivalent CHANGE COLUMN, keeping the column's type, NULL, default, extra and
 *                    comment, read from information_schema. Nothing else is rewritten.
 * 3. backupDirs()    Where a backup may be written, in order: the requested folder (db/), db/backups/, the PHP
 *                    upload temp folder, XAMPP's own temp folder (C:\xampp\tmp, /opt/lampp/temp,
 *                    /Applications/XAMPP/xamppfiles/temp), then the system temp folder (last, because Apache under
 *                    systemd often has a private /tmp that nobody can find afterwards).
 * Table names are never changed here: Linux MySQL treats them as case-sensitive (lower_case_table_names=0), so
 * every caller uses the exact name the migration created.
 */
class MedisoftPortable
{
    public static function checksum(string $file): string
    {
        $s = (string) file_get_contents($file);
        if (strncmp($s, "\xEF\xBB\xBF", 3) === 0) $s = substr($s, 3);
        return sha1(str_replace("\r\n", "\n", $s));
    }

    /** True when a ledger fingerprint matches the file, whichever OS wrote it. $mig = an available() entry. */
    public static function sameChecksum(?string $stored, array $mig): bool
    {
        if ($stored === null) return false;
        return hash_equals($stored, $mig['checksum']) || (isset($mig['checksum_raw']) && hash_equals($stored, $mig['checksum_raw']));
    }

    /** Folders to try for a backup file, most wanted first, without duplicates. */
    public static function backupDirs(?string $preferred): array
    {
        $dirs = [];
        if ($preferred) { $dirs[] = $preferred; $dirs[] = rtrim($preferred, '/\\') . DIRECTORY_SEPARATOR . 'backups'; }
        $up = (string) ini_get('upload_tmp_dir');
        if ($up !== '') $dirs[] = $up;
        $bin = dirname(PHP_BINARY);                                     // C:\xampp\php · /opt/lampp/bin · .../xamppfiles/bin
        foreach ([dirname($bin) . DIRECTORY_SEPARATOR . 'tmp', dirname($bin) . DIRECTORY_SEPARATOR . 'temp'] as $x) {
            if (is_dir($x)) $dirs[] = $x;
        }
        $dirs[] = sys_get_temp_dir();
        $out = []; $seen = [];
        foreach ($dirs as $d) {
            $k = strtolower(rtrim(str_replace('\\', '/', $d), '/'));
            if ($k === '' || isset($seen[$k])) continue;
            $seen[$k] = true; $out[] = $d;
        }
        return $out;
    }

    /** Opens a new file in the first folder that accepts it. Returns [handle, full path]. */
    public static function openInFirstWritable(array $dirs, string $name): array
    {
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) @mkdir($dir, 0775, true);
            $path = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $name;
            $fh = @fopen($path, 'wb');
            if ($fh) return [$fh, $path];
        }
        throw new RuntimeException('No folder accepts the backup file (tried ' . implode(', ', $dirs) . '). Give the web server write access to the db/ folder of Medisoft and reload.');
    }

    /** Rewrites the few statements an older server cannot run. Everything else is returned unchanged. */
    public static function portableSql(PDO $db, string $sql): string
    {
        if (!preg_match('/^\s*ALTER\s+TABLE\s+`?(\w+)`?\s+RENAME\s+COLUMN\s+`?(\w+)`?\s+TO\s+`?(\w+)`?\s*;?\s*$/i', $sql, $m)) return $sql;
        if (self::supportsRenameColumn($db)) return $sql;
        [, $table, $from, $to] = $m;
        $s = $db->prepare('SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_COMMENT FROM information_schema.COLUMNS
                           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $s->execute([$table, $from]);
        $c = $s->fetch(PDO::FETCH_ASSOC);
        if (!$c) return $sql;                                           // let the server report the real problem
        $def = $c['COLUMN_TYPE'] . ($c['IS_NULLABLE'] === 'YES' ? ' NULL' : ' NOT NULL');
        $dflt = $c['COLUMN_DEFAULT'];
        if ($dflt !== null && strtoupper((string) $dflt) !== 'NULL') {
            if (preg_match('/^(CURRENT_TIMESTAMP|NOW\(|current_timestamp)/i', (string) $dflt)) $def .= ' DEFAULT ' . $dflt;
            elseif (preg_match("/^'.*'$/s", (string) $dflt)) $def .= ' DEFAULT ' . $dflt;   // MariaDB 10.2+ returns it quoted
            else $def .= ' DEFAULT ' . $db->quote((string) $dflt);
        }
        $extra = trim(str_ireplace('DEFAULT_GENERATED', '', (string) $c['EXTRA']));
        if ($extra !== '') $def .= ' ' . $extra;
        if ((string) $c['COLUMN_COMMENT'] !== '') $def .= ' COMMENT ' . $db->quote((string) $c['COLUMN_COMMENT']);
        return "ALTER TABLE `$table` CHANGE COLUMN `$from` `$to` $def";
    }

    /** MySQL >= 8.0 or MariaDB >= 10.5.2. */
    public static function supportsRenameColumn(PDO $db): bool
    {
        static $cache = [];
        $k = spl_object_id($db);
        if (!isset($cache[$k])) {
            $v = (string) $db->query('SELECT VERSION()')->fetchColumn();
            if (stripos($v, 'mariadb') !== false) {
                preg_match('/(\d+\.\d+\.\d+)/', $v, $mm);
                $cache[$k] = version_compare($mm[1] ?? '0', '10.5.2', '>=');
            } else {
                preg_match('/(\d+\.\d+\.\d+)/', $v, $mm);
                $cache[$k] = version_compare($mm[1] ?? '0', '8.0.0', '>=');
            }
        }
        return $cache[$k];
    }
}
