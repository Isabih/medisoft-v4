<?php include('head.php'); ?>
<title>.::PHARMACY::.</title>
<?php include('navbar.php'); ?>

<div class="home-inner">
        <div class="container">                    
            <div class="row">
                <div class="col-lg-8 pt-4">
                 <div class="row insu">                                    

                        <!--Spacing-->
                        <div class="col-lg-12 col-sm-12 d-none d-lg-block d-md-block">
                          <div class="card bg-default text-center pb-lg-4 pt-lg-4 pb-sm-1 pt-sm-1">
                            <div class="card-body">
                              <div class="d-none d-sm-none d-lg-block" style="width: 60px; height: 53px;"></div>
                              <h6 class="text-dark">&nbsp;</h6>
                            </div>                    
                          </div>
                        </div>                        
                        <!--End Spacing-->

                  <div class="col-lg-3 col-sm-3">
                   <div class="card bg-default text-center pb-lg-4 pt-lg-4 pb-sm-4 pt-sm-4">
                    <div class="card-body">
                    <div style="width: 60px; height: 53px;"></div>
                    <h6 class="text-dark">&nbsp;</h6>
                    </div>                    
                   </div></a>  
                  </div>
                  <div class="col-lg-3 col-sm-3">
                  <a href="stockx.php"><div class="card bg-default text-center pb-lg-4 pt-lg-4 pb-sm-4 pt-sm-4 card-hover">
                    <div class="card-body">
                    <i class="fas fa-pills h1"></i>
                    <h6 class="text-dark">MEDICAMENTS</h6>
                    </div>                    
                   </div></a>  
                  </div>
                  <div class="col-lg-3 col-sm-3">
                  <a href="stock-consumx.php"><div class="card bg-default text-center pb-lg-4 pt-lg-4 pb-sm-4 pt-sm-4 card-hover">
                    <div class="card-body">                    
                    <!-- <i class="mdi mdi-dropbox h1"></i> -->
                    <img style="width: 60px; height: 45px;" src="img/cons-image.png"/>

                    <h6 class="text-dark">CONSUMABLES</h6>
                    </div>                    
                   </div></a>  
                  </div>
                  <div class="col-lg-3 col-sm-3">
                   <div class="card bg-default text-center pb-lg-4 pt-lg-4 pb-sm-4 pt-sm-4">
                    <div class="card-body">
                    <div style="width: 60px; height: 53px;"></div>
                    <h6 class="text-dark">&nbsp;</h6>
                    </div>                    
                   </div>
                  </div>     

                        <!--Spacing-->
                        <div class="col-lg-12 col-sm-12 d-none d-lg-block d-md-block">
                          <div class="card bg-default text-center pb-lg-4 pt-lg-4 pb-sm-1 pt-sm-1">
                            <div class="card-body">
                              <div class="d-none d-sm-none d-lg-block" style="width: 60px; height: 53px;"></div>
                              <h6 class="text-dark">&nbsp;</h6>
                            </div>                    
                          </div>
                        </div>                        
                        <!--End Spacing-->

                  <div style="position:absolute;border-radius:0px 200px 10px 10px;width:200px;border:0px solid #09F;height:38px;background-color:#BDF;left:0px;top:1px;padding-left:10px;color:#000;padding-top:8px;"><b>PHARMACY</b></div>
                 </div>                   
                </div>
                <div class="col-lg-4">
                    <div class="card bg-primary text-left card-form">
                        <div class="card-body">          
                        <?php
                         if ($_SESSION['post']=='nurse' || $_SESSION['post']=='pharmacist')
                         	{  
                             echo '<iframe src="iframe.php" style="background-color: #FFF; font-size:22px; padding-left:10px; opacity: 0.7; border: 1px solid #09C; border-radius: 6px; height: 583px; width: 400px;"></iframe>';
                          }
                        ?>                          
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>   

<?php include('foot.php'); ?>