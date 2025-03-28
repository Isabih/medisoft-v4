<?php 
  include('../../link.php');
  error_reporting(E_ERROR | E_PARSE);
  $id = $_GET['id'];
    $insu = strtoupper($_GET['insu']);
  $date = $_GET['date'];
  $uid = $_GET['uid'];
  $categorie = $_GET['categorie'];
  $service = $_GET['service'];
  $period = date("F-Y", strtotime($date));
?>

<!DOCTYPE html>
<html>
  <head>
    <title></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.3.1/jquery.js"></script>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.6/css/bootstrap.min.css" />
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.12.2/css/bootstrap-select.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.12.2/js/bootstrap-select.min.js"></script>
  </head>
  <body>
    <div class="container">
      <div class="card-body row">
        <div class="form-group">
          <div class="col-md-2">
            <iframe style="position:absolute; border: 0px solid #F00; width: 569px; height: 250px; background-color:#FFF;" src="../lab-co.php?id=<?= $id ?>&insu=<?= $insu ?>&date=<?= $date ?>&uid=<?= $uid ?>&service=<?= $service ?>"></iframe>
          </div>
        </div>
      </div>
    </div>

    <script>
      $(document).ready(function() {
        $('#examin').selectpicker();
        load_data('location_data');
        examin_data('location_data');

        function load_data(type) {
          $.ajax({
            url: "load_data.php",
            method: "POST",
            data: {type: type},
            dataType: "json",
            success: function(data) {
              var html = '';
              for (var count = 0; count < data.length; count++) {
                html += '<option value="' + data[count].id + '">' + data[count].name + '</option>';
              }
              if (type === 'location_data') {
                $('#district').html(html);
                $('#district').selectpicker('refresh');
              }
            }
          });
        }

        $(document).on('change', '#district', function() {
          var location_id = $('#district').val();
          load_data('sub_location_data', location_id);
        });

        $('#examin').change(function() {
          var product = $(this).val();
          var act = 'consultation';
          var client_id = <?= $id ?>;
          var insu = '<?= $insu ?>';
          var date = '<?= $date ?>';
          var service = <?= $service ?>;

          $.ajax({
            url: 'addExamService.php',
            type: 'POST',
            data: {
              product: product,
              act: act,
              id: client_id,
              insu: insu,
              date: date,
              service: service
            },
            success: function(response) {
              alert(response.message);
              if (response.status === 'success') {
                // Reload or update the UI as needed
              }
            }
          });
        });
      });
    </script>
  </body>
</html>
