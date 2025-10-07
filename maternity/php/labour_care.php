
<?php
/** ========== SUPPORTIVE CARE ========== */
function getsupportivecare(int|string $column, int|string $client_id, string $date): string
{
    require_once __DIR__ . '/../../link2.php';

    $database = new Database();
    $link = $database->connect();

    try {
        // Verify the column exists in  labour_care_entries
        $stmt = $link->query("SHOW COLUMNS FROM  labour_care_entries");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array($column, $columns, true)) {
            throw new Exception("Invalid column name: " . $column);
        }

        // ✅ Match on DATE(created_at) so a Y-m-d string works
        $sql = "SELECT $column
                FROM  labour_care_entries
                WHERE patient_id = :client_id
                  AND DATE(created_at) = :date
                LIMIT 1";

        $stmt = $link->prepare($sql);
        $stmt->execute([
            ':client_id' => $client_id,
            ':date' => $date,        // e.g. '2025-09-30'
        ]);

        $value = $stmt->fetchColumn();
        return $value !== false && $value !== null && trim($value) !== ''
            ? htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8')
            : '';
    } catch (Exception $e) {
        // You may want to error_log($e->getMessage());
        return '';
    }
}
/** ========== BABY ========== */
function getbaby(int|string $column, int|string $client_id, string $date): string
{
    require_once __DIR__ . '/../../link2.php';

    $database = new Database();
    $link = $database->connect();
    try {
        // verify the column exists in  labour_care_entries
        $stmt = $link->query("SHOW COLUMNS FROM  labour_care_entries");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array($column, $columns)) {
            throw new Exception("Invalid column name: " . $column);
        }

        // ✅ Prepare query (adjust table name to yours, e.g. labour_care, baby_monitoring…)
        $sql = "SELECT $column FROM  labour_care_entries WHERE patient_id = :client_id AND DATE(created_at) = :date LIMIT 1";

        $stmt = $link->prepare($sql);
        $stmt->execute([
            ':client_id' => $client_id,
            ':date' => $date
        ]);

        $value = $stmt->fetchColumn();

        return $value !== false ? htmlspecialchars($value) : '';
    } catch (Exception $e) {
        return ''; // You might log $e->getMessage() for debugging
    }
}
/** ========== WOMEN ========== */
function getwomen(int|string $column, int|string $client_id, string $date): string
{
    require_once __DIR__ . '/../../link2.php';

    $database = new Database();
    $link = $database->connect();
    try {
        // verify the column exists in  labour_care_entries
        $stmt = $link->query("SHOW COLUMNS FROM  labour_care_entries");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array($column, $columns)) {
            throw new Exception("Invalid column name: " . $column);
        }

        // ✅ Prepare query (adjust table name to yours, e.g. labour_care, baby_monitoring…)
        $sql = "SELECT $column FROM  labour_care_entries WHERE patient_id = :client_id AND DATE(created_at) = :date LIMIT 1";

        $stmt = $link->prepare($sql);
        $stmt->execute([
            ':client_id' => $client_id,
            ':date' => $date
        ]);

        $value = $stmt->fetchColumn();

        return $value !== false ? htmlspecialchars($value) : '';
    } catch (Exception $e) {
        return ''; // You might log $e->getMessage() for debugging
    }
}
/** ========== MEDICATION ========== */
function getmedication(string $column, $client_id, string $date): string
{
    require_once __DIR__ . '/../../link2.php';
    $db = (new Database())->connect();

    try {
        // Verify the column exists to prevent SQL injection on column name
        $cols = $db->query("SHOW COLUMNS FROM  labour_care_entries")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array($column, $cols, true)) {
            throw new Exception("Invalid column: " . $column);
        }

        $sql = "SELECT $column
                  FROM  labour_care_entries
                 WHERE patient_id = :client_id
                   AND DATE(created_at) = :date
                 LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':client_id' => $client_id,
            ':date' => $date,
        ]);

        $value = $stmt->fetchColumn();
        return ($value !== false && $value !== null && trim((string) $value) !== '')
            ? htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8')
            : '';
    } catch (Exception $e) {
        // error_log($e->getMessage());
        return '';
    }
}
/** ========== SHARED DECISION-MAKING ========== */
function getshareddecision(string $column, $client_id, string $date): string
{
    require_once __DIR__ . '/../../link2.php';
    $db = (new Database())->connect();

    try {
        // Validate column name
        $cols = $db->query("SHOW COLUMNS FROM  labour_care_entries")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array($column, $cols, true)) {
            throw new Exception("Invalid column: " . $column);
        }

        $sql = "SELECT $column
                  FROM  labour_care_entries
                 WHERE patient_id = :client_id
                   AND DATE(created_at) = :date
                 LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':client_id' => $client_id,
            ':date' => $date,
        ]);

        $value = $stmt->fetchColumn();
        return ($value !== false && $value !== null && trim((string) $value) !== '')
            ? htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8')
            : '';
    } catch (Exception $e) {
        return '';
    }
}

