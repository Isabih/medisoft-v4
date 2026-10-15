<?php include(__DIR__ . '/head.php'); ?>
<?php include(__DIR__ . '/../link.php') ?>
<title>.::APPLICATIONS::.</title>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* @media screen and (max-width: 800px) {
*{
width: 100%;
}
.navbar-nav ml-auto{
margin-top:0;
}
} */
    </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body id="home" class="text-dark" onload="startTime()">
    <nav class="navbar navbar-expand-sm bg-primary navbar-dark fixed-top show">
        <font size="5" color="white" face="DigifaceWide">
            <div id="txt"></div>
        </font>
        <div class="container">
            <?php
            // ========Mustapha code================
            // require('../pcmi/pcmi.class.php');
            // $cashFile ='../../database'.DIRECTORY_SEPARATOR.'register.json';
            // $data = array(); 
            //======================================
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
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
            <button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openLabo2();">
                <?php
                $date1 = date('Y-m-d');
                $da = date('Y-m-d', strtotime($date1 . ' - 7 days'));
                $r = 0;
                // $prodcts = "SELECT COUNT(DISTINCT lab_results.client_id) AS tot FROM lab_results,orders,acts WHERE orders.type='laboratoire' AND orders.client_id=lab_results.client_id AND orders.done=3 AND lab_results.service=orders.service AND lab_results.done=0 AND lab_results.exam_id=acts.act_id AND orders.item=acts.act_id";
                $prodcts = "SELECT COUNT(DISTINCT orders.client_id) AS tot FROM orders WHERE orders.type='laboratoire' AND orders.done!=3 AND orders.date BETWEEN '$da' AND '$date1'";
                $retal = mysqli_query($link, $prodcts);
                if (!$retal) {
                    die('Could not get data: ' . mysqli_error($link));
                }
                while ($ro = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                    $cidd = $ro['tot'];

                    // $pro = "SELECT DISTINCT orders.date FROM orders,acts WHERE orders.item=acts.act_id AND orders.type='laboratoire' AND client_id=$cid";
                    // $reta = mysqli_query($link, $pro);
                    // if (!$reta) { die('Could not get data: ' . mysqli_error($link)); }
                    // while ($roc = mysqli_fetch_array($reta, MYSQLI_ASSOC)) {        
                    //     $dt = $roc['date'];

                    //     $com_run = mysqli_query($link, "SELECT * FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id=$cid AND lab_results.date='$dt'");
                    //     if (!$com_run) { die('Could not get data:' . mysqli_error($link)); }
                    //     if(mysqli_num_rows($com_run)<1){
                    //         $r++;
                    //     }
                    // }
                    echo $cidd;
                }
                ?>
                &nbsp;Patient(s) got no results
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
                  <li class="nav-item ml-auto d-flex align-items-center"><span data-ms-lang-slot></span></li>
                    <li class="nav-item ml-auto">
                        <?php
                        if ($_SESSION['post'] != 'nurse' && $_SESSION['post'] != 'pharmacist' && $_SESSION['post'] != 'laboratin'  && $_SESSION['post'] != 'babyl') {
                            echo '<a href="../homex.php" class="nav-link text-dark"><span class="fas fa-home h3"></span> </a>';
                        } elseif ($_SESSION['post'] == 'babyl') {
                            echo '<a href="../homeb.php" class="nav-link text-dark"><span class="fas fa-home h3"></span> </a>';
                        }
                        ?>
                    </li>
                    <li class="nav-item ml-auto">
                        <a href="../applications1x.php" class="nav-link text-dark"><i class="fas fa-qrcode h3"></i> </a>
                    </li>
                    <li class="nav-item ml-auto">
                        <a href="../logout.php" class="nav-link text-dark"><i class="fas fa-power-off h3"></i> </a>
                    </li>
                    <li class="nav-item ml-auto">
                        <a href="../inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe', width:1400,height:600} )" class="nav-link text-dark"><i class="far fa-comment-alt h3"></i>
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
    <div class="card" style="background: rgba(0%,50%,75%,0.4);box-shadow: 0px 0px 5px 0px #000;top: 62px;">
        <div class="form-popup2" id="labo2" style="top:6%;left:13%; background-color:none;">
            <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeLabo2()">X</button>
            <div style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
                <center>
                    <table width="98%" border="1" style="font-size:15px; border-collapse: collapse;margin:13px;" cellspacing="0" cellpadding="0">
                        <tr bgcolor="#CCCCCC">
                            <th colspan="5" style="font-size:20px;">
                                <center>Waiting Results</center>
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
                                <center>Date</center>
                            </th>
                            <th>
                                <center>Select</center>
                            </th>
                        </tr>
                        <?php
                        $prducts1s = "SELECT DISTINCT client_id FROM lab_results WHERE done=0";
                        $reval1s = mysqli_query($link, $prducts1s);
                        if (!$reval1s) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        while ($rw1s = mysqli_fetch_array($reval1s, MYSQLI_ASSOC)) {
                            $clens = $rw1s['client_id'];
                        }
                        $i = 0;
                        //////
                        $date11 = date('Y-m-d');
                        $da1 = date('Y-m-d', strtotime($date11 . ' - 7 days'));
                        $r1 = 0;
                        $prodcts1 = "SELECT DISTINCT orders.client_id AS tot FROM orders WHERE orders.type='laboratoire' AND orders.done!=3 AND orders.date BETWEEN '$da1' AND '$date11'";
                        $retal1 = mysqli_query($link, $prodcts1);
                        if (!$retal1) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        while ($ro1 = mysqli_fetch_array($retal1, MYSQLI_ASSOC)) {
                            $cid1 = $ro1['tot'];
                            $cientss = "SELECT * FROM patients WHERE patient_id='$cid1'";
                            $qry_runs = mysqli_query($link, $cientss);
                            if (!$qry_runs) {
                                die('Could not get data:' . mysqli_error($link));
                            }
                            while ($rowss = mysqli_fetch_array($qry_runs, MYSQLI_ASSOC)) {
                                $i++;
                                $liens = $rowss['client_id'];
                                $benef = $rowss['beneficiary'];
                                if ($i % 2 == 0) {
                                    echo '<tr bgcolor="#D9FFD9">';
                                } else
                                    echo '<tr bgcolor="#FFF">';
                                echo '<form action="../labo/labox.php" method="post" target="_parent" name="form1"  >';
                                echo '<td><center>' . $i . '</center></td>';
                                echo '<td>' . ucfirst($benef) . '</td>';
                                echo '<td><center>' . $liens . '</center></td>';
                                echo '<input type="hidden" name="code" value="' . $liens . '">';
                                echo '<td>';
                                $pro1 = "SELECT DISTINCT orders.date FROM orders WHERE orders.type='laboratoire' AND orders.done!=3 AND client_id=$cid1 AND orders.date BETWEEN '$da1' AND '$date11'";
                                $reta1 = mysqli_query($link, $pro1);
                                if (!$reta1) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($roc1 = mysqli_fetch_array($reta1, MYSQLI_ASSOC)) {
                                    $dt1 = $roc1['date'];
                                    echo '<span style=" border-bottom:1px solid #000;">' . $dt1 . '</span><br>';
                                }
                                echo '</td>';
                                echo ' <td width="70">';
                                $pro11 = "SELECT DISTINCT orders.date FROM orders WHERE orders.type='laboratoire' AND orders.done!=3 AND client_id=$cid1 AND orders.date BETWEEN '$da1' AND '$date11'";
                                $reta12 = mysqli_query($link, $pro11);
                                if (!$reta12) {
                                    die('Could not get data: ' . mysqli_error($link));
                                }
                                while ($roc12 = mysqli_fetch_array($reta12, MYSQLI_ASSOC)) {
                                    $dt12 = $roc12['date'];
                                    echo ' <input type="hidden" name="date" size="8" value="' . $dt12 . '"  autofocus="autofocus"/>';
                                    echo '<center><button class="button1"><span>Ok </span></button></center>';
                                }
                                echo '</td>';
                                echo '</form>';
                                echo '</tr>';
                            }
                            // echo $cid1.'<br>';

                            $com_run1 = mysqli_query($link, "SELECT * FROM lab_results WHERE lab_results.client_id=$cid1 AND lab_results.date='$dt1'");
                            if (!$com_run1) {
                                die('Could not get data:' . mysqli_error($link));
                            }
                            if (mysqli_num_rows($com_run1) < 1) {
                                $r1++;
                                //         }
                                //     }
                                // }
                                /////   
                                // }
                            }
                        }
                        // $today=date('Y-m-d');
                        // $period = date("F-Y", strtotime($today));
                        // $time = date('Y-m-d H:i:s');

                        ?>
                    </table>
                </center>
                <br><br>
            </div>
        </div>
    </div>
    <script>
        function openLabo2() {
            document.getElementById("labo2").style.display = "block";
        }

        function openInfo() {
            document.getElementById("info").style.display = "block";
        }

        function closeLabo2() {
            document.getElementById("labo2").style.display = "none";
        }

        function closeInfo() {
            document.getElementById("info").style.display = "none";
        }
    </script>