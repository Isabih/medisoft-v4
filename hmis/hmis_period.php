<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
// error_reporting(E_ERROR | E_PARSE);
session_start();
include(__DIR__ . '/../link.php');
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
      $session_life = time() - $_SESSION['timeout'];
      if ($session_life > $idletime) {
            header("Location: ../logout.php");
      }
}
$_SESSION['timeout'] = time();
/////////////////////	
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
      <meta http-equiv="refresh" content="">
      <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
      <link href="../css/medisoft.css" rel="stylesheet" type="text/css" media="screen" />
      <title>Untitled Document</title>

</head>

<body>
      <form action="hmis.php" method="POST" target="_blank">
            <center>
                  <h3>Select a period</h3>
                  <table>
                        <tr>
                              <td>Period</td>
                              <td><select name="period">
                                          <?php
                                          $per = "SELECT DISTINCT EXTRACT(MONTH FROM date) AS d, EXTRACT(YEAR FROM date) AS y FROM diag_client";
                                          $retvalper = mysqli_query($link, $per);
                                          if (! $retvalper) {
                                                die('Could not get data: ' . mysqli_error($link));
                                          }
                                          while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                                                $facmonth = $rowper['d'];
                                                $year = $rowper['y'];
                                                if ($facmonth == 10 || $facmonth == 11 || $facmonth == 12) {
                                                      $v = $year . '-' . $rowper['d'];
                                                } else {
                                                      $v = $year . '-0' . $rowper['d'];
                                                }
                                                switch ($facmonth) {
                                                      case "1":
                                                            $facmonth = "January";
                                                            break;
                                                      case "2":
                                                            $facmonth = "February";
                                                            break;
                                                      case "3":
                                                            $facmonth = "March";
                                                            break;
                                                      case "4":
                                                            $facmonth = "April";
                                                            break;
                                                      case "5":
                                                            $facmonth = "May";
                                                            break;
                                                      case "6":
                                                            $facmonth = "June";
                                                            break;
                                                      case "7":
                                                            $facmonth = "July";
                                                            break;
                                                      case "8":
                                                            $facmonth = "August";
                                                            break;
                                                      case "9":
                                                            $facmonth = "September";
                                                            break;
                                                      case "10":
                                                            $facmonth = "October";
                                                            break;
                                                      case "11":
                                                            $facmonth = "November";
                                                            break;
                                                      case "12":
                                                            $facmonth = "December";
                                                            break;
                                                      default:
                                                            echo "error:WRONG MONTH";
                                                }
                                                echo '<option value="' . $v . '">' . $facmonth . '-' . $year . '</option>';
                                          }
                                          ?>
                                    </select>
                              </td>
                              <td><button class="button"><span>OK</span></button></td>
                        </tr>
                  </table>
            </center>
      </form>
</body>

</html>