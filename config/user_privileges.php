<?php
/* config/user_privileges.php - per-user privileges: which parts of Medisoft a user can open (modules) and what
   they can do inside them (actions). 9 Dec 2026. Edited in User Control -> User Privileges (usercontrolx.php, users/js/user-privileges.js, users/api/privileges.php).
   Clinical services keep their own store (users.access_scope + user_module_access, config/user_module_access.php)
   and are shown on the same Settings page.

   How a decision is made, so that nothing changes for anybody until an administrator edits them:
     - admin (users.post) and user #1: everything, always (they cannot be locked out of managing access);
     - a user whose privileges were never saved: exactly as before - the role decides (the Applications tiles per
       role, the role lists the pages already checked);
     - once an administrator saves a user's privileges, every module and action is stored for that user
       (allowed 1 / 0 in user_privileges) and that list decides: an unticked module is hidden from Applications AND its
       page answers "Access restricted"; an unticked action is refused by the server.
     - a module or action added to this list later: the role default, until it is saved for that user.
   The table comes from db/migrations/2026_12_09_user_privileges.sql (auto migration); while it is missing every
   check answers as before (role), so staff are never locked out by a pending update. */

if (!function_exists('ms_priv_catalogue')) {

    /** Role groups exactly as the Applications page (applicationsx.php) builds its tiles. */
    function ms_priv_role_group(string $post): string
    {
        if ($post == 'nurse' || $post == 'pharmacist' || $post == 'midwife' || $post == 'doctor' || $post == 'dentist') return 'clinical';
        if ($post == 'reception' || $post == 'caissiere' || $post == 'other') return 'front';
        if ($post == 'admin') return 'admin';
        return 'office';   // accountant, titulaire, manager, laboratin, Verification ... (the "else" block)
    }

    /**
     * modules: tile = the title on Applications (null: not a tile), link = its page, groups = role groups that have it
     *          by default ('*' = every role), page = the entry page that checks it.
     * actions: roles = posts allowed by default (the lists already used in the code), or ['*'] / ['*', '-reception'].
     */
    function ms_priv_catalogue(): array
    {
        $all = ['clinical', 'front', 'admin', 'office'];
        $notClin = ['front', 'admin', 'office'];
        return [
            'modules' => [
                'reception'    => ['label' => 'Reception', 'desc' => 'Patient registration, queue and billing at reception.', 'tile' => null, 'link' => 'reception/index.php', 'groups' => $all],
                'consultation' => ['label' => 'Consultation (Clinical services)', 'desc' => 'The clinical services launcher; which services inside it is set under Clinical services.', 'tile' => 'CONSULTATION', 'link' => 'applications1x.php', 'groups' => ['clinical', 'admin', 'office']],
                'cashier'      => ['label' => 'Cashier', 'desc' => 'Cash journal, receipts and the cashier reports.', 'tile' => 'CASHIER', 'link' => 'journalx.php', 'groups' => $notClin],
                'invoices'     => ['label' => 'Invoices', 'desc' => 'Insurance invoices and their dashboard.', 'tile' => 'INVOICES', 'link' => 'reports/dashboard.php', 'groups' => $notClin],
                'data_manager' => ['label' => 'Data manager', 'desc' => 'Data quality and activity dashboards.', 'tile' => 'DATA MANAGER', 'link' => 'manager/dashboard_metrics.php', 'groups' => $notClin],
                'pharmacy'     => ['label' => 'Pharmacy', 'desc' => 'Pharmacy hub: stock, requisitions, reports.', 'tile' => 'PHARMACY', 'link' => 'applications0x.php', 'groups' => $all],
                'pointage'     => ['label' => 'Pointage (dispensing)', 'desc' => 'The dispensing screen.', 'tile' => 'POINTAGE', 'link' => 'pharmacy/dispense/index.php', 'groups' => ['clinical']],
                'laboratory'   => ['label' => 'Laboratory', 'desc' => 'Laboratory queue, results and laboratory reports.', 'tile' => 'LABORATORY', 'link' => 'laboratory/laboratory.php', 'groups' => $notClin],
                'pricing'      => ['label' => 'Pricing', 'desc' => 'Tariffs and prices.', 'tile' => 'PRICING', 'link' => 'pricingx.php', 'groups' => $all],
                'clients'      => ['label' => 'Client directory', 'desc' => 'Search and edit the patient register.', 'tile' => 'CLIENT DIRECTORY', 'link' => 'clientsx.php', 'groups' => $notClin],
                'reports'      => ['label' => 'Reports', 'desc' => 'Report forms (HMIS and programme reports).', 'tile' => 'REPORTS', 'link' => 'applications-fichex.php', 'groups' => $all],
                'admin_files'  => ['label' => 'Administrative files', 'desc' => 'Administrative documents.', 'tile' => 'ADMINISTRATIVE FILES', 'link' => 'adminfiles/index.php', 'groups' => $all],
                'verification' => ['label' => 'Verification', 'desc' => 'Insurance verification.', 'tile' => 'VERIFICATION', 'link' => 'accessx.php', 'groups' => ['front']],
                'users'        => ['label' => 'Users (User Control)', 'desc' => 'The user list and accounts.', 'tile' => 'USERS', 'link' => 'usercontrolx.php', 'groups' => $notClin],
                'consumables'  => ['label' => 'Consumables', 'desc' => 'Consumables register.', 'tile' => 'CONSUMABLES', 'link' => 'consum-recx.php', 'groups' => $notClin],
            ],
            'actions' => [
                'consult_delete_items' => ['label' => 'Delete items ordered by the consultation', 'desc' => 'Remove a consultation, exam, medicine, act, hospitalisation or ambulance from a patient\'s invoice (the X buttons). Consumables are not affected.', 'module' => 'reception', 'roles' => ['*', '-reception']],
                'pharmacy_dispense'    => ['label' => 'Dispense medicines', 'desc' => 'Record dispensing on the Pointage screen.', 'module' => 'pointage', 'roles' => ['pharmacist', 'nurse', 'accountant', 'titulaire', 'admin', 'Verification', 'manager']],
                'pharmacy_override'    => ['label' => 'Override dispensing', 'desc' => 'Dispense beyond what was prescribed or paid (Pointage override).', 'module' => 'pointage', 'roles' => ['admin', 'titulaire']],
                'cashier_clear_loss'   => ['label' => 'Clear a loss', 'desc' => 'Clear an unpaid balance as a loss from the cashier analysis report.', 'module' => 'cashier', 'roles' => ['admin', 'accountant', 'titulaire']],
                'users_manage'         => ['label' => 'Manage user accounts', 'desc' => 'Create users, activate / deactivate them and set their service access in User Control.', 'module' => 'users', 'roles' => ['accountant', 'titulaire', 'admin', 'manager']],
            ],
        ];
    }

    /** The default of a module or action for a role (what that role could do before privileges existed). */
    function ms_priv_role_default(string $key, string $post): bool
    {
        $c = ms_priv_catalogue();
        if (isset($c['modules'][$key])) {
            $g = $c['modules'][$key]['groups'];
            return in_array(ms_priv_role_group($post), $g, true);
        }
        if (isset($c['actions'][$key])) {
            $roles = array_map('strtolower', $c['actions'][$key]['roles']);   // the old checks ignored letter case
            $p = strtolower(trim($post));
            if (in_array('-' . $p, $roles, true)) return false;
            return in_array('*', $roles, true) || in_array($p, $roles, true);
        }
        return true;   // unknown key: never block
    }

    /** [user_id, post] of the signed-in user. Opens the session only to read it, and closes it again when it opened it,
        so a page that calls session_start() itself afterwards still works without a notice. */
    function ms_priv_me(): array
    {
        $opened = false;
        if (session_status() === PHP_SESSION_NONE && empty($_SESSION) && !headers_sent()) { @session_start(); $opened = true; }   // already read and closed by the page: use it
        $me = [(int) ($_SESSION['user_id'] ?? 0), (string) ($_SESSION['post'] ?? ''), !empty($_SESSION['valid_user']) || !empty($_SESSION['name'])];
        if ($opened) session_write_close();
        return $me;
    }

    function ms_priv_unrestricted(int $userId, string $post): bool
    {
        return $userId === 1 || $post === 'admin';
    }

    function ms_priv_pdo(): ?PDO
    {
        static $pdo = false;
        if ($pdo !== false) return $pdo;
        try {
            if (!class_exists('Database')) require_once __DIR__ . '/../link2.php';
            $pdo = (new Database())->connect();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (Throwable $e) {
            error_log('[privileges] ' . $e->getMessage());
            $pdo = null;
        }
        return $pdo;
    }

    /** Stored privileges of a user: ['governed' => bool, 'rows' => [key => bool]]. Not governed = never saved. */
    function ms_priv_user_rows(int $userId): array
    {
        static $cache = [];
        if (isset($cache[$userId])) return $cache[$userId];
        $out = ['governed' => false, 'rows' => []];
        if ($userId > 0 && ($pdo = ms_priv_pdo())) {
            try {
                $s = $pdo->prepare('SELECT priv_key, allowed FROM user_privileges WHERE user_id = ?');
                $s->execute([$userId]);
                foreach ($s->fetchAll(PDO::FETCH_NUM) as [$k, $a]) $out['rows'][$k] = (int) $a === 1;
                $out['governed'] = (bool) $out['rows'];
            } catch (Throwable $e) {
                // table not created yet (pending migration): behave as before
            }
        }
        return $cache[$userId] = $out;
    }

    /** May the signed-in user use this module / do this action? (tiles, buttons, server checks) */
    function ms_can(string $key): bool
    {
        [$uid, $post] = ms_priv_me();
        if (ms_priv_unrestricted($uid, $post)) return true;
        $st = ms_priv_user_rows($uid);
        if ($st['governed'] && array_key_exists($key, $st['rows'])) return $st['rows'][$key];
        return ms_priv_role_default($key, $post);
    }

    /** May the signed-in user OPEN this module's pages? Before an administrator saves a user's privileges the pages open
        as they always did (the role only chose the tiles); after, the saved list decides. */
    function ms_priv_page_allowed(string $key): bool
    {
        [$uid, $post] = ms_priv_me();
        if (ms_priv_unrestricted($uid, $post)) return true;
        $st = ms_priv_user_rows($uid);
        if (!$st['governed']) return true;
        return array_key_exists($key, $st['rows']) ? $st['rows'][$key] : ms_priv_role_default($key, $post);
    }

    /** First line of a module's page: stop here with "Access restricted" when the user may not open it. */
    function ms_require_page(string $key): void
    {
        [$uid, , $signedIn] = ms_priv_me();
        if (!$signedIn || ms_priv_page_allowed($key)) return;   // not signed in: the page's own login check handles it
        $label = ms_priv_catalogue()['modules'][$key]['label'] ?? $key;
        if (!headers_sent()) { http_response_code(403); header('Content-Type: text/html; charset=utf-8'); }
        $root = function_exists('app_href') ? app_href('') : '/medisoft/';
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Access restricted</title>'
           . '<meta name="viewport" content="width=device-width, initial-scale=1"></head>'
           . '<body style="font:15px/1.5 system-ui,Segoe UI,Arial;background:#f4f6fa;margin:0">'
           . '<div style="max-width:520px;margin:90px auto;background:#fff;border:1px solid #dfe5ee;border-radius:12px;padding:28px 30px;box-shadow:0 6px 24px rgba(15,36,66,.08)">'
           . '<h2 style="margin:0 0 8px;color:#0f2442">Access restricted</h2>'
           . '<p style="margin:0 0 18px;color:#475569">Your account is not authorised to open <b>' . htmlspecialchars($label) . '</b>. '
           . 'Ask an administrator to update your privileges (User Control &rarr; User Privileges).</p>'
           . '<a href="' . htmlspecialchars($root) . 'applicationsx.php" style="display:inline-block;background:#1f6feb;color:#fff;text-decoration:none;padding:8px 16px;border-radius:8px;font-weight:600">Back to Applications</a>'
           . '</div></body></html>';
        exit;
    }

    /** Server side refusal of an action, for JSON endpoints. */
    function ms_require_action_json(string $key): void
    {
        if (ms_can($key)) return;
        $label = ms_priv_catalogue()['actions'][$key]['label'] ?? $key;
        if (!headers_sent()) { http_response_code(403); header('Content-Type: application/json; charset=utf-8'); }
        echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Not allowed for your account: ' . $label . '. Ask an administrator (User Control -> User Privileges).']);
        exit;
    }

    /** Applications page: modules granted to a governed user that their role does not show, as [title, link]. */
    function ms_priv_extra_tiles(): array
    {
        [$uid, $post] = ms_priv_me();
        if (ms_priv_unrestricted($uid, $post)) return [];
        $st = ms_priv_user_rows($uid);
        if (!$st['governed']) return [];
        $out = [];
        foreach (ms_priv_catalogue()['modules'] as $k => $m) {
            if ($m['tile'] === null) continue;
            if (($st['rows'][$k] ?? false) && !ms_priv_role_default($k, $post)) $out[] = [$m['tile'], $m['link']];
        }
        return $out;
    }

    /** Applications page: should the tile with this link be shown? Only governed users are filtered. */
    function ms_priv_tile_allowed(string $link): bool
    {
        foreach (ms_priv_catalogue()['modules'] as $k => $m) {
            if ($m['link'] === $link) return ms_priv_page_allowed($k);
        }
        return true;
    }
}
