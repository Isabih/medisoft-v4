<?php 
	include('../../link.php');
	error_reporting(E_ERROR | E_PARSE);
	$id=$_GET['id'];
  $insu=strtoupper($_GET['insu']);
	$date=$_GET['date'];
	$uid=$_GET['uid'];
	$categorie=$_GET['categorie'];
	$service=$_GET['service'];
	$period=date("F-Y", strtotime($date));
	
	?>
<!DOCTYPE html>
<html>

<head>
    <title></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.3.1/jquery.js"></script>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.6/css/bootstrap.min.css" />
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.12.2/css/bootstrap-select.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.12.2/js/bootstrap-select.min.js"></script>
</head>
<?php
    if(isset($_POST['sector']))
    {
	$dist=$_POST['district']; 
    $qtty=$_POST['sector']; 
    $prod=$_POST['cell']; 
    $id=$_POST['id']; 
	$service=$_POST['service']; 
    $b=mysqli_query ($link,"UPDATE patients SET district = '$dist', sector ='$qtty', cellule ='$prod'  WHERE patient_id = '$id' ");//update the stock qtty
    }

  ?>

<body>
    <!-- <br /> -->
    <div class="container">
        <div class="card-body row">
            <div class="form-group ">

                <?php
              echo'
              <div class="col-md-2"> ';
              echo'
              <iframe style="position:absolute; border: 0px solid #F00; width: 569px; height: 250px; background-color:#FFF;" src="../lab-co.php?id='.$id.'&insu='.$insu.'&date='.$date.'&uid='.$uid.'&service='.$service.'"></iframe>
              </div>
            
              ';
           // }         
          ?>
            </div>
        </div>
    </div>
</body>

</html>

<script>
$(document).ready(function() {

    $('#examin').selectpicker();

    $('#district').selectpicker();

    $('#sector').selectpicker();

    $('#cell').selectpicker();

    load_data('location_data');
    examin_data('location_data');

    function load_data(type, location_id = '') {
        $.ajax({
            url: "load_data.php",
            method: "POST",
            data: {
                type: type,
                location_id: location_id
            },
            dataType: "json",
            success: function(data) {
                var html = '';
                for (var count = 0; count < data.length; count++) {
                    html += '<option value="' + data[count].id + '">' + data[count].name +
                        '</option>';
                }
                if (type == 'location_data') {
                    $('#district').html(html);
                    $('#district').selectpicker('refresh');
                } else
                // if(type == 'location_data')
                {
                    $('#sector').html(html);
                    $('#sector').selectpicker('refresh');
                }
            }
        })
    }

    $(document).on('change', '#district', function() {
        var location_id = $('#district').val();
        load_data('sub_location_data', location_id);
    });

    function examin_data(type, location_id = '') {
        $.ajax({
            url: "examin_data.php",
            method: "POST",
            data: {
                type: type,
                location_id: location_id
            },
            dataType: "json",
            success: function(data) {
                var html = '';
                for (var count = 0; count < data.length; count++) {
                    html += '<option value="' + data[count].id + '">' + data[count].name +
                        '</option>';
                }
                if (type == 'location_data') {
                    $('#examin').html(html);
                    $('#examin').selectpicker('refresh');
                }
            }
        })
    }
});
</script>