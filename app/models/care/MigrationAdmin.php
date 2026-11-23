<?php
require_once __DIR__ . '/ModuleMigrationModel.php';
require_once __DIR__ . '/MigrationAudit.php';
require_once __DIR__ . '/../../../settings/admin_guard.php';

/**
 * Settings → Database Migrations. Reads the shared registry and calls each module's
 * existing runner. It does not contain schema SQL.
 *
 * Care and Mental Health stay separate runners. Mental Health is refused while Care
 * is pending, failed, or unreadable. A status read does not apply anything and does
 * not create the audit table.
 */
class MigrationAdmin
{
    private PDO $db;
    private ?string $backupDir;
    private MigrationAudit $audit;

    public function __construct(PDO $db, ?string $backupDir = null)
    {
        $this->db = $db;
        $this->backupDir = $backupDir;
        $this->audit = new MigrationAudit($db);
    }

    /** Registry order, with each prerequisite before the module that needs it. Care is first. */
    public function order(): array
    {
        $mods = ModuleMigrationModel::MODULES;
        $rank = array_flip(array_keys($mods));
        if (isset($rank['care'])) $rank['care'] = -1;
        $remaining = array_keys($mods);
        $out = [];
        while ($remaining) {
            $ready = array_values(array_filter($remaining, function ($id) use ($mods, $out) {
                foreach ($mods[$id]['requires'] ?? [] as $req) if (!in_array($req, $out, true)) return false;
                return true;
            }));
            if (!$ready) { foreach ($remaining as $id) $out[] = $id; break; }
            usort($ready, fn($a, $b) => ($rank[$a] ?? 0) <=> ($rank[$b] ?? 0));
            $out[] = $ready[0];
            $remaining = array_values(array_diff($remaining, [$ready[0]]));
        }
        return $out;
    }

    /**
     * Read-only. One row per registered module, then Maternity (its own runner),
     * then migration folders that are not in the shared registry.
     */
    public function statusAll(): array
    {
        $modules = [];
        $database = null;
        foreach ($this->order() as $id) {
            $row = $this->moduleStatus($id);
            if ($database === null && !empty($row['database'])) $database = $row['database'];
            $modules[] = $row;
        }
        $maternity = $this->maternityStatus();
        if ($database === null && !empty($maternity['database'])) $database = $maternity['database'];
        $modules[] = $maternity;
        return [
            'database' => $database,
            'audit' => $this->audit->exists(),
            'modules' => $modules,
            'others' => $this->otherFolders(),
        ];
    }

    /**
     * 23 Nov 2026: every table and column of every module, checked on each load of Settings → Database Migrations
     * and repaired at once when even one is missing (ModuleSchemaHealer: pending migrations through the module's own
     * runner, then any table / column the migration files define but the database lacks; CREATE and ADD only).
     * Modules run in registry order; a module whose prerequisite (Care) is still incomplete waits. Every repair is
     * written to the attempt history with action "auto".
     * @return array<string,array{after:array,heal:?array}>
     */
    public function autoHealAll(): array
    {
        $this->assertAdmin();
        require_once __DIR__ . '/ModuleSchemaHealer.php';
        $healer = new ModuleSchemaHealer($this->db, $this->backupDir);
        $out = [];
        foreach (array_merge($this->order(), ['maternity']) as $id) {
            try {
                $c = $healer->check($id);
            } catch (Throwable $e) {
                $out[$id] = ['after' => ['ok' => false, 'tables' => [], 'columns' => 0, 'errors' => [MigrationAudit::redact($e->getMessage())]], 'heal' => null];
                continue;
            }
            $heal = null;
            if (!$c['ok']) {
                $wait = array_values(array_filter(ModuleMigrationModel::MODULES[$id]['requires'] ?? [], fn($r) => empty($out[$r]['after']['ok'])));
                if ($wait) {
                    $heal = ['log' => [], 'errors' => ['waiting for ' . implode(', ', array_map(fn($r) => ModuleMigrationModel::MODULES[$r]['label'] ?? $r, $wait)) . ' to be complete first']];
                } else {
                    $started = date('Y-m-d H:i:s');
                    try {
                        $heal = $healer->heal($id, $this->actor());
                    } catch (Throwable $e) {
                        $heal = ['log' => [], 'errors' => [MigrationAudit::redact($e->getMessage())]];
                    }
                    if ($heal['log'] || $heal['errors']) {
                        $this->safeAudit($id, 'auto', $heal['errors'] ? 'failed' : 'success', [], implode("\n", array_merge($heal['log'], $heal['errors'])), $started);
                    }
                    try { $c = $healer->check($id); } catch (Throwable $e) { $c['errors'][] = MigrationAudit::redact($e->getMessage()); $c['ok'] = false; }
                }
            }
            $out[$id] = ['after' => $c, 'heal' => $heal];
        }
        return $out;
    }

