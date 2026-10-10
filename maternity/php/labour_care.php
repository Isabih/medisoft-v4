<?php
function getPatientDetails($client_id): array
{
    require_once __DIR__ . '/../../link2.php';

    $database = new Database();
    $link = $database->connect();

    $sql = "SELECT patient_id, beneficiary 
            FROM patients 
            WHERE patient_id = :client_id 
            LIMIT 1";

    $stmt = $link->prepare($sql);
    $stmt->execute([
        ':client_id' => $client_id
    ]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: [];
}
function getMaternityValue(string $column, int|string $client_id): string
{
    require_once __DIR__ . '/../../link2.php';

    $database = new Database();
    $link = $database->connect();

    // Verify column exists
    $stmt = $link->query("SHOW COLUMNS FROM maternity");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }

    $sql = "SELECT $column FROM maternity WHERE patient_id = ? LIMIT 1";
    $stmt = $link->prepare($sql);
    $stmt->execute([$client_id]);

    $value = $stmt->fetchColumn();

    return ($value !== false && $value !== null && $value !== '')
        ? htmlspecialchars($value)
        : '___';
}


function getsupportivecare($column, $client_id, $date)
{
    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is

    $database = new Database();
    $link = $database->connect();
    // verify the column exists in maternity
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
// 


// 

function getbaby(string $column, int|string $client_id, string $date): string
{
    require_once __DIR__ . '/../../link2.php';

    $database = new Database();
    $link = $database->connect();

    // Verify column
    $stmt = $link->query("SHOW COLUMNS FROM gynecology");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        return '[INVALID COLUMN]';
    }

    $sql = "SELECT $column FROM gynecology WHERE patient_id = :id LIMIT 1";
    $stmt = $link->prepare($sql);
    $stmt->execute([':id' => $client_id]);

    $value = $stmt->fetchColumn();

    return ($value !== false && $value !== null)
        ? htmlspecialchars($value)
        : '';
}
// get woman
function getwoman(string $column, int|string $client_id, string $date): string
{
    require_once __DIR__ . '/../../link2.php';

    $database = new Database();
    $link = $database->connect();

    // Verify column
    $stmt = $link->query("SHOW COLUMNS FROM surveillance");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        return '[INVALID COLUMN]';
    }

    $sql = "SELECT $column FROM surveillance WHERE patient_id = :id LIMIT 1";
    $stmt = $link->prepare($sql);
    $stmt->execute([':id' => $client_id]);

    $value = $stmt->fetchColumn();

    return ($value !== false && $value !== null)
        ? htmlspecialchars($value)
        : '';
}
// get contractions
function getcontractions(string $column, int|string $client_id, string $date = ''): ?string
{
    require_once __DIR__ . '/../../link2.php';

    $database = new Database();
    $link = $database->connect();

    // Verify column
    $stmt = $link->query("SHOW COLUMNS FROM surveillance");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        return '[INVALID COLUMN]';
    }

    $sql = "SELECT $column FROM surveillance WHERE patient_id = :id LIMIT 1";
    $stmt = $link->prepare($sql);
    $stmt->execute([':id' => $client_id]);

    $value = $stmt->fetchColumn();

    return ($value !== false && $value !== null)
        ? htmlspecialchars($value)
        : '';
}
// shared decision
function get_shared_decision_value(string $column, string $response, string $client_id): string
{
    require_once __DIR__ . '/../../link2.php';
    $database = new Database();
    $link = $database->connect();

    $stmt = $link->query("SHOW COLUMNS FROM progress_note");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        return '☐'; // safe fallback
    }

    $stmt = $link->prepare(
        "SELECT $column FROM progress_note WHERE patient_id = ? LIMIT 1"
    );
    $stmt->execute([$client_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    // return value from db not ticks
    return ($row !== false && $row[$column] !== null) ? htmlspecialchars($row[$column]) : '';
    // return ($row && $row[$column] == $response) ? $response : '';
}


function getnewborn_option($column, $response, $client_id, $date)
{ // condition for checking if skin to skin isn't null in maternity
    //if not null display emoji with check box empty else checked

    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
    $database = new Database();
    $link = $database->connect();
    // verify the column exists in maternity
    $stmt = $link->query("SHOW COLUMNS FROM newborn_details");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }
    $query = "SELECT $column FROM newborn_details WHERE patient_id = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && $row[$column] == $response) {
        echo '✅'; // Skin to skin is not null
    } else {
        echo '☐'; // Skin to skin is null
    }
}
// labor summary
function getlaborsummary($column, $response, $client_id, $date)
{ // condition for checking if skin to skin isn't null in maternity
    //if not null display emoji with check box empty else checked

    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
    $database = new Database();
    $link = $database->connect();
    // verify the column exists in maternity
    $stmt = $link->query("SHOW COLUMNS FROM maternity");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }
    $query = "SELECT $column FROM maternity WHERE patient_id = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && $row[$column] == $response) {
        echo '✅'; // Skin to skin is not null
    } else {
        echo '☐'; // Skin to skin is null
    }
}

