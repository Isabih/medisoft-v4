<?php 
include('head.php'); 
//////////////////////////////////////Inventory////////////////////////////////////////////////////
$user=$use_id;
$datei=date('Y-m-d');
$mf=date('m',strtotime($datei));
$de=date('d',strtotime($datei));
$lastde=date('t',strtotime($datei));

//the day to execute the code or to insert
if($de == 01){
  
  $previous_date = date("Y-m-d", strtotime ( '-1 month' , strtotime ( $datei ) )) ;
  $previous_month = date('m',strtotime($previous_date));
  $previous_year = date('Y',strtotime($previous_date));
  $previous_days=cal_days_in_month(CAL_GREGORIAN,$previous_month,$previous_year);
  $my_desire_date = date(''.$previous_year.'-'.$previous_month.'-'.$previous_days.'');

  //date adjustment test
  // echo "date of :".$datei."\n its previous_date :".$previous_date."\n my_desired_date:".$my_desire_date; 

  // inserting here
  $qry="SELECT DISTINCT prod_id FROM stock";
  $qry_run=mysqli_query($link,$qry);
  if(!$qry_run){die("Could not Select data: ".mysqli_error($link));}	
     while($row=mysqli_fetch_assoc($qry_run))
     {		
        $prid=$row['prod_id'];
        $qr="SELECT * FROM stock WHERE prod_id=$prid ORDER BY stock_id DESC LIMIT 1";
        $qr_run=mysqli_query($link,$qr);
        if(!$qr_run){die("Could not Select data: ".mysqli_error($link));}				
        while($rw=mysqli_fetch_assoc($qr_run))
        {		
        $bchn=$rw['batchno'];
        $exdt=$rw['expdate'];
        $balan=$rw['balance'];
        
        $q="SELECT * FROM stock WHERE prod_id=$prid AND date='$my_desire_date' AND from_to='Inventory' ORDER BY stock_id DESC";
        $qr=mysqli_query($link,$q);
        if(!$qr){die("Could not Select data: ".mysqli_error($link));}
        if(mysqli_num_rows($qr)>0)
        {}else{
        $iz=mysqli_query($link,"INSERT INTO stock(prod_id,date,from_to,batchno,expdate,balance,user) VALUES ($prid,'$my_desire_date','Inventory','$bchn','$exdt',$balan,$user)"); 
        if(! $iz ){  die('Could not Insert data1: ' . mysqli_error($link)); }   	
        }


        }
      }
 
   
}

