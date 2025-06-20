<?php
// diabetes-table.php
session_start();
include '../link.php';
?>
<table style="width:99%" border="1" class="table table-bordered table-sm bg-white">
        <tr>
            <th colspan="18" style="text-align:center;">ASTHMA<?php echo $como = 1; ?></th>

        </tr>
        <tr style="font-size: small;">
            <td>Mois 0 <br> Month 0 </td>
            <td>Mois 1 <br> Month 1 </td>
            <td>Mois 2 <br> Month 2 </td>
            <td>Mois 3 <br> Month 3 </td>
            <td>Mois 4 <br> Month 4 </td>
            <td>Mois 5 <br> Month 5 </td>
            <td>Mois 6 <br> Month 6 </td>
            <td>Mois 7 <br> Month 7 </td>
            <td>Mois 8 <br> Month 8 </td>
            <td>Mois 9 <br> Month 9 </td>
            <td>Mois 10 <br> Month 10 </td>
            <td>Mois 11 <br> Month 11 </td>
            <td>Mois 12 <br> Month 12</td>
        </tr>
        <tr style="font-size: small;">
            <td>Asthma classification <br> /TTT</td>
            <td>Asthma classification <br> /TTT</td>
            <td>Asthma classification <br> /TTT</td>
            <td>Asthma classification <br> /TTT</td>
            <td>Asthma classification <br> /TTT</td>
            <td>Asthma classification <br> /TTT</td>
            <td>Asthma classification <br>/TTT</td>
            <td>Asthma classification <br> /TTT</td>
            <td>Asthma classification <br> /TTT</td>
            <td>Asthma classification <br> /TTT</td>
            <td>Asthma classification <br> /TTT</td>
            <td>Asthma classification <br> /TTT</td>
            <td>Asthma classification <br>/TTT</td>
        </tr>
        <tr style="font-size: medium;">
        <tr>
            <td></td>
            <?php
            for ($m = 1; $m <= 12; $m++) {
                $value = $monthlyVitals17[$m] ?? '';
                echo "<td>" . (!empty($value) ? htmlspecialchars($value) : '&nbsp;') . "</td>";
            }
            ?>

        </tr>

        <tr style="font-size: medium;">
            <td><?= '1AS' ?? 'N/A'; ?> + 3 </td>

            <?php for ($m = 1; $m <= 12; $m++): ?>
            <td>
                <?php
                $entries = $finalMonthlyTTT[$m]['value_1'] ?? [];
                echo htmlspecialchars(implode(', ', array_unique($entries)));
                ?>
            </td>
            <?php endfor; ?>

    </table>