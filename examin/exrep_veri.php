<?php
error_reporting(E_ERROR | E_PARSE);
include(__DIR__ . '/../link.php');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 7px;
      width: auto;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
    }

    .button span {
      cursor: pointer;
      display: inline-block;
      position: relative;
      transition: 0.5s;
    }

    .button span:after {
      content: '»';
      position: absolute;
      opacity: 0;
      top: 0;

      right: -20px;
      transition: 0.5s;
    }

    .button:hover span {
      padding-right: 25px;
    }

    .button:hover span:after {
      opacity: 1;
      right: 0;
    }

    input,
    select {
      border: 1px solid #069;
      height: 22px;
      padding-left: 1px;
      font-size: 16px;
    }
  </style>
</head>

<body>
  <?php
  // $med1 = "SELECT *  FROM address ";
  //                         $retvalmed1 = mysqli_query($link,$med1);
  //                         if(! $retvalmed1 )
  //                                {
  //                                   die('Could not get data: ' . mysqli_error($link));
  //                                }    
  //                               while($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
  //                                       {
  // 					                     $ds=$rowmed1['district'];
  // 										 $hc=$rowmed1['hc'];
  // 				                       }
  ?>

  <!-- REPUBLIC OF RWANDA <br />
<img src="../img/header.JPG" /><br />
MINISTRY OF HEALTH<br />
<?php echo strtoupper($ds); ?>  DISTRICT<br />
<?php echo strtoupper($hc); ?>  HC<br /> -->
  <h3> EXAM REPORTS</h3>
  <table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
    <form action="exrep2.php" method="post" target="_blank">
      <tr>
        <td>
          <!-- <select style="width:300px;" name="item">
			<option  value=""></option>
			<option  value="biochimie">Biochimie</option>
			<!--<option  value="cd4">CD4</option>--
			<option  value="cpn">CPN</option>
			<option  value="ecbu">ECBU</option>
			<option  value="nfs">FBC/NFS</option>
			<option  value="GE">G.E</option>
			<option  value="hepatitis">Hepatitis</option>
            <option  value="hiv">H.I.V</option>
			<option  value="Selles/Stool">Selles/Stool</option>
   			<option  value="rpr">RPR</option>
			<!--<option  value="vl">V.L(Viral Load)</option>--
            </select> -->
          <?php
          $products = "SELECT DISTINCT act,act_id FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND acts.type='laboratoire' ORDER BY act ASC  ";
          echo '<select style="width:250px;" name="item_id">
			<option  value=""></option>';
          $retval = mysqli_query($link, $products);
          if (! $retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            echo '<option  value="' . $row['act_id'] . '">' . $row['act'] . '</option>';
          }
          echo '</select>';
          ?>

        </td>
        <td> &nbsp;From: </td>
        <td><input type="text" size="6" value="<?php echo date('Y-m-d') ?>" name="date1">
        </td>
        <td> &nbsp;To: </td>
        <td><input type="text" size="6" value="<?php echo date('Y-m-d') ?>" name="date2">
        </td>
        <td><button class="button"><span>OK</span></button></td>
      </tr>
    </form>
  </table>
</body>

</html>