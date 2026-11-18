<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
  <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
      <link href="css.css" rel="stylesheet" type="text/css" media="screen" />
      <link href="dist/css/style.min.css" rel="stylesheet">
      <link rel="icon" type="image/png" sizes="16x16" href="img/favicon-16x16.png">
      <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
      <script src="vendor/jquery-1.7.1.min.js" type="text/javascript"></script> 
      <script src="vendor/jquery.hashchange.min.js" type="text/javascript"></script>
      <script src="lib/jquery.easytabs.min.js" type="text/javascript"></script>
      <?php 
        include('link.php');
        session_start();
        if(!$_SESSION['valid_user']){
        header("Location: login.php");
        exit;
        } 
        ////////////////////////
        $idletime=900;
        if(isset($_SESSION['timeout'])){
        $session_life = time() - $_SESSION['timeout'];
        if($session_life > $idletime){
        header("Location: logout.php");
        }
        }
        $_SESSION['timeout'] = time();	
        /////////////////////
        $name=$_SESSION['name'];
        $usr=$_SESSION['name'];
        $select_query = "SELECT * FROM users WHERE fullname='$usr'";
        $select_query_run = mysqli_query($link,$select_query);		
        if($select_query_run)
        {
        if(mysqli_num_rows($select_query_run) > 0)
        {
        $row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC);				
        $use_id=$row['id'];
        $fullname=$row['fullname'];
        $post=$row['post'];
        $username=$row['username'];
        $password=$row['password'];
        $levels=$row['levels'];
        }
        else
        {
        die('Error in the SELECT query' . mysqli_error($link));
        }
        }
      ?>
      <style>
        #bg {
          position: fixed; 
          top: 0; 
          left: 0; 

          /* Preserve aspet ratio */
          min-width: 100%;
          min-height: 100%;
          max-width: 100%;
          max-height: 100%;
        }
        .button1 {
          border:hidden;
          display: inline-block;
          border-radius: 4px;
          background-color:#069;
          color: #FFFFFF;
          text-align: center;
          font-size: 16px;
          padding: 0 7px;
          width: auto;
          transition: all 0.5s;
          cursor: pointer;
          margin: 2px;
          border-radius: 12px;
        }
        .button1 span {
          cursor: pointer;
          display: inline-block;
          position: relative;
          transition: 0.5s;
        }
        .button1 span:after {
          content: 'Ok';
          position: absolute;
          opacity: 0;
          top: 0;
          right: -20px;
          transition: 0.5s;
        }

        .button1:hover span:after {
          opacity: 1;
          right: 0;
        }

        /* Example Styles  */
        .etabs { margin: 0; padding: 0; }
        .tab { display: inline-block; zoom:1; *display:inline; background:#eee; border: solid 1px #06F; color:#000; border-bottom: none; -moz-border-radius: 4px 4px 0 0; -webkit-border-radius: 4px 4px 0 0; }
        .tab a { font-size: 14px; text-decoration:none; color:#000; line-height: 2em; display: block; padding: 0 10px; outline: none; }
        .tab a:hover { text-decoration: none; }
        .tab:hover { background-color:#CAE4FF; }
        .tab.active { background: #fff; box-shadow: 0px 0px 5px 0px #000; padding-top: 6px; position: relative; top: 1px; border: 3px solid #F00; }
        .tab a.active { font-weight: bold; }
        .tab-container .panel-container { background: #fff; border: solid #666 1px; padding: 10px; -moz-border-radius: 0 4px 4px 4px; -webkit-border-radius: 0 4px 4px 4px; }
        .panel-container { margin-bottom: 10px; height:500px; }

                /* Example Styles  */
        .etabs-fiche { margin: 0; padding: 0; }
        .tab-fiche { display: inline-block; zoom:1; *display:inline; background:#eee; border: solid 1px #06F; color:#000; border-bottom: none; -moz-border-radius: 4px 4px 0 0; -webkit-border-radius: 4px 4px 0 0; }
        .tab-fiche a { font-size: 14px; text-decoration:none; color:#000; line-height: 2em; display: block; padding: 0 10px; outline: none; }
        .tab-fiche a:hover { text-decoration: none; }
        .tab-fiche:hover { background-color:#CAE4FF; }
        .tab-fiche.active { background: #fff; box-shadow: 0px 0px 5px 0px #000; padding-top: 6px; position: relative; top: 1px; border: 3px solid #F00; }
        .tab-fiche a.active { font-weight: bold; }
        .tab-fiche-container .panel-container-fiche { background: #fff; border: solid #666 1px; padding: 10px; -moz-border-radius: 0 4px 4px 4px; -webkit-border-radius: 0 4px 4px 4px; }
        .panel-container-fiche { margin-bottom: 10px; height:500px; }
      </style>
      <script type="text/javascript">
        $(document).ready( function() {
        $('#tab-container').easytabs();
        });
      </script>
    </head>
    <body>
      <img src="img/31.jpg" id="bg" alt="">
      <div class="card" style="background: rgba(0%,50%,75%,0.4);box-shadow: 0px 0px 5px 0px #000;" >
        <div class="form-group row">
          <div class="col-md-10" style="top:8px;background-color:none; left:1%;float:left;">
            <img  style="top: -3px;" src="img/logo medi.png" />
            <?php 
                $noon=date('12:00:00');
                $evening=date('17:30:00');
                $now=date('H:i:s');
                echo'<font color="white">';
                if($now>$noon && $now<$evening)
                {
                echo'Good Afternoon <a style="color:white;" href="userprofile.php?user='.$_SESSION['name'].'">'.ucwords($_SESSION['name']).'</a> !'; 
                }
                elseif($now>$evening)
                {
                echo'Good Evening <a style="color:white;" href="userprofile.php?user='.$_SESSION['name'].'">'.ucwords($_SESSION['name']).'</a> !'; 
                }
                else
                {
                echo'Good Morning <a style="color:white;" href="userprofile.php?user='.$_SESSION['name'].'">'.ucwords($_SESSION['name']).'</a> !'; 
                } 
                
            ?>
            </font>
          </div>
          <div class="col-md-2" style="top:8px;background-color:none;float:left;">
              <?php
                  if ($_SESSION['post']!='nurse' && $_SESSION['post']!='pharmacist' && $_SESSION['post']!='laboratin')
                  {  echo'<a href="homex.php"><img  style=" top: -3px; " src="img/home.png"  alt="Saisie"  /></a>'; }
              ?>
              <a href="applicationsx.php"><img  style="top: -3px; " src="img/app.png"  /></a>
              <a href="logout.php"><img  style="top: -3px; " src="img/logout.png" /></a>
              <a href="inbox.php" onclick="return hs.htmlExpand(this, { objectType:'iframe'} )"><img  style="top: -3px; " src="img/coment2.png" />
              <?php
                  $products="SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id='$use_id' AND ifread=0 ORDER BY msg_date DESC";
                  $retval = mysqli_query($link,$products);
                  if(! $retval )
                  {  die('Could not get data: ' . mysqli_error($link));   }                         
                  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                  {								 			 
                  $msgs=$row['msgs'];
                  if($msgs>0)
                  {
                  echo'<span class="blink" style="position:absolute; left: 640px; top: -22px; background-color:#FF0; border-radius:60%; ">';
                  echo $msgs;
                  echo'</span>';
                  }						
                  }
              ?>
              </a>
          </div>
          <div class="content" ID="GroupName1Div" STYLE="display:block; top:105%; height:730px; overflow:hidden; background-color:#ECF5FF; width:98.5%;"><br /><br /><br />
              <iframe style="position: absolute; border: 0px solid #09F; overflow: hidden; background-color: #FFF; left: 0.5%; top: 7px; width: 99%; height: 780px;" src="tabs-fiche-pdf.php" >
              </iframe>
            </div>
    </body>
</html>