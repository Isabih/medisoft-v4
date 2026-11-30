<?php
// DB access is via hiv_pdo() (includes/db_link.php). Do NOT require the module's
// root link.php here - it opens eager PDO+mysqli connections at include time and
// turns a transient DB blip into a fatal on every auth request.

class AuthController
{
    public function login()
    {
        $data = HivDatabase::input();
        $username = trim((string)($data['username'] ?? ''));
        $password = $data['password'] ?? '';

        $serverIp = trim((string)($data['serverIp'] ?? ''));
        $dbName = trim((string)($data['dbName'] ?? ''));

        if (!$username || !$password) {
            HivDatabase::fail('Username and password are required.', 400);
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($serverIp) {
            $_SESSION['serverIp'] = $serverIp;
        }
        if ($dbName) {
            $_SESSION['dbName'] = $dbName;
        }

        $db = $this->connectHivDb();
        $stmt = $db->prepare("SELECT id, fullname, username, post, password FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            HivDatabase::fail('Invalid credentials.', 401);
        }

        if (md5($password) !== $user['password']) {
            HivDatabase::fail('Invalid credentials.', 401);
        }
        try {   // 19 Nov 2026: a deactivated account cannot sign in
            $act = $db->prepare('SELECT is_active FROM users WHERE id = ?');
            $act->execute([$user['id']]);
            $isActive = $act->fetchColumn();
            if ($isActive !== false && (string) $isActive === '0') {
                HivDatabase::fail('This account has been deactivated.', 403);
            }
        } catch (PDOException $e) { /* column not created yet: nobody is deactivated */ }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['valid_user'] = $user['username'];
        $_SESSION['name'] = $user['fullname'];
        $_SESSION['post'] = $user['post'];
        $_SESSION['login_time'] = date('d M Y, H:i');

        // Register active login
        try {
            $stmt = $db->prepare("INSERT INTO active_logins (user_id, fullname, username, role, login_time, last_activity, ip_address) 
                                  VALUES (?, ?, ?, ?, NOW(), NOW(), ?)
                                  ON DUPLICATE KEY UPDATE login_time=NOW(), last_activity=NOW(), ip_address=?");
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $stmt->execute([$user['id'], $user['fullname'], $user['username'], $user['post'], $ip, $ip]);
        } catch (Exception $e) {}

        HivDatabase::json([
            'ok' => true,
            'user' => [
                'id' => $user['id'],
                'name' => $user['fullname'],
                'role' => $user['post'],
                'loginTime' => $_SESSION['login_time']
            ]
        ]);
    }

    public function logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!empty($_SESSION['user_id'])) {
            try {
                $db = $this->connectHivDb();
                $stmt = $db->prepare("DELETE FROM active_logins WHERE user_id = ?");
                $stmt->execute([$_SESSION['user_id']]);
            } catch (Exception $e) {}
        }

        session_unset();
        session_destroy();

        // Redirect to Medisoft login page (absolute path)
        header('Location: /hie/medisoft/login.php');
        exit;
    }

    public function me()
    {
        $user = hiv_require_auth();
        HivDatabase::json([
            'ok' => true,
            'user' => $user
        ]);
    }

    public function getUsers()
    {
        $user = hiv_require_auth();
        if (strtolower($user['role']) !== 'admin' && strtolower($user['role']) !== 'system admin') {
            HivDatabase::fail('Forbidden. Administrator access required.', 403);
        }

        $db = $this->connectHivDb();
        try {
            $db->query("SELECT active FROM users LIMIT 1");
        } catch (PDOException $e) {
            $db->query("ALTER TABLE users ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1");
        }

        $stmt = $db->query("SELECT id, fullname, username, post, active FROM users ORDER BY fullname ASC");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        HivDatabase::json([
            'ok' => true,
            'users' => $users
        ]);
    }

