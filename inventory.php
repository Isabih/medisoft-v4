<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>INVENTORY</title>
<style>
.button {
	border:hidden;
  display: inline-block;
  border-radius: 4px;
  background-color:#333;
  color: #FFFFFF;
  text-align: center;
  font-size: 16px;
  padding: 3px;
  width: auto;
  transition: all 0.5s;
  cursor: pointer;
  margin: 2px;
}

.button span {
  cursor: pointer;
  display: inline-block;
  position: relative;
  transition: 0.5s;
}

.button span:after {
  content: '»';
  position: absolute;
  opacity: 0;
  top: 0;
  right: -20px;
  transition: 0.5s;
}

.button:hover span {
  padding-right: 25px;
}

.button:hover span:after {
  opacity: 1;
  right: 0;
}
.test:hover{ background-color:#F4F4F4;}
input, select{border: 1px solid #069;  height:22px; padding-left:30px;  font-size:16px;}
</style>
</head>
<body>
<?php include('link.php'); ?>
<?php
        $retvalmed = mysqli_query($link,"SELECT *  FROM address");
        if(! $retvalmed ){ die('Could not get data: ' . mysqli_error($link)); }                         
         while($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC))
          {
					 $district= $rowmed['district'];
					 $hc= $rowmed['hc'];
				  }
          $p=$_POST['period'];          
	?>


REPUBLIQUE DU RWANDA  <br /> 
<img src="republic.PNG" width="84" height="82" /> <br />
MINISTERE DE LA SANTE <br />
DISTRICT <?php echo strtoupper($district); ?> 
<br />
CENTRE DE SANTE <?php echo strtoupper($hc); ?> 
<br /><br /><br /> 


                     
                     
 <strong><u>PHYSICAL INVENTORY OF <?php echo date('F/Y',strtotime($p)) ?></u></strong> <br /><br /> 
                     
<table width="0" border="1" style="font-size:16px; border:1 solid #CCC; border-collapse: collapse;" cellspacing="0" cellpadding="0">    
  <tr bgcolor="#AAD5FF">
  </tr>
  <tr bgcolor="#CCCCCC">
    <th>No</th>
    <th width="300">ITEM DESCRIPTION</th>
    <th>Begin stock on hand</th>
    <th>Quantity Received</th>
    <th>Quantity consumed</th>
    <th>End stock on hand</th>   
  </tr>

<?php 					 
$i=0;
$total=0;
$retvalmed1 = mysqli_query($link,"SELECT DISTINCT stock.prod_id,description FROM products,stock WHERE products.prod_id=stock.prod_id AND stock.date LIKE '%$p%' ORDER BY description ASC");
if(! $retvalmed1 ){ die('Could not get data: ' . mysqli_error($link)); }    
  while($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
    {
      $i++;
      $pid=$rowmed1['prod_id'];
      $desc=$rowmed1['description'];       
      $prev = date("Y-m-t", strtotime ( '-1 month' , strtotime ( $p ) ));                
      $last = date("Y-m-t", strtotime ( $p ));                
            echo'<tr>';	              
            echo '<td><center>'.$i.'</center></td>';
            echo '<td>'.$desc.'</td>';    
            echo '<td><center>';            
              $re = mysqli_query($link,"SELECT balance FROM stock WHERE from_to='Inventory' AND prod_id=$pid AND date='$prev' ORDER BY stock_id DESC LIMIT 1");
              if(! $re ){ die('Could not get data: ' . mysqli_error($link)); }    
                while($r = mysqli_fetch_array($re, MYSQLI_ASSOC))
                  {
                    $bala=$r['balance'];
                    echo $bala;
                  }
            echo'</center></td>';  
            // $retval = mysqli_query($link,"SELECT balance,date FROM stock WHERE from_to='Inventory' AND prod_id=$pid AND stock_id=$sid");
            // if(! $retval ){ die('Could not get data: ' . mysqli_error($link)); }    
            //   while($rowme = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            //     {
            //       $bal=$rowme['balance'];
            //       $date=$rowme['date'];
                  $first=date('Y-m-01', strtotime($p));
                  $last=date('Y-m-t', strtotime($p));   
                  $rec1=0;                                                         
                  $trec=0;            
                  $iss1=0;                                             
                  $tiss=0;                                                                                     
                    $retva = mysqli_query($link,"SELECT received FROM stock WHERE prod_id=$pid AND date BETWEEN '$first' AND '$last'");
                    if(! $retva ){ die('Could not get data: ' . mysqli_error($link)); }    
                      while($rowm = mysqli_fetch_array($retva, MYSQLI_ASSOC))
                        {
                          $rec=$rowm['received'];                                                                      
                          $rec1+=$rec;                                      
                        }			
                        $trec=$rec1;
                        echo '<td><strong><center>'.$trec.'</center></strong></td>';
                    $retv = mysqli_query($link,"SELECT issued FROM stock WHERE prod_id=$pid AND date BETWEEN '$first' AND '$last'");
                    if(! $retv ){ die('Could not get data: ' . mysqli_error($link)); }    
                      while($ro = mysqli_fetch_array($retv, MYSQLI_ASSOC))
                        {
                          $iss=$ro['issued'];         
                          $iss1+=$iss;
                        }	   			
                        $tiss=$iss1;
                        echo '<td><strong><center>'.$tiss.'</center></strong></td>';
                  // echo '<td><center>'.$bal.'</center></td>';                  
                  echo '<td><center>';
                    $rep = mysqli_query($link,"SELECT balance FROM stock WHERE prod_id=$pid AND date='$last' ORDER BY stock_id DESC LIMIT 1");
                    if(! $rep ){ die('Could not get data: ' . mysqli_error($link)); }    
                      while($rr = mysqli_fetch_array($rep, MYSQLI_ASSOC))
                        {
                          $balan=$rr['balance'];
                          echo $balan;
                        }
                  echo'</center></td>';                   
              echo'</tr>';				              
    }
      // echo'<tr bgcolor="#CCCCCC">
      //         <th>TOTAL</th>
      //         <th></th>
      //         <th></th>
      //         <th></th>
      //         <th></th>
      //         <th><center>'.$total.'</center></th>   
      //     </tr>'; 
echo'</table>';
?>
<br /><br />
<!--  
 <strong>POUR LA REMISE</strong><br />
  <em>(noms + signature)</em><br /><br />
  .........................................................................................................................<br /><br />

 
 <strong>POUR LA REPRISE</strong><br />
  <em>(noms + signature)</em><br /><br />
  .........................................................................................................................<br /><br />
   -->
   <script>
    window.print();
   </script>
</body>
</html>