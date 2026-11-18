<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Manage Product</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../bootstrap/js/jquery.min.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.3.1/css/all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">
  <link rel="shortcut icon" href="" type="image/x-icon">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  <script src="js/validateForm.js"></script>
  <script>
    function editProduct(id) {
      var xhttp = new XMLHttpRequest();
      xhttp.onreadystatechange = function() {
        if (xhttp.readyState = 4 && xhttp.status == 200)
          document.getElementById('products_div').innerHTML = xhttp.responseText;
      };
      xhttp.open("GET", "php/manage_products.php?action=edit&id=" + id, true);
      xhttp.send();
    }

    function updateProduct(id) {
      var product_name = document.getElementById("product_name");
      var product_type = document.getElementById("product_type");
      var unit_price = document.getElementById("unit_price");
      // if (!validateName(product_name.value, "name_error"))
      //   product_name.focus();
      if (!validateName(product_type.value, "product_type_error"))
        product_type.focus();
      // else if (!validateName(unit_price.value, "unit_price_error"))
      //   unit_price.focus();
      else {
        var xhttp = new XMLHttpRequest();
        xhttp.onreadystatechange = function() {
          if (xhttp.readyState = 4 && xhttp.status == 200)
            document.getElementById('products_div').innerHTML = xhttp.responseText;
        };
        xhttp.open("GET", "php/manage_products.php?action=update&id=" + id + "&name=" + product_name.value + "&product_type=" + product_type.value + "&unit_price=" + unit_price.value, true);
        xhttp.send();
      }
    }

    function searchProduct(text) {
      var xhttp = new XMLHttpRequest();
      xhttp.onreadystatechange = function() {
        if (xhttp.readyState = 4 && xhttp.status == 200)
          document.getElementById('products_div').innerHTML = xhttp.responseText;
      };
      xhttp.open("GET", "php/manage_products.php?action=search&text=" + text, true);
      xhttp.send();
    }
  </script>
</head>

<body style="max-height: 100%;">
  <div class="container-fluid">
    <div class="container">

      <!-- form content -->
      <div class="row">

        <div class="col-md-5 form-group d-flex mt-2">
          <!-- <label class="font-weight-bold" for="">Search &emsp;</label> -->
          <input type="text" class="form-control" id="" placeholder="Search Product" onkeyup="searchProduct(this.value);">
        </div>

        <div class="col col-md-12">
          <hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
        </div>

        <div class="col col-md-12 table-responsive">
          <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
              <thead>
                <tr bgcolor="#AAD5FF">
                  <th colspan="10">
                    <center><b>MEDICAMENTS</b></center>
                  </th>
                </tr>
                <tr bgcolor="#999">
                  <td><b>No</b></td>
                  <td><b>DESIGNATION</b></td>
                  <td><b>TYPE </b></td>
                  <td width="200"><b>SELLING PRICE</td>
                  <td><b>QUANTITY</b></td>
                  <td colspan="3"><b>ACTIONS</b></td>
                </tr>
              </thead>
              <tbody id="products_div">
                <?php
                require __DIR__ . '/php/manage_products.php';
                showProducts(0);
                ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
      <!-- form content end -->
      <hr style="border-top: 2px solid #ff5252;">
    </div>
  </div>
</body>

</html>