    public function updateUser()
    {
        $user = hiv_require_auth();
        if (strtolower($user['role']) !== 'admin' && strtolower($user['role']) !== 'system admin') {
            HivDatabase::fail('Forbidden. Administrator access required.', 403);
        }

        $data = HivDatabase::input();
        $targetId = $data['id'] ?? null;
        $post = $data['post'] ?? null;
        $active = isset($data['active']) ? (int)$data['active'] : null;

        if (!$targetId) {
            HivDatabase::fail('User ID is required.', 400);
        }

        $db = $this->connectHivDb();

        if ($post !== null && $active !== null) {
            $stmt = $db->prepare("UPDATE users SET post = ?, active = ? WHERE id = ?");
            $stmt->execute([$post, $active, $targetId]);
        } elseif ($post !== null) {
            $stmt = $db->prepare("UPDATE users SET post = ? WHERE id = ?");
            $stmt->execute([$post, $targetId]);
        } elseif ($active !== null) {
            $stmt = $db->prepare("UPDATE users SET active = ? WHERE id = ?");
            $stmt->execute([$active, $targetId]);
        }

        $store = HivDatabase::read();
        HivDatabase::audit($store, 'Update user status', [
            'updated_user_id' => $targetId,
            'post' => $post,
            'active' => $active
        ]);
        HivDatabase::write($store);

        HivDatabase::json([
            'ok' => true,
            'message' => 'User settings updated successfully.'
        ]);
    }

    public function createUser()
    {
        $user = hiv_require_auth();
        if (strtolower($user['role']) !== 'admin' && strtolower($user['role']) !== 'system admin') {
            HivDatabase::fail('Forbidden. Administrator access required.', 403);
        }

        $data = HivDatabase::input();
        $fullname = trim((string)($data['fullname'] ?? ''));
        $username = trim((string)($data['username'] ?? ''));
        $role = trim((string)($data['post'] ?? $data['role'] ?? ''));
        $password = $data['password'] ?? '';

        if (!$fullname || !$username || !$role || !$password) {
            HivDatabase::fail('All fields are required.', 400);
        }

        $db = $this->connectHivDb();

        // Check if username already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            HivDatabase::fail('Username already exists.', 400);
        }

        $hash = md5($password);
        
        try {
            $db->query("SELECT active FROM users LIMIT 1");
        } catch (PDOException $e) {
            $db->query("ALTER TABLE users ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1");
        }
        
        $stmt = $db->prepare("INSERT INTO users (fullname, username, post, password, `1qts`, `1ans`, `2qts`, `2ans`, levels, signature, active) 
                              VALUES (?, ?, ?, ?, '', '', '', '', 1, '', 1)");
        $stmt->execute([$fullname, $username, $role, $hash]);

        $store = HivDatabase::read();
        HivDatabase::audit($store, 'Create user', [
            'username' => $username,
            'fullname' => $fullname,
            'role' => $role
        ]);
        HivDatabase::write($store);

        HivDatabase::json([
            'ok' => true,
            'message' => 'User created successfully.'
        ]);
    }

    public function getLoggedInUsers()
    {
        $user = hiv_require_auth();
        if (strtolower($user['role']) !== 'admin' && strtolower($user['role']) !== 'system admin') {
            HivDatabase::fail('Forbidden. Administrator access required.', 403);
        }

        $db = $this->connectHivDb();
        
        // Clean up inactive logins (older than 30 minutes)
        try {
            $db->exec("DELETE FROM active_logins WHERE last_activity < DATE_SUB(NOW(), INTERVAL 30 MINUTE)");
        } catch (PDOException $e) {
            // Table might not exist yet, so we will create it automatically
            $db->exec("CREATE TABLE IF NOT EXISTS active_logins (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                fullname VARCHAR(255) NOT NULL,
                username VARCHAR(255) NOT NULL,
                role VARCHAR(255) NOT NULL,
                login_time DATETIME NOT NULL,
                last_activity DATETIME NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                UNIQUE KEY unique_user (user_id)
            )");
        }

        $stmt = $db->query("SELECT id, fullname, username, role, login_time, last_activity, ip_address FROM active_logins ORDER BY last_activity DESC");
        $logins = $stmt->fetchAll(PDO::FETCH_ASSOC);

        HivDatabase::json([
            'ok' => true,
            'logins' => $logins
        ]);
    }

    private function connectHivDb()
    {
        require_once __DIR__ . '/../common.php';
        return hiv_pdo();
    }
}
