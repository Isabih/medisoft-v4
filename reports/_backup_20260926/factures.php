<?php
include __DIR__ . '/../link.php';

/* ===============================
   🚀 MONTH-BASED QUERY (FIXED)
================================ */
$sql = "
SELECT 
    o.period,
    i.insurance,
    SUM(o.quantity * o.unityp) AS total_amount
FROM orders o
LEFT JOIN patients p ON o.client_id = p.patient_id
LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
LEFT JOIN insurances i ON ip.insu_id = i.id
WHERE o.deleted = 0
GROUP BY o.period, i.insurance
ORDER BY o.period DESC
";

$res = mysqli_query($link, $sql);

if (!$res) {
    die("SQL Error: " . mysqli_error($link));
}

/* ===============================
   📦 STRUCTURE DATA
================================ */
$data = [];

while ($row = mysqli_fetch_assoc($res)) {
    $period = $row['period'];
    $insurance = $row['insurance'] ?? 'UNKNOWN';

    $data[$period][$insurance] = (float)$row['total_amount'];
}

/* ===============================
   🔧 HELPERS
================================ */
function val($data, $period, $key)
{
    return $data[$period][$key] ?? 0;
}

function cell($value, $link)
{
    return "
    <td class='text-end'>
        <a href='$link' target='_blank' class='text-decoration-none'>
            <span class='badge bg-primary-subtle text-primary fw-semibold px-3 py-2'>
                " . number_format($value) . "
            </span>
        </a>
    </td>";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Factures</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
    body {
        background: #f5f7fb;
    }

    .card {
        border-radius: 12px;
    }

    .table th {
        font-size: 13px;
    }

    .table td {
        font-size: 13px;
    }

    .badge {
        min-width: 70px;
    }
    </style>
</head>

<body>


    <div class="container-fluid">
        <!-- CARD -->
        <!-- <div class="card shadow-sm border-0 mt-4"> -->

        <div class="card-header bg-white fw-semibold d-flex justify-content-between">
            <span>📊 Monthly Insurance Summary</span>

            <!-- BACK BUTTON -->
            <button class="btn btn-outline-primary btn-sm" onclick="window.location.href='dashboard.php'">
                ← Back to Dashboard
            </button>
        </div>

        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle mb-0 text-center">

                <!-- HEADER -->
                <thead class="table-dark">
                    <tr>
                        <th rowspan="2">#</th>
                        <th rowspan="2">Month</th>
                        <th colspan="15">Insurances</th>
                        <th rowspan="2">Total</th>
                    </tr>

                    <tr class="table-light text-dark">
                        <th>MUSA</th>
                        <th>RSSB</th>
                        <th>MMI</th>
                        <th>MED</th>
                        <th>SAN</th>
                        <th>PRI</th>
                        <th>RAD</th>
                        <th>COM</th>
                        <th>IND</th>
                        <th>PRV</th>
                        <th>ALI</th>
                        <th>MIS</th>
                        <th>PRS</th>
                        <th>UBF</th>
                        <th>EDN</th>
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $i = 0;

                    foreach ($data as $period => $row) {

                        $i++;

                        // RAW VALUES
                        $musa       = val($data, $period, 'MUSA');
                        $rama       = val($data, $period, 'RSSB');
                        $mmi        = val($data, $period, 'MMI');
                        $mediplan   = val($data, $period, 'MEDIPLAN');
                        $sanlam     = val($data, $period, 'SANLAM');
                        $prime      = val($data, $period, 'PRIME');
                        $radiant    = val($data, $period, 'RADIANT');
                        $compassion = val($data, $period, 'COMPASSION');
                        $indigent   = val($data, $period, 'INDIGENT');
                        $prive      = val($data, $period, 'PRIVE');
                        $alight     = val($data, $period, 'ALIGHT/UNHCR');
                        $misur      = val($data, $period, 'UR');
                        $prisoner   = val($data, $period, 'PRISONER');
                        $ubf        = val($data, $period, 'UBF');
                        $eden       = val($data, $period, 'EDEN CARE');

                        /* ===============================
                       🎯 APPLY OLD LOGIC RULES
                    ================================ */

                        $rama *= 0.85;
                        $mmi *= 0.85;
                        $mediplan *= 0.90;
                        $sanlam *= 0.90;
                        $radiant *= 0.90;

                        /* ===============================
                       💰 TOTAL
                    ================================ */
                        $total =
                            $musa + $rama + $mmi +
                            $mediplan + $sanlam + $radiant +
                            $compassion + $indigent + $prive +
                            $alight + $misur +
                            $prisoner + $ubf + $eden;

                        echo "<tr>";

                        echo "<td>$i</td>";
                        echo "<td class='fw-semibold'>$period</td>";

                        echo cell($musa, "../vouchers.php?p=$period");
                        echo cell($rama, "../rssbinvoice.php?p=$period");
                        echo cell($mmi, "../mminvoice.php?p=$period");
                        echo cell($mediplan, "../mediplaninvoice.php?p=$period");
                        echo cell($sanlam, "../sanlaminvoice.php?p=$period");
                        echo cell($prime, "../priminvoice.php?p=$period");
                        echo cell($radiant, "../radiantinvoice.php?p=$period");
                        echo cell($compassion, "../compassinvoice.php?p=$period");
                        echo cell($indigent, "../indigentinvoice.php?p=$period");
                        echo cell($prive, "../priveinvoice.php?p=$period");
                        echo cell($alight, "../savechildreninvoice.php?p=$period");
                        echo cell($misur, "../misurinvoice.php?p=$period");
                        echo cell($prisoner, "../prisonerinvoice.php?p=$period");
                        echo cell($ubf, "../ubfinvoice.php?p=$period");
                        echo cell($eden, "../edeninvoice.php?p=$period");

                        echo "<td class='fw-bold text-end bg-light'>" . number_format($total) . "</td>";

                        echo "</tr>";
                    }
                    ?>

                </tbody>

            </table>

        </div>
        <!-- </div> -->

    </div>

</body>

</html>