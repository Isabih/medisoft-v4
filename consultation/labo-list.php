<div style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
    <!-- <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeRec()">X</button> -->
    <div class="col-md-5 form-group d-flex mt-2">
        <!-- <label class="font-weight-bold" for="">Search &emsp;</label> -->
        <input type="text" class="form-control" style="width:85%; padding:4px; margin-left:15px;margin-top:4px;margin-bottom:4px;" placeholder="Search Client" id="searchInput">
    </div>
    <center>
        <table width="100%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
            <tr bgcolor="#CCCCCC">
                <th colspan="4" style="font-size:20px;">
                    <center>Waiting List</center>
                </th>
            </tr>
            <tr bgcolor="skyblue">
                <th>
                    <center>No</center>
                </th>
                <th>Names</th>
                <th>
                    <center>Client Code</center>
                </th>
                <th>
                    <center>Select</center>
                </th>
            </tr>
            <tbody id="tableBody">

                <?php
                include '../link.php';

                $service = $_GET['service'];
                $date1 = date('Y-m-d');
                $products1 = "SELECT DISTINCT client_id FROM orders WHERE date='$date1' AND done=0 ";
                $retval1 = mysqli_query($link, $products1);
                if (!$retval1) {
                    die('Could not get data: ' . mysqli_error($link));
                }
                while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                    $clien = $row1['client_id'];
                }
                $i = 0;
                $clients = "SELECT DISTINCT beneficiary,orders.client_id,service,sex,age,CURDATE(),
                    TIMESTAMPDIFF(YEAR,age,CURDATE()) AS agee,categorie,beneficiary,insurance,insurance_code,sex,
                    department_aff,orders.period,chef,famille
                    FROM clients,orders 
                    WHERE clients.client_id=orders.client_id AND orders.type NOT IN ('med','laboratoire') 
                    AND orders.done=0 AND orders.date='$date1' AND orders.service='$service'";
                $qry_run = mysqli_query($link, $clients);
                if (!$qry_run) {
                    die('Could not get data:' . mysqli_error($link));
                }
                while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
                    $i++;
                    $clie = $rows['client_id'];
                    $id = $rows['client_id'];
                    $insurance = $rows['insurance'];
                    $insurance_code = $rows['insurance_code'];
                    $agedate = $rows['age'];
                    $bene = $rows['beneficiary'];
                    $dep = $rows['department_aff'];
                    $cat = $rows['categorie'];
                    $imyaka = $rows['agee'];
                    $period = $rows['period'];
                    $sex = $rows['sex'];
                    $chef = $rows['chef'];
                    $famile = $rows['famille'];
                    $age = strtotime($agedate);
                    $today = date('Y-m-d');
                    $todayy = date('d');
                    $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                    $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                    $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

                    if ($i % 2 == 0) {
                        echo '<tr bgcolor="#D9FFD9">';
                    } else {
                        echo '<tr bgcolor="#FFF">';
                    }
                ?>
                    <form action="consultation.php?service=<?= $service ?>" method="post" target="_parent" name="form1">
                        <td>
                            <center><?= $i ?></center>
                        </td>
                        <td><?= ucfirst($rows['beneficiary']) ?></td>
                        <td>
                            <center><?= $clie ?></center>
                        </td>
                        <input type="hidden" name="code" value="<?= $clie ?>">
                        <input type="hidden" name="service" value="<?= $service ?>">
                        <input type="hidden" name="date" size="8" value="<?= date('Y-m-d') ?>" autofocus="autofocus" />
                        <td width="70">
                            <center><button class="button1" style="background:#09f;margin:2px;" onclick="run(<?= $service ?>,<?= $clie ?>,<?= date('Ymd') ?>)"><span>Ok </span></button></center>
                        </td>
                    </form>
                    </tr>

                <?php
                    // if($insurance=="MUSA"){
                    // $time = date('Y-m-d H:i:s');

                    // if(file_exists($cashFile)){

                    // $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>0,"verified"=>0,"done"=>0,"served"=>0,"voucher_no"=>0]];
                    // $ve=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[]];
                    // $de=['informations'=>$info,'musa_tm'=>[],'opd'=>[],'pcmi_white'=>[],'pcmi_red'=>[],'pcmi_yellow'=>[],'diagnostic'=>[],'medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[],'verification'=>$ve];
                    // $data=["client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,
                    // "age"=>$age,"cat"=>$cat,"dep"=>$dep,'last_served'=>$today,'items'=>$de];

                    // $pcmi = new Pcmi('../../database/data.json');

                    // $pcmi->insertNewClient($data);

                    // }else{
                    // $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>0,"verified"=>0,"done"=>0,"served"=>0]];
                    // $ve=['medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[]];
                    // $de=['informations'=>$info,'musa_tm'=>[],'opd'=>[],'pcmi_white'=>[],'pcmi_red'=>[],'pcmi_yellow'=>[],'diagnostic'=>[],'medicines'=>[],'consommables'=>[],'consultation'=>[],'laboratoire'=>[],'soins'=>[],'hospitalisation'=>[],'ambulance'=>[],'musa_tm'=>[],'verification'=>$ve];
                    // $data[]=["id"=>1,"client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,"sex"=>$sex,
                    // "age"=>$age,"cat"=>$cat,"dep"=>$dep,'last_served'=>$today,'items'=>$de];
                    // $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                    // $fh = fopen($cashFile, 'w');
                    // fwrite($fh,$json);
                    // fclose($fh);
                    // echo $json;
                    // }
                    // }
                }
                ?>
            </tbody>

        </table>
    </center>
    <br><br>
</div>
<script type="text/javascript">
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.getElementById('tableBody');

    searchInput.addEventListener('input', function() {
        const searchValue = this.value.toLowerCase();

        // Loop through each row in the table body
        const rows = tableBody.getElementsByTagName('tr');
        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const cells = row.getElementsByTagName('td');

            // Check if any cell in the row contains the search value
            let found = false;
            for (let j = 0; j < cells.length; j++) {
                const cellValue = cells[j].textContent.toLowerCase();
                if (cellValue.includes(searchValue)) {
                    found = true;
                    break;
                }
            }

            // Show or hide the row based on search result
            if (found) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    });
</script>