<?php
    $noon = date('12:00:00');
    $evening = date('17:30:00');
    $now = date('H:i:s');
    echo '<font color="white">';
    if ($now > $noon && $now < $evening) {
        echo 'Good Afternoon <a style="color:white;" href="userprofile.php?user=' . $_SESSION['name'] . '">' . ucwords($_SESSION['name']) . ' (' . $service1 . ')</a> !';
    } elseif ($now > $evening) {
        echo 'Good Evening <a style="color:white;" href="userprofile.php?user=' . $_SESSION['name'] . '">' . ucwords($_SESSION['name']) . ' (' . $service1 . ')</a> !';
    } else {
        echo 'Good Morning <a style="color:white;" href="userprofile.php?user=' . $_SESSION['name'] . '">' . ucwords($_SESSION['name']) . ' (' . $service1 . ')</a> !</font>';
    }
    echo '</font>';
?>
&nbsp;&nbsp;&nbsp;

<button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openForm();">INSURANCE CODE,NAME,..</button>
<button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openRec();">
    <?php
        $service = $_GET['service'];
        $date1 = date('Y-m-d');
        $products = "SELECT COUNT(DISTINCT client_id) AS tot FROM orders WHERE orders.date='$date1' AND orders.type NOT IN ('med','laboratoire') AND orders.done=0 AND orders.service='$service' ";
        $retval = mysqli_query($link, $products);
        if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            echo $row['tot'];
        }
    ?>
    Patient(s) are waiting
</button>
<button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openLabo();">
    <?php
    $date1 = date('Y-m-d');
    $prodcts = "SELECT COUNT(DISTINCT lab_results.client_id) AS tot FROM lab_results,orders,acts WHERE orders.type='laboratoire' AND orders.client_id=lab_results.client_id AND lab_results.date='$date1'  AND orders.done=3 AND orders.service='$service' AND lab_results.service=orders.service AND lab_results.done=0 AND lab_results.exam_id=acts.act_id AND orders.item=acts.act_id";
    $retal = mysqli_query($link, $prodcts);
    if (!$retal) {
        die('Could not get data: ' . mysqli_error($link));
    }
    while ($ro = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
        echo $ro['tot'];
    }
    ?>
    Patient(s) got lab results