/////////////////////////////////////End-Inventory/////////////////////////////////////////////////
?>
<title>.::HOME::.</title>
<?php include('navbar.php'); ?>
    <div class="form-inline d-none d-sm-block d-md-none d-lg-none d-flex row">
     <form action="details.php" method="post">
      <div class="form-group">
      <p class="text-dark m-5 d-flex" style="font-size:12px;"><strong>OLD CASE:</strong><input type="text" class="form-control" placeholder="Insurance Code (IC)" name="code" autofocus/>-<input type="text" class="form-control" value="<?php echo date('Y-m-d') ?>" name="date"><button class="btn btn-primary" ><span>Ok </span></button></p>
      </div>                    
     </form>
   </div>

    <div class="home-inner">
        <div class="container">                    
            <div class="row">
                <div class="col-lg-8 pt-4">
                 <div class="row insu">
                  <div class="col-lg-3 col-sm-3">
                   <a href="musax.php"><div class="card bg-cyan text-center pb-lg-5 pt-lg-5 pb-sm-5 pt-sm-5 card-hover">
                    <div class="card-body">
                    <h6 class="text-dark">MUTUELLE(CBHI)</h6>
                    </div>                    
                   </div></a>                  
                  </div>
                  <div class="col-lg-3 col-sm-3">
                  <a href="rssbx.php"><div class="card bg-success text-center pb-lg-5 pt-lg-5 pb-sm-5 pt-sm-5 card-hover">
                    <div class="card-body">
                    <h6 class="text-dark">RSSB(RAMA)</h6>
                    </div>                    
                   </div></a>
                  </div>
                  <div class="col-lg-3 col-sm-3">
                  <a href="mmix.php"><div class="card bg-warning text-center pb-lg-5 pt-lg-5 pb-sm-5 pt-sm-5 card-hover">
                    <div class="card-body">
                    <h6 class="text-dark">MMI</h6>
                    </div>                    
                   </div></a>  
                  </div>
                  <div class="col-lg-3 col-sm-3">
                  <!--<a href="mediplanx.php">--><div class="card bg-default text-center pb-lg-5 pt-lg-5 pb-sm-5 pt-sm-5">
                    <div class="card-body">
                    <h6 class="text-dark">&nbsp;</h6>
                    </div>                    
                   </div><!--</a>-->
                  </div>
                  <div class="col-lg-3 col-sm-3">
                  <a href="radiantx.php"><div class="card bg-info text-center pb-lg-5 pt-lg-5 pb-sm-5 pt-sm-5 card-hover">
                    <div class="card-body">
                    <h6 class="text-dark">RADIANT</h6>
                    </div>                    
                   </div></a>  
                  </div>
                  <div class="col-lg-3 col-sm-3">
                  <a href="sanlamx.php"><div class="card bg-cyan text-center pb-lg-5 pt-lg-5 pb-sm-5 pt-sm-5 card-hover">
                    <div class="card-body">
                    <h6 class="text-dark">SANLAM</h6>
                    </div>                    
                   </div></a>  
                  </div>
                  <div class="col-lg-3 col-sm-3">
                  <a href="indigentsx.php"><div class="card bg-danger text-center pb-lg-5 pt-lg-5 pb-sm-5 pt-sm-5 card-hover">
                    <div class="card-body">
                    <h6 class="text-dark">INDIGENTS</h6>
                    </div>                    
                   </div></a>  
                  </div>
                  <div class="col-lg-3 col-sm-3">
                  <a href="privex.php"><div class="card bg-success text-center pb-lg-5 pt-lg-5 pb-sm-5 pt-sm-5 card-hover">
                    <div class="card-body">
                    <h6 class="text-dark">PRIVE</h6>
                    </div>                    
                   </div></a>  
                  </div>

                    <form action="../details.php" method="post" class="form-inline d-none d-lg-block d-md-block d-sm-none">
                     <div class="form-group">
                     <p class="text-dark m-5"><strong>OLD CASE:	</strong><input type="text" class="form-control" placeholder="Insurance Code (IC)" name="code" autofocus/>------<input type="text" class="form-control" value="<?php echo date('Y-m-d') ?>" name="date"> <button class="btn btn-primary btn-sm" ><span>Ok </span></button></p>
                     </div>                    
                    </form>                   

                    <div id="overv2" class="d-none d-lg-block" style="background-color:#FFF; background-image:none;">
                    <h3><font color="#FF0000">Find a client/Trouver un client</font></h3>
                    <iframe src="find.php" style="width:1070px; height:440px; border:0px solid #aaa; top:0px;"></iframe>
                    </div>  

                    <div id="overv2" class="d-none d-sm-block d-md-block d-flex row" style="background-color:#FFF;background-image:none;">
                    <h3><font color="#FF0000">Find a client/Trouve un client</font></h3>
                    <iframe src="find.php" style="width:1070px; height:440px; border:0px solid #aaa; top:0px;"></iframe>
                    </div>
                 </div>                   
                </div>
                <div class="col-lg-4">
                    <div class="card bg-primary text-left card-form">
                        <div class="card-body">                       
                              <iframe src="iframe.php" style="background-color: #FFF; font-size:22px; padding-left:10px; opacity: 0.7; border: 1px solid #09C; border-radius: 6px; height: 583px; width: 400px;"></iframe>                             
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>   
  <?php include('foot.php'); ?>