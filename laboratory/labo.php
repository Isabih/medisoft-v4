<?php
session_start();
include(__DIR__ . '/../link.php');
$service = $_GET['service'];
include("sections/manage_lab.php");
include("php/manage_labo.php");
include __DIR__ . '/php/manage_identification.php';
include("sections/navbar.php");
// include(__DIR__ . '/../php/elements.php');

// $id = $_GET['id'];
// $insu = $_GET['insu'];
// $date = $_GET['date'];
$code = $_REQUEST['client'];
$id = 675;
$insu = 'Radiant';
// $date = '2023-12-21';
$date = date('Y-m-d');
// $user = $_SESSION['name'];

// echo $id.'--'.$user.'--'.$date;
?>
<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="../search/jquery.js" type="text/javascript"></script>
  <link rel="stylesheet" href="../css/home1.css">
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <title> .::LABORATORY::. </title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <!-- <script src="js/consult.js"></script> -->
  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }
  </style>
  <script>
    $(document).ready(function() {
      $("#search-box").keyup(function() {
        $.ajax({
          type: "POST",
          url: "../search-co/labsearch.php",
          data: 'keyword=' + $(this).val(),
          beforeSend: function() {
            $("#search-box").css("background", "#FFF url(LoaderIcon.gif) no-repeat 165px");
          },
          success: function(data) {
            $("#suggesstion-box").show();
            $("#suggesstion-box").html(data);
            $("#search-box").css("background", "#FFF");
          }
        });
      });
    });

    function selectCountry(val) {
      $("#search-box").val(val);
      $("#suggesstion-box").hide();
    }
  </script>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>
  <nav class="navbar navbar-expand-lg navbar-light" style="box-shadow: 0px 0px 5px 0px #000;height: 50px;">
    <?php
    // from sections file navbar
    echo ' &nbsp;&nbsp;&nbsp;';
    logo();
    ?>
    <div class="collapse mr-auto navbar-collapse ">

      <?php
      echo ' &nbsp;';
      searching($service, $date);
      echo ' &nbsp;';
      reception(6);
      echo ' &nbsp;';
      laboratory($service, $date);
      ?>
    </div>
    <?php
    echo ' &nbsp;';
    // from sections file navbar
    other();
    ?>

  </nav>

  <div class="container-fluid ">
    <div class="card m-2">
      <div class="card-header">
        <div class="row">
          <?php
          if (isset($_GET['code']) || isset($_POST['code'])) {
            $code = $_GET['code'] or $code = $_POST['code'];
            if (isset($_GET['date'])) {
              $date = date('Y-m-d', strtotime($_GET['date']));
            } else {
              $date = $_POST['date'];
            }
            $period = date("F-Y", strtotime($date));
            $_SESSION['period'] = $period;
            $service = $_POST['service'] or $service = $_GET['service'];
            identification($code, $date); // from sections file custom service
          } else {
            echo '<span style="color:salmon">NO PATIENT SELECTED </span>';
          }
          ?>
        </div>
      </div>
      <div class="card-body" style="height:590px;">
        <div class="row">
          <div class="col-md-5 col-sm-12 text-center overflow-auto" style="height:570px;">
            <div class="card m-1">
              <?php
              if ($code) {
                card_output_labo('Laboratoire', $code); // sections manage lab
              } else {
                echo '<h4>Please select a patient / Veuillez selectionner un patient</h4>';
              }
              ?>
            </div>
          </div>

          <div class="col-md-7 col-sm-12 text-right overflow-auto" style="height:570px;">
            <div id="accordion">
              <div class="card m-1">
                <?php
                if ($code) {
                  card_laboratory($link, $insu, $code, $date); // sections manage lab
                ?>
                  <div class="col-md-2">
                    <input type="hidden" name="plus1">
                    <a href="laboratory/laboratory.php?code=<?php echo $code; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&service=<?php echo $service; ?>&confirmplus=ok" class="btn btn-primary">Corfim 1+</a>
                  </div>
                <?php
                } else {
                  echo '';
                }
                ?>

              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script>
    function insertData(i) {
      // console.log(i);
      var inputResult = document.getElementById("dataResult" + i).value;
      var inputId = document.getElementById("dataId").value;
      var inputDate = document.getElementById("dataDate").value;
      var inputAct = document.getElementById("dataAct" + i).value;
      var inputUser = document.getElementById("dataUser").value;
      var inputComment = document.getElementById("dataComment").value; // Assuming you have dataComment input fields

      // console.log('Hello');

      // Use AJAX to send data to the server
      var xhr = new XMLHttpRequest();
      xhr.open("POST", "process.php", true);
      xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");

      xhr.onreadystatechange = function() {
        if (xhr.readyState == 4 && xhr.status == 200) {
          console.log(xhr.responseText); // Display the response from the server
        }
      };

      // URL encode the data to handle special characters
      var requestData = "dataResult=" + encodeURIComponent(inputResult) +
        "&dataId=" + encodeURIComponent(inputId) +
        "&dataDate=" + encodeURIComponent(inputDate) +
        "&dataAct=" + encodeURIComponent(inputAct) +
        "&dataUser=" + encodeURIComponent(inputUser) +
        "&dataComment=" + encodeURIComponent(inputComment);

      // Send data to the server
      xhr.send(requestData);
    }

    function refresh() {
      // location.reload();
    }
  </script>
  <script src="..js/jquery-3.5.1.slim.min.js"></script>

  <script src="../assets/libs/popper.js/dist/umd/popper.min.js"></script>
  <script src="../assets/libs/bootstrap/dist/js/bootstrap.min.js"></script>
</body>

</html>