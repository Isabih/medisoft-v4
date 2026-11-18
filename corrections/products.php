<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <script src="../bootstrap/js/jquery.min.js"></script>
    <script src="../bootstrap/js/bootstrap.min.js"></script>
    <script src="js/manage_products.js"></script>
    <?php
    require __DIR__ . '/../link.php';

    if (isset($_POST['submit'])) {
        $descript = $_POST['description'];
        $id = $_POST['id_prod'];
        $query = mysqli_query($link, "UPDATE products SET description = '$descript',checked = 1 WHERE prod_id=$id");
        $query_rssb = mysqli_query($link, "UPDATE products_rssb SET checked = 1 WHERE description='$descript'");
    } elseif (isset($_POST['skip'])) {
        $id = $_POST['id_prod'];
        $query = mysqli_query($link, "UPDATE products SET checked = 2 WHERE prod_id=$id");
    } elseif (isset($_POST['reset'])) {
        $query = mysqli_query($link, "UPDATE products SET checked = 0 WHERE checked = 2");
    }

    ?>
</head>

<body>
    <div class="container-fluid">
        <div class="container">
            <!-- form content -->
            <div class="row">
                <div class="col col-md-12">
                    <hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
                </div>

                <div class="col col-md-11 table-responsive">
                    <div class="table-responsive">
                        <form action="products.php" method="post">
                            <table class="table table-bordered table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th style="width: 3%;">code.</th>
                                        <th style="width: 20%;">HC Medicine Name</th>
                                        <th style="width: 20%;">RSSB Medicine Name</th>
                                        <th style="width: 7%;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $k = 0;
                                    $query = mysqli_query($link, "SELECT * FROM products WHERE checked = 0 ORDER BY description");
                                    while ($row = mysqli_fetch_array($query)) {
                                        $k++;
                                    ?>
                                        <tr>
                                            <td>
                                                <?= $row['prod_id']; ?>
                                                <input type="hidden" name="id_prod" value="<?= $row['prod_id']; ?>">
                                            </td>
                                            <td><?php echo $row['description']; ?></td>
                                            <td>
                                                <select class="form-control" name="description" id="">
                                                    <?php
                                                    $query = mysqli_query($link, "SELECT * FROM products_rssb  WHERE checked = 0 ORDER BY description");
                                                    while ($row = mysqli_fetch_array($query)) {
                                                        echo '<option value="' . $row['description'] . '">' . $row['description'] . '</option>';
                                                    }
                                                    ?>
                                                </select>
                                            </td>
                                            <td>
                                                <button name="submit" class="btn btn-success btn-sm"> OK </button>
                                                <button name="skip" class="btn btn-danger btn-sm"> SKIP </button>
                                            </td>
                                        </tr>
                                    <?php
                                    }
                                    ?>
                                    <tr>
                                        <td colspan="4">
                                            <?php
                                            function counter($table, $checked)
                                            {
                                                require __DIR__ . '/../link1.php';
                                                $query = mysqli_query($con, "SELECT COUNT(description) as descr FROM $table WHERE checked = $checked ");
                                                while ($row = mysqli_fetch_array($query, MYSQLI_ASSOC)) {
                                                    $count = $row['descr'];
                                                }
                                                echo $count;
                                            }
                                            ?>
                                            Remain: <span class="badge badge-primary p-2"><?php counter('products', 0); ?></span> &nbsp;
                                            Match: <button class="btn btn-info">List <span class="badge badge-light"><?php counter('products', 1); ?></span></button>
                                            No match: <button name="reset" class="btn btn-info">Reset <span class="badge badge-secondary"><?php counter('products', 2); ?></span></button>
                                            RSSB Remain: <span class="badge badge-primary p-2"><?php counter('products_rssb', 0); ?></span> &nbsp;
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </form>
                    </div>
                </div>


            </div>
            <!-- form content end -->
            <hr style="border-top: 2px solid #ff5252;">
        </div>
    </div>
</body>

</html>