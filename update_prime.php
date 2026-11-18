<div class="d-flex d-none d-md-none d-sm-none d-lg-block" style="width:231px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:529px;top:57px;text-align:center;color:#FFF;"> &nbsp;&nbsp;<b>PRIME</b></div>
<div class="clearfix"></div>
<div class="d-flex d-none d-md-none d-sm-block d-lg-none" style="width:180px;height:24px;position:absolute;background-color:#F00;border-radius:10px 10px 0px 0px;left:360px;top:57px;z-index:1;text-align:center;color:#FFF;"> &nbsp;&nbsp;<b>PRIME</b></div>
<div class="clearfix"></div>
<div id="overv" class="d-flex">
  <div class="d-flex d-none d-md-block d-sm-none d-lg-none" style="width: 231px; height: 24px; position: absolute; background-color: #F00; border-radius: 10px 10px 0px 0px; left: 490px; top: 57px;text-align:center;color:#FFF;"> &nbsp;&nbsp;<b>PRIME</b></div>
  <div class="clearfix"></div>
  <img src="img/warn.png" width="40" height="34" />
  <h3>
    <font color="#000">&nbsp;Update Patient</font>
  </h3>
</div>
<div class="ml-1 musadiv_primex">
  <center><br />
    <form method="POST" class="form-horizontal">

      <table class="text-dark">
        <tr>
          <td width="255" align="right"></td>
          <td style="text-align:center;"><span class="badge badge-danger"><strong style="font-size:20px;">Code: <?php echo $_GET['client_id2']  ?></strong></span><br>&nbsp;</td>
</div>
</tr>
<tr>
  <td align="right" style="padding-right:10px;">District(Patient)</td>
  <td style="padding-right:100px;">
    <?php
      $products = "SELECT district_id, district FROM districts_client";
      echo '<select style="font-size:13px;" class="form-control form-control-sm" name="district" onchange="wipe(this.value)" required>';
      echo '<option value="'.$district_id.'">' . $distid . '</option>';
      $retval = mysqli_query($link, $products);
      if (!$retval) {	die('Could not get data: ' . mysqli_error($link));	}
      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        echo '<option  value="' . $row['district'] . '">' . $row['district'] . '</option>';
      }
      echo '</select>';
    ?>
  </td>
</tr>
<tr>
  <td align="right" style="padding-right:10px;"><strong>Sector(Patient)</strong></td>
  <td style="padding-right:100px;">
    <div id="pollz"></div>
    <?php
      $products = "SELECT sector,sector_id FROM sectors_client WHERE district_id='$districtt'";
      echo '<select style="font-size:13px;" class="form-control form-control-sm" name="sector" id="update_sector" required>';
      echo '<option  value="'.$sectid.'">'.$sect.'</option>';
      $retval = mysqli_query($link, $products);
      if (!$retval) {die('Could not get data: ' . mysqli_error($link));}
      while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        echo '<option  value="' . $row['sector_id'] . '">' . $row['sector'] . '</option>';
      }
      echo '<option  value="">-----------------</option>';
      echo '</select>';
    ?>
  </td>
</tr>
<tr>
    <td align="right" style="padding-right:10px;">Cell</td>
    <td style="padding-right:100px;">
      <div id="pollza"></div>
      <?php
          $products = "SELECT cell,cell_id FROM cells_client";
        echo '<select style="font-size:13px;" class="form-control form-control-sm" name="cell" id="update_cell" required>';
        echo '<option  value="'.$cellidd.'">'.$cell.'</option>';	
        $retval = mysqli_query($link, $products);
        if (!$retval) {die('Could not get data: ' . mysqli_error($link));}
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {								
          echo '<option  value="'.$row['cell_id'].'">'.$row['cell'].'</option>';								
        }
        echo '<option  value="">-----------------</option>';
        echo '</select>';
      ?>     
    </td>
</tr>
<tr>
<td align="right" style="padding-right:10px;">Village</td>
<td style="padding-right:100px;">
  <div id="pollzad"></div>
  <?php
    $products1 = "SELECT village,village_id FROM villages";
    echo '<select style="font-size:13px;" class="form-control form-control-sm" name="village" id="update_village" required>';
    echo '<option  value="'.$villid.'">'.$village.'</option>';
    $retval1 = mysqli_query($link, $products1);
    if (!$retval1) {die('Could not get data: ' . mysqli_error($link));}
    while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
      echo '<option  value="'.$row1['village_id'].'">'.$row1['village'].'</option>';
    }
    echo '<option  value="">-----------------</option>';
    echo '</select>';
  ?>
</td>

</tr>
<!-- <tr>
                                    <td align="right" style="padding-right:10px;"><strong> N<sup><u>o</u></sup>. de feuille </strong></td><td style="padding-right:100px;"><input  style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" value="'.$row['distrname'].'" name="serie" required /></td>
                                    </tr> -->
<tr>
  <td align="right" style="padding-right:10px;">Scheme Name</td>
  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" value="<?= $rowkk['police'] ?>" type="text" size="50" name="police" required /></td>
</tr>
<tr>
  <td align="right" style="padding-right:10px;"></sup>Card </strong><strong>N<sup><u>o</u></td>
  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" value="<?= $rowkk['insurance_code'] ?>" type="text" size="50" name="insurance_code" required /></td>
</tr>
<tr>
  <td align="right" style="padding-right:10px;">Patient Name</td>
  <td style="padding-right:100px;"><input style="font-size:13px;" class="form-control form-control-sm" type="text" size="50" value="<?= $rowkk['beneficiary'] ?>" name="beneficiary" required /></td>
</tr>

<tr>
  <td align="right" style="padding-right:10px;">Age</td>
  <td style="padding-right:100px;">
    <input style="font-size:13px;" class="form-control form-control-sm" autocomplete="off" type="text" size="50" value="<?= $rowkk['age'] ?>" name="age" />
  </td>
  </td>
</tr>
<tr>
  <td align="right" style="padding-right:10px;"><strong>Sex</strong></td>
  <td style="padding-right:100px;">
    <select style="font-size:13px;" class="form-control form-control-sm" name="sex">
      <option value="<?= $rowkk['sex'] ?>"><?= $rowkk['sex'] ?></option>
      <option value=""></option>
      <option value="F">Female</option>
      <option value="M">Male</option>
    </select>
</tr>
<tr>
  <td align="right" style="padding-right:10px;"><strong>Assure(%)</strong></td>
  <td style="padding-right:100px;">
    <select style="font-size:13px;" class="form-control form-control-sm" style="font-size:16px;" name="categorie" required>
      <option value="<?= $rowkk['categorie'] ?>"><?= $rowkk['categorie'] ?></option>
      <option value=""></option>
      <option value="0">0%</option>
      <option value="5">5%</option>
      <option value="10">10%</option>
      <option value="15">15%</option>
      <option value="20">20%</option>
    </select>
  </td>
</tr>
<tr>
  <td>&nbsp;</td>
  <td></td>
</tr>
<tr>
  <td></td>
  <td>
    <input type="hidden" name="insurance" value="PRIME" />
    <button class="btn btn-primary" name="update_client"><span>Update</span></button>
    <font color="#FF0000" size="+1"><?php //echo $msg; 
                                    ?></font>
  </td>
</tr>
</table>
</form>
</center>
</div>