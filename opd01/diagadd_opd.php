<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
    <style>
      .button { border:hidden; display: inline-block; border-radius: 4px; background-color:#069; color: #FFFFFF; text-align: center; font-size: 16px; width: auto; transition: all 0.5s; cursor: pointer; margin: 2px; }
      .button span { cursor: pointer; display: inline-block; position: relative; transition: 0.5s; }
      .button span:after {
        content: '»';
        position: absolute;
        opacity: 0;
        top: 0;
        right: -20px; transition: 0.5s; }
      .button:hover span {
        padding-right: 25px;
      }
      .button:hover span:after {
        opacity: 1;
        right: 0;
      }
      input, select{border: 1px solid #069;  height:22px; padding-left:30px;  font-size:16px;}
      tr:hover{ border:1px solid #F00;}
      
    </style>
  </head>
  <body>
    <?php 
      session_start();
      error_reporting(E_ERROR | E_PARSE);
      if(!$_SESSION['valid_user']){
        header("Location: ../login.php");
        exit;
      } 
    ?>
    <?php
      include('../link.php');
      if(isset($_POST['product']) || isset($_POST['product2']))
      {	
        // $prod=$_POST['product']; 
        $id=$_POST['id'];
        $date=$_POST['date'];
        $insu=$_POST['insu'];
        $d=$_POST['d'];
        $user=$_SESSION['name'];
        if(isset($_POST['product2']) && $_POST['product2']!=0)
        {					   
          ###########################################################PREVENTION-OF-DUPLICATION#####################################################
          $prod=$_POST['product2']; 
          $type2=$_POST['type2']; 
          $prices = "SELECT client_id,diag_id_sec, date, user FROM diag_client WHERE client_id='$id' AND diag_id_sec='$prod' AND date='$date' AND user='$user'";
          $retvalprices = mysqli_query($link,$prices);
          if(! $retvalprices ) {  die('Could not get data: ' . mysqli_error($link));   }              
          if(mysqli_num_rows($retvalprices)>0)
          {			
            echo'<font size=+1 color="#FF0000"><strong>Item already Added !!!</strong></font>';			
            $rowpd = mysqli_fetch_array($retvalprices, MYSQLI_ASSOC);
            $typ='diag';  
            include('diagno1.php');          
          }
          else
          {
            ###########################################################PREVENTION-OF-DUPLICATION#####################################################
            $user=$_SESSION['name'];
            $er=mysqli_query($link,"INSERT INTO diag_client(client_id,diag_id,diag_id_sec,type_sec,date,ref,user)VALUES($id,0,'$prod',$type2,'$date','','$user')");
            if(!$er){ die('Error In Insert 1: '.mysqli_error($link)); }
            include('diagno1.php');							   
          }
        }else{
          ###########################################################PREVENTION-OF-DUPLICATION#####################################################
          $prod=$_POST['product']; 
          $type1=$_POST['type1']; 
          $prices = "SELECT client_id,diag_id, date, user FROM diag_client WHERE client_id='$id' AND diag_id='$prod' AND date='$date' AND user='$user'";
          $retvalprices = mysqli_query($link,$prices);
          if(! $retvalprices ) {  die('Could not get data: ' . mysqli_error($link));   }              
          if(mysqli_num_rows($retvalprices)>0)
          {			
            echo'<font size=+1 color="#FF0000"><strong>Item already Added !!!</strong></font>';			
            $rowpd = mysqli_fetch_array($retvalprices, MYSQLI_ASSOC);
            $typ='diag';  
            include('diagno1.php');          
          }
          else
          {
            ###########################################################PREVENTION-OF-DUPLICATION#####################################################
            $user=$_SESSION['name'];
            $er=mysqli_query($link,"INSERT INTO diag_client(client_id,diag_id,type,diag_id_sec,date,ref,user)VALUES($id,'$prod',$type1,0,'$date','','$user')");
            if(!$er){ die('Error In Insert 2: '.mysqli_error($link)); }							   		
            include('diagno1.php');							   
          }
        }
      }
      
      if(isset($_POST['productx']))
      {
        $prod=$_POST['productx'];
        $typx=$_POST['type'];
        $id=$_POST['id'];
        $date=$_POST['date'];
        $user=$_SESSION['name'];
        $prices = "SELECT id FROM diagnostic ORDER BY id DESC LIMIT 1";
        $retvalprices = mysqli_query($link,$prices);
        if(! $retvalprices )
        {   die('Could not get data: ' . mysqli_error($link));  }              
        while($did=mysqli_fetch_array($retvalprices, MYSQLI_ASSOC))
        {		
          $idx=$did['id'];
          $idx++;	
        }	
        //////////////////////
        $qr= "SELECT * FROM diagnostic WHERE diagnostic='$prod'";
        $qrt=mysqli_query($link,$qr);
        if(! $qrt ){ die('Could not get data: ' . mysqli_error($link));  }     	            
        if(mysqli_num_rows($qrt)>0){	
          while($dd=mysqli_fetch_array($qrt, MYSQLI_ASSOC))
          { $ix=$dd['id']; }
          // ###########################################################PREVENTION-OF-DUPLICATION#####################################################      
          $prices = "SELECT client_id,diag_id, date, user FROM diag_client WHERE client_id='$id' AND diag_id='$ix' AND date='$date' AND user='$user'";
          $retvalprices = mysqli_query($link,$prices);
          if(! $retvalprices ) {  die('Could not get data: ' . mysqli_error($link));   }              
          if(mysqli_num_rows($retvalprices)>0)
          {			
            echo'<font size=+1 color="#FF0000"><strong>Item already Added !!!</strong></font>';			
            // $rowpd = mysqli_fetch_array($retvalprices, MYSQLI_ASSOC);
            // $typ='diag';  
            // include('diagno1.php');          
          }
          else
          {
            // ###########################################################PREVENTION-OF-DUPLICATION#####################################################
            // $user=$_SESSION['name'];
            $tp=mysqli_query ($link,"INSERT INTO diag_client (client_id,diag_id, date, ref, user) VALUES ($id,'$ix', '$date','', '$user')");	
            if(!$tp){ die('Could not INSERT data: ' . mysqli_error($link));  }							   		
            // include('diagno1.php');							   
          }
          
        }
        else{
          $cv=mysqli_query ($link,"INSERT INTO diagnostic (id,type,diagnostic, icd) VALUES ($idx,'$typx','$prod','0')");	
          if(! $cv ){   die('Could not Insert data: ' . mysqli_error($link));  }   	
          
          $tp=mysqli_query ($link,"INSERT INTO diag_client (client_id,diag_id, date, ref, user) VALUES ($id,'$idx', '$date','', '$user')");	
          if(!$tp){ die('Could not INSERT data: ' . mysqli_error($link));  }			
        }
        ////////////////////////
        
        // $pri = "SELECT id FROM diagnostic WHERE diagnostic='$prod'";
        //         $retvalpri = mysqli_query($link,$pri);
        //         if(! $retvalpri ) {   die('Could not get data: ' . mysqli_error($link));  }              
        //        while($dd=mysqli_fetch_array($retvalpri, MYSQLI_ASSOC))
        // 		{ $ix=$dd['id']; }				
        
        include('diagno1.php');									   					   	
      }
      
    ?>
</body>
</html>
