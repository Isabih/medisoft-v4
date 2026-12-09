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
                $rows = run_select('SELECT 1 AS allowed FROM user_module_access WHERE user_id = :id AND module_key = :key LIMIT 1', ['id' => $userId, 'key' => $key]);
                return $cache[$key] = !empty($rows);
            }
            $db = $db ?: (new Database())->connect();
            $s = $db->prepare('SELECT access_scope FROM users WHERE id = ? LIMIT 1');
            $s->execute([$userId]);
            if ((string) $s->fetchColumn() !== 'selected') return $cache[$key] = true;
            $s = $db->prepare('SELECT 1 FROM user_module_access WHERE user_id = ? AND module_key = ? LIMIT 1');
            $s->execute([$userId, $key]);
            return $cache[$key] = (bool) $s->fetchColumn();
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
        echo '<!doctype html><meta charset="utf-8"><title>Access restricted</title><body style="font:15px system-ui;max-width:520px;margin:80px auto"><h2>Access restricted</h2><p>Your account is not authorised for this service. Ask an administrator to update your Service Access in User Control.</p><p><a href="../applications1x.php">Back to Clinical Services</a></p></body>';
        exit;
    }
}
