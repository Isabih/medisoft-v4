<?php include('../link.php')?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
        <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
        <link href="../menu/opd.css" rel="stylesheet">
        <link href="../menu/accordion.css" rel="stylesheet">
        <link href="../menu/css.css" rel="stylesheet" type="text/css" media="screen" />
        <script>
            function autoRefresh(service) {	
                var x = 1;
                $.ajax({		 		 
                url: "co-waiting-list.php",
                type: "GET",
                data: "service="+service,
                success: function (data) {
                $("#form_output").html(data);
                // console.log(data);
                },
                error: function (jXHR, textStatus, errorThrown) {
                alert(errorThrown);
                }
                }); // AJAX Get Jquery statment   
                //},3600);
            }
        </script>
        <script>
            function getVote(int, id, date, service) {
                if (window.XMLHttpRequest) {
                    // code for IE7+, Firefox, Chrome, Opera, Safari
                    xmlhttp = new XMLHttpRequest();
                } else { // code for IE6, IE5
                    xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
                }
                xmlhttp.onreadystatechange = function() {
                    if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
                        document.getElementById("poll").innerHTML = xmlhttp.responseText;
                    }
                }
                xmlhttp.open("GET", "test.php?product=" + int + "&id=" + id + "&date=" + date + "&service=" + service, true);
                xmlhttp.send();
            }
        </script>
        <script src="../js/jquery.js"></script>
        <?php include 'php_opd.php' ?>
        <style>
            #bg {
                position: fixed;
                top: 0;
                left: 0;

                /* Preserve aspet ratio */
                min-width: 100%;
                min-height: 100%;
                max-width: 100%;
                max-height: 100%;
            }
        </style>
    </head>
    <body>
        <img src="../img/31.jpg" id="bg"  alt="">
        <?php  include('../menu/menu.php'); ?>

        <div class="form-group row" style="width: 98%; margin-top:65px;"> 
            <div class="col-md-12" style="top:3%;background-color:#EFEFEF;border:1px solid #000;left:1%">
                <div class="form-group row" style="margin:5px; box-shadow:#999 0px 0px 0px 0px; width:100%;">

                    <!---------------------------umwirondoro--------------------------------->
                    <div class="card-header" style="width:97%;background-color:#6be3e9;box-shadow:#999 0px 2px 2px 0px;">
                        <!-- <br> -->
                        <?php
                            if (isset($_GET['code']) || isset($_POST['code'])) {
                            $code = $_GET['code'] or $code = $_POST['code'];
                            $date = $_GET['date'] or $date = $_POST['date'];
                            $period = date("F-Y", strtotime($date));
                            $_SESSION['period'] = $period;
                            $service = $_POST['service'] or $service = $_GET['service'];
                            $last = "SELECT DISTINCT *  FROM clients WHERE insurance_code='$code' OR client_id='$code'";
                            $retval_last = mysqli_query($link, $last);
                            if (!$retval_last) {
                            die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($rowlast = mysqli_fetch_array($retval_last, MYSQLI_ASSOC)) {
                            $id = $rowlast['client_id'];
                            $categorie = $rowlast['categorie'];
                            $insu = $rowlast['insurance'];
                            $cname = $rowlast['beneficiary'];
                            $sex = $rowlast['sex'];
                            $agedatezz = $rowlast['age'];
                            echo '<b>&nbsp;<font size="4">' . ucfirst($rowlast['beneficiary']) . '&nbsp;&nbsp;---</b>';
                            break;
                            }
                            if (empty($id)) {
                            header("Location: home.php");
                            exit;
                            }
                            }
                        ?>
                        <b>
                            <i>CODE:&nbsp;</i><font color="#FF0000"><?php echo $id ?></font>
                        </b>&nbsp;---,&nbsp;&nbsp;&nbsp;Age: 
                        <?php 
                            if (!empty($id)) {
                            $year = strtotime(date('Y-m-d'));
                            echo round(($year - strtotime($agedatezz)) / 60 / 60 / 24 / 30 / 12, 0);

                            } 
                        ?>
                        &nbsp;ans,&nbsp;&nbsp;&nbsp; Sexe: <?php echo $sex; ?>,&nbsp;&nbsp;&nbsp; Poids: 
                        <input type="text" size="1" id="pcm7" name="7" onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                        <?php 
                            $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=7";
                            $retval_select = mysqli_query($link, $select);
                            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                            while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                            echo 'value="' . $rowselect['value'] . '"';
                            }
                            }
                        ?> />, &nbsp;&nbsp;&nbsp; NC: 
                        <input type="checkbox" id="pcm2" name="pcmi2" value="2" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=2";
                        $retval_select = mysqli_query($link, $select);
                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        echo 'checked';
                        }
                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=3";
                        $retval_select = mysqli_query($link, $select);
                        // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        echo 'disabled';
                        }
                        ?>>, AC: <input type="checkbox" id="pcm3" name="pcmi3" value="3" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=3";
                        $retval_select = mysqli_query($link, $select);
                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        echo 'checked';
                        }
                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=2";
                        $retval_select = mysqli_query($link, $select);
                        // if(! $retval_select ){ die('Could not get data: ' . mysqli_error($link)); }                         
                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        echo 'disabled';
                        }
                        ?>>,&nbsp;&nbsp;&nbsp; Taille: <input type="text" size="1" id="pcm8" name="8" onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=8";
                        $retval_select = mysqli_query($link, $select);
                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                        echo 'value="' . $rowselect['value'] . '"';
                        }
                        }
                        ?> />, Temperature: <input type="text" size="1" id="pcm37" name="37" onchange="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=37";
                        $retval_select = mysqli_query($link, $select);
                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        while ($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)) {
                        echo 'value="' . $rowselect['value'] . '"';
                        }
                        }
                        ?> /> &deg;C
                        <!--</label>-->&nbsp;
                        <textarea style="position:absolute;top:10px;" col="20" rows="1" id="pcm9" name="9" value="9" placeholder="Plainte" onchange="checkthis(this.type,<?php echo date('Ymd',strtotime($date)); ?>,this.value,this.name,<?php echo $code;?>,true)"><?php $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=9";
                                    $retval_select = mysqli_query($link,$select);
                                    if($qry_ret=mysqli_num_rows($retval_select)>0){ while($rowselect = mysqli_fetch_array($retval_select, MYSQLI_ASSOC)){echo $rowselect['comment']; }}
                                        ?>
                            </textarea>
                        &nbsp;&nbsp;&nbsp;&nbsp;
                        Transferée par CHW: <input type="checkbox" id="pcm1" name="pcmi1" value="1" onclick="checkthis(this.type,<?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=1";
                        $retval_select = mysqli_query($link, $select);
                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                        echo 'checked';
                        }
                        ?> />
                        </form>
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                        <!-- <br> -->
                        <?php
                        $zid = "SELECT orders.checked FROM orders WHERE orders.client_id='$id' AND orders.date='$date' LIMIT 1";
                        $retvalid = mysqli_query($link, $zid);
                        while ($rowid = mysqli_fetch_array($retvalid, MYSQLI_ASSOC)) {
                        $checked = $rowid['checked'];
                        if ($checked == 0) {
                        ?>
                        <a style="color:green; float:right;" href="orderdelete-co.php?id=<?php echo $id; ?>&date=<?php echo $date; ?>" onmouseover="getVote(this.value,<?php echo $id; ?>,<?php echo date('Ymd', strtotime($date)); ?>,<?php echo $service; ?>)" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )">
                        <img src="img/edit1.png" width="20" height="20" /><strong>Edit</strong></a>
                        <?php }
                        } ?>
                        <div id="poll-no-need"></div>
                    </div>
                    <!---------------------------umwirondoro--------------------------------->
                </div>
                <!---------------------------CONSULTATION-------------------------------->

                <div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:25%;float:left;"><br>
                    <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName1" ONCLICK="ShowRadioButtonDiv('GroupName', 10)" />
                        <label for="GroupName1">Dépistage TB, TB Screening </label>
                    </div>

                    <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName2" ONCLICK="ShowRadioButtonDiv('GroupName', 10)" />
                        <label for="GroupName2">Dépistage VIH /HIV Screening </label>
                    </div>

                    <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName3" ONCLICK="ShowRadioButtonDiv('GroupName', 10)" />
                        <label for="GroupName3">Dépistage IST,IST SCREENING</label>
                    </div>

                    <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName4" ONCLICK="ShowRadioButtonDiv('GroupName', 10)" />
                        <label for="GroupName4">Depistage NCDs/Screening NCDs</label>
                    </div>

                    <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" style="visibility:hidden;" NAME="RadioGroupName" ID="GroupName" ONCLICK="ShowRadioButtonDiv('GroupName', 10)" />
                        <label for="GroupName"> History of fever within 48hours <br>
                            O= Oui <input type="checkbox" id="pcm35" name="pcmi35" value="35" onclick="checkthis(this.type,
                            <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                            <?php 
                                $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=35";
                                $retval_select = mysqli_query($link, $select);
                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                echo 'checked';
                                }
                            ?> /> <br> N= Non
                            <input type="checkbox" id="pcm36" name="pcmi36" value="36" onclick="checkthis(this.type,
                            <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                            <?php 
                                $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=36";
                                $retval_select = mysqli_query($link, $select);
                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                echo 'checked';
                                }
                            ?> />
                        </label>
                    </div>

                    <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName5" ONCLICK="ShowRadioButtonDiv('GroupName', 10)" />
                        <label for="GroupName5">Statut d'enregistrement,Etat Gravidique</label>
                    </div>

                    <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#FFF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName6" ONCLICK="ShowRadioButtonDiv('GroupName', 10)" />
                        <label for="GroupName6">Diagnostics</label>
                    </div>

                    <div class="col-md-11" style="border:1px solid #a21c1c; margin:2px; border-radius: 0px 20px 0px 20px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" style="visibility:hidden;" NAME="RadioGroupName" ID="GroupName" ONCLICK="ShowRadioButtonDiv('GroupName', 10)" />
                        <label for="GroupName">Résultats outcome[A 
                            <input type="checkbox" id="pcm21" name="pcmi21" value="21" onclick="checkthis(this.type,
                            <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                            <?php 
                                $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=21";
                                $retval_select = mysqli_query($link, $select);
                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                echo 'checked';
                                }
                            ?> />, H 
                            <input type="checkbox" id="pcm22" name="pcmi22" value="22" onclick="checkthis(this.type,
                            <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                            <?php 
                                $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=22";
                                $retval_select = mysqli_query($link, $select);
                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                echo 'checked';
                                }
                            ?> />, R 
                            <input type="checkbox" id="pcm23" name="pcmi23" value="23" onclick="checkthis(this.type,
                            <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                            <?php 
                                $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=23";
                                $retval_select = mysqli_query($link, $select);
                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                echo 'checked';
                                }
                            ?> />, C 
                            <input type="checkbox" id="pcm24" name="pcmi24" value="24" onclick="checkthis(this.type,
                            <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                            <?php 
                                $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=24";
                                $retval_select = mysqli_query($link, $select);
                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                echo 'checked';
                                }
                            ?> />, D 
                            <input type="checkbox" id="pcm25" name="pcmi25" value="25" onclick="checkthis(this.type,
                            <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                            <?php 
                                $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=25";
                                $retval_select = mysqli_query($link, $select);
                                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                echo 'checked';
                                }
                            ?> />]
                        </label>
                    </div>

                    <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#FFF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName7" ONCLICK="ShowRadioButtonDiv('GroupName', 10)" />
                        <label for="GroupName7">Autre</label>
                    </div>

                    <div class="col-md-11" style="border:1px solid #a21c1c; border-radius: 0px 20px 0px 20px; margin:2px; background-color:#EFEFEF;"><br>
                        <INPUT TYPE="radio" NAME="RadioGroupName" ID="GroupName8" ONCLICK="ShowRadioButtonDiv('GroupName', 10)" />
                        <label for="GroupName8">Historique</label>
                    </div>

                    <br>
                </div>
                <div class="card" style="box-shadow:#999 0px 2px 2px 0px; width:70%;left:2%; ">
                    <DIV class="col-md-11" ID="GroupName1Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                        <section class="questions">
                            <details style="width:40%;float:left;">
                                <summary> Dépistage TB, TB Screening <br> Y =Presumptive TB
                                    <input type="checkbox" id="pcm26" name="pcmi26" value="26" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=26";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> /> <br>
                                    N = not presumptive
                                    <input type="checkbox" id="pcm27" name="pcmi27" value="27" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=27";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                </summary>
                            </details>
                        </section>
                        <br><br><br><br><br><br>
                        <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;" src="../consultation/invoice-co.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>"></iframe>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName2Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                        <section class="questions">
                            <details style="width:40%;float:left;">
                                <summary>
                                    Dépistage VIH /HIV Screening:<br>

                                    Positif <input type="checkbox" id="pcm28" name="pcmi28" value="28" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=28";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Négatif <input type="checkbox" id="pcm29" name="pcmi29" value="29" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=29";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Pas fait <input type="checkbox" id="pcm30" name="pcmi30" value="30" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=30";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                </summary>
                            </details>
                        </section>
                        <br><br><br><br><br><br>
                        <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;" src="../consultation/invoice-co.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>"></iframe>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName3Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                        <section class="questions">
                            <details style="width:40%;float:left;">
                                <summary>
                                    Dépistage IST :<br>

                                    Positif(PRESISE IST) <input type="checkbox" id="pcm13" name="pcmi13" value="13" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=13";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Négatif <input type="checkbox" id="pcm14" name="pcmi14" value="14" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=14";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Pas fait <input type="checkbox" id="pcm15" name="pcmi15" value="15" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=15";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Pas Applicable <input type="checkbox" id="pcm16" name="pcmi16" value="16" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=16";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                </summary>
                            </details>
                            <details style="width:40%;float:left;">
                                <summary>
                                    Dépistage Nutrition :<br>
                                    Positif <input type="checkbox" id="pcm17" name="pcmi17" value="17" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=17";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Négatif <input type="checkbox" id="pcm18" name="pcmi18" value="18" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=18";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Pas fait <input type="checkbox" id="pcm19" name="pcmi19" value="19" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=19";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Pas Applicable <input type="checkbox" id="pcm20" name="pcmi20" value="20" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=20";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                </summary>
                            </details>
                        </section>
                        <br><br><br><br><br><br>
                        <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;" src="../consultation/invoice-co.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>"></iframe>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName4Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                        <section class="questions">
                            <details style="width:40%;float:left;">
                                <summary>
                                    Depistage NCDs/Screening NCDs:<br>
                                    Positif(préciser NCD) <input type="checkbox" id="pcm31" name="pcmi31" value="31" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=31";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Négatif <input type="checkbox" id="pcm32" name="pcmi32" value="32" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=32";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Pas fait <input type="checkbox" id="pcm33" name="pcmi33" value="33" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=33";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Pas Applicable <input type="checkbox" id="pcm34" name="pcmi34" value="34" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=34";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                </summary>
                            </details>
                        </section>
                        <br><br><br><br><br><br>
                        <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;" src="../consultation/invoice-co.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>"></iframe>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName5Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                        <section class="questions">
                            <details style="width:40%;float:left;">
                                <summary>
                                    Statut d'enregistrement: <br>
                                    Referée <input type="checkbox" id="pcm4" name="pcmi4" value="4" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=4";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Patient habituel <input type="checkbox" id="pcm5" name="pcmi5" value="5" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=5";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Contre référe <input type="checkbox" id="pcm6" name="pcmi6" value="6" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=6";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                </summary>
                            </details>
                            <details style="width:40%;float:left;">
                                <summary>
                                    Etat Gravidique:<br>
                                    Enceinte <input type="checkbox" id="pcm10" name="pcmi10" value="10" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" <?php $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=10";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Non Enceinte <input type="checkbox" id="pcm11" name="pcmi11" value="11" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=11";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                    <br>Non applicable <input type="checkbox" id="pcm12" name="pcmi12" value="12" onclick="checkthis(this.type,
                                    <?php echo date('Ymd', strtotime($date)); ?>,this.value,this.name,<?php echo $code; ?>,false)" 
                                    <?php 
                                        $select = "SELECT * FROM evaluations_old WHERE client_id='$code' AND date='$date' AND indicator_id=12";
                                        $retval_select = mysqli_query($link, $select);
                                        if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                                        echo 'checked';
                                        }
                                    ?> />
                                </summary>
                            </details>
                        </section>
                        <br><br><br><br><br><br>
                        <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 98%; height: 275px;" src="../consultation/invoice-co.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>"></iframe>
                    </DIV>
                    <DIV class="col-md-11" ID="GroupName6Div" STYLE="display:none; background-color:#FFF; top: 9%; width: 98%; height: 642px;">
                        <iframe src="../diagno.php?code=<?php echo $code; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>" style=" overflow:hidden; background-color:#FFF; left: 10px; top: 12%; width: 110%; height: 420px;" frameborder="0"></iframe>
                        <br>
                        <iframe style=" overflow:hidden; box-shadow: 0px 0px 10px 0px #000; border: 2px solid #F00; background-color:#FFF; left: 10px; top: 12%; width: 110%; height: 275px;" src="../consultation/invoice-co.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&categorie=<?php echo $categorie; ?>&date=<?php echo $date; ?>&period=<?php echo $period; ?>"></iframe>
                    </DIV>
                    <IFRAME ID="GroupName7Div" STYLE="display:block;background-color:#FFF; margin-top: 9%; width:99%; height: 642px;" src="../consultation/tabs-new-consult.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&categorie=<?php echo $categorie; ?>&service=<?php echo $service; ?>&uid=<?php echo $use_id; ?>"></IFRAME>
                    <?php
                        ////////////////////////////////////////voucher-numbering//////////////////////////////////////////////////   
                        if (!empty($date)) {
                        $az = mysqli_query($link, "SELECT DISTINCT voucher_no FROM orders WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1");
                        if (!$az) {
                        die('Could not Insert data: 8' . mysqli_error($link));
                        }
                        while ($rowv = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
                        $numb = $rowv['voucher_no'];
                        }

                        if ($insu == 'MUSA') {
                        echo '<iframe style="position:absolute; border: 0px solid #F00; height: 0px; width: 0px; background-color: #FFF; top:292px; left:500px;" src="numbering.php?id=' . $id . '&date=' . $date . '&insu=' . $insu . '"></iframe>';
                        }
                        }
                        ////////////////////////////////////////end-of-voucher-numbering//////////////////////////////////////////////////
                    ?>
                    <DIV class="col-md-11" ID="GroupName8Div" STYLE="display:none;background-color:#FFF; top: 9%; width: 98%; height: 642px; ">
                        <br>
                        <?php

                            if (isset($_GET['code']) || isset($_POST['code'])) {
                            $code = $_GET['code'] or $code = $_POST['code'];
                            $defper = "SELECT DISTINCT client_id, insurance, insurance_code, beneficiary FROM clients WHERE insurance_code='$code' OR client_id='$code' ";
                            $retvalper = mysqli_query($link, $defper);
                            if (!$retvalper) {
                            die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                            $id = $defrowper['client_id'];
                            echo '<b style="text-transform:uppercase;color:#000;"><center>' . $defrowper['beneficiary'] . ' - ' . $defrowper['insurance_code'] . ' - [' . $defrowper['insurance'] . '] - #' . $id . '</center></b>';
                            echo '<hr>';
                            echo '<center><table width="98%" class="table table-striped table-hover table-sm table-bordered text-dark" cellspacing="0" cellpadding="0">
                            <thead bgcolor="#09c" style="color:#fff;">
                            <th>MEDICAMENTS</th>
                            <th>Qty</th>						
                            <th>Unit Price</th>
                            <th colspan="0">Total</th>
                            <th colspan="">Consummation Date</th>
                            <th colspan="2">Time</th>
                            </thead>';
                            $defper = "SELECT * FROM orders WHERE client_id=$id AND type IN ('med','consommable') ORDER BY time DESC ";
                            $retvalper = mysqli_query($link, $defper);
                            if (!$retvalper) {
                            die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                            $typ = $defrowper['type'];
                            $it = $defrowper['item'];
                            $oid = $defrowper['order_id'];
                            echo '<form action="clients.php" method="post">';
                            if ($typ == 'consommable') {
                            $defpe = "SELECT name_consommable,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
                            $retvalpe = mysqli_query($link, $defpe);
                            if (!$retvalpe) {
                            die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
                            echo '<tr>';
                            echo '<td>' . $defrowpe['name_consommable'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
                            $t = $defrowpe['quantity'] * $defrowpe['unityp'];
                            echo '<td class="cent">' . $t . '</td>';
                            echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
                            echo '<input type="hidden" name="client2" value="' . $id . '">';
                            echo '<td class="cent">' . $defrowpe['date'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['time'] . '</td>';
                            echo '</form>';
                            echo '</tr>';
                            }
                            }

                            if ($typ == 'med') {
                            $defpe = "SELECT description,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,products WHERE orders.client_id=$id AND orders.item=products.prod_id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
                            $retvalpe = mysqli_query($link, $defpe);
                            if (!$retvalpe) {
                            die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
                            echo '<tr>';
                            echo '<td>' . $defrowpe['description'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
                            $t = $defrowpe['quantity'] * $defrowpe['unityp'];
                            echo '<td class="cent">' . $t . '</td>';
                            echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
                            echo '<input type="hidden" name="client2" value="' . $id . '">';
                            echo '<td class="cent">' . $defrowpe['date'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['time'] . '</td>';
                            echo '</form>';
                            echo '</tr>';
                            }
                            }

                            if ($typ == 'soins' || $typ == 'ambulance' || $typ == 'consultation' || $typ == 'laboratoire' || $typ == 'hospitalisation') {
                            $defpe = "SELECT act,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
                            $retvalpe = mysqli_query($link, $defpe);
                            if (!$retvalpe) {
                            die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
                            echo '<tr>';
                            echo '<td>' . $defrowpe['act'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
                            $t = $defrowpe['quantity'] * $defrowpe['unityp'];
                            echo '<td class="cent">' . $t . '</td>';
                            echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
                            echo '<input type="hidden" name="client2" value="' . $id . '">';
                            echo '<td class="cent">' . $defrowpe['date'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['time'] . '</td>';
                            echo '</form>';
                            echo '</tr>';
                            }
                            }

                            if ($typ == 'TM') {
                            $defpe = "SELECT * FROM orders WHERE client_id=$id AND item='$it' AND order_id='$oid' ORDER BY time DESC ";
                            $retvalpe = mysqli_query($link, $defpe);
                            if (!$retvalpe) {
                            die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
                            echo '<tr>';
                            echo '<td>' . $defrowpe['item'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
                            $t = $defrowpe['quantity'] * $defrowpe['unityp'];
                            echo '<td class="cent">' . $t . '</td>';
                            echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
                            echo '<input type="hidden" name="client2" value="' . $id . '">';
                            echo '<td class="cent">' . $defrowpe['date'] . '</td>';
                            echo '<td class="cent">' . $defrowpe['time'] . '</td>';
                            echo '</form>';
                            echo '</tr>';
                            }
                            }
                            }
                            echo '</table></center>';
                            }
                            }
                        ?>
                    </DIV>
                </div>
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
        <SCRIPT>
            function ShowRadioButtonDiv (IdBaseName, NumberOfButtons) {
                for (x=1;x<=NumberOfButtons;x++) {
                    CheckThisButton = IdBaseName + x;
                    ThisDiv = IdBaseName + x +'Div';
                if (document.getElementById(CheckThisButton).checked) {
                    document.getElementById(ThisDiv).style.display = "block";
                    }
                else {
                    document.getElementById(ThisDiv).style.display = "none";
                    }
                }
                return false;
            }
        </SCRIPT>

    </body>
</html> 