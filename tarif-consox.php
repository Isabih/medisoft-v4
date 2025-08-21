<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link href="dist/css/style.min.css" rel="stylesheet">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>.::TARIFICATION</title>
  <?php
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ?>
  <?php
  include(__DIR__ . '/link.php');
  if (isset($_POST['tarif'])) {
    $id = $_POST['pid'];
    $new = $_POST['tarif'];
    $date = date('Y-m-d');
    mysqli_query($link, "UPDATE consommables SET unit_price ='$new', date='$date', verified=0  WHERE id =$id");
  }

  if (isset($_POST['mid'])) {
    $mid = $_POST['mid'];
    mysqli_query($link, "DELETE FROM consommables WHERE id='$mid'");
  }

  if (isset($_POST['item']) && ($_POST['unityp'])) {
    $item = $_POST['item'];
    $assure = $_POST['insured'];
    $medical = $_POST['medical'];
    $unityp = $_POST['unityp'];
    $date = date('Y-m-d');
    if ($medical == 'non-med') {
      $z = mysqli_query($link, "INSERT INTO consommables (name_consommable,type,full_desc,code, unit_price, date, insured)  VALUES ('$item','$medical','No Comment','00000', '$unityp', '$date', $assure)");
    } else {
      $z = mysqli_query($link, "INSERT INTO consommables (name_consommable,type,full_desc, unit_price, date, insured)  VALUES ('$item','$medical','No Comment', '$unityp', '$date', $assure)");
    }
    if (!$z) {
      die('Could not Insert data: ' . mysqli_error($link));
    }
  }
  ?>
</head>

<body>
  <form action="tarif-consox.php" method="post">
    <table width="100%" border="1" cellspacing="0" cellpadding="0">
      <tr bgcolor="#AAD5FF">
        <th style="padding-left:10px;">NEW CONSUMABLE</th>
        <th style="padding-left:10px;">MEDICAL</th>
        <th style="padding-left:10px;">INSURED?</th>
        <th style="padding-left:10px;" colspan="2">UNIT PRICE</th>
      </tr>
      <tr>
        <td><input type="text" name="item" size="60" class="form-control" /></td>
        <td>
          <select name="medical" class="form-control">
            <option value="med">Medical</option>
            <option value="non-med">Non Medical</option>
          </select>
        </td>
        <td>
          <select name="insured" class="form-control">
            <option value="1">Yes</option>
            <option value="0">No</option>
          </select>
        </td>
        <td><input type="text" name="unityp" size="10" class="form-control" /></td>
        <input type="hidden" name="type" value="med" />
        <td><button style="background:transparent;border:0;height:20px;"><i class="mdi mdi-checkbox-marked-circle h3"></i></button></td>
      </tr>
    </table>
  </form>
  <div class="col-md-5 form-group d-flex mt-2">
    <!-- <label class="font-weight-bold" for="">Search &emsp;</label> -->
    <input type="text" class="form-control" placeholder="Search Consummable" id="searchInput">
  </div>
  <hr />
  <div style="border:0px solid #f00;overflow:auto;">
    <table style="font-size:13px;" width="100%" border="0" cellspacing="0" cellpadding="0" class="text-dark table table-sm table-hover table-bordered">
      <tr bgcolor="#AAD5FF">
        <th colspan="8">
          <center><b>CONSUMABLES</b></center>
        </th>
      </tr>
      <tr bgcolor="#999">
        <td><b>No</b></td>
        <td><b>DESIGNATION</b></td>
        <td><b>MEDICAL</b></td>
        <td><b>INSURED?</b></td>
        <td><b>ACTUAL PRICE</b></td>
        <td colspan=""><b>NEW PRICE</b></td>
        <td colspan="2"><b>ACTIONS</b></td>
      </tr>
      <tbody id="tableBody">
        <?php
        $i = 0;
        //find the month
        $tot = 0;
        $med = "SELECT* FROM consommables ORDER BY name_consommable ASC";
        $retvalmed = mysqli_query($link, $med);
        if (!$retvalmed) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
          $d = date('Y-m-d');
          $i++;
          if ($d == $rowmed['date'])
            echo '<tr bgcolor="#D9FFD9">';
          elseif ($i % 2 == 0)
            echo '<tr height="15" bgcolor="#D8D8D8">';
          else
            echo '<tr>';
          echo '<form  action="tarif-consox.php" method="post">';
          echo '<td width="35">' . $i . '</td>';
          echo '<td width="400">' . $rowmed['name_consommable'] . '</td>';
          echo '<td width="400">' . $rowmed['type'] . '</td>';
          echo '<td width="100">';
          if ($rowmed['insured'] == '1')
            echo 'Yes';
          else
            echo 'No';
          echo '</td>';
          echo '<td width="130" bgcolor="">' . $rowmed['unit_price'] . '</td>';
          echo '<td><input type="text" name="tarif" size="5"></td>';
          echo '<input type="hidden" name="pid" value="' . $rowmed['id'] . '">';
          echo '<td><button style="background:transparent;border:0;height:20px;"><i class="mdi mdi-checkbox-marked-circle h3"></i></button></td>';
          echo '</form>';
          echo '<td><form action="tarif-consox.php" method="post">';
          echo '<input type="hidden" name="mid" value="' . $rowmed['id'] . '">';
          echo '<button style="background:transparent;border:0;height:20px;"><i class="mdi mdi-close-circle-outline h3"></i></button></form></td>';
          echo '</tr>';
        }
        ?>
      </tbody>
    </table>
  </div>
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
  </script>
  <br />
  </div>
</body>

</html>