    public function apply(string $module, array $versions, bool $confirmed): array
    {
        return $this->mutate($module, 'up', $versions, $confirmed);
    }

    public function adopt(string $module, array $versions, bool $confirmed): array
    {
        return $this->mutate($module, 'adopt', $versions, $confirmed);
    }

    public function selftest(string $module): array
    {
        $this->assertAdmin();
        if (!isset(ModuleMigrationModel::MODULES[$module]) || empty(ModuleMigrationModel::MODULES[$module]['selftest'])) {
            return ['ok' => false, 'changed' => false, 'message' => 'This module has no self-test.'];
        }
        $started = date('Y-m-d H:i:s');
        try {
            $result = $this->runSelftest($module);
        } catch (Throwable $e) {
            $msg = MigrationAudit::redact($e->getMessage());
            $this->safeAudit($module, 'selftest', 'failed', [], $msg, $started);
            return ['ok' => false, 'changed' => false, 'message' => $msg];
        }
        $fail = (int) ($result['summary']['fail'] ?? 0);
        $this->safeAudit($module, 'selftest', $fail ? 'failed' : 'success', [], $this->selftestText($result), $started);
        return ['ok' => $fail === 0, 'changed' => false, 'message' => $fail ? 'The self-test reported failures.' : 'Self-test finished.', 'selftest' => $result];
    }

    private function mutate(string $module, string $action, array $versions, bool $confirmed): array
    {
        $this->assertAdmin();
        $versions = array_values(array_filter($versions, fn($v) => is_string($v) && preg_match('/^\d{3}$/', $v)));
        if (!$confirmed) {
            return ['ok' => false, 'changed' => false, 'message' => 'Confirmation is required before a migration runs.'];
        }
        if (!$this->known($module)) {
            return ['ok' => false, 'changed' => false, 'message' => 'Unknown module.'];
        }
        $started = date('Y-m-d H:i:s');
        try {
            $block = $action === 'up' ? $this->blockedBy($module) : null;
            if ($block !== null) {
                $this->safeAudit($module, $action, 'failed', $versions, $block, $started);
                return ['ok' => false, 'changed' => false, 'message' => $block];
            }
            $current = $this->pendingVersions($module);
            sort($versions); $want = $current; sort($want);
            if ($versions !== $want) {
                $msg = $want
                    ? 'The pending list changed. Check status and confirm the migrations again.'
                    : 'Nothing is pending for this module. Nothing was changed.';
                $this->safeAudit($module, $action, 'failed', $versions, $msg, $started);
                return ['ok' => false, 'changed' => false, 'message' => $msg];
            }
            if (!$want && $action === 'up') {
                return ['ok' => true, 'changed' => false, 'message' => 'Nothing is pending. Nothing was changed.'];
            }
            $by = $this->actor();
            $runner = $this->runner($module);
            $lockedHere = false;
            if ($module === 'maternity') { $this->lockNamed('maternity'); $lockedHere = true; }
            try {
                if ($action === 'adopt') {
                    $done = $runner->adopt($by);
                    $log = $done ? ['Adopted ' . implode(', ', $done)] : ['Nothing to adopt'];
                    $ok = true;
                } else {
                    $r = $runner->up($by);
                    $ok = !empty($r['ok']);
                    $log = array_map(fn($line) => MigrationAudit::redact((string) $line), $r['log'] ?? []);
                }
            } finally {
                if ($lockedHere) $this->unlockNamed('maternity');
            }
        } catch (Throwable $e) {
            $msg = MigrationAudit::redact($e->getMessage());
            $this->safeAudit($module, $action, 'failed', $versions, $msg, $started);
            return ['ok' => false, 'changed' => false, 'message' => $msg];
        }
        $detail = implode("\n", $log);
        $this->safeAudit($module, $action, $ok ? 'success' : 'failed', $versions, $detail, $started);
        $self = null;
        if ($ok && $action === 'up' && $module === 'mental') {
            try { $self = $this->runSelftest('mental'); }
            catch (Throwable $e) { $self = ['lines' => [['FAIL', MigrationAudit::redact($e->getMessage())]], 'summary' => ['pass' => 0, 'fail' => 1, 'warn' => 0]]; }
            $this->safeAudit('mental', 'selftest', ((int) ($self['summary']['fail'] ?? 0)) ? 'failed' : 'success', [], $this->selftestText($self), date('Y-m-d H:i:s'));
        }
        $message = $ok ? 'The migration finished.' : 'The migration failed. Nothing after the failure was applied.';
        if ($self && (int) ($self['summary']['fail'] ?? 0) > 0) $message = 'The migration finished. The Mental Health self-test reported failures.';
        return ['ok' => $ok, 'changed' => $ok, 'message' => $message, 'log' => $log, 'selftest' => $self];
    }

