<?php
session_start();
ini_set('memory_limit', '500M');

// === GET VALUES ===
$service = $_GET['service'] ?? null;
$p1 = $_GET['p1'] ?? date('Y-m-d');
$p2 = $_GET['p2'] ?? date('Y-m-d');

$data = [];
$error = "";

// PAGINATION SETTINGS
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1);
$start = ($page - 1) * $limit;

// HELPER FUNCTION TO SAFELY GET ARRAY VALUES
function safeValueKey($row, $key) {
    return isset($row[$key]) ? (is_array($row[$key]) ? implode(', ', $row[$key]) : $row[$key]) : '';
}

// === CALL API ONLY IF SERVICE SELECTED ===
if ($service) {
    $url = "http://localhost/hie/medisoft/app/api/reports/client_servicesx_api.php";
    $query = http_build_query([
        'service' => $service,
        'p1' => $p1,
        'p2' => $p2
    ]);
    $fullUrl = $url . "?" . $query;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $fullUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        $error = curl_error($ch);
    } else {
        $result = json_decode($response, true);
        if (!$result) {
            $error = "Invalid JSON or empty response from API";
        } elseif (isset($result['status']) && $result['status'] === false) {
            $error = $result['message'];
        } elseif (isset($result['data'])) {
            $data = $result['data'];
        } else {
            $data = $result;
        }
    }
    curl_close($ch);

    // --- FLATTEN NESTED DATA TO A SINGLE ARRAY ---
    $flatData = [];
    foreach($data as $client) {
        if(is_array($client) && isset($client[0]) && is_array($client[0])) {
            foreach($client as $entry) {
                $flatData[] = $entry;
            }
        } else {
            $flatData[] = $client;
        }
    }
} else {
    $flatData = [];
}

// PAGINATE DATA
$total = count($flatData);
$paginatedData = array_slice($flatData, $start, $limit);
$totalPages = ceil($total / $limit);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Client Services Report</title>
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <style>
        tr.clickable-row:hover { cursor: pointer; background-color: #f0f0f0; }
    </style>
</head>
<body class="p-3">

<!-- === FORM === -->
<form method="GET">
    <table class="table table-bordered">
        <tr>
            <td>
                <select class="form-control" name="service" required>
                    <option value="">Select Service...</option>
                    <?php
                    $services = [
                        1 => 'OPD ADULTS',2=>'CPN',3=>'OPTHALMOLOGY',4=>'PF',5=>'MATERNITY',
                        6=>'ARV',8=>'SURGERY',9=>'DENTISTRY',10=>'NCDs',11=>'MENTAL HEALTH',
                        12=>'BABYL',13=>'EMERGENCY',14=>'ECHOGRAPHY',15=>'PHYSIOTHERAPY'
                    ];
                    foreach($services as $key=>$val){
                        $sel = ($service == $key) ? "selected" : "";
                        echo "<option value='$key' $sel>$val</option>";
                    }
                    ?>
                </select>
            </td>

            <td>From</td>
            <td><input type="date" name="p1" class="form-control" value="<?= $p1 ?>" required></td>

            <td>To</td>
            <td><input type="date" name="p2" class="form-control" value="<?= $p2 ?>" required></td>

            <td><button class="btn btn-success">Load Report</button></td>
        </tr>
    </table>
</form>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<!-- === TABLE === -->
<div style="overflow-x:auto; max-height:500px;">
<table class="table table-bordered table-striped table-hover">
<thead class="table-dark sticky-top">
<tr>
    <th>No</th>
    <th>Client ID</th>
    <th>Beneficiary</th>
    <th>District</th>
    <th>Sector</th>
    <th>Cell</th>
    <th>Village</th>
    <th>Sex</th>
    <th>DOB</th>
    <th>Age</th>
    <th>Zone</th>
    <th>Outcome</th>
    <th>Insurance</th>
    <th>Date</th>
    <th>Service</th>
    <th>Temperature</th>
    <th>Complaints</th>
    <th>Diagnostics</th>
    <th>Medicines</th>
    <th>Exams</th>
    <th>Acts</th>
    <th>Fever History</th>
    <th>Case Type</th>
    <th>Consultant</th>
    <th>Records</th>
</tr>
</thead>
<tbody>
<?php
if(!empty($paginatedData)){
    $i = $start + 1;
    foreach($paginatedData as $row){
        $clientId = safeValueKey($row,'client_id');
        echo "<tr class='clickable-row' data-href='details.php?client_id={$clientId}'>";
        echo "<td>{$i}</td>";
        echo "<td>{$clientId}</td>";
        echo "<td>".safeValueKey($row,'beneficiary')."</td>";
        echo "<td>".safeValueKey($row,'district')."</td>";
        echo "<td>".safeValueKey($row,'sector')."</td>";
        echo "<td>".safeValueKey($row,'cell')."</td>";
        echo "<td>".safeValueKey($row,'village')."</td>";
        echo "<td>".safeValueKey($row,'sex')."</td>";
        echo "<td>".safeValueKey($row,'dob')."</td>";
        echo "<td>".safeValueKey($row,'age')."</td>";
        echo "<td>".safeValueKey($row,'zone')."</td>";
        echo "<td>".safeValueKey($row,'outcome')."</td>";
        echo "<td>".safeValueKey($row,'insurance')."</td>";
        echo "<td>".safeValueKey($row,'date')."</td>";
        echo "<td>".safeValueKey($row,'service')."</td>";
        echo "<td>".safeValueKey($row,'temperature')."</td>";
        echo "<td>".safeValueKey($row,'complaints')."</td>";
        echo "<td>".safeValueKey($row,'diagnostics')."</td>";
        echo "<td>".safeValueKey($row,'medicines')."</td>";
        echo "<td>".safeValueKey($row,'exams')."</td>";
        echo "<td>".safeValueKey($row,'acts')."</td>";
        echo "<td>".safeValueKey($row,'fever_history')."</td>";
        echo "<td>".safeValueKey($row,'case_type')."</td>";
        echo "<td>".safeValueKey($row,'consultant')."</td>";
        echo "<td>".safeValueKey($row,'records')."</td>";
        echo "</tr>";
        $i++;
    }
} elseif($service){
    echo "<tr><td colspan='25' class='text-center'>No data found</td></tr>";
}
?>
</tbody>
</table>
</div>

<!-- === PAGINATION === -->
<?php if($totalPages > 1): ?>
<nav class="mt-3">
<ul class="pagination">
<?php for($i=1; $i<=$totalPages; $i++): ?>
    <li class="page-item <?= ($i==$page)?'active':'' ?>">
        <a class="page-link"
           href="?service=<?= $service ?>&p1=<?= $p1 ?>&p2=<?= $p2 ?>&page=<?= $i ?>">
           <?= $i ?>
        </a>
    </li>
<?php endfor; ?>
</ul>
</nav>
<?php endif; ?>

<!-- Clickable row JS -->
<script>
document.addEventListener("DOMContentLoaded", function(){
    const rows = document.querySelectorAll(".clickable-row");
    rows.forEach(row => {
        row.addEventListener("click", () => {
            window.location = row.dataset.href;
        });
    });
});
</script>

</body>
</html>