</button>
            </div>

            <div class="col-md-2" style="top:8px;background-color:none;">
                <?php
                    if ($_SESSION['post'] != 'nurse' && $_SESSION['post'] != 'pharmacist' && $_SESSION['post'] != 'laboratin') {
                        echo '<a href="home.php"><img  style=" top: -3px; " src="img/home.png"  alt="Saisie"  /></a>';
                    }
                ?>
                <a href="applications.php"><img style="top: -3px; " src="../../img/app.png" /></a>
                <a href="login/logout.php"><img style="top: -3px; " src="img/logout.png" /></a>
                <a href="inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )"><img style="top: -3px; " src="img/coment2.png" />
                    <?php
                    $products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
                    $retval = mysqli_query($link, $products);
                    if (!$retval) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                        $msgs = $row['msgs'];
                        if ($msgs > 0) {
                            echo '<span class="blink" style="position:absolute; left: 640px; top: -22px; background-color:#FF0; border-radius:60%; ">';
                            echo $msgs;
                            echo '</span>';
                        }
                    }
                    ?>
                </a>
            </div>
            </div>
            </div>
            <div class="form-popup" id="myForm" style="top:6%;left:13%; background-color:none;">
                <div id="overv2" style="width:73%; left:27px; top:2px; background-color:#FFF; background-image:none;">
                    <iframe src="consult-search.php?service=<?php echo $service; ?>" style="width:100%;height:440px;border:0px solid #aaa;top:0px;"></iframe>
                    <div id="form_output"></div>
                </div>
                <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeForm()">X</button>
            </div>
            <div class="form-popup1" id="rec" style="top:6%;left:13%; background-color:none;">
                <div style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
                    <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeRec()">X</button>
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
                            <?php
                            $products1 = "SELECT DISTINCT client_id FROM orders WHERE date='$date1' AND done=0 ";
                            $retval1 = mysqli_query($link, $products1);
                            if (!$retval1) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                                $clien = $row1['client_id'];
                            }
                            $i = 0;
                            $clients = "SELECT DISTINCT beneficiary,orders.client_id,service,age FROM clients,orders WHERE clients.client_id=orders.client_id AND orders.type NOT IN ('med','laboratoire') AND orders.done=0 AND orders.date='$date1' AND orders.service='$service'";
                            $qry_run = mysqli_query($link, $clients);
                            if (!$qry_run) {
                                die('Could not get data:' . mysqli_error($link));
                            }
                            while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
                                $i++;
                                $clie = $rows['client_id'];
                                $agedate = $rows['age'];
                                $age = strtotime($agedate);
                                $today = date('Y-m-d');
                                $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                                $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                                $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

                                if ($i % 2 == 0) {
                                    echo '<tr bgcolor="#D9FFD9">';
                                } else {
                                    echo '<tr bgcolor="#FFF">';
                                }

                                echo '<form action="consultation.php?service=' . $service . '" method="post" target="_parent" name="form1"  >';
                                echo '<td><center>' . $i . '</center></td>';
                                echo '<td>' . ucfirst($rows['beneficiary']) . '</td>';
                                echo '<td><center>' . $clie . '</center></td>';
                                echo '<input type="hidden" name="code" value="' . $clie . '">';
                                echo'<input type="hidden" name="service" value="' . $service . '">';
                                echo'<input type="hidden" name="date" size="8" value="' . date('Y-m-d') . '"  autofocus="autofocus"/>';
                                echo ' <td width="70"><center><button class="button1" onclick="run(' . $service . ',' . $clie . ',' . date('Ymd') . ')"><span>Ok 1</span></button></center></td>';
                                echo '</form>';
                                echo '</tr>';
                            }
                            ?>
                        </table>
                    </center>
                    <br><br>
                </div>
            </div>
            <div class="form-popup2" id="labo" style="top:6%;left:13%; background-color:none;">
                <div style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
                    <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeLabo()">X</button>
                    <center>
                        <table width="98%" border="1" style="font-size:15px; border-collapse: collapse;margin:13px;" cellspacing="0" cellpadding="0">
                            <tr bgcolor="#CCCCCC">
                                <th colspan="5" style="font-size:20px;">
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
                                    <center>Exams & Results</center>
                                </th>
                                <th>
                                    <center>Select</center>
                                </th>
                            </tr>
                            <?php
                            $prducts1 = "SELECT DISTINCT client_id FROM lab_results WHERE date='$date1'";
                            $reval1 = mysqli_query($link, $prducts1);
                            if (!$reval1) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($rw1 = mysqli_fetch_array($reval1, MYSQLI_ASSOC)) {
                                $clen = $rw1['client_id'];
                            }
                            $i = 0;
                            $cients = "SELECT DISTINCT beneficiary,lab_results.client_id,orders.type,orders.done FROM clients,lab_results,orders,acts WHERE  orders.type='laboratoire' AND clients.client_id=lab_results.client_id AND lab_results.date='$date1' AND orders.done=3 AND orders.service='$service' AND lab_results.service=orders.service AND lab_results.done=0 AND lab_results.exam_id=acts.act_id AND orders.item=acts.act_id";
                            $qry_run = mysqli_query($link, $cients);
                            if (!$qry_run) {
                                die('Could not get data:' . mysqli_error($link));
                            }
                            while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
                                $i++;
                                $lien = $rows['client_id'];
                                $benef = $rows['beneficiary'];
                                if ($i % 2 == 0) {
                                    echo '<tr bgcolor="#D9FFD9">';
                                } else
                                    echo '<tr bgcolor="#FFF">';
                                echo '<form action="consultation.php?service=' . $service . '" method="post" target="_parent" name="form1"  >';
                                echo '<td><center>' . $i . '</center></td>';
                                echo '<td>' . ucfirst($benef) . '</td>';
                                echo '<td><center>' . $lien . '</center></td>';
                                echo '<td>';
                                $j = 1;
                                $com = "SELECT * FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id='$lien' AND lab_results.date='$date1'";
                                $com_run = mysqli_query($link, $com);
                                if (!$com_run) {
                                    die('Could not get data:' . mysqli_error($link));
                                }
                                while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
                                    $act = $rws['act'];
                                    $result = $rws['pos_neg_result'];
                                    $comment = $rws['comment'];
                                    echo '&nbsp;' . $j++ . '- ' . $act . '&nbsp;' . '(';
                                    if ($result == '3') {
                                        echo '<font color="#006600">Negatif</font>';
                                    } elseif ($result == '1') {
                                        echo '<font color="#FF0000">Positif</font>';
                                    } elseif ($result == '2') {
                                        echo '<font color="#0033FF">' . $comment . '</font>';
                                    } else {
                                        echo '<font color="#FF00FF">' . $result . '</font>';
                                    }
                                    echo ')<br>';
                                }
                                echo '</td>';
                                echo '<input type="hidden" name="code" value="' . $lien . '">
                    <input type="hidden" name="service" value="' . $service . '">';
                                // $datex=date('Y-m-d',strtotime());
                                $com = "SELECT orders.date FROM orders,acts WHERE client_id='$lien' AND acts.act_id=orders.item ";
                                $com_run = mysqli_query($link, $com);
                                if (!$com_run) {
                                    die('Could not get data:' . mysqli_error($link));
                                }
                                while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
                                    $date = $rws['date'];

                                    echo ' <input type="hidden" name="date" size="8" value="' . $date . '"  autofocus="autofocus"/>';
                                }
                                echo ' <td width="70"><center><button class="button1" onclick="run(' . $service . ',' . $lien . ',' . date('Ymd') . ')"><span>Ok </span></button></center></td>';
                                echo '</form>';
                                echo '</tr>';
                            }
                            ?>
                        </table>
                    </center>
                    <br><br>
                </div>
            </div>


            <?php include('head.php'); ?>
            <title>.::CONSULTATIONS::.</title>
            </head>

            <body id="home" class="text-dark">
                <nav class="navbar navbar-expand-sm bg-primary navbar-dark fixed-top show">
                    <div class="container">
                        <?php
                        $noon = date('12:00:00');
                        $evening = date('17:30:00');
                        $now = date('H:i:s');
                        if ($now > $noon && $now < $evening) {
                            echo '<a class="navbar-brand" href="userprofile.php?user=' . $_SESSION['name'] . '">Good Afternoon ' . ucwords($_SESSION['name']) . ' !</a>';
                        } elseif ($now > $evening) {
                            echo '<a class="navbar-brand" href="userprofile.php?user=' . $_SESSION['name'] . '">Good Evening ' . ucwords($_SESSION['name']) . ' !</a>';
                        } else {
                            echo '<a class="navbar-brand" href="userprofile.php?user=' . $_SESSION['name'] . '">Good Morning ' . ucwords($_SESSION['name']) . ' !</a>';
                        }
                        ?>
                        &nbsp;&nbsp;&nbsp;

                        <button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openForm();">INSURANCE CODE,NAME,..</button>&nbsp;&nbsp;&nbsp;
                        <button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openRec();">
                            <?php
                            $service = $_GET['service'];
                            $date1 = date('Y-m-d');
                            $products = "SELECT COUNT(DISTINCT client_id) AS tot FROM orders WHERE orders.date='$date1' AND orders.type NOT IN ('med','laboratoire') AND orders.done=0 AND orders.service='$service' ";
                            $retval = mysqli_query($link, $products);
                            if (!$retval) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                echo $row['tot'];
                            }
                            ?>
                            Patient(s) are waiting
                        </button>&nbsp;&nbsp;&nbsp;
                        <button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openLabo();">
                            <?php
                            $date1 = date('Y-m-d');
                            $prodcts = "SELECT COUNT(DISTINCT lab_results.client_id) AS tot FROM lab_results,orders,acts WHERE orders.type='laboratoire' AND orders.client_id=lab_results.client_id AND lab_results.date='$date1'  AND orders.done=3 AND orders.service='$service' AND lab_results.service=orders.service AND lab_results.done=0 AND lab_results.exam_id=acts.act_id AND orders.item=acts.act_id";
                            $retal = mysqli_query($link, $prodcts);
                            if (!$retal) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($ro = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                                echo $ro['tot'];
                            }
                            ?>
                            Patient(s) got lab results
                        </button>
                        <button class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                            <span class="navbar-toggler-icon">
                                <?php
                                $products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
                                $retval = mysqli_query($link, $products);
                                if (!$retval) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                    $msgs = $row['msgs'];
                                    if ($msgs > 0) {
                                        echo '<span class="badge blink badge-warning" style="background-color:#FF0; border-radius:60%; ">';
                                        echo $msgs;
                                        echo '</span>';
                                    }
                                }
                                ?>
                            </span>
                        </button>
                        <div class="collapse navbar-collapse" id="navbarCollapse">
                            <ul class="navbar-nav ml-auto">
                                <li class="nav-item ml-auto">
                                    <?php
                                    if ($_SESSION['post'] != 'nurse' && $_SESSION['post'] != 'pharmacist' && $_SESSION['post'] != 'laboratin') {
                                        echo '<a href="homex.php" class="nav-link text-dark"><span class="fas fa-home h3"></span> </a>';
                                    }
                                    ?>
                                </li>
                                <li class="nav-item ml-auto">
                                    <a href="applicationsx.php" class="nav-link text-dark"><i class="fas fa-qrcode h3"></i> </a>
                                </li>
                                <li class="nav-item ml-auto">
                                    <a href="logout.php" class="nav-link text-dark"><i class="fas fa-power-off h3"></i> </a>
                                </li>
                                <li class="nav-item ml-auto">
                                    <a href="inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe', width:1400,height:600} )" class="nav-link text-dark"><i class="far fa-comment-alt h3"></i>
                                        <?php
                                        $products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
                                        $retval = mysqli_query($link, $products);
                                        if (!$retval) {
                                            die('Could not get data: ' . mysqli_error($link));
                                        }
                                        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                            $msgs = $row['msgs'];
                                            if ($msgs > 0) {
                                                echo '<span class="badge blink badge-warning" style="background-color:#FF0; border-radius:60%; ">';
                                                echo $msgs;
                                                echo '</span>';
                                            }
                                        }
                                        ?>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </nav>

                <div class="form-popup" id="myForm" style="top:6%;left:13%; background-color:none;">
                    <div id="overv2" style="width:73%; left:27px; top:2px; background-color:#FFF; background-image:none;">
                        <iframe src="consult-search.php?service=<?php echo $service; ?>" style="width:100%;height:440px;border:0px solid #aaa;top:0px;"></iframe>
                        <div id="form_output"></div>
                    </div>
                    <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeForm()">X</button>
                </div>
                <div class="form-popup1" id="rec" style="top:6%;left:13%; background-color:none;">
                    <div style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
                        <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeRec()">X</button>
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
                                <?php
                                $products1 = "SELECT DISTINCT client_id FROM orders WHERE date='$date1' AND done=0 ";
                                $retval1 = mysqli_query($link, $products1);
                                if (!$retval1) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                                    $clien = $row1['client_id'];
                                }
                                $i = 0;
                                $clients = "SELECT DISTINCT beneficiary,orders.client_id,service,age FROM clients,orders WHERE clients.client_id=orders.client_id AND orders.type NOT IN ('med','laboratoire') AND orders.done=0 AND orders.date='$date1' AND orders.service='$service'";
                                $qry_run = mysqli_query($link, $clients);
                                if (!$qry_run) {
                                    die('Could not get data:' . mysqli_error($link));
                                }
                                while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
                                    $i++;
                                    $clie = $rows['client_id'];
                                    $agedate = $rows['age'];
                                    $age = strtotime($agedate);
                                    $today = date('Y-m-d');
                                    $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                                    $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                                    $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

                                    if ($i % 2 == 0) {
                                        echo '<tr bgcolor="#D9FFD9">';
                                    } else {
                                        echo '<tr bgcolor="#FFF">';
                                    }

                                    echo '<form action="consultation.php?service=' . $service . '" method="post" target="_parent" name="form1"  >';
                                    echo '<td><center>' . $i . '</center></td>';
                                    echo '<td>' . ucfirst($rows['beneficiary']) . '</td>';
                                    echo '<td><center>' . $clie . '</center></td>';
                                    echo '<input type="hidden" name="code" value="' . $clie . '">
            <input type="hidden" name="service" value="' . $service . '">
            <input type="hidden" name="date" size="8" value="' . date('Y-m-d') . '"  autofocus="autofocus"/>';
                                    echo ' <td width="70"><center><button class="button1" onclick="run(' . $service . ',' . $clie . ',' . date('Ymd') . ')"><span>Ok </span></button></center></td>';
                                    echo '</form>';
                                    echo '</tr>';
                                }
                                ?>
                            </table>
                        </center>
                        <br><br>
                    </div>
                </div>
                <div class="form-popup2" id="labo" style="top:6%;left:13%; background-color:none;">
                    <div style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
                        <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeLabo()">X</button>
                        <center>
                            <table width="98%" border="1" style="font-size:15px; border-collapse: collapse;margin:13px;" cellspacing="0" cellpadding="0">
                                <tr bgcolor="#CCCCCC">
                                    <th colspan="5" style="font-size:20px;">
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
                                        <center>Exams & Results</center>
                                    </th>
                                    <th>
                                        <center>Select</center>
                                    </th>
                                </tr>
                                <?php
                                $prducts1 = "SELECT DISTINCT client_id FROM lab_results WHERE date='$date1'";
                                $reval1 = mysqli_query($link, $prducts1);
                                if (!$reval1) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($rw1 = mysqli_fetch_array($reval1, MYSQLI_ASSOC)) {
                                    $clen = $rw1['client_id'];
                                }
                                $i = 0;
                                $cients = "SELECT DISTINCT beneficiary,lab_results.client_id,orders.type,orders.done FROM clients,lab_results,orders,acts WHERE  orders.type='laboratoire' AND clients.client_id=lab_results.client_id AND lab_results.date='$date1' AND orders.done=3 AND orders.service='$service' AND lab_results.service=orders.service AND lab_results.done=0 AND lab_results.exam_id=acts.act_id AND orders.item=acts.act_id";
                                $qry_run = mysqli_query($link, $cients);
                                if (!$qry_run) {
                                    die('Could not get data:' . mysqli_error($link));
                                }
                                while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
                                    $i++;
                                    $lien = $rows['client_id'];
                                    $benef = $rows['beneficiary'];
                                    if ($i % 2 == 0) {
                                        echo '<tr bgcolor="#D9FFD9">';
                                    } else
                                        echo '<tr bgcolor="#FFF">';
                                    echo '<form action="consultation.php?service=' . $service . '" method="post" target="_parent" name="form1"  >';
                                    echo '<td><center>' . $i . '</center></td>';
                                    echo '<td>' . ucfirst($benef) . '</td>';
                                    echo '<td><center>' . $lien . '</center></td>';
                                    echo '<td>';
                                    $j = 1;
                                    $com = "SELECT * FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id='$lien' AND lab_results.date='$date1'";
                                    $com_run = mysqli_query($link, $com);
                                    if (!$com_run) {
                                        die('Could not get data:' . mysqli_error($link));
                                    }
                                    while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
                                        $act = $rws['act'];
                                        $result = $rws['pos_neg_result'];
                                        $comment = $rws['comment'];
                                        echo '&nbsp;' . $j++ . '- ' . $act . '&nbsp;' . '(';
                                        if ($result == '3') {
                                            echo '<font color="#006600">Negatif</font>';
                                        } elseif ($result == '1') {
                                            echo '<font color="#FF0000">Positif</font>';
                                        } elseif ($result == '2') {
                                            echo '<font color="#0033FF">' . $comment . '</font>';
                                        } else {
                                            echo '<font color="#FF00FF">' . $result . '</font>';
                                        }
                                        echo ')<br>';
                                    }
                                    echo '</td>';
                                    echo '<input type="hidden" name="code" value="' . $lien . '">
                    <input type="hidden" name="service" value="' . $service . '">';
                                    // $datex=date('Y-m-d',strtotime());
                                    $com = "SELECT orders.date FROM orders,acts WHERE client_id='$lien' AND acts.act_id=orders.item ";
                                    $com_run = mysqli_query($link, $com);
                                    if (!$com_run) {
                                        die('Could not get data:' . mysqli_error($link));
                                    }
                                    while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
                                        $date = $rws['date'];

                                        echo ' <input type="hidden" name="date" size="8" value="' . $date . '"  autofocus="autofocus"/>';
                                    }
                                    echo ' <td width="70"><center><button class="button1" onclick="run(' . $service . ',' . $lien . ',' . date('Ymd') . ')"><span>Ok </span></button></center></td>';
                                    echo '</form>';
                                    echo '</tr>';
                                }
                                ?>
                            </table>
                        </center>
                        <br><br>
                    </div>
                </div>


                <script>
                    function openForm() {
                        document.getElementById("myForm").style.display = "block";
                    }

                    function openLabo() {
                        document.getElementById("labo").style.display = "block";
                    }

                    function openRec() {
                        document.getElementById("rec").style.display = "block";
                    }

                    function openInfo() {
                        document.getElementById("info").style.display = "block";
                    }

                    function closeForm() {
                        document.getElementById("myForm").style.display = "none";
                    }

                    function closeLabo() {
                        document.getElementById("labo").style.display = "none";
                    }

                    function closeRec() {
                        document.getElementById("rec").style.display = "none";
                    }

                    function closeInfo() {
                        document.getElementById("info").style.display = "none";
                    }
                </script>