    /** @return array<string,mixed> */
    private function moduleStatus(string $id): array
    {
        $meta = ModuleMigrationModel::MODULES[$id];
        $base = [
            'id' => $id,
            'label' => $meta['label'] ?? ucfirst($id),
            'managed' => true,
            'requires' => $meta['requires'] ?? [],
            'selftest' => !empty($meta['selftest']),
            'history' => $this->audit->recent($id),
        ];
        try {
            $st = $this->runner($id)->status();
            $base['database'] = $st['database'] ?? null;
            $base['migrations'] = $st['migrations'] ?? [];
            $base['ledger'] = !empty($st['ledger']);
            $base['state'] = self::classify($st, $base['history'][0] ?? null);
            $base['error'] = null;
            $base['block'] = $this->blockedBy($id);
        } catch (Throwable $e) {
            $base['database'] = null;
            $base['migrations'] = [];
            $base['ledger'] = false;
            $base['state'] = 'unavailable';
            $base['error'] = MigrationAudit::redact($e->getMessage());
            $base['block'] = $base['error'];
        }
        return $base;
    }

    private function maternityStatus(): array
    {
        $base = [
            'id' => 'maternity', 'label' => 'Maternity', 'managed' => true,
            'requires' => [], 'selftest' => false, 'history' => $this->audit->recent('maternity'),
        ];
        try {
            require_once __DIR__ . '/../maternity/MigrationModel.php';
            $st = (new MigrationModel($this->db, null, $this->backupDir))->status();
            $base['database'] = $st['database'] ?? null;
            $base['migrations'] = $st['migrations'] ?? [];
            $base['ledger'] = !empty($st['ledger']);
            $base['state'] = self::classify($st, $base['history'][0] ?? null);
            $base['error'] = null;
            $base['block'] = null;
        } catch (Throwable $e) {
            $base['database'] = null;
            $base['migrations'] = [];
            $base['ledger'] = false;
            $base['state'] = 'unavailable';
            $base['error'] = MigrationAudit::redact($e->getMessage());
            $base['block'] = null;
        }
        return $base;
    }

