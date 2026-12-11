<?php
/** Per-user clinical module access. An "all" policy preserves legacy access. */
if (!function_exists('ms_access_catalogue')) {
    function ms_access_catalogue(): array
    {
        return [
            'opd' => ['label' => 'OPD Adults', 'group' => 'Clinical services'],
            'anc' => ['label' => 'ANC / CPN', 'group' => 'Clinical services'],
            'eye' => ['label' => 'Eye Care', 'group' => 'Clinical services'],
            'maternity' => ['label' => 'Maternity', 'group' => 'Clinical services'],
            'pcime' => ['label' => 'PCIME Kids', 'group' => 'Clinical services'],
            'family_planning' => ['label' => 'Family Planning', 'group' => 'Clinical services'],
            'surgery' => ['label' => 'Surgery', 'group' => 'Clinical services'],
            'dentistry' => ['label' => 'Dentistry', 'group' => 'Clinical services'],
            'ncd' => ['label' => 'NCD Clinic', 'group' => 'Clinical services'],
            'mental_health' => ['label' => 'Mental Health', 'group' => 'Clinical services'],
            'hiv_care' => ['label' => 'HIV Care / ARV', 'group' => 'HIV-related services'],
            'prep' => ['label' => 'PrEP Management', 'group' => 'HIV-related services'],
            'hts' => ['label' => 'HIV Testing Services', 'group' => 'HIV-related services'],
            'pep' => ['label' => 'PEP Management', 'group' => 'HIV-related services'],
            'discordant' => ['label' => 'Discordant Couples', 'group' => 'HIV-related services'],
            'key_population' => ['label' => 'Key Population', 'group' => 'HIV-related services'],
            'vmmc' => ['label' => 'VMMC', 'group' => 'HIV-related services'],
        ];
    }

    function ms_module_key_from_title(string $title): ?string
    {
        static $map = ['OPD ADULTS'=>'opd','CPN'=>'anc','EYE-CARE'=>'eye','MATERNITY'=>'maternity','PCIME KIDS'=>'pcime',
            'ARV'=>'hiv_care','PrEP MANAGEMENT'=>'prep','HIV TESTING SERVICES'=>'hts','PEP MANAGEMENT'=>'pep',
            'DISCORDANT COUPLES'=>'discordant','KEY POPULATION'=>'key_population','VMMC'=>'vmmc','FAMILY PLANNING'=>'family_planning',
            'SURGERY'=>'surgery','DENTISTRY'=>'dentistry','NCDs'=>'ncd','MENTAL HEALTH'=>'mental_health'];
        return $map[$title] ?? null;
    }

    function ms_module_key_from_service_id(int $serviceId): ?string
    {
        return $serviceId > 0 ? 'service:' . $serviceId : null;
    }

    /** 9 Dec 2026: the named modules above are the same services as rows of `services` ("service:N"). Granting either one
        grants both, so a tick on "ARV" also opens HIV Care and a tick on "HIV Care / ARV" also opens the ARV worklist.
        Matched by the service's name (ids differ between centres). Returns [name key => service id]. */
    function ms_access_service_aliases(?PDO $db = null): array
    {
        static $map = null;
        if ($map !== null) return $map;
        $map = [];
        $like = ['opd' => ['OPD ADULT%'], 'anc' => ['CPN', 'ANC%'], 'eye' => ['EYE%', 'OPHT%'], 'family_planning' => ['PF', 'FAMILY PLANNING%'],
            'maternity' => ['MATERNITY%'], 'pcime' => ['PCIME%'], 'surgery' => ['SURGERY%'], 'dentistry' => ['DENTIST%'], 'ncd' => ['NCD%'],
            'mental_health' => ['MENTAL%'], 'hiv_care' => ['ARV%', 'HIV CARE%'], 'prep' => ['%PrEP%'], 'hts' => ['%HIV Testing%'],
            'pep' => ['%Post%Exposure%', 'PEP%'], 'discordant' => ['%Discordant%'], 'key_population' => ['%Key Population%'], 'vmmc' => ['%VMMC%', '%Circumcision%']];
        try {
            if ($db === null) { require_once __DIR__ . '/ms_pdo.php'; $db = ms_shared_pdo(); }   // 10 Dec 2026: never include link2.php over a page's own classes
            if (!$db) return $map;
            $rows = $db->query('SELECT id, service FROM services ORDER BY id')->fetchAll(PDO::FETCH_NUM);
            foreach ($like as $key => $pats) {
                foreach ($pats as $pat) {
                    $re = '/^' . implode('.*', array_map(function ($x) { return preg_quote($x, '/'); }, explode('%', $pat))) . '$/i';   // % = anything
                    foreach ($rows as [$id, $name]) if (preg_match($re, trim((string) $name))) { $map[$key] = (int) $id; break 2; }
                }
            }
        } catch (Throwable $e) { error_log('[module access aliases] ' . $e->getMessage()); }
        return $map;
    }

    /** Every key that means the same service as $key ($key itself first). */
    function ms_access_equivalent_keys(string $key, ?PDO $db = null): array
    {
        $al = ms_access_service_aliases($db);
        $out = [$key];
        if (isset($al[$key])) $out[] = 'service:' . $al[$key];
        if (strpos($key, 'service:') === 0) foreach ($al as $name => $id) if ('service:' . $id === $key) $out[] = $name;
        return array_values(array_unique($out));
    }

    function ms_user_can_access_service(int $serviceId, ?PDO $db = null): bool
    {
        $key = ms_module_key_from_service_id($serviceId);
        return $key === null ? true : ms_user_can_access_module($key, $db);
    }

    function ms_user_can_access_module(string $key, ?PDO $db = null): bool
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $post = strtolower((string) ($_SESSION['post'] ?? ''));
        if ($userId === 1 || in_array($post, ['admin', 'titulaire'], true) || $userId <= 0) return true;
        static $cache = [];
        if (isset($cache[$key])) return $cache[$key];
        try {
            if ($db === null && function_exists('run_select')) {
                $rows = run_select('SELECT access_scope FROM users WHERE id = :id LIMIT 1', ['id' => $userId]);
                if (($rows[0]['access_scope'] ?? 'all') !== 'selected') return $cache[$key] = true;
                foreach (ms_access_equivalent_keys($key) as $k2) {
                    $rows = run_select('SELECT 1 AS allowed FROM user_module_access WHERE user_id = :id AND module_key = :key LIMIT 1', ['id' => $userId, 'key' => $k2]);
                    if (!empty($rows)) return $cache[$key] = true;
                }
                return $cache[$key] = false;
            }
            /* 9 Dec 2026: pages such as care/worklist.php load link.php ($dbh) but not link2.php (class Database): "new Database()"
               then threw, the catch below allowed everything, and the worklist was never restricted. */
            if (!$db) { require_once __DIR__ . '/ms_pdo.php'; $db = ms_shared_pdo(); }   // 10 Dec 2026: the page's connection, or one that cannot clash
            if (!$db) return true;   // no connection at all: behave as before (never lock staff out)
            $s = $db->prepare('SELECT access_scope FROM users WHERE id = ? LIMIT 1');
            $s->execute([$userId]);
            if ((string) $s->fetchColumn() !== 'selected') return $cache[$key] = true;
            $s = $db->prepare('SELECT 1 FROM user_module_access WHERE user_id = ? AND module_key = ? LIMIT 1');
            foreach (ms_access_equivalent_keys($key, $db) as $k2) {   // 9 Dec 2026: "service:N" and its named module are one service
                $s->execute([$userId, $k2]);
                if ($s->fetchColumn()) return $cache[$key] = true;
            }
            return $cache[$key] = false;
        } catch (Throwable $e) {
            error_log('[module access] ' . $e->getMessage());
            return true; // Never lock staff out while a migration is still pending.
        }
    }

    function ms_require_module_access(string $key, ?PDO $db = null): void
    {
        if (ms_user_can_access_module($key, $db)) return;
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><title>Access restricted</title><body style="font:15px system-ui;max-width:520px;margin:80px auto"><h2>Access restricted</h2><p>Your account is not authorised for this service. Ask an administrator to update your access in User Control (User Privileges).</p><p><a href="../applications1x.php">Back to Clinical Services</a></p></body>';
        exit;
    }
}