function getchecked(int|string $column, int|string $client_id, string $date): string
{
    require_once __DIR__ . '/../../link2.php';

    $database = new Database();
    $link = $database->connect();

    try {
        // Verify the column exists in labour_care_entries
        $stmt = $link->query("SHOW COLUMNS FROM labour_care_entries");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array($column, $columns, true)) {
            throw new Exception("Invalid column name: " . $column);
        }

        // Same filter logic (DATE(created_at))
        $sql = "SELECT $column
                FROM labour_care_entries
                WHERE patient_id = :client_id
                  AND DATE(created_at) = :date
                LIMIT 1";

        $stmt = $link->prepare($sql);
        $stmt->execute([
            ':client_id' => $client_id,
            ':date'      => $date, // 'YYYY-MM-DD'
        ]);

        $value = $stmt->fetchColumn();
        if ($value === false || $value === null) {
            return '';
        }

        $v = strtolower(trim((string)$value));
        // Consider common truthy forms; DB often stores 1/NULL
        $truthy = ['1', 'yes', 'on', 'true', 'y', 'checked'];

        return ($v !== '' && in_array($v, $truthy, true)) ? 'checked' : '';
    } catch (Exception $e) {
        // error_log($e->getMessage());
        return '';
    }
}
function getlabourprogress(string $column, $client_id, string $date): string
{
    require_once __DIR__ . '/../../link2.php';
    $db = (new Database())->connect();

    try {
        $cols = $db->query("SHOW COLUMNS FROM  labour_care_entries")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array($column, $cols, true)) {
            throw new Exception("Invalid column: " . $column);
        }

        $sql = "SELECT $column
                  FROM  labour_care_entries
                 WHERE patient_id = :client_id
                   AND DATE(created_at) = :date
                 LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':client_id' => $client_id,
            ':date' => $date,
        ]);

        $value = $stmt->fetchColumn();
        return ($value !== false && $value !== null && trim((string) $value) !== '')
            ? htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8')
            : '';
    } catch (Exception $e) {
        return '';
    }
}

function getnewborn_option(string $column, string $response, $client_id, ?string $date = null): void
{
    require_once __DIR__ . '/../../link2.php';
    $database = new Database();
    $link = $database->connect();

    // Whitelist column
    $cols = $link->query("SHOW COLUMNS FROM labour_care_entries")
                 ->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array($column, $cols, true)) {
        echo '☐';
        return;
    }

    // Build query: by day (DATE(created_at)) if a date is provided; otherwise latest row
    if (!empty($date)) {
        $sql  = "SELECT $column
                 FROM labour_care_entries
                 WHERE patient_id = ?
                   AND DATE(created_at) = ?
                 ORDER BY created_at DESC
                 LIMIT 1";
        $args = [$client_id, $date];          // $date must be 'YYYY-MM-DD'
    } else {
        $sql  = "SELECT $column
                 FROM labour_care_entries
                 WHERE patient_id = ?
                 ORDER BY created_at DESC
                 LIMIT 1";
        $args = [$client_id];
    }

    $stmt = $link->prepare($sql);
    $stmt->execute($args);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Normalize values: accept Y/N, yes/no, 1/0, on/off, true/false
    $normalize = function ($v): string {
        $v = strtolower(trim((string)$v));
        $truthy = ['y','yes','1','on','true','t','checked'];
        $falsy  = ['n','no','0','off','false','f',''];
        if (in_array($v, $truthy, true)) return 'Y';
        if (in_array($v, $falsy,  true)) return 'N';
        return strtoupper($v); // fallback if already 'Y' or 'N'
    };

    $dbVal   = $row ? $normalize($row[$column] ?? '') : '';
    $expect  = $normalize($response);

    echo ($dbVal === $expect) ? '✅' : '☐';
}

function getinput($column, $client_id, $date)
{   // Fetch a value from labour_care_entries; if empty show "___"
    require_once __DIR__ . '/../../link2.php';
    $database = new Database();
    $link = $database->connect();

    // Whitelist column
    $stmt = $link->query("SHOW COLUMNS FROM labour_care_entries");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array($column, $columns, true)) {
        // If invalid column, render empty placeholder (or throw if you prefer)
        echo '___';
        return;
    }

    // If $date is provided (YYYY-MM-DD), match by day; else take latest row
    if (!empty($date)) {
        $query = "SELECT {$column}
                  FROM labour_care_entries
                  WHERE patient_id = ?
                    AND DATE(created_at) = ?
                  ORDER BY created_at DESC
                  LIMIT 1";
        $args = [$client_id, $date];
    } else {
        $query = "SELECT {$column}
                  FROM labour_care_entries
                  WHERE patient_id = ?
                  ORDER BY created_at DESC
                  LIMIT 1";
        $args = [$client_id];
    }

    $stmt = $link->prepare($query);
    $stmt->execute($args);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $val = $row[$column] ?? '';
    if (isset($val)) {
        $val = trim((string)$val);
    }

    if ($row && $val !== '') {
        echo '<font color="black" size="+1"><u><b>' . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . '</b></u></font>';
    } else {
        echo '___';
    }
}

