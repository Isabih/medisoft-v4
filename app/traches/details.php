<?php
if (isset($_GET['patient_id']) && isset($_GET['date'])) {
    $patient_id = htmlspecialchars($_GET['patient_id']);
    $date = htmlspecialchars($_GET['date']);
    echo "<h3>Patient ID: $patient_id</h3>";
    echo "<h3>Registration Date: $date</h3>";
} else {
    echo "<div class='alert alert-danger'>Invalid request.</div>";
}
?>
