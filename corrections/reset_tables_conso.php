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

    if (isset($_POST['reset'])) {
        $qtty = $_POST['qtty'];
        $query = mysqli_query($link, "UPDATE consommables SET qtty = $qtty ");
        if ($query) {
            echo '<center><font color="green"><b>Quantity consommables Successfully Reset !!!</b></font></center>';
        } else {
            die('Error: ' . mysqli_error($link));
        }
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
                        <form action="reset_tables_conso.php" method="post">
                            <table class="table table-bordered table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th style="width: 5%;">Table Name</th>
                                        <th style="width: 15%;">Columns To Reset</th>
                                        <th style="width: 25%;">Default Number</th>
                                        <th style="width: 5%;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>&nbsp;Consommables</td>
                                        <td>&nbsp;qtty</td>

                                        <td>
                                            <div class="row">
                                                <div class="col col-md-4" style="display:flex;background:none;">
                                                    <label for="qtty">qtty:&nbsp;</label>
                                                    <input class="form-control" type="text" name="qtty" required>
                                                </div>
                                            </div>
                                        </td>
                                        <td>&nbsp;
                                            <button name="reset" class="btn btn-success btn-sm"> Reset </button>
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