    /** Folders with migration files that this page must not treat as up to date. */
    private function otherFolders(): array
    {
        $root = realpath(__DIR__ . '/../../..');
        $owned = [];
        foreach (ModuleMigrationModel::MODULES as $meta) {
            $owned[] = realpath($root . '/db/migrations/' . $meta['dir']);
        }
        $owned[] = realpath($root . '/db/migrations/maternity');
        $pages = [
            'fp' => ['label' => 'Family Planning', 'href' => 'settings/dashboard.php'],
            'hearts360' => ['label' => 'NCDs (HEARTS360)', 'href' => 'settings/ncd_deployment.php'],
            'hivcare' => ['label' => 'HIV Care', 'href' => 'settings/hiv_deployment.php'],
            'eye' => ['label' => 'Eye-care', 'href' => null],
        ];
        $dirs = array_merge(glob($root . '/db/migrations/*', GLOB_ONLYDIR) ?: [], glob($root . '/*/db/migrations', GLOB_ONLYDIR) ?: []);
        $out = [];
        foreach ($dirs as $dir) {
            $real = realpath($dir);
            if (!$real || in_array($real, $owned, true)) continue;
            $n = count(glob($real . '/[0-9][0-9][0-9]_*.php') ?: []);
            if ($n === 0) continue;
            $key = basename(dirname($real)) === 'db' ? basename(dirname($real, 2)) : basename($real);
            if ($key === 'migrations') $key = basename(dirname($real));
            $link = $pages[$key] ?? ['label' => $key, 'href' => null];
            $out[] = [
                'id' => $key,
                'label' => $link['label'],
                'href' => $link['href'],
                'files' => $n,
                'state' => 'unavailable',
            ];
        }
        usort($out, fn($a, $b) => strcmp($a['label'], $b['label']));
        return $out;
    }

    /** Null when the module may run. A sentence when a prerequisite is not satisfied. */
    private function blockedBy(string $module): ?string
    {
        if (!isset(ModuleMigrationModel::MODULES[$module])) return null;
        foreach (ModuleMigrationModel::MODULES[$module]['requires'] ?? [] as $req) {
            $label = ModuleMigrationModel::MODULES[$req]['label'] ?? $req;
            try {
                $st = $this->runner($req)->status();
            } catch (Throwable $e) {
                return $label . ' could not be read (' . MigrationAudit::redact($e->getMessage()) . '). ' . (ModuleMigrationModel::MODULES[$module]['label'] ?? $module) . ' was not started.';
            }
            $state = self::classify($st, null);
            if ($state === 'current' || $state === 'review') continue;
            $pending = array_values(array_filter($st['migrations'], fn($r) => $r['state'] === 'pending'));
            $which = $pending ? (' Pending: ' . implode(', ', array_map(fn($r) => $r['version'] . ' ' . $r['name'], $pending)) . '.') : '';
            return $label . ' is ' . self::label($state) . '.' . $which . ' ' . (ModuleMigrationModel::MODULES[$module]['label'] ?? $module) . ' was not started.';
        }
        return null;
    }

    /** @return list<string> */
    private function pendingVersions(string $module): array
    {
        $rows = $this->runner($module)->status()['migrations'] ?? [];
        $out = [];
        foreach ($rows as $r) if (($r['state'] ?? '') === 'pending') $out[] = (string) $r['version'];
        return $out;
    }

    private function runner(string $module): object
    {
        if ($module === 'maternity') {
            require_once __DIR__ . '/../maternity/MigrationModel.php';
            return new MigrationModel($this->db, null, $this->backupDir);
        }
        return new ModuleMigrationModel($this->db, $module, null, $this->backupDir);
    }

    private function known(string $module): bool
    {
        return $module === 'maternity' || isset(ModuleMigrationModel::MODULES[$module]);
    }

