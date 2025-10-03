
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

function getnewborn_option($column, $response, $client_id, $date)
{ // condition for checking if skin to skin isn't null in  labour_care_entries
    //if not null display emoji with check box empty else checked

    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
    $database = new Database();
    $link = $database->connect();
    // verify the column exists in  labour_care_entries
    $stmt = $link->query("SHOW COLUMNS FROM labour_care_entries");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }
    $query = "SELECT $column FROM labour_care_entries WHERE patient_id = ? AND created_at = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id, $date]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && $row[$column] == $response) {
        echo '✅'; // Skin to skin is not null
    } else {
        echo '☐'; // Skin to skin is null
    }
}

function getinput($column, $client_id, $date)
{ // conditions for fetching input value from  labour_care_entries
    //if null display empty else display the value

    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
    $database = new Database();
    $link = $database->connect();
    // verify the column exists in  labour_care_entries
    $stmt = $link->query("SHOW COLUMNS FROM labour_care_entries");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }
    $query = "SELECT $column FROM labour_care_entries WHERE patient_id = ? AND created_at = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id, $date]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row[$column])) {
        echo '<font color="black" size=+1><u>' . htmlspecialchars($row[$column]) . '</u></font>';
    } else {
        echo '___'; // Skin to skin is null
    }
}
function getdates($column, $client_id, $date)
{
    // conditions for fetching input value from  labour_care_entries
    //if null display empty else display the value

    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
    $database = new Database();
    $link = $database->connect();
    // verify the column exists in  labour_care_entries
    $stmt = $link->query("SHOW COLUMNS FROM labour_care_entries");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }
    $query = "SELECT $column FROM labour_care_entries WHERE patient_id = ? AND created_at = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id, $date]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row[$column])) {
        echo '<font color="black"><u>' . htmlspecialchars($row[$column]) . '</u></font>';
    } else {
        echo '___/___/_____'; // Skin to skin is null
    }
}

function gettime($column, $client_id, $date)
{
    // conditions for fetching input value from  labour_care_entries
    //if null display empty else display the value

    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
    $database = new Database();
    $link = $database->connect();
    // verify the column exists in  labour_care_entries
    $stmt = $link->query("SHOW COLUMNS FROM labour_care_entries");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }
    $query = "SELECT $column FROM labour_care_entries WHERE patient_id = ? AND created_at = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id, $date]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row[$column])) {
        echo '<font color="black"><u>' . htmlspecialchars($row[$column]) . '</u></font>';
    } else {
        echo '___/___/_____'; // Skin to skin is null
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
