<?php include(__DIR__ . '/head.php'); ?>
<title>.::PHARMACY::.</title>
<script>
    function nodiag() {
        alert('No Diagnostics !');
    }
</script>
<?php include(__DIR__ . '/navbar.php'); ?>
<?php
if (isset($_POST['client'])) {
    $code = $_POST['client'];
    $defper = "SELECT * FROM patients WHERE insurance_code='$code' OR patient_id='$code' OR beneficiary LIKE'%$code%'  LIMIT 1";
    $retvalper = mysqli_query($link, $defper);
    if (! $retvalper) {
        die('Could not get data: ' . mysqli_error($link));
    }
    while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
        $id = $defrowper['patient_id'];
    }
}
?>

<input id="Button1" class="btn btn-success" style="position:absolute;top:20px;" type="button" value="CONSUMMATION"
    onclick="switchVisible();" />
<input id="Button1" class="btn btn-success" style="position:absolute;top:20px;left:130px;" type="button"
    value="HISTORIQUE" onclick="switchVisible1();" />
<?php
if (isset($_POST['code'], $_POST['date'], $_POST['pharmacy'])) {
    $id = $_POST['code'];
    $date = $_POST['date'];
    $phramacy = $_POST['pharmacy'];
    mysqli_query($link, "UPDATE orders SET done ='$phramacy'  WHERE client_id ='$id' AND date='$date' AND type='med'"); //update the stock qtty
    mysqli_query($link, "UPDATE orders SET done ='$phramacy'  WHERE client_id ='$id' AND date='$date' AND type='consommable'"); //update the stock qtty
}
?>
<div class="card-body" style="background-image:url(img/31.jpg);">
    <!--==============================================Search=======================================-->
    <div class="form-group row">
        <div class="col-md-5"
            style=" top:33px; background-color:#FFF; background-image: url(assets/images/bg.jpg); border: 1px solid #000;height:92.9vh;">
            <div id="overv2" style="width:725px; left:3px; top:2px; background-color:#FFF; background-image:none;">
                <!-- <iframe src="find1.php" style="width:710px; height:440px; border:0px solid #aaa; top:0px;"></iframe> -->
                <div style="width:710px; height:440px; border:0px solid #aaa; top:0px;">
                    <?php include(__DIR__ . '/find1.php'); ?>
                </div>
            </div>
            <div class="card-body " style="top:60px; background-color:#EFEFEF;"></div>
            <div class="card-body " style="top:60px; background-color:#EFEFEF;">
                <?php
                if (!empty($id)) {
                    echo '<iframe src="find_exist.php" style="width:100%; height:440px; border:0px solid #aaa; top:0px;"></iframe>';
                } else {
                    echo '<iframe src="find_exist.php" style="width:100%; height:440px; border:0px solid #aaa; top:0px;"></iframe>';
                }
                ?>
            </div>
            <!-- <div class="card-header">
                                <form>
                                </form>
                            </div> -->
        </div>
        <!--==============================================Medicaments==================================-->
        <div class="col-md-7" id="Div1" style="top:33px; height: 84vh;">
            <div class="card-body"
                style=" background-color:#FFF; box-shadow:#999 0px 2px 2px 0px; overflow:auto; height: 84vh;">
                <div class="form-group row">
                    <!---------------------------umwirondoro--------------------------------->
                    <div class="row" style="width:100%;">
                        <div class="col-12 d-flex no-block align-items-center" style="width:100%;">
                            <div class="card" style="width:100%;">
                                <div class="card-header" style="box-shadow:#999 0px 2px 2px 0px; width: 100%;">
                                    <?php
                                    if (isset($_POST['date']) || isset($_GET['date'])) {
                                        if (isset($_POST['code']) || isset($_GET['code'])) {
                                            if (isset($_POST['code'])) {
                                                $code = $_POST['code'];
                                                $date = $_POST['date'];
                                            }

                                            if (isset($_GET['code'])) {
                                                $code = $_GET['code'];
                                                $date = $_GET['date'];
                                            }

                                            $period = date("F-Y", strtotime($date));
                                            $_SESSION['period'] = $period;
                                            $last = "SELECT DISTINCT *  FROM patients WHERE insurance_code='$code' OR patient_id='$code'";
                                            $retval_last = mysqli_query($link, $last);
                                            if (! $retval_last) {
                                                die('Could not get data1: ' . mysqli_error($link));
                                            }
                                            while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
                                                $id = $rowlast['patient_id'];
                                                $categorie = $rowlast['categorie'];
                                                $insu = $rowlast['insurance'];
                                                $cname = $rowlast['beneficiary'];
                                                echo '<b>&nbsp;&nbsp;&nbsp;<font size="3">' . ucfirst($rowlast['beneficiary']) . '</b>&nbsp;&nbsp;--';
                                                echo $rowlast['famille'];
                                                echo '--&nbsp;&nbsp;&nbsp;<b>(' . $rowlast['insurance'] . ')</b> --->' . $date . '---&nbsp;<b><i>CODE:</i><font color="#FF0000">&nbsp;&nbsp;&nbsp;' . $id . ' </font>&nbsp;&nbsp;CAT:' . $categorie . '</b>';
                                                break;
                                            }
                                            if (empty($id)) {
                                                header("Location: home.php");
                                                exit;
                                            }
                                        } else {
                                            $last = "SELECT * FROM patients,orders WHERE orders.date = '$date' ORDER BY orders.time DESC LIMIT 1 ";
                                            $retval_last = mysqli_query($link, $last);
                                            if (! $retval_last) { //die('Could not get data: ' . mysqli_error($link)); 
                                            }
                                            while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
                                                $id = $rowlast['patient_id'];
                                                $categorie = $rowlast['categorie'];
                                                $insu = $rowlast['insurance'];
                                                $cname = $rowlast['beneficiary'];
                                                echo '<b>' . $rowlast['beneficiary'] . '</b>-';
                                                echo $rowlast['famille'];
                                                echo '(' . $rowlast['insurance'] . ')<b><i> CODE: </i><font color="#FF0000">' . $id . '</font>&nbsp;&nbsp;&nbsp;&nbsp;CAT:' . $categorie . ' </b>';
                                                break;
                                            }
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="form-group row">
                    <!---------------------------kwongera imiti itarimo--------------------------------->
                    <!-- <iframe class="card-body" style=" background-image: url(../../assets/images/bg.jpg);box-shadow:#999999 2px 2px 2px 2px; border: 1px solid #09F; height:280px; " src="tabs-pharmacy.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&uid=<?php echo $use_id; ?>"></iframe>-->
                    <!---------------------------kwerekana imiti yahawe--------------------------------->
                    <div class="card-body">
                        <div class="card-header">
                            <h5 class="card-title m-b-0" style=" width:100%;  height:10px;">Prescription</h5>
                        </div>
                        <iframe class="card-body"
                            style=" width:100%;height:400px;background:#fff;border:1px solid #EFEFEF;"
                            src="prescribe.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>"></iframe>
                        <!-- <div class="card-body">
                                        <div class="form-group row">
                                            <div class="col-md-6"></div>                
                                            <div class="col-md-2"></div>
                                            <div class="col-md-0"></div>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <div class="col-md-6"></div>            
                                        <div class="col-md-2"></div>
                                        <div class="col-md-0"></div>
                                    </div> -->
                    </div>
                </div>
            </div>
            <div class="card-header " style=" background-color:#FFF;">
                <div class="form-group row">
                    <div class="col-md-3">
                        <?php
                        //  if(isset($id,$date)&&(!empty($date)))
                        //  {
                        // if($insu=='MUSA')
                        // { 
                        //     $qry = "SELECT status FROM orders WHERE date='$date' AND client_id=$id AND (status=0 OR status='finished') AND insured=1"; 
                        // }else{
                        //   $qry = "SELECT status FROM orders WHERE date='$date' AND client_id=$id AND status='finished' LIMIT 1";
                        // }
                        //      $re = mysqli_query($link,$qry);
                        //      if(! $re ){	die('Could not get data: ' . mysqli_error($link));}    
                        //      if(mysqli_num_rows($re) > 0)
                        //              {	
                        ?>
                        <form action="pharmacyx.php" method="POST">
                            <input type="hidden" class="form-control" value="2" name="pharmacy" placeholder="qtty">
                            <input type="hidden" class="form-control" value="<?php echo $id ?> " name="code"
                                placeholder="qtty <?php echo $id ?>">
                            <input type="hidden" class="form-control" value="<?php echo $date ?>" name="date"
                                placeholder="qtty <?php echo $date ?>">
                            <input
                                style="padding: 5px 10px 30px 10px;border-radius:10px;background-color:darkorchid;color:#FFF;border:0px;"
                                type="submit" value="Confirm" />
                        </form>
                    </div>
                    <?php
                    if (!empty($id)) {
                        $products = "SELECT MAX(voucher_no) AS voucher FROM orders WHERE client_id=$id AND date='$date'";
                        $retval = mysqli_query($link, $products);
                        if (!$retval) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                            $vn = $row['voucher'];

                            $rtvalmed = mysqli_query($link, "SELECT * FROM diag_client,patients WHERE patients.patient_id=diag_client.client_id AND diag_client.client_id=$id AND diag_client.date='$date'");
                            if (! $rtvalmed) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            if (mysqli_num_rows($rtvalmed) > 0) {

                                echo '&nbsp;<a style="background-color:#fff;position:relative;right:0px;" href="form_copy.php?client_id=' . $id . '&date=' . $date . '&vn=' . $vn . '" target="_blank"><button class="button">PRINT MUSA-FICHE</button></a>';
                            } else {

                                echo '&nbsp;<button onclick="nodiag()" class="button" style="background-color: #f00; !important">PRINT MUSA-FICHE</button>';
                            }
                        }
                    }

                    //     }else{
                    //         echo '<br>';
                    //     }
                    // }
                    ?>
                </div>
            </div>
        </div>
        <div class="col-md-7" id="Div2" style="top:33px; display:none;">
            <div class="card-body"
                style=" background-color:#FFF; box-shadow:#999 0px 2px 2px 0px; overflow:auto; height: 815px;width:1000px;">
                <iframe style="position:absolute; border: 0px solid #F00; width: 960px; height: 780px;"
                    src="consommation1.php"></iframe>
            </div>
            <!-- <div class="card-header " style=" background-color:#F00; width:890px;">
                        <div class="form-group row">
                            <div class="col-md-3">
                            </div>
                            <div class="col-md-3">
                                <form action="pharmacy.php" method="POST">
                                    <!--<input class="btn-primary " type="submit" value="Refresh" />--
                                </form>
                            </div>
                        </div>
                        </div> -->
        </div>
        <div class="col-md-7" id="Div3" style="top:33px; display:none;">
            <div class="card-body"
                style=" background-color:#FFF; box-shadow:#999 0px 2px 2px 0px; overflow:auto; height: 815px; width:1000px;">
                <?php //include(__DIR__ . '/find-served.php'); 
                ?>
                <iframe style="position:absolute; border: 0px solid #F00; width: 960px; height: 780px;"
                    src="find-served.php"></iframe>
            </div>
            <!-- <div class="card-header " style=" background-color:#EFEFEF; width:890px;">
                        <div class="form-group row">
                            <div class="col-md-3"></div>
                            <div class="col-md-3">
                                <form action="pharmacy.php" method="POST">
                                    <!--<input class="btn-primary " type="submit" value="Refresh" />--
                                </form>
                            </div>
                        </div>
                        </div> -->
        </div>
    </div>
    <script>
        function openCity(evt, cityName) {
            var i, tabcontent, tablinks;
            tabcontent = document.getElementsByClassName("tabcontent");
            for (i = 0; i < tabcontent.length; i++) {
                tabcontent[i].style.display = "none";
            }
            tablinks = document.getElementsByClassName("tablinks");
            for (i = 0; i < tablinks.length; i++) {
                tablinks[i].className = tablinks[i].className.replace(" active", "");
            }
            document.getElementById(cityName).style.display = "block";
            evt.currentTarget.className += " active";
        }
    </script>
    <script>
        function switchVisible() {
            if (document.getElementById('Div1')) {
                if (document.getElementById('Div1').style.display == 'none') {
                    document.getElementById('Div1').style.display = 'block';
                    document.getElementById('Div2').style.display = 'none';
                    document.getElementById('Div3').style.display = 'none';
                } else {
                    document.getElementById('Div1').style.display = 'none';
                    document.getElementById('Div2').style.display = 'block';
                }
            }
        }


        function switchVisible1() {
            if (document.getElementById('Div3')) {
                if (document.getElementById('Div3').style.display == 'none') {
                    document.getElementById('Div3').style.display = 'block';
                    document.getElementById('Div2').style.display = 'none';
                    document.getElementById('Div1').style.display = 'none';
                } else {
                    document.getElementById('Div1').style.display = 'block';
                    document.getElementById('Div2').style.display = 'none';
                    document.getElementById('Div3').style.display = 'none';
                }
            }
        }
    </script>

    <?php include(__DIR__ . '/foot.php'); ?>