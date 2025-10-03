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

/** ========== NEWBORN OPTION (☐ / ✅) ========== */
function getnewborn_option($column, $response, $client_id, $date)
{
    $db = dbConnect();
    try {
        if (!columnExists($db, 'labour_care_entries', $column)) {
            echo '☐';
            return;
        }
        $sql = "SELECT $column FROM labour_care_entries
                WHERE patient_id = ?
                  AND DATE(created_at) = ?
                LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([$client_id, $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo ($row && isset($row[$column]) && $row[$column] == $response) ? '✅' : '☐';
    } catch (Exception $e) {
        echo '☐';
    }
}

/** ========== INPUT FIELD (underlined) ========== */
function getinput($column, $client_id, $date)
{
    $db = dbConnect();
    try {
        if (!columnExists($db, 'labour_care_entries', $column)) {
            echo '___';
            return;
        }
        $sql = "SELECT $column FROM labour_care_entries
                WHERE patient_id = ? AND DATE(created_at) = ? LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([$client_id, $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row[$column])) {
            echo '<font color="black" size=+1><u>' . htmlspecialchars($row[$column]) . '</u></font>';
        } else {
            echo '___';
        }
    } catch (Exception $e) {
        echo '___';
    }
}

/** ========== DATE FIELD (___/___/_____) ========== */
function getdates($column, $client_id, $date)
{
    $db = dbConnect();
    try {
        if (!columnExists($db, 'labour_care_entries', $column)) {
            echo '___/___/_____';
            return;
        }
        $sql = "SELECT $column FROM labour_care_entries
                WHERE patient_id = ? AND DATE(created_at) = ? LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([$client_id, $date]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row[$column])) {
            echo '<font color="black"><u>' . htmlspecialchars($row[$column]) . '</u></font>';
        } else {
            echo '___/___/_____';
        }
    } catch (Exception $e) {
        echo '___/___/_____';
    }
}

/** ========== TIME FIELD (___/___/_____) ========== */
function gettime($column, $client_id, $date)
{
    return getdates($column, $client_id, $date);
}

/** ========== VITAL SIGNS ========== */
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
