<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}

include('../link.php');

$id = $_GET['id'];
$insu = $_GET['insu'];
$date = $_GET['date'];
$service = $_GET['service'];
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../search-co/jquery.js" type="text/javascript"></script>
  <script>
    $(document).ready(function() {
      // Handle search input and show suggestions
      $("#search-box").keyup(function() {
        $.ajax({
          type: "POST",
          url: "../search-co/consultsearch.php",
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

      // Handle the form submission to add consultation service without page reload
      $(document).ready(function() {
  // Handle the form submission to add consultation service without page reload
  $("form").submit(function(e) {
    e.preventDefault(); // Prevent the default form submission

    var act = $("#search-box").val();
    var qtty = $("input[name='qtty']").val();
    var client_id = $("input[name='id']").val();
    var insu = $("input[name='insu']").val();
    var date = $("input[name='date']").val();
    var service = $("input[name='service']").val();

    // Make sure we have necessary data
    if (!act || !qtty || !client_id || !insu || !date || !service) {
      alert("All fields are required.");
      return;
    }

    // Send data to the backend API to add consultation service
    $.ajax({
      url: "http://localhost/medisoft/APIs/opd/consultation/addConsultationService.php",
      type: "POST",
      data: {
        client_id: client_id,
        act: act,
        qtty: qtty,
        insu: insu,
        date: date,
        service: service
      },
      dataType: "json",
      success: function(response) {
        if (response.status === "success") {
          alert("Service added successfully");
          // Optionally, you can also display the updated data dynamically without reloading the page
        } else {
          alert("Failed to add service: " + response.message);
        }
      },
      error: function(xhr, status, error) {
        var errorMsg = xhr.responseText || "Unknown error occurred.";
        
        // Log the error to the console
        console.error("Error connecting to the server. Details: " + errorMsg);
        
        // Optionally, you can display a user-friendly message
        alert("Error connecting to the server. Please check the console for more details.");
      }
    });
  });
});

    });

    function selectCountry(val) {
      $("#search-box").val(val);
      $("#suggesstion-box").hide();
    }
  </script>
</head>

<body>
  <div class="container-fluid">
    <div class="row ">
      <form method="POST" style="width: 99%;">
        <div class="col-md-12 m-2" style="display: flex;">
          <div class="row col-md-5 mx-2">
            <input class="form-control border border-success" type="text" id="search-box" autocomplete="off" name="act" placeholder="Consultation" />
          </div>
          <input class="form-control border border-success" type="hidden" value="1" size="3" placeholder='Qtté' name="qtty" require />
          <div class="row col-md-1 mx-2">
            <input type="hidden" value="<?= $id; ?>" name="id" />
            <input type="hidden" value="<?= $insu; ?>" name="insu" />
            <input type="hidden" value="<?= $date; ?>" name="date" />
            <input type="hidden" value="<?= $service; ?>" name="service" />
            <button class="btn btn-success"><span>+</span></button>
          </div>
        </div>
        <div class="col-md-5 mx-3">
          <div id="suggesstion-box"></div>
        </div>
      </form>
    </div>
  </div>
</body>

</html>
