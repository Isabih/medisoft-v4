
<?php
  require "db_connection.php";

  if($con) {
    if(isset($_GET["action"]) && $_GET["action"] == "delete") {
      $id = $_GET["id"];
      $query = "DELETE FROM acts WHERE act_id = $id";
      $result = mysqli_query($con, $query);
      if(!empty($result))
    		showActs(0);
    } 

    if(isset($_GET["action"]) && $_GET["action"] == "edit") {
      $id = $_GET["id"];
      showActs($id);
    } 

    if(isset($_GET["action"]) && $_GET["action"] == "update") {
      $id = $_GET["id"];
      $name = $_GET["name"];
      $act_type = $_GET["act_type"];
      updateAct($id, $name, $act_type);
    }

    if(isset($_GET["action"]) && $_GET["action"] == "cancel")
      showActs(0);

    if(isset($_GET["action"]) && $_GET["action"] == "search")
      searchAct(strtoupper($_GET["text"]));
  }

  function showActs($id) {
    require "db_connection.php";
    if($con) {
      $seq_no = 0;
      $query = "SELECT * FROM acts";
      $result = mysqli_query($con, $query);
      while($row = mysqli_fetch_array($result)) {
        $seq_no++;
        if($row['act_id'] == $id)
        showEditOptionsRow($seq_no, $row);
        else
        showActRow($seq_no, $row);
      }
    }
  }

  function showActRow($seq_no, $row) {
    ?>
    <tr>
      <td><?php echo $seq_no; ?></td>
      <td><?php echo $row['act'] ?></td>
      <td><?php echo $row['type']; ?></td>
      <td><?php echo $row['qtty']; ?></td>
      <td>
        <button href="" class="btn btn-info btn-sm" onclick="editAct(<?php echo $row['act_id']; ?>);">
          <i class="fa fa-pencil"></i>
        </button>
        <!-- <button class="btn btn-danger btn-sm" onclick="deleteAct(<?php echo $row['act_id']; ?>);"> -->
          <!-- <i class="fa fa-trash"></i> -->
        <!-- </button> -->
      </td>

    </tr>
    <?php
  }

  function showEditOptionsRow($seq_no, $row) {
    ?>
    <tr>
      <td><?php echo $seq_no; ?></td>
      <td>
        <!-- onkeyup="validateName(this.value, 'name_error');" -->
        <input type="text" class="form-control" value="<?php echo $row['act']; ?>" placeholder="Full Name" id="act_name">
        <code class="text-danger small font-weight-bold float-right" id="name_error" style="display: none;"></code>
      </td>
      <td>
        <!-- <input type="text" class="form-control" value="<?php echo $row['type']; ?>" placeholder="Role" id="act_type" onkeyup="validateName(this.value, 'act_type_error');"> -->
        <select class="form-control" name="" id="act_type"  placeholder="Role" onkeyup="validateName(this.value, 'act_type_error');">
          <option value="consultation">consultation</option>
          <option value="soins">soins</option>
          <option value="laboratoire">laboratoire</option>
          <option value="hospitalisation">hospitalisation</option>
          <option value="ambulance">ambulance</option>
          <option value="DENTISTRY">DENTISTRY</option>
        </select>
        <code class="text-danger small font-weight-bold float-right" id="act_type_error" style="display: none;"></code>
      </td>
      <td>
        <input type="text" class="form-control" value="<?php echo $row['qtty']; ?>" placeholder="Quantity" id="qtty" onkeyup="validateName(this.value, 'qtty_error');" disabled>
        <code class="text-danger small font-weight-bold float-right" id="qtty_error" style="display: none;"></code>
      </td>
      <td>
        <button href="" class="btn btn-success btn-sm" onclick="updateAct(<?php echo $row['act_id']; ?>);">
          <i class="fa fa-edit"></i>
        </button>
        <!-- <button class="btn btn-danger btn-sm" onclick="cancel();"> -->
          <!-- <i class="fa fa-close"></i> -->
        <!-- </button> -->
      </td>

    </tr>
    <?php
  }

  function updateAct($id, $name, $post) {
    require "db_connection.php";
    $query = "UPDATE acts SET act = '$name', type = '$post' WHERE act_id = $id";
    $result = mysqli_query($con, $query);
    if(!empty($result))
      showActs(0);
  }

  function searchAct($text) {
    require "db_connection.php";
    if($con) {
      $seq_no = 0;
      $query = "SELECT * FROM acts WHERE act LIKE '%$text%'";
      $result = mysqli_query($con, $query);
      while($row = mysqli_fetch_array($result)) {
        $seq_no++;
        showActRow($seq_no, $row);
      }
    }
  }

?>
