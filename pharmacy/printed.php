<!DOCTYPE html>
<html lang="en">
<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="../fontawesome-free-5.15.3-web/fontawesome-free-5.15.3-web/css/fontawesome.min.css">
<link rel="stylesheet" href="../fontawesome-free-5.15.3-web/fontawesome-free-5.15.3-web/css/solid.min.css">

<style>
    table {
        width: 100%;
        border-collapse: collapse;
    }

    table,
    th,
    td {
        border: 1px solid black;
        padding: 8px;
    }

    th {
        background-color: #f2f2f2;
    }
</style>
</head>
<?php

include __DIR__ . '/../link.php';

$today = date("Y-m-d");


$sql = "SELECT DISTINCT c.beneficiary, c.client_id, c.tel, o.printed, o.voucher_no,o.date,c.insurance_id,o.service FROM patients c JOIN orders o ON c.client_id = o.client_id AND o.date='$today'AND c.insurance_id IS IN (1,2,3) ORDER BY o.printed";

$result = $link->query($sql);


?>
<div class="bg-white border border-secondary" style="-webkit-border-radius: 5px;width:fit-content;height: 725px;margin-bottom:5px;">

    <div class="m-1 bg-light p-1" style="width:fit-content;height: 650px; overflow-y: auto;">
        <table border="1" style="font-size:15px; border-collapse: collapse;">
            <thead>
                <tr>
                    <th>NO</th>
                    <th>BENEFICIARY</th>
                    <th width="50">CODE</th>
                    <th width="100">TELEPHONE</th>
                    <th><strong>PRINTED</strong></th>
                    <th><strong>SERVICE</strong></th>
                    <th><strong>PRINT</strong></th>
                </tr>
            </thead>

            <tbody id="tableBody">
                <?php
                if ($result->num_rows > 0) {
                    $i = 0;
                    while ($row = $result->fetch_assoc()) {
                        $printed = $row["printed"];
                        $insu = $row["insurance"];
                        $date = $row["date"];
                        $code = $row["client_id"];
                        $vn = $row['voucher_no'];
                        $print = $prin[$printed] ?? 'Unknown';

                        $service = $row["service"];
                        $services = [
                            1 => 'OPD',
                            2 => 'CPN',
                            3 => 'OPHTALMOLOGY',
                            4 => 'PF',
                            5 => 'MATERNITY',
                            6 => 'ARV',
                            7 => 'PCMIE',
                            8 => 'SURGERY',
                            9 => 'DENTISTRY',
                            10 => 'NCDs',
                            11 => 'MENTAL HEALTH',
                            12 => 'BABYL',
                            13 => 'EMERGENCY',
                            14 => 'ECHOGRAPHY',
                            15 => 'PHYSIOTHERAPY',
                            19 => 'ASRH',
                            '' => 'Reception',
                            0 => 'Reception'
                        ];

                        $ser = $services[$service] ?? 'Unknown';

                        $i++;
                        echo "<tr>
                            <td >" . $i . "</td>;
                            <td>" . $row["beneficiary"] . "</td>
                            <td>" . $row["client_id"] . "</td>
                            <td>" . $row["tel"] . "</td>";
                        echo '<td><span class="m-1 text-center">';
                        if ($printed == 0) {
                            echo '<font style="background:salmon;padding:6px;border-radius: 4px; margin:3px;"color="#FFF"><b>Not Printed</b></font>';
                        } else {
                            echo '<font style="background:#09F;padding:6px;border-radius: 4px; margin:3px;"color="#FFF"><b>Printed</b></font>';
                        }
                        echo "</span></td>";

                        echo "<td>" . substr($ser, 0, 5) . "</td>";
                        echo '<td><span ><a href="../form_copy.php?client_id=' . $code . '&date=' . $date . '&vn=' . $vn . 'target="_blank"><i class="fa fa-print"></i>&emsp;FICHE</a></span></td>';

                        "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No results found</td></tr>";
                }
                ?>
            </tbody>

        </table>
    </div>
</div>




<?php

$link->close();
?>
</body>

</html>