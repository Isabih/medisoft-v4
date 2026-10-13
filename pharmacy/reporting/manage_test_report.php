<?php
session_start();
include(__DIR__ . '/../../link.php');
$user_id = $_SESSION['user_id'];

// Handle the "Manage Perte" form here, before any HTML is sent, so we can
// redirect afterwards (Post/Redirect/Get). Previously this ran deep in the
// page body after the insert - pressing refresh (F5) after submitting made
// the browser resubmit that same POST, inserting the same perte row and
// decrementing the product's stock a second time. Redirecting back to a
// plain GET of this page after a successful insert means a refresh just
// reloads the page instead of resubmitting the form.
$perte_error = null;
if (isset($_POST['qtty'])) {
    $comment = $_POST['comment'];
    $date = $_POST['date'];
    $period = date("M-Y", strtotime($date));
    $product = $_POST['product'];
    $qtty = $_POST['qtty'];

    // A blank Drug selection or non-numeric Qty would otherwise reach the
    // queries below as an empty/invalid value and fail with a SQL error.
    if ($product !== '' && is_numeric($product) && is_numeric($qtty) && $qtty > 0) {
        mysqli_query($link, "INSERT INTO perte(comment, date, period, prod_id, user_id, qtty)
                   VALUES ('$comment', '$date', '$period',$product, '$user_id', '$qtty')");
        mysqli_query($link, "UPDATE products SET qtty=qtty-$qtty WHERE prod_id =$product");

        header('Location: manage_test_report.php');
        exit;
    } else {
        $perte_error = 'Please select a drug and enter a valid quantity.';
    }
}
?>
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
                        <form method="post" action="manage_test_report.php">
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

                                <div class="form-row align-items-end">
                                    <div class="col-6">
                                        <label for="product" class="form-label">Drug</label>
                                        <select name="product" id="product" class="form-control form-control-sm">
                                            <option value="">Select</option>
                                            <?php
                                            $products = "SELECT * FROM products ORDER BY description ASC";
                                            $retval = mysqli_query($link, $products);
                                            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                                echo '<option value="' . $row['prod_id'] . '" data-qtty="' . $row['qtty'] . '">' . $row['description'] . '</option>';
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="col-3">
                                        <!-- <label for="qtty" class="form-label">Qty</label> -->
                                        <span class="badge badge-info d-block mb-1" style="font-size:.85em;">In distribution: <span id="available_qty">-</span></span>
                                        <input type="number" name="qtty" id="qtty" class="form-control form-control-sm"
                                            placeholder="Qty">
                                    </div>

                                    <div class="col-3">
                                        <label class="form-label d-block invisible">Add</label>
                                        <button type="submit" class="btn btn-primary btn-sm w-100">+</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                        <script>
                            (function () {
                                var productSelect = document.getElementById('product');
                                var availableQty = document.getElementById('available_qty');

                                function updateAvailableQty() {
                                    var selected = productSelect.options[productSelect.selectedIndex];
                                    var qtty = selected ? selected.getAttribute('data-qtty') : null;
                                    availableQty.textContent = (qtty !== null && qtty !== '') ? qtty : '-';
                                }

                                productSelect.addEventListener('change', updateAvailableQty);
                                updateAvailableQty();
                            })();
                        </script>
                    </div>
                </div>
                <!-- "Perte List" is a sibling column of "Manage Perte" within
                     the same .row (it used to sit outside the row entirely,
                     which broke the side-by-side layout and left two
                     unclosed divs at the end of the page) -->
                <div class="col-md-6">
                    <div class="form-heading">
                        <h3>Perte List</h3>
                    </div>
                    <?php if ($perte_error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($perte_error); ?></div>
                    <?php endif; ?>
                    <iframe style="width:100%; height:325px; border:1px solid #069; overflow:auto;" src="perte1.php">
                    </iframe>
                </div>
            </div><!-- /.row -->
        </div><!-- /.container -->
    </div><!-- /.container-fluid -->
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</body>

</html>