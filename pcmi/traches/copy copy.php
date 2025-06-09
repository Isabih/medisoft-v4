<?php
// Sample array (Replace this with your actual fetched data)
$data = array(
    "client_id" => 2181,
    "district" => 21,
    "section" => "0023",
    "sector" => 212,
    "cellule" => 2121,
    "nida" => "1194680006304031",
    "insurance" => "MUSA",
    "insurance_code" => "1194680006304031",
    "num_affiliation" => 0,
    "categorie" => 3,
    "famille" => "",
    "chef" => "Cyprien Hakizamwami",
    "beneficiary" => "Jean Niyitegeka",
    "serie" => "",
    "adherent" => "",
    "department_aff" => "HD",
    "age" => "1997-01-01",
    "sex" => "M",
    "tel" => "",
    "police" => "",
    "date" => "2024-03-24",
    "mois" => "March-2024",
    "time" => "2024-03-24 08:52:40",
    "user" => "MUJAWAMALIYA Jeanne",
    "village" => 212103,
    "cache" => 0,
    "prisoner" => "",
    "disability" => "no",
    "online" => 0
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Information</title>
    <style>
        table {
            width: 50%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid black;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        td {
            background-color: #fafafa;
        }
    </style>
</head>
<body>

    <h2>Patient Details</h2>

    <table>
        <tbody>
            <?php foreach ($data as $key => $value): ?>
                <tr>
                    <th><?php echo htmlspecialchars(ucwords(str_replace("_", " ", $key))); ?></th>
                    <td><?php echo htmlspecialchars($value ?: 'N/A'); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</body>
</html>
