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
      background-color: #333;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 3px;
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

    .button1 {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 3px;
      width: auto;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
      background-image: url(img/print-button.png);
      background-repeat: no-repeat;
    }

    /*.button span:after {content: '»'; position: absolute; opacity: 0; top: 0; right: -20px; transition: 0.5s;}
.button:hover span {padding-right: 25px;}*/
    .button:hover span:after {
      opacity: 1;
      right: 0;
    }

    .test:hover {
      background-color: #F4F4F4;
    }

    input,
    select {
      border: 1px solid #069;
      height: 22px;
      padding-left: 30px;
      font-size: 16px;
    }
  </style>
</head>

<body>
  <?php include(__DIR__ . '/link.php');
  $newsdate = $_POST['newsdate'];
  ?>
  <table style="font-size:13px; border-collapse: collapse;" width="0" border="0" cellspacing="0" cellpadding="0">
    <tr bgcolor="">
      <td colspan="7"></td>
    </tr>
    <tr bgcolor="#CCCCCC">
      <td><b>No</b></td>
      <td><b>DESIGNATION</b></td>
      <td><b>QTT PRECEDENT</b></td>
      <td colspan=""><b>QTTE COMDE</b></td>
      <td>
        <form action="new_stock_view_consum.php" method="post">
          <button class="button"><span>Back</span></button>
        </form>
      </td>
      <td>
        <form action="print_new_stock_consum.php" method="post" target="_blank">
          <input type="hidden" name="newsdate" value=" <?php echo $newsdate ?> ">
          <button class="button1"><span>&nbsp;&nbsp;&nbsp;&nbsp;</span></button>
        </form>
      </td>
    </tr>
    <?php
    $i = 0;
    $med = "SELECT * FROM consommables, stock_consum WHERE consommables.id=stock_consum.consum_id AND stock_consum.date='$newsdate' ORDER BY stock_id DESC ";
    $retvalmed = mysqli_query($link, $med);
    if (! $retvalmed) {
      die('Could not get data: 61 ' . mysqli_error($link));
    }
    while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
      $i++;
      if ($i % 2 == 0)
        echo '<tr bgcolor="#D9FFD9">';
      else
        echo '<tr>';
      echo '<form  action="request.php" method="post">';
      echo '<td width="35">' . $i . '</td>';
      echo '<td width="300">' . $rowmed['name_consommable'] . '</td>';
      echo '<td width="130" bgcolor="">' . $rowmed['received'] . '</td>';
      echo '<td width="130" bgcolor="">' . $rowmed['balance'] . '</td>';
      echo '<td width="" bgcolor=""></td>';
      echo '<td width="" bgcolor=""></td>';
      echo '</form>';
      echo '</tr>';
    }
    ?>
  </table>
</body>

</html>