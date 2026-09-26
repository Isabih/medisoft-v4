<?php
error_reporting(1 | 0);
ini_set('display_errors', '1');

$db = (new Database())->connect();
$rows = $db->query("SELECT * FROM maternity ORDER BY id DESC LIMIT 55")->fetchAll();

$maternity = $db->prepare("SELECT * FROM maternity WHERE patient_id = :pid ORDER BY id DESC LIMIT 1");
$maternity->execute([':pid' => $patient_id]);
$maternity = $maternity->fetch(PDO::FETCH_ASSOC);

$services = [];
$selectedService = $_GET['service'] ?? '';

$stmt = $db->query("SELECT id, service FROM services ORDER BY service ASC");
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>

<body>
    <div class="container-fluid py-4">
        <!-- Hidden current entry id (set after first insert) -->
        <!-- <input type="text" name="" id=""> -->
        <input type="hidden" id="entry_id" value="<?= htmlspecialchars($maternity['id'] ?? '') ?>">

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>Patients status</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Patient status</label>
                        <select class="form-control autosave" data-field="patient_status">
                            <option value="">-- Select --</option>
                            <option value="1" <?= ($labor['patient_status'] ?? '') == '1' ? 'selected' : '' ?>>Discharge
                            </option>
                            <option value="2" <?= ($labor['patient_status'] ?? '') == '2' ? 'selected' : '' ?>>Following
                            </option>
                            <option value="3" <?= ($labor['patient_status'] ?? '') == '3' ? 'selected' : '' ?>>On
                                Antiretrovirals</option>
                            <option value="4" <?= ($labor['patient_status'] ?? '') == '4' ? 'selected' : '' ?>>Patient
                                Cured</option>
                            <option value="5" <?= ($labor['patient_status'] ?? '') == '5' ? 'selected' : '' ?>>Patient
                                Defaulted</option>
                            <option value="6" <?= ($labor['patient_status'] ?? '') == '6' ? 'selected' : '' ?>>Patient
                                Dead</option>
                            <option value="7" <?= ($labor['patient_status'] ?? '') == '7' ? 'selected' : '' ?>>Patient
                                Transfered out</option>
                        </select>
                        <!-- <input type="text" class="form-control autosave" name="patient" data-field="patient_status" -->
                        <!-- value="<?= htmlspecialchars($maternity['patient_status'] ?? '') ?>" /> -->
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Hospitalization days</label>
                        <input type="number" class="form-control autosave" name="hospital_days"
                            data-field="hospitalization_days"
                            value="<?= htmlspecialchars($maternity['hospitalization_days'] ?? '') ?>" />
                    </div>
                </div>
            </div>

            <div class="card-body">
                <div class="row g-3">
                    <?php
					// If DB has a date, use it. Otherwise use today's date in Africa/Kigali timezone.
					if (!empty($maternity['discharge_date'])) {
						$dischargeDate = $maternity['discharge_date'];
					} else {
						$tz = new DateTimeZone('Africa/Kigali');
						$dischargeDate = (new DateTime('now', $tz))->format('Y-m-d');
					}
					?>
                    <div class="col-md-6">
                        <label class="form-label">Discharge date</label>
                        <input type="date" class="form-control autosave" name="date_discharge"
                            data-field="discharge_date" value="<?= htmlspecialchars($dischargeDate) ?>" />
                        <p>Africa/Kigali</p>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Clinical summary</label>
                        <textarea class="form-control autosave" rows="5" name="clinical_summary"
                            data-field="clinical_summary"><?= htmlspecialchars($maternity['clinical_summary'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Discharging services</label>
                        <select class="form-control autosave" name="discharge_services"
                            data-field="discharging_services">
                            <option value="">-- Select Service --</option>
                            <?php foreach ($services as $service): ?>
                            <option value="<?= $service['id'] ?>"
                                <?= $selectedService == $service['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($service['service']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span>Add a comment</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Comment</label>
                        <textarea class="form-control autosave" rows="5" name="comment"
                            data-field="comment"><?= htmlspecialchars($maternity['comment'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6"></div>
                    <div class="col-md-2">
                        <button id="btnDischarge" class="btn btn-warning mt-4">
                            Discharge Patient
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
    document.getElementById("btnDischarge").addEventListener("click", function() {

        if (!confirm("Are you sure you want to discharge this patient?")) return;

        let client = "<?= $client_id ?>";
        let date = "<?= $date ?>";

        if (!client || !date) {
            alert("Client or date missing!");
            return;
        }

        fetch("../app/api/maternity/discharge_update.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: `client=${client}&date=${date}`
            })
            .then(r => r.json())
            .then(res => {
                if (res.status === "success") {
                    window.location.href = "../maternity/maternity.php?service=5";
                } else {
                    alert("Failed to discharge: " + res.message);
                }
            })
            .catch(() => alert("Error connecting to server"));
    });
    </script>

</body>

</html>