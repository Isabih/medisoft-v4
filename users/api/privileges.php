<?php
/**
 * users/api/privileges.php - data of User Control -> User Privileges (9 Dec 2026; moved from settings/api/user_privileges.php).
 * Allowed: whoever may manage user accounts (privilege users_manage: accountant, titulaire, admin, manager by default),
 * never on their own account (no one raises their own access).
 *   GET  ?action=users                 every user, with role and whether their privileges were saved
 *   GET  ?action=get&user_id=N         modules, actions and clinical services of one user (role default vs saved)
 *   POST ?action=save   {user_id, modules:{key:bool}, actions:{key:bool}, services:{scope, modules:[...]}}
 *   POST ?action=reset  {user_id}      forget the saved privileges: back to the role's access
 * POST needs Content-Type: application/json (CSRF guard, as the other Settings APIs). Every change is written to
 * user_privilege_log. Administrators (post admin) and user #1 cannot be restricted.
 */
header('Content-Type: application/json; charset=utf-8');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../config/user_privileges.php';
if (empty($_SESSION['valid_user']) && empty($_SESSION['name'])) { http_response_code(401); echo json_encode(['ok' => false, 'error' => 'Sign in again']); exit; }
if (!ms_can('users_manage')) { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'Your account cannot manage users']); exit; }
$me = (int) ($_SESSION['user_id'] ?? 0);
$meName = (string) ($_SESSION['name'] ?? '');
session_write_close();

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../config/user_module_access.php';
require_once __DIR__ . '/../models/UserRhieModel.php';