    private function runSelftest(string $module): array
    {
        if ($module === 'dental') {
            require_once __DIR__ . '/../dental/DentalSelftestModel.php';
            return self::normalizeSelftest((new DentalSelftestModel($this->db, null))->run());
        }
        if ($module === 'nutrition') {
            require_once __DIR__ . '/../nutrition/NutritionSelftestModel.php';
            return self::normalizeSelftest((new NutritionSelftestModel($this->db))->run());
        }
        if ($module === 'mental') {
            require_once __DIR__ . '/../mental/MentalSelftestModel.php';
            return self::normalizeSelftest((new MentalSelftestModel($this->db))->run());
        }
        if ($module === 'ipd') {
            require_once __DIR__ . '/../ipd/IpdSelftestModel.php';
            return self::normalizeSelftest((new IpdSelftestModel($this->db))->run());
        }
        if ($module === 'surgery') {
            require_once __DIR__ . '/../surgery/SurgerySelftestModel.php';
            return self::normalizeSelftest((new SurgerySelftestModel($this->db))->run());
        }
        throw new RuntimeException('This module has no self-test.');
    }

    public static function normalizeSelftest(array $r): array
    {
        $sum = $r['summary'] ?? [];
        $r['summary'] = [
            'pass' => (int) ($sum['pass'] ?? $sum['PASS'] ?? 0),
            'fail' => (int) ($sum['fail'] ?? $sum['FAIL'] ?? 0),
            'warn' => (int) ($sum['warn'] ?? $sum['WARN'] ?? 0),
        ];
        return $r;
    }

    private function selftestText(array $r): string
    {
        $s = $r['summary'];
        return 'pass ' . $s['pass'] . ', fail ' . $s['fail'] . ', warn ' . $s['warn'];
    }

    public static function classify(?array $status, ?array $last): string
    {
        if ($status === null || isset($status['error'])) return 'unavailable';
        $rows = $status['migrations'] ?? null;
        if (!is_array($rows) || $rows === []) return 'unavailable';
        $pending = array_filter($rows, fn($r) => ($r['state'] ?? '') === 'pending');
        $edited = array_filter($rows, fn($r) => ($r['state'] ?? '') === 'applied (file edited!)');
        $ledger = !empty($status['ledger']);
        $any = false;
        foreach ($rows as $r) if (!empty($r['in_db'])) $any = true;
        if (!$ledger && !$any) return 'not_installed';
        if (!$ledger && $any) return 'adopt';
        if ($pending && $last && ($last['status'] ?? '') === 'failed' && ($last['action'] ?? '') === 'up') return 'failed';
        if ($pending) return 'pending';
        if ($edited) return 'review';
        return 'current';
    }

    public static function label(string $state): string
    {
        return [
            'current' => 'Up to date',
            'pending' => 'Pending migration',
            'failed' => 'Migration failed',
            'unavailable' => 'Status unavailable',
            'not_installed' => 'Not yet installed',
            'adopt' => 'Ledger not started',
            'review' => 'File changed after apply',
        ][$state] ?? 'Status unavailable';
    }

    private function assertAdmin(): void
    {
        if (!medisoft_is_admin()) {
            throw new RuntimeException('An administrator session is required');
        }
    }

    private function lockNamed(string $module): void
    {
        $name = 'medisoft_mig_' . $module;
        $got = $this->db->query('SELECT GET_LOCK(' . $this->db->quote($name) . ', 0)')->fetchColumn();
        if ((string) $got !== '1') throw new RuntimeException('Another ' . $module . ' migration is already running');
    }

    private function unlockNamed(string $module): void
    {
        $this->db->query('SELECT RELEASE_LOCK(' . $this->db->quote('medisoft_mig_' . $module) . ')');
    }

    private function actor(): string
    {
        $name = trim((string) ($_SESSION['name'] ?? ''));
        return $name !== '' ? $name : ('admin #' . (int) ($_SESSION['user_id'] ?? 0));
    }

    private function safeAudit(string $module, string $action, string $status, array $versions, string $detail, string $started): void
    {
        try {
            $this->audit->record($module, $action, $status, $this->actor(), $versions, $detail, $started);
        } catch (Throwable $e) {
            error_log('[migration audit] ' . MigrationAudit::redact($e->getMessage()));
        }
    }
}
