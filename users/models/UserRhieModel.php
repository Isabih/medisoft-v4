<?php

require_once __DIR__ . '/../../link2.php';

final class UserRhieModel
{
    private PDO $conn;

    public function __construct(?PDO $conn = null)
    {
        $this->conn = $conn ?? (new Database())->connect();
    }

    /**
     * @return array<string, int>
     */
    public function getSummary(): array
    {
        $hasLicense = $this->columnExists('license_number');
        $hasEmail = $this->columnExists('email');

        $licenseExpr = $hasLicense
            ? "SUM(CASE WHEN license_number IS NOT NULL AND TRIM(license_number) != '' THEN 1 ELSE 0 END)"
            : '0';

        $emailExpr = $hasEmail
            ? "SUM(CASE WHEN email IS NOT NULL AND TRIM(email) != '' THEN 1 ELSE 0 END)"
            : '0';

        $sql = "SELECT
                    COUNT(*) AS total_users,
                    SUM(CASE WHEN post IN ('nurse','midwife','paramedical','social') THEN 1 ELSE 0 END) AS nurses,
                    SUM(CASE WHEN post IN ('doctor','dentist') THEN 1 ELSE 0 END) AS doctors,
                    {$licenseExpr} AS with_license,
                    {$emailExpr} AS with_email,
                    SUM(CASE WHEN contact IS NOT NULL AND TRIM(contact) != '' THEN 1 ELSE 0 END) AS with_phone
                FROM users" . ($this->ensureActiveColumn() ? ' WHERE is_active = 1' : '');

        $row = $this->conn->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
        $deactivated = $this->ensureActiveColumn()
            ? (int) $this->conn->query('SELECT COUNT(*) FROM users WHERE is_active = 0')->fetchColumn()
            : 0;

        return [
            'total_users'  => (int) ($row['total_users'] ?? 0),
            'nurses'       => (int) ($row['nurses'] ?? 0),
            'doctors'      => (int) ($row['doctors'] ?? 0),
            'with_license' => (int) ($row['with_license'] ?? 0),
            'with_email'   => (int) ($row['with_email'] ?? 0),
            'with_phone'   => (int) ($row['with_phone'] ?? 0),
            'deactivated'  => $deactivated,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listUsers(?string $search = null, string $status = 'active'): array
    {
        $hasActive = $this->ensureActiveColumn();
        $cols = [
            'id', 'fullname', 'post', 'username', 'contact', 'levels',
        ];
        foreach (['email', 'gender', 'license_number', 'qualification_code', 'specialty_code'] as $c) {
            if ($this->columnExists($c)) {
                $cols[] = $c;
            }
        }

        $select = implode(', ', $cols);
        // whether a signature is on file - never the image itself (it is large)
        if ($this->columnExists('signature')) {
            $select .= ", (signature IS NOT NULL AND signature <> '') AS has_signature";
        }
        if ($hasActive) {
            $select .= ', is_active, deactivated_at';
        }
        $sql = "SELECT {$select} FROM users WHERE 1";
        $params = [];
        if ($hasActive) {
            $sql .= $status === 'inactive' ? ' AND is_active = 0' : ' AND is_active = 1';
        } elseif ($status === 'inactive') {
            return [];   // the column is not there, so no one has been deactivated
        }

        if ($search !== null && trim($search) !== '') {
            $sql .= " AND (fullname LIKE :q OR username LIKE :q OR post LIKE :q)";
            $params[':q'] = '%' . trim($search) . '%';
        }

        $sql .= ' ORDER BY fullname ASC LIMIT 500';

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map(function (array $row): array {
            return [
                'id'                  => (int) $row['id'],
                'fullname'            => $row['fullname'] ?? '',
                'post'                => $row['post'] ?? '',
                'username'            => $row['username'] ?? '',
                'contact'             => $row['contact'] ?? '',
                'email'               => $row['email'] ?? '',
                'gender'              => $row['gender'] ?? '',
                'license_number'      => $row['license_number'] ?? '',
                'qualification_code'  => $row['qualification_code'] ?? '',
                'specialty_code'      => $row['specialty_code'] ?? '',
                'levels'              => (int) ($row['levels'] ?? 0),
                'has_signature'       => !empty($row['has_signature']),
                'is_active'           => !isset($row['is_active']) || (int) $row['is_active'] === 1,
                'deactivated_at'      => $row['deactivated_at'] ?? null,
            ];
        }, $rows);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateRhieProfile(int $userId, array $data): bool
    {
        $sets = [];
        $params = [':id' => $userId];

        $map = [
            'contact'            => 'contact',
            'email'              => 'email',
            'gender'             => 'gender',
            'license_number'     => 'license_number',
            'qualification_code' => 'qualification_code',
            'specialty_code'     => 'specialty_code',
        ];

        foreach ($map as $key => $column) {
            if (!$this->columnExists($column) || !array_key_exists($key, $data)) {
                continue;
            }
            $sets[] = "{$column} = :{$key}";
            $val = trim((string) ($data[$key] ?? ''));
            $params[":{$key}"] = $val !== '' ? $val : null;
        }

        /* 17 Dec 2026: the full name (required, so an empty value leaves it unchanged) */
        if (array_key_exists('fullname', $data) && $data['fullname'] !== null) {
            $name = trim(preg_replace('/\s+/u', ' ', (string) $data['fullname']));
            if ($name !== '') {
                $sets[] = 'fullname = :fullname';
                $params[':fullname'] = mb_substr($name, 0, 100);
            }
        }

        if ($sets === []) {
            return false;
        }

        $sql = 'UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = :id';
        $stmt = $this->conn->prepare($sql);

        return $stmt->execute($params);
    }

    /**
     * @param array<string, mixed> $data
     * @return array{success: bool, message?: string, user_id?: int}
     */
    public function createUser(array $data): array
    {
        $fname = trim((string) ($data['fullname'] ?? ''));
        $post = trim((string) ($data['post'] ?? ''));
        $user = trim((string) ($data['username'] ?? ''));
        $pw = (string) ($data['password'] ?? '');

        if ($fname === '' || $post === '' || $user === '' || $pw === '') {
            return ['success' => false, 'message' => 'Name, role, username and password are required'];
        }

        $lastId = (int) $this->conn->query('SELECT COALESCE(MAX(id), 0) + 1 FROM users')->fetchColumn();

        $cols = ['id', 'fullname', 'post', 'username', 'password', '1qts', '1ans', '2qts', '2ans', 'levels', 'signature'];
        $vals = [
            ':id' => $lastId,
            ':fullname' => $fname,
            ':post' => $post,
            ':username' => $user,
            ':password' => md5($pw),
            ':1qts' => '',
            ':1ans' => '',
            ':2qts' => '',
            ':2ans' => '',
            ':levels' => 0,
            ':signature' => '',
        ];

        foreach (['contact', 'email', 'gender', 'license_number', 'qualification_code', 'specialty_code'] as $c) {
            if ($this->columnExists($c) && isset($data[$c])) {
                $cols[] = $c;
                $vals[":{$c}"] = trim((string) $data[$c]) ?: null;
            }
        }

        $placeholders = array_map(static fn (string $c): string => ':' . $c, $cols);
        $sql = 'INSERT INTO users (' . implode(', ', array_map(static fn ($c) => $c === '1qts' || $c === '1ans' || $c === '2qts' || $c === '2ans' ? "`{$c}`" : $c, $cols)) . ') VALUES (' . implode(', ', $placeholders) . ')';

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($vals);

            return ['success' => true, 'user_id' => $lastId];
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return ['success' => false, 'message' => 'Username already exists'];
            }

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * The user's signature as a PNG data URL, or null (2026-10-14).
     * Medisoft stores users.signature as the raw request body of its signature
     * screen: "image=data:image/png;base64,...&user=N". Read that format and a
     * bare data URL alike.
     */
    public function getSignature(int $userId): ?string
    {
        if (!$this->columnExists('signature')) { return null; }
        $stmt = $this->conn->prepare('SELECT signature FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $raw = (string) ($stmt->fetchColumn() ?: '');
        if (!preg_match('#(data:image/(?:png|jpeg|jpg);base64,[A-Za-z0-9+/=]+)#', $raw, $m)) { return null; }
        return $m[1];
    }

    /**
     * Save (or, with null, remove) a user's signature, in the format Medisoft
     * itself writes, so every screen that prints a signature keeps reading it.
     */
    public function saveSignature(int $userId, ?string $dataUrl): bool
    {
        if (!$this->columnExists('signature')) {
            throw new RuntimeException('users.signature column is missing');
        }
        $value = null;
        if ($dataUrl !== null) {
            if (!preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $dataUrl)) {
                throw new InvalidArgumentException('The signature must be a PNG image');
            }
            if (strlen($dataUrl) > 700000) {
                throw new InvalidArgumentException('The signature image is too large');
            }
            $value = 'image=' . $dataUrl . '&user=' . $userId;
        }
        $stmt = $this->conn->prepare('UPDATE users SET signature = ? WHERE id = ?');
        $stmt->execute([$value, $userId]);
        $chk = $this->conn->prepare('SELECT COUNT(*) FROM users WHERE id = ?');
        $chk->execute([$userId]);
        return (int) $chk->fetchColumn() > 0;
    }

    /** users.is_active exists. The column is added by db/migrations/2026_11_19_users_is_active.sql (auto migration, runs by itself on the first request). */
    public function ensureActiveColumn(): bool
    {
        return $this->columnExists('is_active');
    }

    /**
     * Deactivate (false) or reactivate (true) an account. Returns the user row's name/post, or throws DomainException with a
     * message the screen can show.
     * @return array{fullname: string, post: string}
     */
    public function setActive(int $userId, bool $active, int $byUserId, string $byPost): array
    {
        if (!$this->ensureActiveColumn()) {
            throw new DomainException('The users table could not be prepared for deactivation.');
        }
        $st = $this->conn->prepare('SELECT id, fullname, post FROM users WHERE id = ? LIMIT 1');
        $st->execute([$userId]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        if (!$u) {
            throw new DomainException('That user does not exist.');
        }
        if (!$active) {
            if ($userId === $byUserId) {
                throw new DomainException('You cannot deactivate your own account.');
            }
            if ($userId === 1) {
                throw new DomainException('The director account cannot be deactivated.');
            }
            if (strtolower((string) $u['post']) === 'admin' && $byPost !== 'admin') {
                throw new DomainException('Only an admin can deactivate an admin account.');
            }
        }
        $up = $this->conn->prepare('UPDATE users SET is_active = ?, deactivated_at = ?, deactivated_by = ? WHERE id = ?');
        $up->execute([$active ? 1 : 0, $active ? null : date('Y-m-d H:i:s'), $active ? null : $byUserId, $userId]);
        return ['fullname' => (string) $u['fullname'], 'post' => (string) $u['post']];
    }

    /** @return array{scope:string,modules:list<string>} */
    public function moduleAccess(int $userId): array
    {
        if (!$this->columnExists('access_scope') || !$this->tableExists('user_module_access')) {
            return ['scope' => 'all', 'modules' => []];
        }
        $s = $this->conn->prepare('SELECT access_scope FROM users WHERE id = ? LIMIT 1');
        $s->execute([$userId]);
        $scope = $s->fetchColumn() === 'selected' ? 'selected' : 'all';
        $s = $this->conn->prepare('SELECT module_key FROM user_module_access WHERE user_id = ? ORDER BY module_key');
        $s->execute([$userId]);
        $mods = $s->fetchAll(PDO::FETCH_COLUMN) ?: [];
        // 9 Dec 2026: a grant on a named module (e.g. hiv_care) is shown on its service (service:6 ARV): one tick per service
        if (function_exists('ms_access_service_aliases')) {
            $al = ms_access_service_aliases($this->conn);
            foreach ($mods as $m) if (isset($al[$m])) $mods[] = 'service:' . $al[$m];
            $mods = array_values(array_unique($mods));
        }
        return ['scope' => $scope, 'modules' => $mods];
    }

    /** Every live Medisoft service, plus modules that do not have a standard worklist. */
    public function moduleAccessCatalogue(array $extra): array
    {
        $out = [];
        try {
            foreach ($this->conn->query('SELECT id, service FROM services ORDER BY service ASC')->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $id = (int) ($row['id'] ?? 0); if ($id <= 0) continue;
                $out['service:' . $id] = ['label' => (string) $row['service'], 'group' => 'Medisoft services'];
            }
        } catch (Throwable $e) { error_log('[module access services] ' . $e->getMessage()); }
        // 9 Dec 2026: a named module that IS one of these services is not listed a second time (same service, see ms_access_service_aliases)
        $al = function_exists('ms_access_service_aliases') ? ms_access_service_aliases($this->conn) : [];
        foreach ($extra as $key => $item) if (!isset($out[$key]) && !(isset($al[$key]) && isset($out['service:' . $al[$key]]))) $out[$key] = $item;
        return $out;
    }

    /** Replace a user's selected-module grants. Only catalogue keys supplied by the caller are accepted. */
    public function saveModuleAccess(int $userId, string $scope, array $modules, int $byUserId, array $allowedKeys): void
    {
        if (!$this->columnExists('access_scope') || !$this->tableExists('user_module_access')) {
            throw new DomainException('Service Access database update is pending. Reload this page once.');
        }
        $scope = $scope === 'selected' ? 'selected' : 'all';
        $modules = array_values(array_unique(array_filter(array_map('strval', $modules), fn($key) => in_array($key, $allowedKeys, true))));
        $this->conn->beginTransaction();
        try {
            $s = $this->conn->prepare('UPDATE users SET access_scope = ? WHERE id = ?');
            $s->execute([$scope, $userId]);
            if ($s->rowCount() === 0) {
                $check = $this->conn->prepare('SELECT 1 FROM users WHERE id = ?'); $check->execute([$userId]);
                if (!$check->fetchColumn()) throw new DomainException('That user does not exist.');
            }
            $s = $this->conn->prepare('DELETE FROM user_module_access WHERE user_id = ?'); $s->execute([$userId]);
            if ($scope === 'selected' && $modules) {
                $s = $this->conn->prepare('INSERT INTO user_module_access (user_id, module_key, granted_by) VALUES (?,?,?)');
                foreach ($modules as $key) $s->execute([$userId, $key, $byUserId ?: null]);
            }
            $this->conn->commit();
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            throw $e;
        }
    }

    private function tableExists(string $table): bool
    {
        $s = $this->conn->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $s->execute([$table]); return (int) $s->fetchColumn() > 0;
    }

    private function columnExists(string $column): bool
    {
        static $cache = [];
        if (isset($cache[$column])) {
            return $cache[$column];
        }
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
        );
        $stmt->execute(['users', $column]);

        return $cache[$column] = (int) $stmt->fetchColumn() > 0;
    }
}