function getdates($column, $client_id, $date)
{
    // Fetch a date-like value from labour_care_entries; show formatted or ___/___/_____
    require_once __DIR__ . '/../../link2.php';
    $database = new Database();
    $link = $database->connect();

    // Whitelist column
    $stmt = $link->query("SHOW COLUMNS FROM labour_care_entries");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array($column, $columns, true)) {
        echo '___/___/_____';
        return;
    }

    // Query: by day if $date given (YYYY-MM-DD), else latest row
    if (!empty($date)) {
        $query = "SELECT {$column}
                  FROM labour_care_entries
                  WHERE patient_id = ?
                    AND DATE(created_at) = ?
                  ORDER BY created_at DESC
                  LIMIT 1";
        $args = [$client_id, $date];
    } else {
        $query = "SELECT {$column}
                  FROM labour_care_entries
                  WHERE patient_id = ?
                  ORDER BY created_at DESC
                  LIMIT 1";
        $args = [$client_id];
    }

    $stmt = $link->prepare($query);
    $stmt->execute($args);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $val = $row[$column] ?? '';
    $val = is_string($val) ? trim($val) : (string)$val;

    if ($row && $val !== '') {
        // Try to format to DD/MM/YYYY if it parses as a date/datetime
        $ts = strtotime($val);
        $out = $ts ? date('d/m/Y', $ts) : $val;
        echo '<font color="black"><u>' . htmlspecialchars($out, ENT_QUOTES, 'UTF-8') . '</u></font>';
    } else {
        echo '___/___/_____';
    }
}


function gettime($column, $client_id, $date)
{
    // Fetch a time-like value; show formatted HH:MM or ___:___
    require_once __DIR__ . '/../../link2.php';
    $database = new Database();
    $link = $database->connect();

    // Whitelist column
    $stmt = $link->query("SHOW COLUMNS FROM labour_care_entries");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array($column, $columns, true)) {
        echo '___:___';
        return;
    }

    // Query by day if $date given (YYYY-MM-DD); else latest row
    if (!empty($date)) {
        $query = "SELECT {$column}
                  FROM labour_care_entries
                  WHERE patient_id = ?
                    AND DATE(created_at) = ?
                  ORDER BY created_at DESC
                  LIMIT 1";
        $args = [$client_id, $date];
    } else {
        $query = "SELECT {$column}
                  FROM labour_care_entries
                  WHERE patient_id = ?
                  ORDER BY created_at DESC
                  LIMIT 1";
        $args = [$client_id];
    }

    $stmt = $link->prepare($query);
    $stmt->execute($args);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $val = $row[$column] ?? '';
    $val = is_string($val) ? trim($val) : (string)$val;

    if ($row && $val !== '') {
        // Try to format to HH:MM (24h). If parse fails, show raw safely.
        $ts  = strtotime($val);
        $out = $ts ? date('H:i', $ts) : $val;
        echo '<font color="black"><u>' . htmlspecialchars($out, ENT_QUOTES, 'UTF-8') . '</u></font>';
    } else {
        echo '___:___';
    }
}

function getvital($vital_id, $client_id, $date, $service)
{
    require_once __DIR__ . '/../../link2.php';
    $database = new Database();
    $pdo = $database->connect();

    $sql = "SELECT `value`
            FROM vital_sign
            WHERE patient_id = ?
              AND `date`     = ?
              AND service    = ?
              AND vital_id   = ?
            ORDER BY vital_sign_id DESC
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $ok = $stmt->execute([$client_id, $date, $service, $vital_id]);

    if (!$ok) {
        error_log("Query failed: " . implode(" | ", $stmt->errorInfo()));
        return 'ERR';
    }

    $value = $stmt->fetchColumn();

    // Debug
    if ($value === false) {
        error_log("No vital found for patient_id=$client_id, date=$date, service=$service, vital_id=$vital_id");
    } else {
        error_log("Vital found: $value (patient_id=$client_id, vital_id=$vital_id)");
    }

    return ($value !== false && $value !== null && trim($value) !== '')
        ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
        : '___';
}
