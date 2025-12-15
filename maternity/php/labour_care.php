<?php
<<<<<<< HEAD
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
=======

function getsupportivecare($column, $client_id, $date)
{
    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is

    $database = new Database();
    $link = $database->connect();
    // verify the column exists in maternal_records
    $stmt = $link->query("SHOW COLUMNS FROM maternal_records");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }

    $query = "SELECT $column FROM maternal_records WHERE client_id = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row[$column] : '';
}


function getbaby(int|string $column, int|string $client_id, string $date): string
{
    require_once __DIR__ . '/../../link2.php';

    $database = new Database();
    $link = $database->connect();
    try {
        // verify the column exists in maternal_records
        $stmt = $link->query("SHOW COLUMNS FROM maternal_records");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array($column, $columns)) {
            throw new Exception("Invalid column name: " . $column);
        }

        // ✅ Prepare query (adjust table name to yours, e.g. labour_care, baby_monitoring…)
        $sql = "SELECT $column FROM maternal_records WHERE client_id = :client_id LIMIT 1";

        $stmt = $link->prepare($sql);
        $stmt->execute([
            ':client_id' => $client_id
        ]);

        $value = $stmt->fetchColumn();

        return $value !== false ? htmlspecialchars($value) : '';
    } catch (Exception $e) {
        return ''; // You might log $e->getMessage() for debugging
    }
}

function getnewborn_option($column,$response,$client_id, $date)
{ // condition for checking if skin to skin isn't null in maternal_records
//if not null display emoji with check box empty else checked

    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
    $database = new Database();
    $link = $database->connect();
    // verify the column exists in maternal_records
    $stmt = $link->query("SHOW COLUMNS FROM maternal_records");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }  
    $query = "SELECT $column FROM maternal_records WHERE client_id = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && $row[$column] == $response) {
        echo '✅'; // Skin to skin is not null
    }else {
        echo '☐'; // Skin to skin is null
    } 


}

function getinput($column,$client_id, $date)
{ // conditions for fetching input value from maternal_records
//if null display empty else display the value

    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
    $database = new Database();
    $link = $database->connect();
    // verify the column exists in maternal_records
    $stmt = $link->query("SHOW COLUMNS FROM maternal_records");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }  
    $query = "SELECT $column FROM maternal_records WHERE client_id = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row[$column])) {
        echo '<font color="black" size=+1><u>'.htmlspecialchars($row[$column]).'</u></font>'; 
    }else {   
        echo '___'; // Skin to skin is null
    }   
}
function getdates($column,$client_id, $date)
{ 
    // conditions for fetching input value from maternal_records
    //if null display empty else display the value

    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
    $database = new Database();
    $link = $database->connect();
    // verify the column exists in maternal_records
    $stmt = $link->query("SHOW COLUMNS FROM maternal_records");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }  
    $query = "SELECT $column FROM maternal_records WHERE client_id = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row[$column])) {
        echo '<font color="black"><u>'.htmlspecialchars($row[$column]).'</u></font>'; 
    }else {   
        echo '___/___/_____'; // Skin to skin is null
    }   
}
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
