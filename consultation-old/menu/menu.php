<?php include('head.php'); ?>
<title>.::APPLICATIONS::.</title>
</head>

<body id="home" class="text-dark">
    <nav class="navbar navbar-expand-sm navbar-dark fixed-top show">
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

            <button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openForm();">INSURANCE CODE,NAME,..</button>
            &nbsp;&nbsp;&nbsp;
            <!-- <button id="Button1" style="opacity: 0.12;" class="btn btn-secondary" onclick="openRec();">
                <?php
                $service = $_GET['service'];
                $user=$_SESSION['user_id'];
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
            </button>&nbsp;&nbsp;&nbsp; -->
            <button id="Button1" style="opacity: 0.8;" class="btn btn-danger" onclick="openLabo2();">
                <?php
                $date1 = date('Y-m-d');
                if (!$retal = mysqli_query($link, "SELECT COUNT(DISTINCT orders.client_id) AS tot FROM orders WHERE orders.cache IN (0,2) AND orders.service='$service' AND date='$date1'")) {
                    die('Could not get data: ' . mysqli_error($link));
                }
                while ($ro = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                    echo $ro['tot'];
                }
                ?>
                Patient(s) not completed
            </button>&nbsp;&nbsp;&nbsp;
            <button id="Button1" style="opacity: 0.8;" class="btn btn-secondary" onclick="openLabo();">
                <?php
                $date1 = date('Y-m-d');
                $prodcts = "SELECT COUNT(DISTINCT lab_results.client_id) AS tot FROM lab_results,orders,acts WHERE orders.type='laboratoire' AND orders.client_id=lab_results.client_id AND lab_results.date='$date1'  AND orders.done=3 AND orders.service='$service' AND lab_results.service=orders.service AND lab_results.done=0 AND lab_results.exam_id=acts.act_id AND orders.item=acts.act_id AND orders.user=$user";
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
                            echo '<a href="../homex.php" class="nav-link text-dark"><span class="fas fa-home h3"><img src="../img/home.png" alt=""></span> </a>';
                        }
                        ?>
                    </li>
                    <li class="nav-item ml-auto">
                        <a href="../applications1x.php" class="nav-link text-dark"><img src="../img/app.png" alt=""></i> </a>
                    </li>
                    <li class="nav-item ml-auto">
                        <a href="../logout.php" class="nav-link text-dark"><i class="fas fa-power-off h3"><img src="../img/logout.png" alt=""></i> </a>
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

    <div class="form-popup" id="myForm" style="top:6%;left:13%; background-color:none;">
        <div id="overv2" style="width:73%; left:27px; top:2px; background-color:#FFF; background-image:none;">
            <iframe src="consult-search.php?service=<?php echo $service; ?>" style="width:100%;height:440px;border:0px solid #aaa;top:0px;"></iframe>
            <div id="form_output"></div>
        </div>
        <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeForm()">X</button>
    </div>
    <div class="form-popup1" id="rec" style="width:43%; top:6%;left:33%; background-color:none;">
        <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeRec()">X</button>
        <!-- <div id="overv2" style="width:73%; left:27px; top:2px; background-color:#FFF; background-image:none;"> -->
        <iframe src="labo-list.php?service=<?php echo $service; ?>" style="width:100%;height:440px;border:0px solid #aaa;top:0px;"></iframe>
        <div id="form_output"></div>
        <!-- </div> -->
    </div>
    <div class="form-popup2" id="labo" style="top:6%;left:13%; background-color:none;">
        <div style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
            <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeLabo()">X</button>
            <center>
                <table width="98%" border="1" style="font-size:15px; border-collapse: collapse;margin:13px;" cellspacing="0" cellpadding="0">
                    <div class="col-md-5 form-group d-flex mt-2">
                        <!-- <label class="font-weight-bold" for="">Search &emsp;</label> -->
                        <input type="text" class="form-control" style="width:85%; padding:4px; margin-left:15px;margin-top:4px;margin-bottom:4px;" placeholder="Search Client nnn" id="searchInput2">
                    </div>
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
                    <tbody id="tableBody2">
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
                            echo '<input type="hidden" name="code" value="' . $lien . '"><input type="hidden" name="service" value="' . $service . '">';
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
                    </tbody>

                </table>
            </center>
            <br><br>
        </div>
    </div>
    <div class="form-popup2" id="labo2" style="top:6%;left:13%; background-color:none;">
        <div style="border: 1px solid #069; width:auto; height:300px; overflow:auto; border-radius:10px;background-color:#B7E1F7;">
            <button type="button" style="top:126px; background-color:#f00;color:#fff;" onclick="closeLabo2()">X</button>
            <center>
                <table width="98%" border="1" style="font-size:15px; border-collapse: collapse;margin:13px;" cellspacing="0" cellpadding="0">
                    <div class="col-md-5 form-group d-flex mt-2">
                        <!-- <label class="font-weight-bold" for="">Search &emsp;</label> -->
                        <input type="text" class="form-control" style="width:85%; padding:4px; margin-left:15px;margin-top:4px;margin-bottom:4px;" placeholder="Search Client" id="searchInput">
                    </div>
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
                            <center>Status</center>
                        </th>
                        <th>
                            <center>Select</center>
                        </th>
                    </tr>
                    <tbody id="tableBody">
                        <?php
                        $i = 0;
                        $date12 = date('Y-m-d');
                        $qry_runs = mysqli_query($link, "SELECT DISTINCT beneficiary,age,clients.client_id,orders.cache FROM clients,orders WHERE orders.cache IN (0,2) AND orders.service='$service' AND orders.date='$date12' AND clients.client_id=orders.client_id");
                        if (!$qry_runs) {
                            die('Could not get data:' . mysqli_error($link));
                        }
                        while ($rowss = mysqli_fetch_array($qry_runs, MYSQLI_ASSOC)) {
                            $i++;
                            $liens = $rowss['client_id'];
                            $benef = $rowss['beneficiary'];
                            $cache = $rowss['cache'];
                            $agedate = $rowss['age'];
                            $today = date('Y-m-d');
                            $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                            $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                            $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
                            if ($i % 2 == 0) {
                                echo '<tr bgcolor="#D9FFD9">';
                            } else
                                echo '<tr bgcolor="#FFF">';

                            if ($days <= 6) {
                                echo '<form action="pcmi-yellow.php?service=' . $service . '" method="post" target="_parent" name="form1">';
                            } elseif ($days >= 7 && $months < 2) {
                                echo '<form action="pcmi-red.php?service=' . $service . '" method="post" target="_parent" name="form1">';
                            } elseif ($months >= 2 && $years < 5) {
                                echo '<form action="../pcmi/pcmi.php?service=' . $service . '" method="post" target="_parent" name="form1">';
                            } elseif ($years >= 5) {
                                echo '<form action="consultation.php?service=' . $service . '" method="post" target="_parent" name="form1">';
                            } elseif ($service != 1 or $service != 7) {

                                echo '<form action="consultation.php?service=' . $service  . '" method="post" target="_parent" name="form1"  >';
                            }
                            echo '<td><center>' . $i . '</center></td>';
                            echo '<td>' . ucfirst($benef) . '</td>';
                            echo '<td><center>' . $liens . '</center></td>';
                            echo '<td>';
                            if ($cache == 0) {
                                echo '<center><span class="badge badge-danger">Uncompleted</span></center>';
                            } elseif ($cache == 2) {
                                echo '<center><span class="badge badge-danger">Under modification</span></center>';
                            }
                            echo '</td>';
                            echo '<input type="hidden" name="code" value="' . $liens . '">
                                <input type="hidden" name="service" value="' . $service . '">';
                            echo ' <input type="hidden" name="date" value="' . $date12 . '"/>';
                            // $datex=date('Y-m-d',strtotime());
                            // $coms = "SELECT orders.date FROM orders,acts WHERE client_id='$liens' AND acts.act_id=orders.item ";
                            // $coms_run = mysqli_query($link, $coms);
                            // if (!$coms_run) {
                            //     die('Could not get data:' . mysqli_error($link));
                            // }
                            // while ($rwss = mysqli_fetch_array($coms_run, MYSQLI_ASSOC)) {
                            //     $dated = $rwss['date'];

                            // }
                            echo ' <td width="70"><center><button class="button1" onclick="run(' . $service . ',' . $liens . ',' . date('Ymd') . ')"><span>Ok </span></button></center></td>';
                            echo '</form>';
                            echo '</tr>';
                        }
                        $today = date('Y-m-d');
                        $period = date("F-Y", strtotime($today));
                        $time = date('Y-m-d H:i:s');
                        ?>
                    </tbody>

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

        function openLabo2() {
            document.getElementById("labo2").style.display = "block";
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

        function closeLabo2() {
            document.getElementById("labo2").style.display = "none";
        }

        function closeRec() {
            document.getElementById("rec").style.display = "none";
        }

        function closeInfo() {
            document.getElementById("info").style.display = "none";
        }
    </script>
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
        const searchInput2 = document.getElementById('searchInput2');
        const tableBody2 = document.getElementById('tableBody2');

        searchInput2.addEventListener('input', function() {
            const searchValue = this.value.toLowerCase();

            // Loop through each row in the table body
            const rows = tableBody2.getElementsByTagName('tr');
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