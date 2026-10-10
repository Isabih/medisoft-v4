<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="report.css">
    <title>.::PCMI::.</title>
</head>

<body>
    <?php
    error_reporting(1 | 0);
    include __DIR__ . '/periode.php'
    ?>
    <center>
        <h3>REGISTRE DES ENFANTS AGE DE 2 MOIS ET PLUS<?php echo '/mois- ' . $facmonth . '-' . $facyear ?></h3>
    </center>

    <div style="background-color:whitesmoke; width:max-content;">
        <hr>
        <form action="export_opd.php" method="post">
            <input type="text" class="search-btn" id="myInput" onkeyup='tableSearch()' placeholder="search client by code">
            <button class="button" type="submit" name="export"><span>Export PCMI</span></button>
        </form>
        <table border="1" class="table" id="myTable" data-filter-control="true" data-show-search-clear-button="true">
            <tr>
                <th>No</th>
                <th>Code</th>
                <th>Insurance Code</th>
                <th>Beneficiary</th>
                <th>Code</th>
                <th>Code</th>
                <th>Code</th>
                <th>Code</th>
                <th>Code</th>
                <th>Code</th>
            </tr>
            <?php
            // include __DIR__ . '/pcmi_script.php';
            $clt = json_decode(file_get_contents('../cache/pcmi.json'));
            $i = 0;
            foreach ($clt as $pcmi) {
                $i++;
            ?>
                <tr>
                    <td><?= $i ?></td>
                    <td><?= $pcmi->code ?></td>
                    <td><?= $pcmi->bene . '<br><br>' . $pcmi->chef ?></td>
                    <td><?= $pcmi->age . '<br><br>' . $pcmi->sex ?></td>
                    <td><?= $pcmi->poids . '&nbsp;Kg<br><hr>' . $pcmi->Taille . '&nbsp;cm<br><hr>' . $pcmi->Temperature . '&deg; C' ?></td>
                    <td><?= $pcmi->NC ?></td>
                    <td><?= $pcmi->AC ?></td>
                    <td><?= $pcmi->Plaintes ?></td>
                    <td>&nbsp;
                        <?= $pcmi->sg1; ?> Incapable de boir<br> ou de prendre le sein <br>
                        <?= $pcmi->sg2; ?> &nbsp;Vomit tout <br>
                        <?= $pcmi->sg3; ?> &nbsp;Antécédents de convulsions au<br> cours de la maladie actuelle <br>
                        <?= $pcmi->sg4; ?> &nbsp;Léthargique/ inconcient <br>
                        <?= $pcmi->sg5; ?> &nbsp;Convulsions actuelles <br><br><br><br><br><br>
                        <div style=" border-bottom:1px solid #000;">&nbsp;</div><br>
                        Signes de danger présent <br>
                        &nbsp;&nbsp;&nbsp;&nbsp;<?= $pcmi->sg6; ?>
                    </td>
                    <td><?= $pcmi->fullname . '<br><br>' . $pcmi->signature ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>
    <script type="application/javascript">
        function tableSearch() {
            let input, filter, table, tr, td, txtValue;

            //Intialising Variables
            input = document.getElementById("myInput");
            filter = input.value.toUpperCase();
            table = document.getElementById("myTable");
            tr = table.getElementsByTagName("tr");

            for (let i = 0; i < tr.length; i++) {
                td = tr[i].getElementsByTagName("td")[3];
                if (td) {
                    txtValue = td.textContent || td.innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                    } else {
                        tr[i].style.display = "none";
                    }
                }
            }

        }
    </script>
</body>

</html>