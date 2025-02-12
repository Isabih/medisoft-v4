<?php 
include('../link.php');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
<link href="dist/css/style.min.css" rel="stylesheet">
<!--<link href="css.css" rel="stylesheet" type="text/css" media="screen" />-->
<title>.::HMIS::.</title>
<body>
  <center>
  <br>
  <table border="1">
  <tr style="background-color:#111;color:#ccc;text-align:center;">
  <th>No</th>
  <th>DIGNOSTICS</th>
  <th>7 days</th>
  <th>7 days - 2 months</th>
  <th>>= 2 months - 59 months</th>
  </tr>
<?php
$i=0;
$r="SELECT DISTINCT diagnostic,diagnostic.id FROM diagnostic,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diagnostic.id AND diagnostic.diagnostic!='' AND (datediff(diag_client.date,age) <= 7 OR (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) <= 60) OR (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) <= 1770)) ORDER BY diagnostic";
$rt=mysqli_query($link,$r);
if(!$rt){die('Error '.mysqli_error($link));}
while($row = mysqli_fetch_array($rt, MYSQLI_ASSOC))
                 {	
                   $i++;
                   $id=$row['id'];                   
                   $d=$row['diagnostic'];
                 echo '<tr>';               
                 echo '<td>'.$i.'</td>';                   
                 echo '<td>'.$d.'</td>';     
                 /////
                 $ra="SELECT count(diag_id) AS c FROM diagnostic,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diagnostic.id AND diag_client.diag_id=$id AND datediff(diag_client.date,age) <= 7";
                  $rta=mysqli_query($link,$ra);
                  if(!$rta){die('Error '.mysqli_error($link));}
                  while($rowa = mysqli_fetch_array($rta, MYSQLI_ASSOC))
                                  {	                
                                    $t=$rowa['c'];                                                                               
                                    echo '<td style="text-align:right;">'.$t.'&nbsp;</td>';                                       
                                  }              
                 /////  
                 /////                                
                 $rax="SELECT count(diag_id) AS c FROM diagnostic,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diagnostic.id AND diag_client.diag_id=$id AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) <= 60)";
                  $rtax=mysqli_query($link,$rax);
                  if(!$rtax){die('Error '.mysqli_error($link));}
                  while($rowax = mysqli_fetch_array($rtax, MYSQLI_ASSOC))
                                  {	                                                                        
                                    $tx=$rowax['c'];                                                                            
                                    echo '<td style="text-align:right;">'.$tx.'&nbsp;</td>';                                        
                                  } 
                  //////
                  //////
                  $r="SELECT count(diag_id) AS c,diagnostic FROM diagnostic,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diagnostic.id AND diag_client.diag_id=$id AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) <= 1770)";
                  $rx=mysqli_query($link,$r);
                  if(!$rx){die('Error '.mysqli_error($link));}
                  while($rwax = mysqli_fetch_array($rx, MYSQLI_ASSOC))
                                  {	                                                                      
                                    $tix=$rwax['c'];                                           
                                    echo '<td style="text-align:right;">'.$tix.'&nbsp;</td>';                                    
                                  }             
                  //////
                  }
                  echo '</tr>';

                  //Totals
                      echo '<tr style="background-color:#444;color:#ccc;text-align:right;">';
                      echo '<td></td>';
                      echo '<td align="right"><b>Total:&nbsp;&nbsp;&nbsp;</b></td>';
                              /////
                              $ra="SELECT count(diag_id) AS c FROM diagnostic,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diagnostic.id AND datediff(diag_client.date,age) <= 7";
                              $rta=mysqli_query($link,$ra);
                              if(!$rta){die('Error '.mysqli_error($link));}
                              while($rowa = mysqli_fetch_array($rta, MYSQLI_ASSOC))
                                              {	                
                                                $t=$rowa['c'];                                                                               
                                                echo '<td>'.$t.'&nbsp;</td>';                                       
                                              }              
                              /////  
                              /////                                
                              $rax="SELECT count(diag_id) AS c FROM diagnostic,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diagnostic.id AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) <= 60)";
                              $rtax=mysqli_query($link,$rax);
                              if(!$rtax){die('Error '.mysqli_error($link));}
                              while($rowax = mysqli_fetch_array($rtax, MYSQLI_ASSOC))
                                              {	                                                                        
                                                $tx=$rowax['c'];                                                                            
                                                echo '<td>'.$tx.'&nbsp;</td>';                                        
                                              } 
                              //////
                              //////
                              $r="SELECT count(diag_id) AS c,diagnostic FROM diagnostic,diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.diag_id=diagnostic.id AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) <= 1770)";
                              $rx=mysqli_query($link,$r);
                              if(!$rx){die('Error '.mysqli_error($link));}
                              while($rwax = mysqli_fetch_array($rx, MYSQLI_ASSOC))
                                              {	                                                                      
                                                $tix=$rwax['c'];                                           
                                                echo '<td>'.$tix.'&nbsp;</td>';                                    
                                              }             
                              //////
                        echo '</tr>';                
                  //End-Totals
?>
</center>
</body>
</html>