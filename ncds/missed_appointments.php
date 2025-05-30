<?php
require '../link.php';

$stmt = $dbh->query("SELECT a.app_date, p.beneficiary, a.comorbidity FROM appointement a JOIN patients p ON a.client_id = p.patient_id 
    WHERE a.app_date < CURDATE() AND a.deleted = 0 ORDER BY a.app_date DESC");
$rows = $stmt->fetchAll();

$comorbidity_names = [
    1 => 'Asthma',
    2 => 'Diabetes',
    3 => 'Hypertension'
];

if (!$rows) {
    echo "<p>No missed appointments.</p>";
} else {
    echo "<div style='max-height: 250px; overflow-y: auto;'>";
    echo "<table class='table table-bordered'><thead><tr><th>Patient</th><th>Date</th><th>Comorbidity</th></tr></thead><tbody>";
    foreach ($rows as $r) {
        $comorbidity_text = $comorbidity_names[$r['comorbidity']] ?? 'None';
        echo "<tr><td>{$r['beneficiary']}</td><td>{$r['app_date']}</td><td>{$comorbidity_text}</td></tr>";
    }
    echo "</tbody></table>";
    echo "</div>";
}
<<<<<<< HEAD

=======
>>>>>>> b41d3b5c6d5b190507638183ff47913e9de06e27