function up_out(array $r, int $code = 200): void { http_response_code($code); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $ready = (int) $db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('user_privileges','user_privilege_log')")->fetchColumn() === 2;
    $cat = ms_priv_catalogue();
    $action = (string) ($_GET['action'] ?? '');

    $userRow = function (int $id) use ($db): ?array {
        $hasActive = (bool) $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_active'")->fetchColumn();
        $s = $db->prepare('SELECT id, fullname, post' . ($hasActive ? ', is_active' : ', 1 AS is_active') . ' FROM users WHERE id = ? LIMIT 1');
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC) ?: null;
    };
    $saved = function (int $id) use ($db, $ready): array {
        if (!$ready) return [];
        $s = $db->prepare('SELECT priv_key, allowed FROM user_privileges WHERE user_id = ?');
        $s->execute([$id]);
        $o = []; foreach ($s->fetchAll(PDO::FETCH_NUM) as [$k, $a]) $o[$k] = (int) $a === 1; return $o;
    };

    if ($action === 'users') {
        $hasActive = (bool) $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_active'")->fetchColumn();
        $hasScope = (bool) $db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'access_scope'")->fetchColumn();
        $rows = $db->query('SELECT u.id, u.fullname, u.post'
            . ($hasActive ? ', u.is_active' : ', 1 AS is_active')
            . ($hasScope ? ', u.access_scope' : ", 'all' AS access_scope")
            . ($ready ? ', (SELECT COUNT(*) FROM user_privileges p WHERE p.user_id = u.id) AS saved' : ', 0 AS saved')
            . ' FROM users u ORDER BY u.fullname')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id']; $r['saved'] = (int) $r['saved'] > 0; $r['is_active'] = (int) ($r['is_active'] ?? 1) === 1;
            $r['unrestricted'] = ms_priv_unrestricted($r['id'], (string) $r['post']);
        }
        up_out(['ok' => true, 'ready' => $ready, 'users' => $rows]);
    }

    if ($action === 'get') {
        $id = (int) ($_GET['user_id'] ?? 0);
        $u = $userRow($id);
        if (!$u) up_out(['ok' => false, 'error' => 'User not found'], 404);
        $post = (string) $u['post'];
        $sv = $saved($id);
        $governed = (bool) $sv;
        $mods = []; $acts = [];
        foreach ($cat['modules'] as $k => $m) {
            $def = ms_priv_role_default($k, $post);
            $mods[] = ['key' => $k, 'label' => $m['label'], 'desc' => $m['desc'], 'default' => $def,
                       'allowed' => $governed && array_key_exists($k, $sv) ? $sv[$k] : $def, 'source' => $governed && array_key_exists($k, $sv) ? 'saved' : 'role'];
        }
        foreach ($cat['actions'] as $k => $a) {
            $def = ms_priv_role_default($k, $post);
            $acts[] = ['key' => $k, 'label' => $a['label'], 'desc' => $a['desc'], 'module' => $a['module'], 'module_label' => $cat['modules'][$a['module']]['label'] ?? '',
                       'default' => $def, 'allowed' => $governed && array_key_exists($k, $sv) ? $sv[$k] : $def, 'source' => $governed && array_key_exists($k, $sv) ? 'saved' : 'role'];
        }
        $um = new UserRhieModel($db);
        $svcCat = $um->moduleAccessCatalogue(ms_access_catalogue());
        $svc = $um->moduleAccess($id);
        $services = [];
        foreach ($svcCat as $k => $s) $services[] = ['key' => $k, 'label' => $s['label'], 'group' => $s['group']];
        $log = [];
        if ($ready) {
            $s = $db->prepare('SELECT changed_at, changed_by_name, summary FROM user_privilege_log WHERE user_id = ? ORDER BY id DESC LIMIT 8');
            $s->execute([$id]); $log = $s->fetchAll(PDO::FETCH_ASSOC);
        }
        up_out(['ok' => true, 'ready' => $ready, 'user' => ['id' => (int) $u['id'], 'fullname' => $u['fullname'], 'post' => $post, 'is_active' => (int) $u['is_active'] === 1,
                'unrestricted' => ms_priv_unrestricted((int) $u['id'], $post), 'self' => (int) $u['id'] === $me, 'governed' => $governed, 'group' => ms_priv_role_group($post)],
                'modules' => $mods, 'actions' => $acts, 'services' => ['scope' => $svc['scope'], 'granted' => $svc['modules'], 'catalogue' => $services], 'log' => $log]);
    }

    if ($action === 'save' || $action === 'reset') {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') up_out(['ok' => false, 'error' => 'POST required'], 405);
        if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) up_out(['ok' => false, 'error' => 'Content-Type must be application/json'], 415);
        if (!$ready) up_out(['ok' => false, 'error' => 'The privileges tables are not created yet: open any Medisoft page once (automatic database update), then try again.'], 409);
        $in = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($in)) up_out(['ok' => false, 'error' => 'Invalid JSON'], 400);
        $id = (int) ($in['user_id'] ?? 0);
        $u = $userRow($id);
        if (!$u) up_out(['ok' => false, 'error' => 'User not found'], 404);
        $post = (string) $u['post'];
        if (ms_priv_unrestricted($id, $post)) up_out(['ok' => false, 'error' => 'Administrators always have full access; their privileges cannot be restricted.'], 409);
        if ($id === $me) up_out(['ok' => false, 'error' => 'You cannot change your own privileges. Ask another user manager or an administrator.'], 409);

        $before = $saved($id);
        $eff = function (string $k, array $sv) use ($post) { return array_key_exists($k, $sv) && $sv ? $sv[$k] : ms_priv_role_default($k, $post); };
        $labels = [];
        foreach ($cat['modules'] as $k => $m) $labels[$k] = $m['label'];
        foreach ($cat['actions'] as $k => $a) $labels[$k] = $a['label'];

        $db->beginTransaction();
        try {
            $db->prepare('DELETE FROM user_privileges WHERE user_id = ?')->execute([$id]);
            $changes = [];
            $after = [];
            if ($action === 'save') {
                $ins = $db->prepare('INSERT INTO user_privileges (user_id, priv_key, allowed, granted_by) VALUES (?,?,?,?)');
                foreach (['modules', 'actions'] as $kind) {
                    $want = is_array($in[$kind] ?? null) ? $in[$kind] : [];
                    foreach ($cat[$kind] as $k => $_) {
                        $v = array_key_exists($k, $want) ? (bool) $want[$k] : ms_priv_role_default($k, $post);
                        $ins->execute([$id, $k, $v ? 1 : 0, $me ?: null]);
                        $after[$k] = $v;
                    }
                }
            }
            foreach ($labels as $k => $label) {
                $b = $eff($k, $before); $a = $action === 'save' ? $after[$k] : ms_priv_role_default($k, $post);
                if ($a !== $b) $changes[] = ($a ? '+ ' : '- ') . $label;
            }
            // clinical services (same store as User Control -> Service Access)
            if ($action === 'save' && is_array($in['services'] ?? null)) {
                $um = new UserRhieModel($db);
                $svcCat = $um->moduleAccessCatalogue(ms_access_catalogue());
                $old = $um->moduleAccess($id);
                $scope = ($in['services']['scope'] ?? 'all') === 'selected' ? 'selected' : 'all';
                $list = is_array($in['services']['modules'] ?? null) ? $in['services']['modules'] : [];
                $db->commit();   // saveModuleAccess opens its own transaction
                $um->saveModuleAccess($id, $scope, $list, $me, array_keys($svcCat));
                $db->beginTransaction();
                $new = $um->moduleAccess($id);
                if ($old['scope'] !== $new['scope']) $changes[] = 'Clinical services: ' . ($new['scope'] === 'all' ? 'all services' : 'selected services only');
                if ($new['scope'] === 'selected') {
                    foreach (array_diff($new['modules'], $old['scope'] === 'selected' ? $old['modules'] : []) as $k) $changes[] = '+ service ' . ($svcCat[$k]['label'] ?? $k);
                    if ($old['scope'] === 'selected') foreach (array_diff($old['modules'], $new['modules']) as $k) $changes[] = '- service ' . ($svcCat[$k]['label'] ?? $k);
                }
            }
            $summary = $action === 'reset' ? 'Back to the role\'s access (' . $post . ')' . ($changes ? ': ' . implode(', ', $changes) : '')
                                           : ($changes ? implode(', ', $changes) : 'Saved (no change)');
            $db->prepare('INSERT INTO user_privilege_log (user_id, changed_by, changed_by_name, summary) VALUES (?,?,?,?)')->execute([$id, $me ?: null, $meName, $summary]);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        up_out(['ok' => true, 'message' => $action === 'reset' ? 'Back to the role\'s access.' : 'Privileges saved.', 'summary' => $summary]);
    }

    up_out(['ok' => false, 'error' => 'Unknown action'], 400);
} catch (DomainException $e) {
    up_out(['ok' => false, 'error' => $e->getMessage()], 409);
} catch (Throwable $e) {
    error_log('[user privileges] ' . $e->getMessage());
    up_out(['ok' => false, 'error' => 'Server error: ' . $e->getMessage()], 500);
}
