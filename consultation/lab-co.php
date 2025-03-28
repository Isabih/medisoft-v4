<?php
include('../link.php');
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}
$id = $_GET['id'];
$date1 = $_GET['date'];
$date = date('Ymd', strtotime($date1));
$insu1 = $_GET['insu'];

switch ($insu1) {
  case "MUSA":
    $insu = 1;
    break;
  case "MEDIPLAN":
    $insu = 2;
    break;
  case "SANLAM":
    $insu = 3;
    break;
  case "RADIANT":
    $insu = 4;
    break;
  case "RSSB":
    $insu = 5;
    break;
  case "MMI":
    $insu = 6;
    break;
  case "UR":
    $insu = 7;
    break;
  case "INDIGENT":
    $insu = 8;
    break;
  case "COMPASSION":
    $insu = 9;
    break;
  case "PRIVE":
    $insu = 10;
    break;
  case "PRIME":
    $insu = 11;
    break;
  case "UBF":
    $insu = 12;
    break;
  case "SAVE THE CHILDREN":
    $insu = 13;
    break;
  case "PRISONER":
    $insu = 14;
    break;
  case "EDEN CARE":
    $insu = 15;
    break;
  default:
}

$period = $_GET['period'];
$categorie = $_GET['categorie'];
$service = $_GET['service'];
$today = date('Y-m-d');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
    function getVote(int, insu, id, date, service) {
      $.ajax({
        type: 'POST',
        url: 'http://localhost/medisoft/APIs/opd/exam/addExamService.php',
        data: {
          client_id: id,
          product: int,
          insu: insu,
          date: date,
          service: service
        },
        success: function(response) {
          if (response.status === 'success') {
            alert("Exam service added successfully!");
            // Optionally, update the UI or reload the page
            location.reload();
          } else {
            alert("Failed to add service: " + response.message);
          }
        },
        error: function(xhr, status, error) {
          console.error("Error connecting to the server: " + xhr.responseText);
          alert("Error connecting to the server. Please check the console for more details.");
        }
      });
    }
  </script>
</head>
<body>
  <center>
    <form action="actadd-co.php" method="POST">
      <table>
        <tr>
          <td>
            <form action="" method="post">
              <input type="text" placeholder="Exam name" style="border: 1px solid #069;  height:30px; padding-left:30px; font-size:16px;" autocomplete="off" name="product" size="30" onkeyup="getVote(this.value, <?php echo $insu; ?>, <?php echo $id; ?>, <?php echo $date; ?>, <?php echo $service; ?>)" />
            </form>
          </td>
        </tr>
      </table>
    </form>
    <div id="poll"></div>
  </center>
</body>
</html>
