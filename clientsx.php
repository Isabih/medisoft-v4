<?php
// clientsx.php frontend
include(__DIR__ . '/head.php');
include(__DIR__ . '/navbar.php');

?>
<title>.::RECORDS::.</title>
<style>
body { background-color: #f4f6f9; font-family: 'Segoe UI', sans-serif; }

/* Card */
.card-custom { background: #ffffff; border-radius: 16px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
/* Title */
.page-title { font-size: 24px; font-weight: 600; color: #1f2937; margin-bottom: 20px; }
/* Buttons */
.btn-modern { border-radius: 8px; padding: 8px 16px; font-size: 14px; transition: 0.3s; margin-right: 10px; }
.btn-primary-modern { background-color: #069; color: white; border: none; }
.btn-success-modern { background-color: #069; color: white; border: none; margin-right: 10px; }
.btn-success-modern:hover { background-color: #069; }
.btn-danger-modern { background-color: #ef4444; color: white; border: none; }
.btn-danger-modern:hover { background-color: #dc2626; }
/* Table */
.table-modern { border-radius: 12px; overflow: hidden; }
.table-modern thead { background-color: #f1f5f9; }
.table-modern th { font-weight: 600; color: #374151; }
.table-modern tbody tr:hover { background-color: #f9fafb; }
/* Patient Header */
.patient-box { background: #eef2ff; padding: 20px; border-radius: 12px; margin-bottom: 20px; }
/* Alert */
.alert-custom { padding: 12px; border-radius: 8px; margin-bottom: 15px; }
.alert-danger { background: #fee2e2; color: #991b1b; }
.alert-success { background: #dcfce7; color: #166534; }
</style>

<div class="container mt-5">
<div class="card-custom">
    <div class="page-title">Clients Records</div>

    <form method="post" class="d-flex gap-2 mb-4">
        <input type="number" name="client_id" class="form-control" placeholder="Enter Client ID" required>
        <button type="submit" class="btn-modern btn-success-modern">OK</button>
    </form>

<?php
if (isset($_POST['client_id'])) {
    $clientId = (int)$_POST['client_id'];

    // -----------------------------
    // Call the API PHP file internally
    // -----------------------------
    ob_start(); 
    $_GET['client_id'] = $clientId; 
    include(__DIR__ . '/app/api/clientsx_api.php'); // include API file
    $json = ob_get_clean(); 

    $patients = json_decode($json, true); 

    if (isset($patients['error'])) {
        echo '<p style="color:red;">' . htmlspecialchars($patients['error']) . '</p>';
    } elseif (empty($patients)) {
        echo '<p>No patient found.</p>';
    } else {
        foreach ($patients as $patient) {
            $id = $patient['patient_id'];
            echo '<b style="text-transform:uppercase;color:#000;">' . htmlspecialchars($patient['beneficiary']) .
                 ' - ' . htmlspecialchars($patient['insurance_code']) .
                 ' - #' . $id . '&nbsp;&nbsp;&nbsp;';
            echo '<a href="fiche_display_client.php?client=' . $id . '" class="btn-modern btn-primary-modern" target="_blank">PRINT FICHE DU PATIENT</a></b>';
            echo '<a href="nu1.php?client_id2=' . $id . '" class="btn-modern btn-success-modern">UPDATE</a><hr>';

            $orders = $patient['orders'] ?? [];

            echo '<table class="table table-striped table-hover table-sm table-bordered text-dark">';
            echo '<thead bgcolor="#000" style="color:#FFF;">
                    <th>Designation</th>
                    <th>Qtté</th>
                    <th>Prix U</th>
                    <th>Total</th>
                    <th>Date de consomation</th>
                    <th>Temps de saisie</th>
                    <th>User</th>
                  </thead>';

            foreach ($orders as $order) {
                $username = htmlspecialchars($order['username'] ?? '');
                foreach ($order['details'] as $d) {
                    $total = $d['quantity'] * $d['unityp'];
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($d['designation']) . '</td>';
                    echo '<td>' . $d['quantity'] . '</td>';
                    echo '<td>' . $d['unityp'] . '</td>';
                    echo '<td>' . $total . '</td>';
                    echo '<td>' . $d['date'] . '</td>';
                    echo '<td>' . $d['time'] . '</td>';
                    echo '<td>' . $username . '</td>';
                    echo '</tr>';
                }
            }
            echo '</table>';
        }
    }
}
?>

</div>
</div>

<?php include(__DIR__ . '/foot.php'); ?>