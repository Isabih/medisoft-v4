<?php $datex = date('Ymd', strtotime($date)); ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
   <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
   <title>Untitled Document</title>
   <script src="../jquery.js" type="text/javascript"></script>
   <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
   <script>
      $(document).ready(function() {
         $("#search").keyup(function() {
            $.ajax({
               type: "POST",
               url: "find_diag_sugg.php",
               data: 'product=' + $(this).val() + '&id=' + <?php echo $id; ?> + '&date=' + <?php echo $date; ?> + '&insu=' + <?php echo $insu; ?>,
               beforeSend: function() {
                  $("#search").css("background", "#FFF url(LoaderIcon.gif) no-repeat 165px");
               },
               success: function(data) {
                  // console.log(data)
                  $("#poll").show();
                  $("#poll").html(data);
                  $("#search").css("background", "#FFF");
               }
            });
         });
      });

      function selectCountry(val) {
         $("#search").val(val);
         $("#poll").hide();
         // console.log(val)
      }
   </script>
</head>

<body>
   <!-- <center> -->
      <form action="diagadd_sugg.php" method="POST">
         <table>
            <tr>
               <td>
                  <!---------------------------------------------------------------------------------------->
                  <form action="" method="post">
                     <input type="text" id="search" placeholder="Diagnosis name or ICD-10" class="form-control border border-success" autocomplete="off" name="product" size="30" required />
                  </form>
               </td>

               <input type="hidden" value="<?php echo $id; ?>" name="id" />
               <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
               <input type="hidden" value="<?php echo $date; ?>" name="date" />
               <td><button class="btn btn-success mx-1"><span>+</span></button></td>
            </tr>
         </table>
      </form>
      <div id="poll"></div>

   <!-- </center> -->
</body>

</html>

