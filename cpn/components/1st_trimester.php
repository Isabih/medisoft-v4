<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);


// Dropdown options
$preg_locations = ['Intrauterine', 'Ectopic', 'Not visualized'];
$fetal_heart_options = ['Yes', 'No'];
$entry['fetal_heart'] = 'Yes';
$placenta_locations = ['Fundal', 'Anterior', 'Posterior', 'Low-lying', 'Placenta previa'];

$client_id = $_GET['client_id'] ?? ''; 
$db = (new Database())->connect();

$entry = [];
if ($client_id) {
    $stmt = $db->prepare("SELECT * FROM cpns WHERE client_id = :cid LIMIT 1");
    $stmt->execute([':cid' => $client_id]);
    $entry = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

if (!empty($entry['fetal_heart'])) {
    $entry['fetal_heart'] = $entry['fetal_heart'] === 'Y' ? 'Yes' : 'No';
}

}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Ultrasound Report — First Trimester</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f4f4;
            font-family: Arial, sans-serif;
            font-size: 0.8rem;
            color: #333;
            padding: 20px;
        }

        .card {
            border-radius: 1rem;
            background-color: #ffffff;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.1);
            padding: 15px 20px;
            margin: auto;
            height: 500px;
            display: flex;
            flex-direction: column;
        }

        .card-header {
            background-color: #e0e0e0;
            border-radius: 0.5rem;
            padding: 8px 15px;
            font-weight: 600;
            color: #333;
            text-align: center;
        }

        .scroll-section {
            overflow-y: auto;
            flex-grow: 1;
            padding-right: 5px;
        }

        .form-group {
            margin-bottom: 10px;
        }

        label {
            font-weight: 500;
        }
    </style>
</head>

<body>

    <div class="card">
        <div class="card-header">Ultrasound Report — First Trimester</div>
        <div class="scroll-section">
            <form id="ultrasound-form" method="POST">
                <input type="hidden" name="client_id" id="client_id" value="<?= htmlspecialchars($client_id) ?>">


                <div class="form-group">
                    <label>1. Pregnancy Location</label>
                    <select name="preg_location" class="form-control">
                        <option value="">-- Select --</option>
                        <?php
                        foreach ($preg_locations as $loc) {
                            $selected = ($entry['preg_location'] ?? '') === $loc ? 'selected' : '';
                            echo "<option value='$loc' $selected>$loc</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>2. Fetal Heart Activity</label>
                    <select name="fetal_heart" class="form-control">
                        <option value="">-- Select --</option>
                        <?php
                        foreach ($fetal_heart_options as $opt) {
                            $selected = ($entry['fetal_heart'] ?? '') === $opt ? 'selected' : '';
                            echo "<option value='$opt' $selected>$opt</option>";
                        }
                        ?>
                    </select>
                </div>


                <div class="form-group" id="fhrField" style="display:none;">
                    <label>3. If Yes, Specify FHR</label>
                    <input type="text" name="fhr_value" class="form-control"
                        value="<?= htmlspecialchars($entry['fhr_value'] ?? '') ?>" placeholder="e.g., 140 bpm">
                </div>

                <div class="form-group">
                    <label>4. Number of Fetuses</label>
                    <input type="number" name="fetuses" min="1" class="form-control"
                        value="<?= htmlspecialchars($entry['fetuses'] ?? '') ?>" placeholder="Enter number">
                </div>

                <div class="form-group">
                    <label>5. Placental Location</label>
                    <select name="placenta_location" class="form-control">
                        <option value="">-- Select --</option>
                        <?php
                        foreach ($placenta_locations as $plac) {
                            $selected = ($entry['placenta_location'] ?? '') === $plac ? 'selected' : '';
                            echo "<option value='$plac' $selected>$plac</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>6. Crown Rump Length (mm)</label>
                    <input type="number" step="0.1" name="crl" class="form-control"
                        value="<?= htmlspecialchars($entry['crl'] ?? '') ?>" placeholder="Enter CRL">
                </div>

                <div class="form-group">
                    <label>7. Estimated Gestational Age</label>
                    <input type="text" name="gestational_age" class="form-control"
                        value="<?= htmlspecialchars($entry['gestational_age'] ?? '') ?>" placeholder="e.g., 12w + 3d">
                </div>

                <div class="form-group">
                    <label>8. Ultrasound Due Date (EDD)</label>
                    <input type="date" name="edd" class="form-control"
                        value="<?= htmlspecialchars($entry['edd'] ?? '') ?>">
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
            toggleFHRField(); // Initial toggle

            const form = document.getElementById("ultrasound-form");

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
        });
    </script>

</body>

</html>