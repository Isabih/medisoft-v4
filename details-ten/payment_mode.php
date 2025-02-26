<?php
 $id = $_GET['id'];
 $date = $_GET['date'];
 $insu = $_GET['insu'];
 $service = $_GET['service'];
?>
<link rel="stylesheet" href="css/mdb.min.css" />
  <!-- Tabs navs -->
<div class="container">
<div class="col-md-6">
    <div class="row">
        
        <div class="col-md-4">
            <a class="btn btn-dark" href="bill.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&service=<?php echo $service; ?>">Cash</a>
        </div>
        <div class="col-md-4">
            <a class="btn btn-dark" href="bill_momo.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&service=<?php echo $service; ?>">Momo</a>
        </div>
        <div class="col-md-4">
            <a class="btn btn-dark" href="bill_airtel.php?id=<?php echo $id; ?>&insu=<?php echo $insu; ?>&date=<?php echo $date; ?>&service=<?php echo $service; ?>">Airtel</a>
        </div>
        </div>
 
    </div>

</div>
   

<script type="text/javascript" src="js/mdb.min.js"></script>


