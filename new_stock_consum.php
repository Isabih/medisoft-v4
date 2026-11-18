<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
  <style>
    tr:hover {
      border: 1px solid #F00;
    }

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
      content: 'Add';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    /* .button:hover span {padding-right: 25px;} */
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
  <?php include(__DIR__ . '/link.php'); ?>
  <div style="">
    <em><b>NEW STOCK</b></em>
    <hr />
    <table width="200" border="0">
      <form action="new_stock_consum1.php" method="post">
        <tr>
          <td>Date:</td>
          <td><input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" /></td>
        </tr>
        <tr>
          <td>From</td>
          <td><input type="text" name="from" required /></td>
        </tr>
        <tr>
          <td></td>
          <td><button class="button" name="add"><span>Add</span></button></td>
        </tr>
      </form>
    </table>
  </div>
  <iframe src="new_stock_view_consum.php" class="test" style="border:0px solid #CCC; width: 100%; height: 290px;"></iframe>
</body>

</html>