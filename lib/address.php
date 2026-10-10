<tr>
  <td align="right">District</td>
  <td>
    <!-- <input class="form-control form-control-sm" style="font-size:16px;" autocomplete="off" type="text" size="20" value="<?php echo $district ?>" placeholder="" name="district" /> -->
    <?php
    $products = "SELECT district_id, district FROM districts_client";
    echo '<select style="font-size:16px;width:380px;" class="form-control form-control-sm" name="district" onchange="getVotep(this.value)">';
    echo '<option  value="' . $district . '">' . $district . '</option>';
    echo '<option  value=""></option>';
    $retval = mysqli_query($link, $products);
    if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      echo '<option  value="' . $row['district'] . '">' . $row['district'] . '</option>';
    }
    echo '</select>';
    ?>
  </td>
</tr>
<tr>
  <td align="right">Secteur</td>
  <td>
    <div id="pollz">
      <!-- <input class="form-control form-control-sm" style="font-size:16px;" autocomplete="off" type="text" size="20" value="<?php echo $sector ?>" placeholder="" name="sector" /> -->
  </td>
</tr>
<tr>
  <td align="right">Cellure</td>
  <td>
    <div id="pollza">
      <!-- <input class="form-control form-control-sm" style="font-size:16px;" autocomplete="off" type="text" size="20" value="<?php echo $cell ?>" placeholder="" name="cell" /> -->
  </td>
</tr>
<tr>
  <td align="right"><strong>Village</strong></td>
  <td>
    <div id="pollzad">
      <!-- <input class="form-control form-control-sm" style="font-size:16px;" autocomplete="off" class="form-control form-control-sm" style="font-size:16px;" type="text" size="40" value="<?php echo $cell ?>" placeholder="" name="cell" /> -->
  </td>
</tr>