function getinput($column, $client_id, $date)
{ // conditions for fetching input value from maternity
    //if null display empty else display the value

    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
    $database = new Database();
    $link = $database->connect();
    // verify the column exists in maternity
    $stmt = $link->query("SHOW COLUMNS FROM newborn_details");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }
    $query = "SELECT $column FROM newborn_details WHERE patient_id = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row[$column])) {
        echo '<font color="black" size=+1><u>' . htmlspecialchars($row[$column]) . '</u></font>';
    } else {
        echo '___'; // Skin to skin is null
    }
}
function getdates($column, $client_id, $date)
{
    // conditions for fetching input value from maternity
    //if null display empty else display the value

    require_once __DIR__ . '/../../link2.php'; // or wherever your Database class is
    $database = new Database();
    $link = $database->connect();
    // verify the column exists in maternity
    $stmt = $link->query("SHOW COLUMNS FROM maternity");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }
    $query = "SELECT $column FROM maternity WHERE patient_id = ? LIMIT 1";
    $stmt = $link->prepare($query);
    $stmt->execute([$client_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && !empty($row[$column])) {
        echo '<font color="black"><u>' . htmlspecialchars($row[$column]) . '</u></font>';
    } else {
        echo '___/___/_____'; // Skin to skin is null
    }
}
function mapDangerSigns(int|string $value): string
{
    $map = [
        1 => 'Postpartum Hemorrhage (PPH)',
        2 => 'Retained Placenta / membranes',
        3 => 'Genital tract trauma (lacerations, rupture, hematoma)',
        4 => 'Infection / Sepsis',
        5 => 'Hypertensive Disorders (Preeclampsia, Eclampsia)',
        6 => 'Shock',
        7 => 'Other'
    ];

    // Support multiple values: "1,3,5"
    if (str_contains((string)$value, ',')) {
        $items = explode(',', $value);
        $labels = [];

        foreach ($items as $item) {
            if (isset($map[(int)$item])) {
                $labels[] = $map[(int)$item];
            }
        }

        return implode(', ', $labels);
    }

    return $map[(int)$value] ?? '';
}


function getDangerSigns(
    string $column,
    int|string $client_id,
    string $table = 'maternity'
): void {
    require_once __DIR__ . '/../../link2.php';

    $database = new Database();
    $link = $database->connect();

    // Verify column exists
    $stmt = $link->query("SHOW COLUMNS FROM $table");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array($column, $columns)) {
        throw new Exception("Invalid column name: " . $column);
    }

    $sql = "SELECT $column FROM $table WHERE patient_id = ? LIMIT 1";
    $stmt = $link->prepare($sql);
    $stmt->execute([$client_id]);

    $value = $stmt->fetchColumn();

    $hasValue = !empty($value);

    echo 'Yes ' . ($hasValue ? '✅' : '☐');
    echo '&nbsp;&nbsp;';
    echo 'No ' . (!$hasValue ? '✅' : '☐');
    echo '&nbsp;&nbsp;';
    echo 'If yes, list: ';

    if ($hasValue) {
        echo '<u>' . htmlspecialchars(mapDangerSigns($value)) . '</u>';
    } else {
        echo '______________';
    }
}