<head>
    <meta charset="utf-8">
    <title>Laboratory - Home</title>
    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
    <script src="../../bootstrap/js/jquery.min.js"></script>
    <script src="../../bootstrap/js/bootstrap.min.js"></script>
    <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../../css/sidenav-home.css">
    <link rel="stylesheet" href="../../css/home-sidenav.css">
    <?php
    session_start();
    include('../../link.php');
    $user_id = $_SESSION['user_id'];
    ?>

<body>
    <?php include "../section/sidenav-reporting.html"; ?>
    <div class="container-fluid">
        <div class="container" style="height: 95vh; overflow: auto;">
            <!-- header section -->
            <?php
            require "../../php/header.php";
            createHeaderPharmacy('home', $_SESSION['name'], $_SESSION['post']);
            ?>
            <!-- header section end -->

            <!-- form content -->
            <div class="row">
                <div class="col-md-6">
                    <div class="form-heading">
                        <h3>Manage Perte</h3>
                    </div>
                    <div class="form-container">
                        <form method="post" action="perte.php">
                            <div class="form-group p-3 border rounded shadow-sm bg-light">
                                <div class="mb-3">
                                    <label for="comment" class="form-label">Comment</label>
                                    <textarea name="comment" id="comment" class="form-control" rows="2"></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="date" class="form-label">Date</label>
                                    <input type="date" name="date" id="date" value="<?php echo date('Y-m-d') ?>"
                                        class="form-control">
                                </div>

                                <div class="row g-2 align-items-end">
                                    <div class="col-2">
                                        <label for="product" class="form-label">Drug</label>
                                        <select name="product" id="product" class="form-select form-select-sm">
                                            <option value="">Select</option>
                                            <?php
                                            $products = "SELECT * FROM products ORDER BY description ASC";
                                            $retval = mysqli_query($link, $products);
                                            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                                echo '<option value="' . $row['prod_id'] . '">' . $row['description'] . '</option>';
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="col-2">
                                        <label for="qtty" class="form-label">Qty</label>
                                        <input type="number" name="qtty" id="qtty" class="form-control form-control-sm"
                                            placeholder="Qty">
                                    </div>

                                    <div class="col-2">
                                        <label class="form-label d-block invisible">Add</label>
                                        <button type="submit" class="btn btn-primary btn-sm w-100">+</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-heading">
                    <h3>Perte List</h3>
                </div>
                <?php
                if (isset($_POST['qtty'])) {
                    $comment = $_POST['comment'];
                    $date = $_POST['date'];
                    $period = date("M-Y", strtotime($date));
                    $product = $_POST['product'];
                    $qtty = $_POST['qtty'];
                    mysqli_query($link, "INSERT INTO perte(comment, date, period, prod_id, user_id, qtty) 
                               VALUES ('$comment', '$date', '$period',$product, '$user_id', '$qtty')");
                    mysqli_query($link, "UPDATE products SET qtty=qtty-$qtty WHERE prod_id =$product");
                    mysqli_query($link, "SELECT products, qtty-qtty as Difference FROM products 
                    INNER JOIN perte
                    ON prod_id=id_perte ");
                }
                ?>
                <iframe style="width:100%; height:325px; border:1px solid #069; overflow:auto;" src="perte1.php">
                </iframe>
            </div>
</body>

</html>