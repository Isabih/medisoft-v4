<div class="card-header" style="box-shadow:#999 0px 2px 2px 0px; width: 100%;height:60px;z-index:1;text-align:center;">
    <?php
    error_reporting(1 | 0);
    if (isset($_GET['code']) || isset($_POST['code'])) {
        $code = $_GET['code'] or $code = $_POST['code'];
        $date = $_GET['date'] or $date = $_POST['date'];
        $period = date("F-Y", strtotime($date));
        $_SESSION['period'] = $period;
        $service = $_POST['service'] or $service = $_GET['service'];
        $last = "SELECT DISTINCT *  FROM patients WHERE insurance_code='$code' OR patient_id='$code'";
        $retval_last = mysqli_query($link, $last);
        if (! $retval_last) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
            $id = $rowlast['patient_id'];
            $categorie = $rowlast['categorie'];
            $insu = $rowlast['insurance'];
            $cname = $rowlast['beneficiary'];
            echo '<b>&nbsp;&nbsp;&nbsp;<font size="4">' . ucfirst($rowlast['beneficiary']) . '</b>&nbsp;&nbsp;--';
            echo $rowlast['famille'];
            echo '--&nbsp;&nbsp;&nbsp;<b>(' . $rowlast['insurance'] . ')</b> --->' . $date . ' ---&nbsp;<b><i>CODE:</i><font color="#FF0000">&nbsp;&nbsp;&nbsp;' . $id . ' </font>&nbsp;&nbsp;CAT: ' . $categorie . '</font></b>';
            break;
        }
        if (empty($id)) {
            header("Location: homex.php");
            exit;
        }
    } else {
        $last = "SELECT * FROM patients WHERE insurance_code='$insurance_code' AND user='$user' ORDER BY patient_id DESC LIMIT 1 ";
        $retval_last = mysqli_query($link, $last);
        if (! $retval_last) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
            $id = $rowlast['patient_id'];
            $categorie = $rowlast['categorie'];
            $insu = $rowlast['insurance'];
            $cname = $rowlast['beneficiary'];
            echo '<b><font size="3">' . ucfirst($rowlast['beneficiary']) . '</b>-';
            echo $rowlast['famille'];
            echo '(' . $rowlast['insurance'] . ')--->' . $date . '---&nbsp;<b><i>CODE:</i><font color="#FF0000">' . $id . '</font>&nbsp;&nbsp;&nbsp;&nbsp;CAT:' . $categorie . ' </font></b>';
            break;
        }
    }

    if (isset($date)) {
        $zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$id' AND orders.date='$date' LIMIT 1";
        $retvalid = mysqli_query($link, $zid);
        if (! $retvalid) {
            die('Error: ' . mysqli_error($link));
        }
        while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
            $checked = $rowid['checked'];
            if ($checked == 0) {
            }
    ?>
            <a style="color:green; float:right;" href="orderdelete-co.php?id=<?php echo $id; ?>&date=<?php echo $date; ?>"
                onmouseover="getVote(this.value,<?php echo $id; ?>,<?php echo date('Ymd', strtotime($date)); ?>,<?php echo $service; ?>)"
                onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                <img src="img/edit1.png" width="20" height="20" /><strong>Edit</strong></a>
            <div id="poll-no-need"></div>
    <?php }
    } ?>
</div>