<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
    <style>
        .button {
            border: hidden;
            display: inline-block;
            border-radius: 4px;
            background-color: #096;
            color: #FFFFFF;
            text-align: center;
            font-size: 16px;
            padding: 10px;
            width: auto;
            transition: all 0.5s;
            cursor: pointer;
            margin: 2px;
        }

        .button span {
            cursor: pointer;
            display: inline-block;
            position: relative;
            transition: 0.5s;
        }

        .button span:after {
            content: '+';
            position: absolute;
            opacity: 0;
            top: 0;
            right: -20px;
            transition: 0.5s;
        }

        /* .button:hover span { padding-right: 25px;} */
        .button1 {
            border: hidden;
            display: inline-block;
            border-radius: 4px;
            color: #FFFFFF;
            text-align: center;
            font-size: 16px;
            padding: 3px;
            width: auto;
            transition: all 0.5s;
            cursor: pointer;
            margin: 2px;
            background-image: url(img/print-button.png);
            background-repeat: no-repeat;
        }

        .button1 span {
            cursor: pointer;
            display: inline-block;
            position: relative;
            transition: 0.5s;
        }

        .button:hover span:after {
            opacity: 1;
            right: 0;
        }

        .test:hover {
            background-color: #F4F4F4;
        }

        input,
        select {
            border: 1px solid #069;
            height: 22px;
            padding-left: 30px;
            font-size: 16px;
        }
    </style>
</head>

<body>
    <?php
    session_start();
    include(__DIR__ . '/link.php');
    $user = $_SESSION['user_id'];
    ?>
    <form action="stock-perte.php" method="POST">
        <table>
            <tr>
                <td>
                    How<br />
                    <textarea name="observation" rows="2" cols="29"></textarea>
                </td>
            </tr>
            <tr>
                <td>
                    Batch No<br />
                    <input type="hidden" name="date" value="<?php echo date('Y-m-d') ?>" />
                    <input type="text" name="batchno" />
                </td>
            </tr>
            <tr>
                <td>
                    <?php
                    $products = "SELECT * FROM products ORDER BY description ASC  ";
                    echo '<select style="width:250px; height:30px;" name="product" id="product">';
                    echo '<option  value="">Select a drug</option>';
                    $retval = mysqli_query($link, $products);
                    if (! $retval) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                        // Current stock for this product: the balance left
                        // after its most recent movement in the stock table
                        // (the same table/column the INSERT below reads its
                        // running balance from).
                        $prodId = $row['prod_id'];
                        $stockQty = 0;
                        $stockRes = mysqli_query($link, "SELECT balance FROM stock WHERE prod_id=$prodId ORDER BY stock_id DESC LIMIT 1");
                        if ($stockRes && ($stockRow = mysqli_fetch_assoc($stockRes))) {
                            $stockQty = $stockRow['balance'];
                        }
                        echo '<option  value="' . $prodId . '" data-stock="' . $stockQty . '">' . $row['description'] . '</option>';
                    }
                    echo '</select>';
                    ?><br />
                </td>
                <input type="hidden" name="from_to" value="Loss" />
                <td><input type="text" size="3" placeholder='Qty' name="issued" /></td>
                <td><button class="button"><span>+</span></button> </td>
                <td>
                    <span id="stock_qty_badge" class="badge" style="display:inline-block; background-color:#069; color:#fff; border-radius:4px; padding:3px 8px; font-size:13px; white-space:nowrap;">In stock: <span id="stock_qty">-</span></span>
                    <script>
                        (function () {
                            var productSelect = document.getElementById('product');
                            var stockQty = document.getElementById('stock_qty');

                            function updateStockQty() {
                                var selected = productSelect.options[productSelect.selectedIndex];
                                var qty = selected ? selected.getAttribute('data-stock') : null;
                                stockQty.textContent = (qty !== null && qty !== '') ? qty : '-';
                            }

                            productSelect.addEventListener('change', updateStockQty);
                            updateStockQty();
                        })();
                    </script>
                </td>
                <td>
                    <div id="poll"></div>
                </td>
            </tr>
        </table>
    </form>
    <?php
    if (isset($_POST['issued'])) {
        $observation = $_POST['observation'];
        $date = $_POST['date'];
        $product = $_POST['product'];
        $batchno = trim($_POST['batchno']);
        $from_to = $_POST['from_to'];
        $issued = $_POST['issued'];

        // The "+" button looked like it did nothing whenever the batch
        // number was left blank or didn't match an existing batch for the
        // selected drug: the SELECT below found zero rows, the loop that
        // did the INSERT simply never ran, and nothing was ever shown to
        // say why. Validate first, and report the no-matching-batch case
        // explicitly instead of silently doing nothing.
        if ($product === '' || !is_numeric($product) || !is_numeric($issued) || $issued <= 0) {
            echo '<div style="color:#900;">Please select a drug and enter a valid quantity.</div>';
        } elseif ($batchno === '') {
            echo '<div style="color:#900;">Please enter the batch number to record a loss against.</div>';
        } else {
            $batchnoEsc = mysqli_real_escape_string($link, $batchno);
            $qry = "SELECT * FROM stock WHERE prod_id=$product AND batchno='$batchnoEsc' ORDER BY stock_id DESC LIMIT 1";
            $qry_run = mysqli_query($link, $qry);
            if (!$qry_run) {
                die("Could not Select data: " . mysqli_error($link));
            }
            if (mysqli_num_rows($qry_run) > 0) {
                $row = mysqli_fetch_assoc($qry_run);
                $expdate = $row['expdate'];
                $bala = $row['balance'];
                $balance = $bala - $issued;
                mysqli_query($link, "INSERT INTO stock(prod_id,date,from_to,batchno,expdate,issued,balance,observation,user) VALUES ($product,'$date','$from_to','$batchnoEsc','$expdate',$issued,$balance,'$observation',$user)");
            } else {
                echo '<div style="color:#900;">No stock found for this drug under batch number "' . htmlspecialchars($batchno) . '". Check the batch number matches an existing "New Stock" entry.</div>';
            }
        }

        // 	  $q="SELECT * FROM stock ORDER BY stock_id DESC LIMIT 1";
        // 	  $qr=mysqli_query($link,$q);
        // 	  if(!$qr){die("Could not Select data: ".mysqli_error($link));}
        // 	  while($rw=mysqli_fetch_assoc($qr))
        // 	  {		
        //         $bala=$rw['balance'];           
        // 		$balance=$bala-$issued;	  				
        // mysqli_query ($link,"INSERT INTO stock(prod_id,date,from_to,batchno,expdate,issued,balance,observation,user) VALUES ($product,'$date','$from_to','$batchno','$expdate',$issued,$balance,'$observation',$user)");							   		
        // 	  }
    }
    ?>
    <iframe style="width:100%; height:300px; border:1px solid #069; overflow:auto;" src="stock-perte1.php"></iframe>
</body>

</html>