<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Fetch saved data
$client_id = $_GET['client_id'] ?? '';
$db = (new Database())->connect();
$entry = [];

if ($client_id) {
    $stmt = $db->prepare("SELECT * FROM cpns WHERE client_id = :cid LIMIT 1");
    $stmt->execute([':cid' => $client_id]);
    $entry = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Preventive Measures Checklist</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding: 20px;
        }

        .table th,
        .table td {
            vertical-align: middle;
            text-align: center;
        }

        input[type="text"] {
            width: 100%;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="mb-0">Preventive Measures</h5>
        </div>
        <div class="card-body">
            <form id="preventiveChecklist">
                <input type="hidden" name="client_id" value="<?= htmlspecialchars($client_id) ?>">

    <div class="container">
        <div>
            <div class="card-header">
                <h5 class="mb-0">Preventive Measures</h5>
            </div>
            <div class="card-body">
                <form id="preventiveChecklist">
                    <table class="table table-bordered ">
                        <thead class="thead-light">
                            <tr>
                                <th>Number of Contacts</th>
                                <th>Iron</th>
                                <th>Mebendazole</th>
                                <th>Tetanus & Diphtheria</th>
                                <th>Calcium</th>
                                <th> Mosquito Net</th>
                                <th> Urinary Infection</th>
                                <th>RDV</th>
                                <th>Name of Health Provider</th>
                                <th>Signature</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $radios = ['r1_iron','r1_mebendazole','r1_td','r1_calcium','r1_mosquito','r1_urinary'];
                            foreach ($radios as $field) {
                                $value = $entry[$field] ?? '';
                                echo "<td>";
                                echo "<input type='radio' name='$field' value='Yes' " . ($value === 'Y' ? 'checked' : '') . "> Yes ";
                                echo "<input type='radio' name='$field' value='No' " . ($value === 'N' ? 'checked' : '') . "> No";
                                echo "</td>";
                            }
                            ?>
                            <td><input type="text" name="r1_rdv" value="<?= htmlspecialchars($entry['r1_rdv'] ?? '') ?>"></td>
                            <td><input type="text" name="r1_provider" value="<?= htmlspecialchars($entry['r1_provider'] ?? '') ?>"></td>
                            <td><input type="text" name="r1_signature" value="<?= htmlspecialchars($entry['r1_signature'] ?? '') ?>"></td>
                        </tr>
                    </tbody>
                </table>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const form = document.getElementById("preventiveChecklist");
        const client_id = form.querySelector("[name='client_id']").value;

        form.querySelectorAll("input").forEach(input => {
            input.addEventListener("change", () => {
                const field = input.name;
                const value = input.type === 'radio' ? form.querySelector(`input[name='${field}']:checked`)?.value : input.value;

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
