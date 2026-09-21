<?php
error_reporting(E_ERROR | E_PARSE);
include(__DIR__ . '/../link.php');

// CONTROLLER: Handle form submission
$choice = $_POST['item_id'] ?? '';
$date1  = $_POST['date1'] ?? date('Y-m-d');
$date2  = $_POST['date2'] ?? date('Y-m-d');

// MODEL: Fetch lab tests
function getLabTests($link) {
    $sql = "SELECT DISTINCT act, act_id 
            FROM acts, lab_results 
            WHERE acts.act_id = lab_results.exam_id 
            AND acts.type='laboratoire' 
            ORDER BY act ASC";
    return mysqli_query($link, $sql);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Exam Reports</title>
    <style>
        .button {
            border-radius: 4px;
            background-color: #069;
            color: #fff;
            padding: 7px;
            cursor: pointer;
        }
        input, select {
            border: 1px solid #069;
            height: 28px;
            font-size: 14px;
        }
    </style>
</head>

<body>

<h3>EXAM REPORTS</h3>

<!-- FRONTEND FORM -->
<form method="POST">
    <select name="item_id" style="width:300px;">
        <option value="">Select Test</option>
        <?php
        $tests = getLabTests($link);
        while ($row = mysqli_fetch_assoc($tests)) {
            $selected = ($choice == $row['act_id']) ? 'selected' : '';
            echo "<option value='{$row['act_id']}' $selected>{$row['act']}</option>";
        }
        ?>
    </select>

    From: <input type="date" name="date1" value="<?= $date1 ?>">
    To: <input type="date" name="date2" value="<?= $date2 ?>">

    <button class="button">Load Report</button>
</form>

<hr>

<?php
// VIEW: Show report only when form submitted
if (!empty($choice)) {

    // Get facility info
    $res = mysqli_query($link, "SELECT * FROM address");
    $addr = mysqli_fetch_assoc($res);
    $ds = $addr['district'];
    $hc = $addr['hc'];

    // Get test name
    $res = mysqli_query($link, "SELECT act FROM acts WHERE act_id='$choice'");
    $test = mysqli_fetch_assoc($res)['act'];

    echo "<h2 style='text-align:center;'>
            " . strtoupper($test) . " REPORT <br>
            FROM " . date('d-m-Y', strtotime($date1)) . " 
            TO " . date('d-m-Y', strtotime($date2)) . "
          </h2>";

    echo "<p><b>" . strtoupper($ds) . " DISTRICT</b><br>
          <b>" . strtoupper($hc) . " HC</b></p>";

    echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse:collapse; width:100%; font-size:13px;'>
            <tr style='background:#ccc'>
                <th>#</th>
                <th>Name</th>
                <th>Client ID</th>
                <th>DOB</th>
                <th>Age</th>
                <th>Sex</th>
                <th>Result</th>
                <th>Result Time</th>
            </tr>";

    $i = 1;

    $sql = "SELECT lr.*, p.beneficiary, p.sex, p.age 
            FROM lab_results lr
            JOIN patients p ON p.patient_id = lr.client_id
            WHERE lr.exam_id = '$choice'
            AND lr.date BETWEEN '$date1' AND '$date2'
            ORDER BY lr.date ASC";

    $result = mysqli_query($link, $sql);

    while ($row = mysqli_fetch_assoc($result)) {

        $years = round((strtotime(date('Y-m-d')) - strtotime($row['age'])) / 31536000);

        echo "<tr>
                <td>{$i}</td>
                <td>{$row['beneficiary']}</td>
                <td>{$row['client_id']}</td>
                <td>{$row['age']}</td>
                <td>{$years}</td>
                <td>{$row['sex']}</td>
                <td>";

        // RESULT LOGIC
        if ($row['pos_neg_result'] == '1') {
            echo "<span style='color:red'>Positive</span>";
        } elseif ($row['pos_neg_result'] == '3') {
            echo "<span style='color:green'>Negative</span>";
        } else {
            echo $row['comment'] ?? $row['pos_neg_result'];
        }

        echo "</td>
              <td>{$row['time']}</td>
            </tr>";

        $i++;
    }

    echo "</table>";
}
?>

</body>
</html>