<?php
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: ../login.php");
  exit;
}
include('../link.php');

$code = $_GET['code'];
$date1 = $_GET['date'];
$date = date('Ymd', strtotime($date1));
$insu1 = $_GET['insu'];
switch ($insu1) {
  case "MUSA":
    $insu = 1;
    break;
  case "RSSB":
    $insu = 2;
    break;
  case "PRIVE":
    $insu = 3;
    break;
  case "INDIGENT":
    $insu = 4;
    break;
  case "MMI":
    $insu = 5;
    break;
  case "RADIANT":
    $insu = 6;
    break;
  case "MEDIPLAN":
    $insu = 7;
    break;
  case "SANLAM":
    $insu = 8;
    break;
  case "EDEN CARE":
    $insu = 9;
    break;
  default:
  //echo "No Insurance";
}
?>
<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <script src="jquery.js" type="text/javascript"></script>
  <title>Untitled Document</title>
  <script>
    $(document).ready(function () {
      $("#search").keyup(function () {
        $.ajax({
          type: "POST",
          url: "find_diagno.php",
          data: 'product=' + $(this).val() + '&id=' + <?php echo $code; ?> + '&date=' + <?php echo $date; ?> + '&insu=' + <?php echo $insu; ?>,
          beforeSend: function () {
            $("#search").css("background", "#FFF url(LoaderIcon.gif) no-repeat 165px");
          },
          success: function (data) {
            $("#poll1").show();
            $("#poll1").html(data);
            $("#search").css("background", "#FFF");
          }
        });
      });

      $("#search2").keyup(function () {
        $.ajax({
          type: "POST",
          url: "find_diagno.php",
          data: 'product=' + $(this).val() + '&id=' + <?php echo $code; ?> + '&date=' + <?php echo $date; ?> + '&insu=' + <?php echo $insu; ?> + '&d=' + <?php echo 22; ?>,
          beforeSend: function () {
            $("#search").css("background", "#FFF url(LoaderIcon.gif) no-repeat 165px");
          },
          success: function (data) {
            $("#poll1").show();
            $("#poll1").html(data);
            $("#search").css("background", "#FFF");
          }
        });
      });
    });

    function selectCountry(val, typ) {
      $("#search").val(val);
      $("#type1").val(typ);
      $("#poll1").hide();
    }

    function selectCountry2(val, typ) {
      $("#search2").val(val);
      $("#type2").val(typ);
      $("#poll1").hide();
    }
  </script>

  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #FFF;
      color: #000;
      text-align: left;
      font-size: 16px;
      padding: 0px;
      width: 500px;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
    }

    select {
      border: 1px solid #069;
      height: 22px;
      padding-left: 30px;
      font-size: 16px;
    }
  </style>
</head>
<form action="diagadd_opd.php" method="POST">
  <table>
    <tr>
      <td>
        Principale :
        <input type="text" placeholder="Diagnosis name or ICD-10"
          style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" autocomplete="off"
          name="product" size="30" id="search" />
        <input type="hidden" name="type1" id="type1" />
      </td>
      <td>
        Secondaire :
        <input type="text" placeholder="Diagnosis name or ICD-10"
          style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" autocomplete="off"
          name="product2" size="30" id="search2" />
        <input type="hidden" name="type2" id="type2" />
      </td>
      <!-- </tr> -->
      <!-- <tr>    
   <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Type :<select name="type" style="width:310px;" required>
         <option value=""></option>
         <?php
         //      if($service==5){
         //       $qry="SELECT DISTINCT diag_type,id FROM diag_type WHERE type IN ('IX','X. a','X. b','X. c','XI','XII') ORDER BY diag_type";
         //      }
         //      elseif($service==1 || $service==7){
         //       $qry="SELECT DISTINCT diag_type,id FROM diag_type WHERE type NOT IN ('IX','X. a','X. b','X. c','XI','XII') ORDER BY diag_type";
         //      }
         //      else{
         //       $qry="SELECT DISTINCT diag_type,id FROM diag_type ORDER BY diag_type";
         //      }
         //  $qry_rn=mysqli_query($link,$qry);
         //  if(!$qry_rn)
         //  { die("Sorry, Couldn't Get Data:".mysqli_error($link)); }
         //  while($row=mysqli_fetch_array($qry_rn,MYSQLI_ASSOC))
         //  { echo '<option value="'.$row['id'].'">'.$row['diag_type'].'</option>'; }
         ?>
         </select>       -->
      <input type="hidden" value="<?php echo $code; ?>" name="id" />
      <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
      <input type="hidden" value="<?php echo $date; ?>" name="date" />
      <input type="hidden" value="<?php echo 22; ?>" name="d" />
      <td><button class="button2"><span>+</span></button></td>
    </tr>
    <tr>
      <td colspan="2">
        <div style="width:100%;margin-left:25%;height:350px;overflow:auto;" id="poll1"></div>
      </td>
    </tr>
</form>
</table>