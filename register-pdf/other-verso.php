<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
include(__DIR__ . '/../link.php');
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
      $session_life = time() - $_SESSION['timeout'];
      if ($session_life > $idletime) {
            header("Location: logout.php");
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
      <title>Untitled Document</title>
      <style>
            .button {
                  border: hidden;
                  display: inline-block;
                  border-radius: 4px;
                  background-color: #096;
                  color: #FFFFFF;
                  text-align: center;
                  font-size: 16px;
                  padding: 10px;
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
                  padding-left: 30px;
                  font-size: 16px;
            }

            tr:hover {
                  border: 2px solid #BDF;
            }

            td {
                  padding-left: 10px;
            }
      </style>
</head>

<body>
      <form action="opd-verso2.php" method="POST" target="_blank">
            <center>
                  <h3>Select Service / Period</h3>
                  <table>
                        <tr>

                              <td></td>
                              <td>
                                    <select name="" id="">
                                          <option value="10">NCDs</option>
                                          <option value="3">OPHTALMO</option>
                                          <option value="2">CPN</option>
                                          <option value="5">MAT</option>
                                          <option value="6">ARV</option>
                                          <option value="4">PF</option>
                                          <option value="9">DENT</option>
                                          <option value="8">SUGERY</option>
                                          <option value="11">MENTAL</option>
                                    </select>
                              </td>
                              <!-- <td>Period</td> -->

                              <td>
                                    <select name="periode">
                                          <?php
                                          $per = "SELECT DISTINCT EXTRACT(MONTH FROM date) AS d, EXTRACT(YEAR FROM date) AS y FROM evaluations_old";
                                          $retvalper = mysqli_query($link, $per);

                                          if (! $retvalper) {
                                                die('Could not get data: ' . mysqli_error($link));
                                          }
                                          while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                                                $facmonth = $rowper['d'];
                                                $year = $rowper['y'];
                                                if ($facmonth == 11 || $facmonth == 12) {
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
                                                echo '<option value="' . $facmonth . '-' . $year . '">' . $facmonth . '-' . $year . '</option>';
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