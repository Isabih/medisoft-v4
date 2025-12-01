<?php
require_once __DIR__ . '/../../link2.php';

function dbConnect()
{
    $database = new Database();
    return $database->connect();
}

/** ========== SHARED UTILITY ========== */
function columnExists(PDO $db, string $table, string $column): bool
{
    $stmt = $db->query("SHOW COLUMNS FROM $table");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    return in_array($column, $columns, true);
}

/** ========== SUPPORTIVE CARE ========== */
function getsupportivecare($column, $client_id, string $date): string
{
    $db = dbConnect();
    try {
        if (!columnExists($db, 'labour_care_entries', $column)) {
            return '';
        }
        $sql = "SELECT $column
                  FROM labour_care_entries
                 WHERE patient_id = :client_id
                   AND DATE(created_at) = :date
                 LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([':client_id' => $client_id, ':date' => $date]);
        $value = $stmt->fetchColumn();
        return ($value !== false && trim((string)$value) !== '')
            ? htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')
            : '';
    } catch (Exception $e) {
        // error_log($e->getMessage());
        return '';
    }
}

/** ========== BABY ========== */
function getbaby($column, $client_id, string $date): string
{
    $db = dbConnect();
    try {
        if (!columnExists($db, 'labour_care_entries', $column)) {
            return '';
        }
        $sql = "SELECT $column FROM labour_care_entries
                WHERE patient_id = :client_id
                  AND DATE(created_at) = :date
                LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([':client_id' => $client_id, ':date' => $date]);
        $value = $stmt->fetchColumn();
        return ($value !== false)
            ? htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')
            : '';
    } catch (Exception $e) {
        return '';
    }
}

/** ========== WOMEN ========== */
function getwomen($column, $client_id, string $date): string
{
    return getbaby($column, $client_id, $date);
}

/** ========== MEDICATION ========== */
function getmedication($column, $client_id, string $date): string
{
    return getsupportivecare($column, $client_id, $date);
}

/** ========== SHARED DECISION-MAKING ========== */
function getshareddecision($column, $client_id, string $date): string
{
    return getsupportivecare($column, $client_id, $date);
}

/** ========== CHECKED (checkbox) ========== */
function getchecked($column, $client_id, string $date): string
{
    $db = dbConnect();
    try {
        if (!columnExists($db, 'labour_care_entries', $column)) {
            return '';
        }
        $sql = "SELECT $column FROM labour_care_entries
                WHERE patient_id = :client_id
                  AND DATE(created_at) = :date
                LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([':client_id' => $client_id, ':date' => $date]);
        $value = $stmt->fetchColumn();
        if ($value === false || $value === null) {
            return '';
        }
        $v = strtolower(trim((string)$value));
        $truthy = ['1', 'yes', 'on', 'true', 'y', 'checked'];
        return in_array($v, $truthy, true) ? 'checked' : '';
    } catch (Exception $e) {
        return '';
    }
}

/** ========== LABOUR PROGRESS ========== */
function getlabourprogress($column, $client_id, string $date): string
{
    return getsupportivecare($column, $client_id, $date);
}

function getnewborn_option(string $column, string $response, $client_id, ?string $date = null): void
{
    // Fetch a date-like value from maternity; show formatted or ___/___/_____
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
        $truthy = ['p','positive','y','yes','1','on','true','t','checked'];
        $falsy  = ['n','negative','no','0','off','false','f','unchecked'];
        if (in_array($v, $truthy, true)) return 'Y';
        if (in_array($v, $falsy,  true)) return 'N';
        return strtoupper($v); // fallback if already 'Y' or 'N'
    };

    $dbVal   = $row ? $normalize($row[$column] ?? '') : '';
    $expect  = $normalize($response);

    echo ($dbVal === $expect) ? '✅' : '☐';
}

/** ========== INPUT FIELD (underlined) ========== */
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
    $db = dbConnect();
    try {
        $sql = "SELECT `value`
                  FROM vital_sign
                 WHERE patient_id = ?
                   AND `date` = ?
                   AND service = ?
                   AND vital_id = ?
              ORDER BY vital_sign_id DESC
                 LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([$client_id, $date, $service, $vital_id]);
        $value = $stmt->fetchColumn();
        return ($value !== false && trim((string)$value) !== '')
            ? htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')
            : '___';
    } catch (Exception $e) {
        return '___';
    }
}
