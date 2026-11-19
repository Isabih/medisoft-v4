<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$preg_locations = ['Intrauterine', 'Ectopic', 'Not visualized'];
$fetal_heart_options = ['Yes', 'No'];
$placenta_locations = ['Fundal', 'Anterior', 'Posterior', 'Low-lying', 'Placenta previa'];
$fetal_presentations = ['Cephalic', 'Breech', 'Transverse', 'Oblique'];

$client_id = $_GET['client_id'] ?? '';
$db = (new Database())->connect();
$entry = [];

if ($client_id) {
    $stmt = $db->prepare("SELECT * FROM cpns WHERE client_id = :cid LIMIT 1");
    $stmt->execute([':cid' => $client_id]);
    $entry = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    if (isset($entry['fetal_heart_2'])) {
        $entry['fetal_heart_2'] = $entry['fetal_heart_2'] === 'Y' ? 'Yes' : 'No';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Ultrasound Report - Second & Third Trimester</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light p-4">

    <div class="card mx-auto" style="height:450px;">
        <div class="card-header font-weight-bold">Ultrasound Report — Second & Third Trimester</div>
        <div class="card-body overflow-auto">

            <form id="ultrasound2-form" method="POST">
                <input type="hidden" name="client_id" value="<?= htmlspecialchars($client_id) ?>">

                <div class="form-group">
                    <label>9. Pregnancy Location</label>
                    <select name="preg_location_2" class="form-control">
                        <option value="">-- Select --</option>
                        <?php
                        foreach ($preg_locations as $loc) {
                            $selected = ($entry['preg_location_2'] ?? '') === $loc ? 'selected' : '';
                            echo "<option value='$loc' $selected>$loc</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>10. Fetal Heart Activity</label>
                    <select name="fetal_heart_2" id="fetal_heart" class="form-control">
                        <option value="">-- Select --</option>
                        <?php
                        foreach ($fetal_heart_options as $opt) {
                            $selected = ($entry['fetal_heart_2'] ?? '') === $opt ? 'selected' : '';
                            echo "<option value='$opt' $selected>$opt</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group" id="fhrField" style="display: none;">
                    <label>11. If Yes, Specify FHR</label>
                    <input type="text" name="fhr_value_2" class="form-control"
                        value="<?= htmlspecialchars($entry['fhr_value_2'] ?? '') ?>" placeholder="e.g., 140 bpm">
                </div>

                <div class="form-group">
                    <label>12. Number of Fetuses</label>
                    <input type="number" name="fetuses_2" min="1" class="form-control"
                        value="<?= htmlspecialchars($entry['fetuses_2'] ?? '') ?>" placeholder="Enter number">
                </div>

                <div class="form-group">
                    <label>13. Estimated Fetal Weight</label>
                    <input type="text" name="fetal_weight" class="form-control"
                        value="<?= htmlspecialchars($entry['fetal_weight'] ?? '') ?>" placeholder="e.g., 2800 g">
                </div>

                <div class="form-group">
                    <label>14. Placental Location</label>
                    <select name="placenta_location_2" class="form-control">
                        <option value="">-- Select --</option>
                        <?php
                        foreach ($placenta_locations as $plac) {
                            $selected = ($entry['placenta_location_2'] ?? '') === $plac ? 'selected' : '';
                            echo "<option value='$plac' $selected>$plac</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>15. Amniotic Fluid Index (cm)</label>
                    <input type="number" step="0.1" name="afi" class="form-control"
                        value="<?= htmlspecialchars($entry['afi'] ?? '') ?>" placeholder="e.g., 12.5">
                </div>

                <div class="form-group">
                    <label>16. Fetal Presentation</label>
                    <select name="presentation" class="form-control">
                        <option value="">-- Select --</option>
                        <?php
                        foreach ($fetal_presentations as $pres) {
                            $selected = ($entry['presentation'] ?? '') === $pres ? 'selected' : '';
                            echo "<option value='$pres' $selected>$pres</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>17. Estimated Gestational Age</label>
                    <input type="text" name="gestational_age_2" class="form-control"
                        value="<?= htmlspecialchars($entry['gestational_age_2'] ?? '') ?>" placeholder="e.g., 32w + 4d">
                </div>

                <div class="form-group">
                    <label>18. Ultrasound Due Date (EDD)</label>
                    <input type="date" name="edd_2" class="form-control"
                        value="<?= htmlspecialchars($entry['edd_2'] ?? '') ?>">
                </div>
            </form>
        </div>
    </div>


    <script>
        function toggleFHRField() {
            const show = document.getElementById("fetal_heart").value === "Yes";
            document.getElementById("fhrField").style.display = show ? "block" : "none";
        }

        document.addEventListener("DOMContentLoaded", () => {
            toggleFHRField();

            const form = document.getElementById("ultrasound2-form");

            form.querySelectorAll("input, select").forEach(input => {
                input.addEventListener("change", () => {
                    const field = input.name;
                    const value = input.value;
                    const client_id = form.querySelector("[name='client_id']").value;

                    if (!field || !client_id) return;

                    const data = new FormData();
                    data.append('field', field);
                    data.append('value', value);
                    data.append('client_id', client_id);
                    fetch('../cpn/components/save_cpns.php', {
                        method: 'POST',
                        body: data
                    })
                        .then(res => res.json())
                        .then(response => {
                            if (!response.ok) {
                                console.error('Save failed:', response.error);
                            } else {
                                console.log(`Saved ${field}: ${value}`);
                            }
                        })
                        .catch(err => console.error('Fetch error:', err));
                });
            });

            const fetalHeartSelect = document.getElementById("fetal_heart");
            if (fetalHeartSelect) {
                fetalHeartSelect.addEventListener("change", toggleFHRField);
            }
        });
    </script>

</body>

</html>