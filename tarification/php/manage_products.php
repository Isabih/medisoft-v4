
<?php
  require "db_connection.php";
  include('tarification/php/manage_insurance.php');


  if($con) {
    if(isset($_GET["action"]) && $_GET["action"] == "delete") {
      $id = $_GET["id"];
      $query = "DELETE FROM products WHERE prod_id = $id";
      $result = mysqli_query($con, $query);
      if(!empty($result))
    		showProducts(0);
    } 

    if(isset($_GET["action"]) && $_GET["action"] == "edit") {
      $id = $_GET["id"];
      showProducts($id);
    } 

    if(isset($_GET["action"]) && $_GET["action"] == "update") {
      $id = $_GET["id"];
      $name = $_GET["name"];
      $product_type = $_GET["product_type"];
      $unit_price = $_GET["unit_price"];
      updateProduct($id, $name, $product_type, $unit_price);
    }

    if(isset($_GET["action"]) && $_GET["action"] == "cancel")
      showProducts(0);

    if(isset($_GET["action"]) && $_GET["action"] == "search")
      searchProduct(strtoupper($_GET["text"]));
  }

  function showProducts($id) {
    require "db_connection.php";
    if($con) {
      $seq_no = 0;
      $query = "SELECT * FROM products";
      $result = mysqli_query($con, $query);
      while($row = mysqli_fetch_array($result)) {
        
        $seq_no++;
        if($row['prod_id'] == $id)
        showEditOptionsRow($seq_no, $row);
        else
        showProductRow($seq_no, $row);
      }
    }
  }

  function showProductRow($seq_no, $row) {
    global $link;
    $prod_id = $row['prod_id'];
    $insu = $_GET['insu'];
    $unit_price=insurance_unit_price($link,$insu,$prod_id);
    ?>
    <tr>
      <td><?php echo $seq_no; ?></td>
      <td><?php echo $row['description'] ?></td>
      <td><?php echo $row['type']; ?></td>
      <td><?php echo $unit_price; ?></td>
      <td><?php echo $row['qtty']; ?></td>
      <td>
        <button href="" class="btn btn-info btn-sm" onclick="editProduct(<?php echo $row['prod_id']; ?>);">
          <i class="fa fa-pencil"></i>
        </button>
        <!-- <button class="btn btn-danger btn-sm" onclick="deleteProduct(<?php echo $row['prod_id']; ?>);"> -->
          <!-- <i class="fa fa-trash"></i> -->
        <!-- </button> -->
      </td>

    </tr>
    <?php
  }

  function showEditOptionsRow($seq_no, $row) {
    $insu = $_GET['insu'];
    global $link;
    $prod_id = $row['prod_id'];
    $unit_price=insurance_unit_price($link,$insu,$prod_id);
    ?>
    <tr>
      <td><?php echo $seq_no; ?></td>
      <td>
        <!-- onkeyup="validateName(this.value, 'name_error');" -->
        <input type="text" class="form-control" value="<?php echo $row['description']; ?>" placeholder="Full Name" id="product_name">
        <code class="text-danger small font-weight-bold float-right" id="name_error" style="display: none;"></code>
      </td>
      <td>
        <!-- <input type="text" class="form-control" value="<?php echo $row['type']; ?>" placeholder="Role" id="product_type" onkeyup="validateName(this.value, 'product_type_error');"> -->
        <select class="form-control" id="product_type"  placeholder="Role" onkeyup="validateName(this.value, 'product_type_error');">
          <option value="med">Medicament</option>
          <option value="consommable">Consommable</option>
        </select>
        <code class="text-danger small font-weight-bold float-right" id="product_type_error" style="display: none;"></code>
      </td>
      <td>
        <input type="text" class="form-control" value="<?php echo $unit_price; ?>" placeholder="Unit Price" id="unit_price" onkeyup="validateName(this.value, 'unit_price_error');">
        <code class="text-danger small font-weight-bold float-right" id="unit_price_error" style="display: none;"></code>
      </td>
      <td>
        <input type="text" class="form-control" value="<?php echo $row['qtty']; ?>" placeholder="Quantity" id="qtty" onkeyup="validateName(this.value, 'qtty_error');" disabled>
        <code class="text-danger small font-weight-bold float-right" id="qtty_error" style="display: none;"></code>
      </td>
      <td>
        <button href="" class="btn btn-success btn-sm" onclick="updateProduct(<?php echo $row['prod_id']; ?>);">
          <i class="fa fa-edit"></i>
        </button>
        <!-- <button class="btn btn-danger btn-sm" onclick="cancel();"> -->
          <!-- <i class="fa fa-close"></i> -->
        <!-- </button> -->
      </td>

    </tr>
    <?php
  }

  function updateProduct($id, $name, $post, $unit_price) {
    require "db_connection.php";
    $query = "UPDATE products SET description = '$name', type = '$post', unit_price = '$unit_price' WHERE prod_id = $id";
    $result = mysqli_query($con, $query);
    if(!empty($result))
      showProducts(0);
  }

  function searchProduct($text) {
    require "db_connection.php";
    if($con) {
      $seq_no = 0;
      $query = "SELECT * FROM products WHERE description LIKE '%$text%'";
      $result = mysqli_query($con, $query);
      while($row = mysqli_fetch_array($result)) {
        $seq_no++;
        showProductRow($seq_no, $row);
      }
    }
  }

?>
