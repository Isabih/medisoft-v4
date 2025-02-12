<?php
include('../link.php');
session_start();
error_reporting(E_ERROR | E_PARSE);
if(!$_SESSION['valid_user']){
    header("Location: ../login.php");
    exit;
} 

$med1 = "SELECT *  FROM address ";
$retvalmed1 = mysqli_query($link,$med1);
if(! $retvalmed1 )
{ die('Could not get data: ' . mysqli_error($link)); }    
while($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
{
$ds=$rowmed1['district'];
$hc=$rowmed1['hc'];
}

$select_query = "SELECT * FROM users WHERE post='titulaire'";
		$select_query_run = mysqli_query($link,$select_query);		
		if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
				while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
        {		
				$user_id=$row['id'];
				$fullname=$row['fullname'];
				$post=$row['post'];
				$username=$row['username'];
				$password=$row['password'];
				$levels=$row['levels'];
			}
			
$mon=$_POST['period'];
// $mon='2022-04';
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>HC Monthly HMIS Report</title>
<style>
  table{
    width: 80%;
    margin-left: 10%;
    margin-right: 10%;
  }
</style>
</head>
<body>
<br />
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="4"> I.	Identification / Identification </th></tr>
  <tr bgcolor="#E5E5E5">
    <th scope="col" colspan="4" style="font-size: medium; text-align:left;">A) Report Identification / Identification</th >
  </tr>     
  <tr>
    <td>1. Facility Name/Nom de la formation sanitaire</td>
    <th width="330"><?php echo $hc; ?></th>
    <td>3. Year/ Année</td>
    <th width="330"><?php echo date('Y',strtotime($mon)); ?></th>
  </tr>
  <tr>
    <td>2. Catchment Area Population / Population totale de la zone de rayonnement</td>
    <td></td>
    <td>4. Month/ Mois</td>
    <th><?php echo date('F',strtotime($mon)); ?></th>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5" style="font-size:medium; text-align:left;"><th colspan="4">B) Report Approvals and Processing / Processus de validation et de transmission du rapport </th></tr>    
  <tr>
    <td>1. Name of Health Center Manager/ Nom du Titulaire</td>
    <th width="330"><?php echo $fullname; ?></th>
    <td>3 Date of Data Entry in  HMIS / Date d’encodage dans HMIS</td>
    <td width="330"></td>
  </tr>
  <tr>
    <td>2. Signature /</td>
    <td></td>
    <td>4 Signature/ Signature</td>
    <td></td>
  </tr>
</table>
<br>
<!-- II. Outpatient Consultations / Consultations Externes -->
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="0" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="3">II.	Outpatient Consultations / Consultations Externes </th></tr>
  <tr >
    <td  scope="col">
      <table border="1" style="width: 90%;margin-left: 0%; border-collapse: collapse;">
        <tr bgcolor="#E5E5E5"><th colspan="5">A)	Outpatient Morbidity summary table/ Tableau synthétique : Consultations externes</th></tr>
        <tr bgcolor="#E5E5E5">
          <td></td>
          <td colspan="2"><b>< 5 yr/ans</b></td>
          <td colspan="2"><b>5 year and above</b></td>
        </tr>
        <tr bgcolor="#E5E5E5">
          <td></td>
          <td><b>M</b></td>
          <td><b>F</b></td>
          <td><b>M</b></td>
          <td><b>F</b></td>
        </tr>
        <tr>
          <td>1. New cases / Nouveaux cas</td>
          <td>
          <?php 
            // $select_query = "SELECT COUNT(DISTINCT orders.client_id) AS c FROM orders,clients WHERE orders.date LIKE '%$mon%' AND orders.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND orders.type='consultation' AND orders.cases=0 AND sex='M' AND datediff(orders.date,age)<1825";
            // $select_query_run = mysqli_query($link,$select_query);		
            // if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            //     while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            //     {		
            //       $c=$row['c'];
            //       if($c==0){
            //         echo $c;
            //       }else{
            //         echo'<b>'.$c.'</b>';
            //       }
            //     }


        $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations,clients WHERE evaluations.date LIKE '%$mon%' AND evaluations.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations.date,age)<1825 AND pcmid=214";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $q=$row['c'];             
            }

        $select_queryq = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red,clients WHERE evaluations_red.date LIKE '%$mon%' AND evaluations_red.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations_red.date,age)<1825 AND pcmid=220";
        $select_queryq_run = mysqli_query($link,$select_queryq);		
        if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
            {		
              $w=$row['c'];             
            }

        $select_queryq = "SELECT COUNT(DISTINCT evaluations_yellow.client_id) AS c FROM evaluations_yellow,clients WHERE evaluations_yellow.date LIKE '%$mon%' AND evaluations_yellow.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M'";
        $select_queryq_run = mysqli_query($link,$select_queryq);		
        if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
            {		
              $r=$row['c'];             
            }

        $select_queryw = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old,clients WHERE evaluations_old.date LIKE '%$mon%' AND evaluations_old.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations_old.date,age)<1825 AND indicator_id=2";
        $select_queryw_run = mysqli_query($link,$select_queryw);		
        if(!$select_queryw_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_queryw_run,MYSQLI_ASSOC))		
            {		
              $e=$row['c'];             
            }
            echo $q+$w+$e+$r;
            ?>
          </td>
          <td>
          <?php 
            $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations,clients WHERE evaluations.date LIKE '%$mon%' AND evaluations.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations.date,age)<1825 AND pcmid=214";
            $select_query_run = mysqli_query($link,$select_query);		
            if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
                {		
                  $q=$row['c'];             
                }
    
            $select_queryq = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red,clients WHERE evaluations_red.date LIKE '%$mon%' AND evaluations_red.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations_red.date,age)<1825 AND pcmid=220";
            $select_queryq_run = mysqli_query($link,$select_queryq);		
            if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
                {		
                  $w=$row['c'];             
                }

            $select_queryq = "SELECT COUNT(DISTINCT evaluations_yellow.client_id) AS c FROM evaluations_yellow,clients WHERE evaluations_yellow.date LIKE '%$mon%' AND evaluations_yellow.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F'";
            $select_queryq_run = mysqli_query($link,$select_queryq);		
            if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
                {		
                  $r=$row['c'];             
                }
    
            $select_queryw = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old,clients WHERE evaluations_old.date LIKE '%$mon%' AND evaluations_old.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations_old.date,age)<1825 AND indicator_id=2";
            $select_queryw_run = mysqli_query($link,$select_queryw);		
            if(!$select_queryw_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryw_run,MYSQLI_ASSOC))		
                {		
                  $e=$row['c'];             
                }
                echo $q+$w+$e+$r;
            ?>
          </td>
          <td>
          <?php 
            $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations,clients WHERE evaluations.date LIKE '%$mon%' AND evaluations.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations.date,age)>=1825 AND pcmid=214";
            $select_query_run = mysqli_query($link,$select_query);		
            if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
                {		
                  $q=$row['c'];             
                }
    
            $select_queryq = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red,clients WHERE evaluations_red.date LIKE '%$mon%' AND evaluations_red.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations_red.date,age)>=1825 AND pcmid=220";
            $select_queryq_run = mysqli_query($link,$select_queryq);		
            if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
                {		
                  $w=$row['c'];             
                }
    
            $select_queryw = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old,clients WHERE evaluations_old.date LIKE '%$mon%' AND evaluations_old.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations_old.date,age)>=1825 AND indicator_id=2";
            $select_queryw_run = mysqli_query($link,$select_queryw);		
            if(!$select_queryw_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryw_run,MYSQLI_ASSOC))		
                {		
                  $e=$row['c'];             
                }
                echo $q+$w+$e;
            ?>
          </td>
          <td>
          <?php 
            $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations,clients WHERE evaluations.date LIKE '%$mon%' AND evaluations.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations.date,age)>=1825 AND pcmid=214";
            $select_query_run = mysqli_query($link,$select_query);		
            if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
                {		
                  $q=$row['c'];             
                }
    
            $select_queryq = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red,clients WHERE evaluations_red.date LIKE '%$mon%' AND evaluations_red.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations_red.date,age)>=1825 AND pcmid=220";
            $select_queryq_run = mysqli_query($link,$select_queryq);		
            if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
                {		
                  $w=$row['c'];             
                }
    
            $select_queryw = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old,clients WHERE evaluations_old.date LIKE '%$mon%' AND evaluations_old.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations_old.date,age)>=1825 AND indicator_id=2";
            $select_queryw_run = mysqli_query($link,$select_queryw);		
            if(!$select_queryw_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryw_run,MYSQLI_ASSOC))		
                {		
                  $e=$row['c'];             
                }
                echo $q+$w+$e;
            ?>
          </td>
        </tr>
        <tr>
          <td>2. Old cases / Anciens cas</td>
          <td>
          <?php 
            $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations,clients WHERE evaluations.date LIKE '%$mon%' AND evaluations.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations.date,age)<1825 AND pcmid=213";
            $select_query_run = mysqli_query($link,$select_query);		
            if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
                {		
                  $q=$row['c'];             
                }
    
            $select_queryq = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red,clients WHERE evaluations_red.date LIKE '%$mon%' AND evaluations_red.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations_red.date,age)<1825 AND pcmid=221";
            $select_queryq_run = mysqli_query($link,$select_queryq);		
            if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
                {		
                  $w=$row['c'];             
                }
    
            $select_queryw = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old,clients WHERE evaluations_old.date LIKE '%$mon%' AND evaluations_old.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations_old.date,age)<1825 AND indicator_id=3";
            $select_queryw_run = mysqli_query($link,$select_queryw);		
            if(!$select_queryw_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryw_run,MYSQLI_ASSOC))		
                {		
                  $e=$row['c'];             
                }
                echo $q+$w+$e;
            ?>
          </td>
          <td>
          <?php 
            $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations,clients WHERE evaluations.date LIKE '%$mon%' AND evaluations.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations.date,age)<1825 AND pcmid=213";
            $select_query_run = mysqli_query($link,$select_query);		
            if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
                {		
                  $q=$row['c'];             
                }
    
            $select_queryq = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red,clients WHERE evaluations_red.date LIKE '%$mon%' AND evaluations_red.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations_red.date,age)<1825 AND pcmid=221";
            $select_queryq_run = mysqli_query($link,$select_queryq);		
            if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
                {		
                  $w=$row['c'];             
                }
    
            $select_queryw = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old,clients WHERE evaluations_old.date LIKE '%$mon%' AND evaluations_old.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations_old.date,age)<1825 AND indicator_id=3";
            $select_queryw_run = mysqli_query($link,$select_queryw);		
            if(!$select_queryw_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryw_run,MYSQLI_ASSOC))		
                {		
                  $e=$row['c'];             
                }
                echo $q+$w+$e;
            ?>
          </td>
          <td>
          <?php 
            $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations,clients WHERE evaluations.date LIKE '%$mon%' AND evaluations.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations.date,age)>=1825 AND pcmid=213";
            $select_query_run = mysqli_query($link,$select_query);		
            if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
                {		
                  $q=$row['c'];             
                }
    
            $select_queryq = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red,clients WHERE evaluations_red.date LIKE '%$mon%' AND evaluations_red.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations_red.date,age)>=1825 AND pcmid=221";
            $select_queryq_run = mysqli_query($link,$select_queryq);		
            if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
                {		
                  $w=$row['c'];             
                }
    
            $select_queryw = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old,clients WHERE evaluations_old.date LIKE '%$mon%' AND evaluations_old.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='M' AND datediff(evaluations_old.date,age)>=1825 AND indicator_id=3";
            $select_queryw_run = mysqli_query($link,$select_queryw);		
            if(!$select_queryw_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryw_run,MYSQLI_ASSOC))		
                {		
                  $e=$row['c'];             
                }
                echo $q+$w+$e;
            ?>
          </td>
          <td>
          <?php 
            $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations,clients WHERE evaluations.date LIKE '%$mon%' AND evaluations.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations.date,age)>=1825 AND pcmid=213";
            $select_query_run = mysqli_query($link,$select_query);		
            if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
                {		
                  $q=$row['c'];             
                }
    
            $select_queryq = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red,clients WHERE evaluations_red.date LIKE '%$mon%' AND evaluations_red.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations_red.date,age)>=1825 AND pcmid=221";
            $select_queryq_run = mysqli_query($link,$select_queryq);		
            if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
                {		
                  $w=$row['c'];             
                }
    
            $select_queryw = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old,clients WHERE evaluations_old.date LIKE '%$mon%' AND evaluations_old.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT') AND sex='F' AND datediff(evaluations_old.date,age)>=1825 AND indicator_id=3";
            $select_queryw_run = mysqli_query($link,$select_queryw);		
            if(!$select_queryw_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_queryw_run,MYSQLI_ASSOC))		
                {		
                  $e=$row['c'];             
                }
                echo $q+$w+$e;
            ?>
          </td>
        </tr>
      </table>
    </td >
    <!-- <td  scope="col">DATE</td > -->
    <td  scope="col">
      <table border="1" style="width: 90%;margin-right: 0%;  border-collapse: collapse;">
        <tr bgcolor="#E5E5E5">
          <th>B)	Health insurance status of new cases / Assurance maladies pour nouveaux cas</th>
          <th> Total</th>
        </tr>
        <tr>
          <td>1. Insured (Mutuelle or other insurance members)/ Assurés  (Mutuelle ou autres assurances)</td>
          <th>
            <?php 
            $select_query = "SELECT COUNT(DISTINCT orders.client_id) AS c FROM orders,clients WHERE orders.date LIKE '%$mon%' AND orders.client_id=clients.client_id AND insurance NOT IN ('PRIVE','INDIGENT')";
            $select_query_run = mysqli_query($link,$select_query);		
            if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
                {		
                  $c=$row['c'];
                  if($c==0){
                    echo $c;
                  }else{
                    echo'<b>'.$c.'</b>';
                  }
                }
            ?>
          </th>
        </tr>
      </table>
    </td >
  </tr>    
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5">
    <td  scope="col"><b>C)	Referrals / Transferts</b></td >
    <td  scope="col"><b>Total</b></td >
    <td  scope="col"><b>D)	Origin of outpatients / D) Origine des Patients Ambulatoires (OPD)</b></td >
    <td  scope="col"><b>Total  </b></td >
  </tr>     
  <tr>
    <td>1.Referred to Hospital / Référés à l’hôpital</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT orders.client_id) AS c FROM orders,consommables WHERE orders.date LIKE '%$mon%' AND orders.item=consommables.id AND orders.item IN (306,330)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>            
    </td>
    <td>1. New cases from the catchment area (zone) / Nouveaux cas de la zone de Rayonnement (zone)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations,clients WHERE evaluations.date LIKE '%$mon%' AND evaluations.client_id=clients.client_id AND department_aff='Z' AND pcmid=214";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $q=$row['c'];             
            }

        $select_queryq = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red,clients WHERE evaluations_red.date LIKE '%$mon%' AND evaluations_red.client_id=clients.client_id AND department_aff='Z' AND pcmid=220";
        $select_queryq_run = mysqli_query($link,$select_queryq);		
        if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
            {		
              $w=$row['c'];             
            }

        $select_queryw = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old,clients WHERE evaluations_old.date LIKE '%$mon%' AND evaluations_old.client_id=clients.client_id AND department_aff='Z' AND indicator_id=2";
        $select_queryw_run = mysqli_query($link,$select_queryw);		
        if(!$select_queryw_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_queryw_run,MYSQLI_ASSOC))		
            {		
              $e=$row['c'];             
            }
            echo $q+$w+$e;
      ?>
    </td>
  </tr>
  <tr>
    <td>2. Counter referrals received / Contres référés reçues</td>
    <td>
      <?php 
        // $select_query = "SELECT COUNT(DISTINCT orders.client_id) AS c FROM orders,diag_client WHERE orders.date LIKE '%$mon%' AND orders.client_id=diag_client.client_id AND diag_client.ref!=''";
        // $select_query_run = mysqli_query($link,$select_query);		
        // if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
        //     while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
        //     {		
        //       $c=$row['c'];
        //       if($c==0){
        //         echo $c;
        //       }else{
        //         echo'<b>'.$c.'</b>';
        //       }
        //     }
      ?>      
    </td>
    <td>2. New cases from out of the catchment area(Hors zone)/ Nouveaux cas (hors zone)</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations,clients WHERE evaluations.date LIKE '%$mon%' AND evaluations.client_id=clients.client_id AND department_aff='HZ' AND pcmid=214";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $q=$row['c'];             
            }

        $select_queryq = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red,clients WHERE evaluations_red.date LIKE '%$mon%' AND evaluations_red.client_id=clients.client_id AND department_aff='HZ' AND pcmid=220";
        $select_queryq_run = mysqli_query($link,$select_queryq);		
        if(!$select_queryq_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_queryq_run,MYSQLI_ASSOC))		
            {		
              $w=$row['c'];             
            }

        $select_queryw = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old,clients WHERE evaluations_old.date LIKE '%$mon%' AND evaluations_old.client_id=clients.client_id AND department_aff='HZ' AND indicator_id=2";
        $select_queryw_run = mysqli_query($link,$select_queryw);		
        if(!$select_queryw_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_queryw_run,MYSQLI_ASSOC))		
            {		
              $e=$row['c'];             
            }
            echo $q+$w+$e;
      ?>
    </td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5">
    <td  scope="col" colspan="3"><b>E)	New cases of priority health problems in OPD (not including 5 years) / Nouveaux cas de maladies (Consultation pour enfants 5 ans voir PECIME)</b></td >
    <td  scope="col" colspan="2"><b>5 Year and Above</b></td >
  </tr>     
  <tr bgcolor="#E5E5E5">
    <td><b>#</b></td>
    <td><b>Diagnosis / Diagnostique</b></td>
    <td><b>ICD-11</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Diarrhea diseases/Maladies diarrhéiques</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=1 AND sex='M' AND datediff(diag_client.date,age)>=1825 ";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query 508' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=1 AND sex='F' AND datediff(diag_client.date,age)>=1825 ";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query 524' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Intestinal parasites/Parasitose intestinale</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=2 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>  
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=2 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Snake bite /Morsure de serpent</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=3 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=3 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>4</td>
    <td>Pneumonia /Pneumonie</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=4 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=4 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>5</td>
    <td>Bronchitis</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=5 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=5 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>6</td>
    <td>Acute Respiratory diseases other/Maladies aigues des voies respiratoires autres</td>
    <td></td>
    <td>
            <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=6 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
            <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=6 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>7</td>
    <td>Acute Malnutrition/Malnutrition Aigue</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=7 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=7 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>8</td>
    <td>HIV/AIDS related opportunistic Infection/Infection opportuniste du VIH</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=8 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=8 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>9</td>
    <td>Gastritis and duodenitis/ Gastrite et Duodénite</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=9 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=9 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>10</td>
    <td>Scabies (Crusted or classic scabies)</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=10 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=10 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>11</td>
    <td>Tungiasis/ Jigger Disease (amavunja)</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=11 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=11 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>12</td>
    <td>Skin Diseases/Maladies de la peau </td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=12 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=12 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>13</td>
    <td>Abscesses / Abcès</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=13 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=13 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>14</td>
    <td>Anemia/Anémie (confirmée)</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=14 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=14 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>15</td>
    <td>Viral hepatitis B, C Chronic/ Hépatite B,C Chronique</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=15 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=15 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>16</td>
    <td>Diseases of Urinary tract system/ Maladies du système urinaire</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=16 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=16 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>17</td>
    <td>Bone and Joint Diseases, other than fractures /Maladies des os et des articulations, autres que les traumatismes</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=17 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=17 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>18</td>
    <td>Bone and Joint Fractures/ Fracture osseuse et articulaire</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=18 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=18 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>19</td>
    <td>Physical traumas, other than fractures/ Traumatismes Physiques, Autres que les Fractures</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=19 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=19 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>20</td>
    <td>Sepsis/Septicémie </td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=20 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=20 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>21</td>
    <td>Goitre/Goitre</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=21 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=21 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>22</td>
    <td>Gynecological problems/Problèmes gynécologiques</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=22 AND sex='M' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=22 AND sex='F' AND datediff(diag_client.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5">
    <td  scope="col" colspan="3"><b> F) Eye, oral and ear diseases</b></td >
    <td  scope="col" colspan="6" style="text-align:center;"><b>New cases</b></td >
  </tr>     
  <tr bgcolor="#E5E5E5">
    <td></td>
    <td></td>
    <td></td>
    <td colspan="2"><b>0-19 yrs</b></td>
    <td colspan="2"><b>20-39 yrs</b></td>
    <td colspan="2"><b> >= 40 Yrs</b></td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td><b>a</b></td>
    <td><b>Eye diseases</b></td>
    <td><b>ICD-11</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Refractive errors / Affection oculaire erreurs de réfraction</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=23 AND sex='M' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=23 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=23 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=23 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=23 AND sex='M' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=23 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Allergic Conjunctivitis/ Conjonctivite Allergique</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=24 AND sex='M' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=24 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=24 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=24 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=24 AND sex='M' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=24 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Infectious Conjunctivitis/ Infection conjonctivale</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=25 AND sex='M' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=25 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=25 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=25 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td><?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=25 AND sex='M' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?></td>
    <td><?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=25 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?></td>
  </tr>
  <tr>
    <td>4</td>
    <td>Eye problem other/Affection oculaire, autres</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=26 AND sex='M' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=26 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=26 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=26 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=26 AND sex='M' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=26 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td><b>b</b></td>
    <td><b>Diseases of the ear/ Maladies de l’oreille</b></td>
    <td colspan="7" bgcolor="#E5E5E5"></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Otitis externa, unspecified/ Otite externe, non specifiée</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=27 AND sex='M' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=27 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=27 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=27 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=27 AND sex='M' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=27 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Disorders of external ear, unspecified/ Troubles de l'oreille externe, non spécifiés</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=28 AND sex='M' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=28 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=28 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=28 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=28 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=28 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Suppurative otitis media, unspecified/ Otite moyenne suppurée, non spécifié</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=29 AND sex='M' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=29 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=29 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=29 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=29 AND sex='M' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=29 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>4</td>
    <td>Hearing impairment/ deafness/ Déficience auditive/surdité</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=30 AND sex='M' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=30 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=30 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=30 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=30 AND sex='M' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=30 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>5</td>
    <td>Other ear diseases ( Autres maladies del’Oreille)</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=31 AND sex='M' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=31 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=31 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=31 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=31 AND sex='M' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=31 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td><b>c</b></td>
    <td><b>Oral and dental problems</b></td>
    <td colspan="7" bgcolor="#E5E5E5"></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Dental caries / Caries dentaires</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=32 AND sex='M' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=32 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=32 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=32 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=32 AND sex='M' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=32 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Periodontal disease / Maladies périodontales</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=33 AND sex='M' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=33 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=33 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=33 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=33 AND sex='M' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=33 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Other Teeth and oro-buccal cavity  diseases /Autres Infections des dents et de la cavité buccale</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=34 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=34 AND sex='F' AND datediff(diag_client.date,age)<6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=34 AND sex='M' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=34 AND sex='F' AND (datediff(diag_client.date,age)>=7300 AND datediff(diag_client.date,age)<=14235)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=34 AND sex='M' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=34 AND sex='F' AND datediff(diag_client.date,age)>=14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
</table>
<br>
<!-- III. Integrated Management of Childhood Illnesses for children under 5 -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="5">III. Integrated Management of Childhood Illnesses for children under 5 </th></tr>
  <tr bgcolor="#E5E5E5">
    <td colspan="2"></td>
    <td><b> 7 days</b></td>
    <td><b>7 days - < 2 months</b></td>
    <td><b>≥2-59 months</b></td>
  </tr>  
  <tr>
    <td colspan="2">A)	Children received in IMCI services/ Enfants reçus dans le service PCIME</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations_yellow.client_id) AS c FROM evaluations_yellow WHERE evaluations_yellow.date LIKE '%$mon%'";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>        
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red WHERE evaluations_red.date LIKE '%$mon%'";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>      
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations WHERE evaluations.date LIKE '%$mon%'";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>      
    </td>
  </tr>
  <tr>
    <td colspan="2">B)	Children who had general danger signs / Enfants consultés ayant des signes généraux de danger</td>
    <td></td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations WHERE evaluations.date LIKE '%$mon%' AND pcmid=6";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>      
    </td>
  </tr>
  <tr>
    <td colspan="2">C)	Children consulted for fever / Enfants consultés  pour la fièvre</td>
    <td></td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations WHERE evaluations.date LIKE '%$mon%' AND pcmid=32";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>      
    </td>
  </tr>
  <tr>
    <td colspan="2">D)	Children consulted for Cough or difficult breathing / Enfants consultés pour la toux ou  difficulté respiratoire</td>
    <td></td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations WHERE evaluations.date LIKE '%$mon%' AND pcmid=7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>      
    </td>
  </tr>
  <tr>
    <td colspan="2">E)	Children consulted for Diarrhea diseases / Enfants consultés pour la Diarrhée</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red WHERE evaluations_red.date LIKE '%$mon%' AND pcmid=240";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>      
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations WHERE evaluations.date LIKE '%$mon%' AND pcmid=16";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>      
    </td>
  </tr>
  <tr>
    <td colspan="2">F)	Ear diseases/ Maladies de l’Oreille</td>
    <td></td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations_red.client_id) AS c FROM evaluations_red WHERE evaluations_red.date LIKE '%$mon%' AND pcmid=232";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>      
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations.client_id) AS c FROM evaluations WHERE evaluations.date LIKE '%$mon%' AND pcmid=57";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>      
    </td>
  </tr>
  <tr>
    <td colspan="2">G)	Children referred to Hospital / Enfants référés a l’ Hopital </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT orders.client_id) AS c FROM orders,clients WHERE orders.date LIKE '%$mon%' AND orders.client_id=clients.client_id AND orders.item IN (306,330) AND datediff(orders.date,age)<7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT orders.client_id) AS c FROM orders,clients WHERE orders.date LIKE '%$mon%' AND orders.client_id=clients.client_id AND orders.item IN (306,330) AND datediff(orders.date,age)>7 AND datediff(orders.date,age)<60";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT orders.client_id) AS c FROM orders,clients WHERE orders.date LIKE '%$mon%' AND orders.client_id=clients.client_id AND orders.item IN (306,330) AND datediff(orders.date,age)>=60 AND datediff(orders.date,age)<=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td colspan="5"><b>H)	Diagnoses / diagnostique:</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Bacterial infection or severe disease / Infection Bactérienne grave ou maladies grave</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=35 AND datediff(diag_client.date,age) < 7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=35 AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) < 60)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=35 AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) < 1825)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Pneumonia / Pneumonie </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=36 AND datediff(diag_client.date,age) < 7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=36 AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) < 60)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=36 AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) < 1825)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Other Respiratory Diseases</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=37 AND datediff(diag_client.date,age) < 7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=37 AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) < 60)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=37 AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) < 1825)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>4</td>
    <td>Very severe Febrile disease / Maladie fébrile très grave</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=38 AND datediff(diag_client.date,age) < 7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
      </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=38 AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) < 60)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=38 AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) < 1825)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>5</td>
    <td>Severe anemia / Anémie sévère    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=39 AND datediff(diag_client.date,age) < 7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=39 AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) < 60)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=39 AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) < 1825)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>6</td>
    <td>Acute malnutrition/Malnutrition aigue</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=40 AND datediff(diag_client.date,age) < 7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=40 AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) < 60)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=40 AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) < 1825)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>7</td>
    <td>Skin Infections (all forms) / Infection Cutanées (toutes les formes)</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=41 AND datediff(diag_client.date,age) < 7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=41 AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) < 60)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=41 AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) < 1825)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>8</td>
    <td>Intestinal Parasites </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=42 AND datediff(diag_client.date,age) < 7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=42 AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) < 60)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=42 AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) < 1825)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>9</td>
    <td>Eye problems/ Problème des yeux</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=43 AND datediff(diag_client.date,age) < 7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=43 AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) < 60)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=43 AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) < 1825)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>10</td>
    <td>Urinary tract infection</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=44 AND datediff(diag_client.date,age) < 7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=44 AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) < 60)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=44 AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) < 1825)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>11</td>
    <td>Tonsillitis(angine)</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=45 AND datediff(diag_client.date,age) < 7";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=45 AND (datediff(diag_client.date,age) >= 7 AND datediff(diag_client.date,age) < 60)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=45 AND (datediff(diag_client.date,age) >= 60 AND datediff(diag_client.date,age) < 1825)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
      </td>
  </tr>
</table>
<br>
<!-- IV. Malaria -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="4">IV.	Malaria </th></tr>
  <tr bgcolor="#E5E5E5">
    <td></td>
    <td></td>    
    <td colspan="2" style="text-align:center;"><b>OPD</b></td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col"></td >
    <td  scope="col"></td >
    <td  scope="col"><b>Under 5yrs</b></td >
    <td  scope="col"><b>>= 5 yrs </b></td >
  </tr>     
  <tr bgcolor="#E5E5E5">
    <td><b>a</b></td>
    <td><b>Simple Malaria / Paludisme simple</b></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>1</td>
    <td>All fever cases received/ tous les cas de fièvre reçus</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=46 AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=46 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Simple Malaria not in Pregnancy (exclude post-partum) / Paludisme simple hormis les femmes enceintes et apres l'accouchement</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=47 AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=47 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Simple Malaria in Pregnancy/ Paludisme simple sur la grossesse</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=48 AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=48 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>4</td>
    <td>Simple Malaria in post-partum (within 42 days after delivery) / Paludisme simple Durant la periode du postpartum dans les 42 jours après accouchement</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=49 AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=49 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>5</td>
    <td>Simple Malaria with Minor Digestive Symptoms (not in Pregnancy)(Exclude post-partum) /Paludisme simple avec troubles digestifs mineurs (exclure paludisme sur la grossesse)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=50 AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=50 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>6</td>
    <td>Simple Malaria with Minor Digestive Symptoms in Pregnancy/Paludisme simple avec troubles digestifs mineurs sur la grossesse</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=51 AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=51 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>7</td>
    <td>Simple Malaria with Minor Digestive Symptoms in post-partum (within 42 days after delivery) /Paludisme simple avec troubles digestifs mineurs en postpartum (dans les 42 jours après accouchement)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=52 AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=52 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td><b>b</b></td>
    <td><b>Malaria severe</b></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Severe Malaria Referred to Hospital/ Paludisme severe référés à l’hopital</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=53 AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=53 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td><b>c</b></td>
    <td><b>Treatment </b></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Number of Persons who received first line treatment with ACTs(Total )</td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Number of Persons who received first line treatment with Quinine (Total )</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT orders.client_id) AS c FROM orders,clients WHERE orders.date LIKE '%$mon%' AND orders.client_id=clients.client_id AND orders.item IN (222,600) AND datediff(orders.date,age)<1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT orders.client_id) AS c FROM orders,clients WHERE orders.date LIKE '%$mon%' AND orders.client_id=clients.client_id AND orders.item IN (222,600) AND datediff(orders.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Number of Persons who treated with Artesunate(Total)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT orders.client_id) AS c FROM orders,clients WHERE orders.date LIKE '%$mon%' AND orders.client_id=clients.client_id AND orders.item IN (555,601) AND datediff(orders.date,age)<1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT orders.client_id) AS c FROM orders,clients WHERE orders.date LIKE '%$mon%' AND orders.client_id=clients.client_id AND orders.item IN (555,601) AND datediff(orders.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5">
    <td rowspan="2"><b>d</b></td>
    <td rowspan="2"><b>Malaria cases Summary </b></td>
    <td colspan="2" style="text-align:center;"><b>Under 5 yrs</b></td>
    <td colspan="2" style="text-align:center;"><b> >=5Yrs</b></td>
  </tr>   
  <tr bgcolor="#E5E5E5">
    <td><b>Male</b></td>
    <td><b>Female </b></td>
    <td><b>Male</b></td>
    <td><b>Female </b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Malaria cases received in OPD</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT lab_results.client_id) AS c FROM lab_results,clients WHERE lab_results.date LIKE '%$mon%' AND lab_results.client_id=clients.client_id AND (lab_results.comment LIKE '%tropho%' OR lab_results.comment='positif') AND lab_results.exam_id IN (8,107) AND sex='M' AND datediff(lab_results.date,age)<=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT lab_results.client_id) AS c FROM lab_results,clients WHERE lab_results.date LIKE '%$mon%' AND lab_results.client_id=clients.client_id AND (lab_results.comment LIKE '%tropho%' OR lab_results.comment='positif') AND lab_results.exam_id IN (8,107) AND sex='F' AND datediff(lab_results.date,age)<=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT lab_results.client_id) AS c FROM lab_results,clients WHERE lab_results.date LIKE '%$mon%' AND lab_results.client_id=clients.client_id AND (lab_results.comment LIKE '%tropho%' OR lab_results.comment='positif') AND lab_results.exam_id IN (8,107) AND sex='M' AND datediff(lab_results.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(DISTINCT lab_results.client_id) AS c FROM lab_results,clients WHERE lab_results.date LIKE '%$mon%' AND lab_results.client_id=clients.client_id AND (lab_results.comment LIKE '%tropho%' OR lab_results.comment='positif') AND lab_results.exam_id IN (8,107) AND sex='F' AND datediff(lab_results.date,age)>=1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
</table>
<br>
<!-- V. Mental Health / Santé Mentale -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="4">V.	 Mental Health / Santé Mentale </th></tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col"><b>A</b></td >
    <td  scope="col"><b>Summary</b></td >
    <td  scope="col"><b>ICD-10</b></td >
    <td  scope="col"><b>Total </b></td >
  </tr>     
  <tr>
    <td>1</td>
    <td>Mental patients under follow up/</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=54";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Mental patients hospitalized/Patients hospitalisés pour des troubles mentaux</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=55";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Mental patients referred to upper level / Patients référés à un niveau medical plus élevé</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=56";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5">
    <td  scope="col"></td >
    <td  scope="col"><b>Mental Health</b></td >
    <td  scope="col"></td >
    <td  scope="col" colspan="4" style="text-align:center;"><b>New cases </b></td >
    <td  scope="col" colspan="4" style="text-align:center;"><b>Old cases</b></td >
  </tr>     
  <tr bgcolor="#E5E5E5">   
    <td></td>
    <td></td>
    <td></td>
    <td colspan="2"><b>0-19 Year</b></td>
    <td colspan="2"><b>>=20 Yrs</b></td>
    <td colspan="2"><b>0-19 Yrs</b></td>
    <td colspan="2"><b>>=20 Yrs</b></td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td><b>B</b></td>
    <td><b>Diagnosis</b></td>
    <td><b>ICD 11</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
  </tr>  
  <tr>
    <td>1</td>
    <td>Post- traumatic stress disorder/Etat de stress post- traumatique</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c1=$row['c'];              
          }

      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c2=$row['c'];              
          }

      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c3=$row['c'];              
          }

          $c4=$c1+$c2+$c3;
          if($c4==0){
            echo $c4;
          }else{
            echo'<b>'.$c4.'</b>';
          }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Schizophrenia and other psychotic disorders</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age)>= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age)>= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age)>= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Depression/ Dépression</td>
    <td></td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
  </tr>
  <tr>
    <td>4</td>
    <td>Suicide attempted /Tentative de suicide</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300 ";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300 ";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300 ";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
  </tr>
  <tr>
    <td>5</td>
    <td>Epilepsy /Epilepsie </td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
  </tr>
  <tr>
    <td>6</td>
    <td>Mental disorders due to alcohol and substance abuse/ Troubles mentaux dus à la toxicomanie</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $$select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
  </tr>
  <tr>
    <td>7</td>
    <td>Others psychological/mental problems/Autres troubles Psychologiques/ mentaux</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 6935";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }

        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }

            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
  </tr>
</table>
<br>
<!-- VI. Chronic -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="11">VI.	Chronic </th></tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col" rowspan="3"><b>A</b></td >
    <td  scope="col" rowspan="3"><b>Medical Conditions</b></td >
    <td  scope="col"></td >
    <td  scope="col" colspan="4" style="text-align:center;"><b>New cases </b></td >
    <td  scope="col" colspan="4" style="text-align:center;"><b>Old cases</b></td >
  </tr>     
  <tr bgcolor="#E5E5E5">   
    <td><b>AGE </b></td>
    <td colspan="2"><b>0-39 Year</b></td>
    <td colspan="2"><b>>=40 Yrs</b></td>
    <td colspan="2"><b>0-39 Yrs</b></td>
    <td colspan="2"><b>>=40 Yrs</b></td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td><b>ICD 11</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
  </tr>  
  <tr>
    <td>1</td>
    <td>Suspected Cancer</td>
    <td></td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age)< 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age)< 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age)< 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c1=$row['c'];              
          }

      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c2=$row['c'];              
          }

      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c3=$row['c'];              
          }

          $c4=$c1+$c2+$c3;
          if($c4==0){
            echo $c4;
          }else{
            echo'<b>'.$c4.'</b>';
          }            
      ?>
    </td>
    <td>
    <?php 
      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c1=$row['c'];              
          }

      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c2=$row['c'];              
          }

      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c3=$row['c'];              
          }

          $c4=$c1+$c2+$c3;
          if($c4==0){
            echo $c4;
          }else{
            echo'<b>'.$c4.'</b>';
          }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c1=$row['c'];              
          }

      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c2=$row['c'];              
          }

      $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
      $select_query_run = mysqli_query($link,$select_query);		
      if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
          while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
          {		
            $c3=$row['c'];              
          }

          $c4=$c1+$c2+$c3;
          if($c4==0){
            echo $c4;
          }else{
            echo'<b>'.$c4.'</b>';
          }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Asthma/Asthme</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
     $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
     $select_query_run = mysqli_query($link,$select_query);		
     if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
         while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
         {		
           $c1=$row['c'];              
         }

     $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
     $select_query_run = mysqli_query($link,$select_query);		
     if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
         while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
         {		
           $c2=$row['c'];              
         }

     $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
     $select_query_run = mysqli_query($link,$select_query);		
     if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
         while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
         {		
           $c3=$row['c'];              
         }

         $c4=$c1+$c2+$c3;
         if($c4==0){
           echo $c4;
         }else{
           echo'<b>'.$c4.'</b>';
         }            
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Other Chronic respiratory diseases/Autre maladies respiratoires chroniques</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 10950";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 10950";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 10950";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
  </tr>
  <tr>
    <td>4</td>
    <td>Diabetes - Type 1</td>
    <td></td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
  </tr>
  <tr>
    <td>5</td>
    <td>Diabetes - Type 2</td>
    <td></td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }            
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
  </tr>
  <tr>
    <td>6</td>
    <td>Diabetes gestational/Diabetes sur grossesse</td>
    <td></td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }   
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
  </tr>
  <tr>
    <td>7</td>
    <td>Hypertension/Hypertension</td>
    <td></td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }   
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=2 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=220 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=214 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
    <td>
    <?php 
        $ $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) < 14235";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            }   
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='M' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND indicator_id=3 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=221 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND sex='F' AND pcmid=213 AND datediff(diag_client.date,age) >= 14600";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             }   
      ?>
    </td>
  </tr>
  <tr bgcolor="#E5E5E5"><th colspan="11" style="text-align:left;">B. Injuries </th></tr>
  <tr bgcolor="#E5E5E5">
    <td></td>
    <td colspan="7"><b>Cause of injury</b></td>
    <td><b>ICD-11</b></td>
    <td colspan="2" style="text-align:center;"><b>New cases</b></td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td></td>
    <td  colspan="7"></td>
    <td></td>
    <td><b>Under 5</b></td>
    <td><b>>=5Yrs</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td colspan="7">Road traffic injuries (including cycling) Accidents de circulation routière </td>
    <td></td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  indicator_id=2 AND datediff(diag_client.date,age) < 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=220 AND datediff(diag_client.date,age) < 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=214 AND datediff(diag_client.date,age) < 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             } 
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND indicator_id=2 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND pcmid=220 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND pcmid=214 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            } 
      ?>
    </td> 
  </tr>
  <tr>
    <td>2</td>
    <td colspan="7">Fire/burns (thermal, electrical, chemical) Incendie/brulure (thermique, électrique, chimique) </td>
    <td></td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  indicator_id=2 AND datediff(diag_client.date,age) < 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=220 AND datediff(diag_client.date,age) < 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=214 AND datediff(diag_client.date,age) < 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             } 
      ?>
    </td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  indicator_id=2 AND datediff(diag_client.date,age) >= 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=220 AND datediff(diag_client.date,age) >= 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=214 AND datediff(diag_client.date,age) >= 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             } 
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td colspan="7">Other injuries / Autre traumatismes</td>
    <td></td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  indicator_id=2 AND datediff(diag_client.date,age) < 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=220 AND datediff(diag_client.date,age) < 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=214 AND datediff(diag_client.date,age) < 1825";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             } 
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  indicator_id=2 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=220 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=214 AND datediff(diag_client.date,age) >= 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            } 
      ?>
    </td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5" style="font-size:medium;"><td colspan="4"><b>C. Palliative care/Soins Palliatifs </b></td></tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col"></td >
    <td  scope="col"></td >
    <td  scope="col"><b>Under 20</b></td >
    <td  scope="col"><b>>=20 Years </b></td >
  </tr>     
  <tr>
    <td>1</td>
    <td>Total patients in palliative care (new and old cases)/Total des clients en soins palliatif</td>
    <td>
    <?php 
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  indicator_id=2 AND datediff(diag_client.date,age) < 7300";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c1=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=220 AND datediff(diag_client.date,age) < 7300";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c2=$row['c'];              
             }
  
         $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=214 AND datediff(diag_client.date,age) < 7300";
         $select_query_run = mysqli_query($link,$select_query);		
         if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
             while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
             {		
               $c3=$row['c'];              
             }
  
             $c4=$c1+$c2+$c3;
             if($c4==0){
               echo $c4;
             }else{
               echo'<b>'.$c4.'</b>';
             } 
      ?>
    </td>
    <td>
    <?php 
       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c1=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=220 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c2=$row['c'];              
           }

       $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=214 AND datediff(diag_client.date,age) >= 7300";
       $select_query_run = mysqli_query($link,$select_query);		
       if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
           while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
           {		
             $c3=$row['c'];              
           }

           $c4=$c1+$c2+$c3;
           if($c4==0){
             echo $c4;
           }else{
             echo'<b>'.$c4.'</b>';
           } 
      ?>
    </td>
  </tr>  
  <tr>
    <td>2</td>
    <td>Severe pain patients that received morphine/ Clients ayant de douleur sévère qui reçoivent de la morphine</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  indicator_id=2 AND datediff(diag_client.date,age) < 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=220 AND datediff(diag_client.date,age) < 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=214 AND datediff(diag_client.date,age) < 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            } 
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations_old WHERE evaluations_old.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  indicator_id=2 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c1=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=220 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c2=$row['c'];              
            }
 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients,evaluations WHERE evaluations.client_id=clients.client_id AND clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=57 AND  pcmid=214 AND datediff(diag_client.date,age) >= 7300";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c3=$row['c'];              
            }
 
            $c4=$c1+$c2+$c3;
            if($c4==0){
              echo $c4;
            }else{
              echo'<b>'.$c4.'</b>';
            } 
      ?>
    </td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5" style="font-size:medium;">
    <td colspan="2"><b>D. Community Checkup</b></td>	                                      
    <th>Total</th>
  </tr>     
  <tr>
    <td>1</td>
    <td>Total number of people who consulted for annual medical checkup during the reporting period 
      Nombre total de personnes qui ont consulté pour l’examen médical de controle (checkup) annuel pendant la période de rapportage
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old WHERE evaluations_old.date LIKE '%$mon%' AND indicator_id IN (31,32)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>  
  <tr>
    <td>2</td>
    <td>Total number suspected positive during community check up</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(DISTINCT evaluations_old.client_id) AS c FROM evaluations_old WHERE evaluations_old.date LIKE '%$mon%' AND indicator_id=31";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5" style="font-size:medium;">
    <td colspan="2"><b>E.	Cancer screening/Dépistage du Cancer</b></td>	  
    <th>Total</th>                                    
  </tr>     
  <tr>
    <td>1</td>
    <td>Women screened for cervical cancer/Femmes dépistées pour le cancer du col</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=78";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>  
  <tr>
    <td>2</td>
    <td>Women screened for breast cancer/Femmes dépistées pour le cancer de seins</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=79";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
</table>
<br>
<!-- VII. Hospitalizations including maternity/ Hospitalisations maternite inclue -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="0" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="3">VII. Hospitalizations including maternity/ Hospitalisations maternite inclue </th></tr>
  <tr >
    <td scope="col">
      <table border="1" style="width: 90%;margin-left: 0%; border-collapse: collapse;">
        <tr>
          <td colspan="2">A) Present at the beginning of the month / Présents début du mois</td>
          <td width="100">
            <?php 
            $d=$mon.'-01';
              $select_query = "SELECT COUNT(DISTINCT hospital.client_id) AS c FROM hospital WHERE hospital.entry_date='$d'";
              $select_query_run = mysqli_query($link,$select_query);		
              if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                  while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
                  {		
                    $a=$row['c'];
                    if($a==0){
                      echo $a;
                    }else{
                      echo'<b>'.$a.'</b>';
                    }
                  }
            ?>
          </td>
        </tr>
        <tr>
          <td colspan="2" width="600">B) Admissions during the month / Entrants du mois</td>
          <td>
            <?php 
              $select_query = "SELECT COUNT(DISTINCT hospital.client_id) AS c FROM hospital WHERE hospital.entry_date LIKE '%$mon%'";
              $select_query_run = mysqli_query($link,$select_query);		
              if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                  while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
                  {		
                    $b=$row['c'];
                    if($b==0){
                      echo $b;
                    }else{
                      echo'<b>'.$b.'</b>';
                    }
                  }
            ?>
          </td>
        </tr>        
        <tr>
          <td colspan="2">C) Discharges during the month (b)/ Sortants du mois</td>
          <td>
            <?php 
              $select_query = "SELECT COUNT(DISTINCT hospital.client_id) AS c FROM hospital WHERE hospital.exit_date LIKE '%$mon%'";
              $select_query_run = mysqli_query($link,$select_query);		
              if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
                  while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
                  {		
                    $d=$row['c'];
                    if($d==0){
                      echo $d;
                    }else{
                      echo'<b>'.$d.'</b>';
                    }
                  }
            ?>
          </td>
        </tr>
        <tr>
          <td rowspan="4">Of which</td>
          <td>1. Cured / Guéris</td>
          <td></td>
        </tr>
        <tr>          
          <td>2. Deaths/ Décès</td>
          <td></td>
        </tr>
        <tr>          
          <td>3. Unauthorized discharge/ Evadés</td>
          <td></td>
        </tr>
        <tr>          
          <td>4. Referred to the district hospital / Référés à l’hôpital de district</td>
          <td></td>
        </tr>     
        <tr>
          <td colspan="2">D) Present at the end of the month / Présents fin du mois  (D=A+B-C)</td>
          <td>
            <?php 
                $f=($a+$b)-$d;
                echo $f;
            ?>
          </td>
        </tr>
        
      </table>
    </td >
    <!-- <td  scope="col">DATE</td > -->
    <td scope="col">
      <table border="1" style="width: 90%;margin-right: 0%; border-collapse: collapse;">
        <tr>
          <td>E) Number of beds (a) Nombre de lits</td>
          <td width="100"></td>
        </tr>
        <tr>
          <td>F) Admissions who are insured /F) Entrants membres d’une assurance </td>
          <td></td>
        </tr>
        <tr>
          <td>G) Potential Number of hospitalization days (Beds x Days <br> in Month) / Nombre de jours d’hospitalisation potentielle (Lits x jours <br> du mois en cours</td>
          <td></td>
        </tr>
        <tr>
          <td>H) Actual hospitalization days (This month)(d)/ Nb journées. hosp. Effectives (d)</td>
          <td></td>
        </tr>
        <tr>
          <td>I) Total hospitalization days for discharged patients (c)/ Somme total séjour des sortants (c) </td>
          <td></td>
        </tr>
        <tr>
          <td rowspan="4" colspan="2">&nbsp;<br></td>
          <!-- <td></td> -->
        </tr>
        
        
      </table>
    </td >
  </tr>     

</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5">
    <td  scope="col"></td >
    <td  scope="col"><b>J) Summary by age/ Synthèse par age</b></td >
    <td  scope="col"><b>Under 1 years (include neonates)</b></td >
    <td  scope="col"><b>1 to 4 years </b></td >
    <td  scope="col"><b>5  Years and above</b></td >
  </tr>     
  <tr>
    <td>1</td>
    <td>Hospitalized/ (Admissions during the month)/Hospitalisé</td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Deaths/ Décès</td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5" style="font-size:medium;">
    <th colspan="3" rowspan="3">K) Causes of Hospitalization and death at discharge / Causes principales d’hospitalisation à la sortie </th>
    <th colspan="4">Hospitalization</th>
    <th colspan="4">Deaths</th>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col" colspan="2"><b>< 5 years</b></td >
    <td  scope="col" colspan="2"><b>>= 5 years</b></td >    
    <td  scope="col" colspan="2"><b>< 5 years</b></td >
    <td  scope="col" colspan="2"><b>>= 5 years</b></td >
  </tr>     
  <tr bgcolor="#E5E5E5">
    <td><b>M</b></td>
    <td><b>F</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>
    <td><b>M</b></td>
    <td><b>F</b></td>    
    <td><b>M</b></td>
    <td><b>F</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Pneumonia/ Pneumonie</td>
    <td>ICD 11</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Other respiratory diseases/ Autre maladies respiratoire</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>3</td>
    <td>HIV/AIDS related opportunistic Infection/Infection opportuniste due VIH</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>4</td>
    <td>Sexual transmitted Infections (STI)/Maladies sexuellement transmissible</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>5</td>
    <td>Diarrhea diseases/Maladies Diarrhéiques</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>6</td>
    <td>Skin disease/ Maladies de la peau</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>7</td>
    <td>Burns/ Brulures</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>8</td>
    <td>Bone and joint disease Maladies des os et des articulations, autres que les traumatismes</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>9</td>
    <td>Bone and joint injuries/ Fracture osseuse et articulaire</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>10</td>
    <td>Diseases of the stomach or the duodenum/ Gastrites et maladies duodénale</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>11</td>
    <td>Diseases of intestine/Maladies intestinales</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>12</td>
    <td>Mental disorders / Troubles mentaux</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>13</td>
    <td>Tuberculosis/Tuberculoses</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>14</td>
    <td>Snake bites Envenomation</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>15</td>
    <td>Intestinal parasites</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>16</td>
    <td>Gynecological problems / Affections gynécologiques</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
</table>
<br>
<!-- VIII. Gender Based Violence -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="12">VIII.	Gender Based Violence </th></tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col" rowspan="2"><b>A</b></td >
    <td rowspan="2"></td>
    <td  scope="col" colspan="2"><b>< 5 years</b></td >
    <td  scope="col" colspan="2"><b>5-9 years</b></td >
    <td  scope="col" colspan="2"><b>10-17 years </b></td >
    <td  scope="col" colspan="2"><b>18 -20 years </b></td >
    <td  scope="col" colspan="2"><b>>=21yrs</b></td >
  </tr>     
  <tr bgcolor="#E5E5E5">
    <td><b>M</b></td>
    <td><b>F</b></td>   
    <td><b>M</b></td>
    <td><b>F</b></td>   
    <td><b>M</b></td>
    <td><b>F</b></td>   
    <td><b>M</b></td>
    <td><b>F</b></td>   
    <td><b>M</b></td>
    <td><b>F</b></td>   
  </tr>
  <tr>
    <td>1</td>
    <td>GBV victims with symptoms of sexual violence (new cases)</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=96 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=96 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=96 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=96 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=96 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=96 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=96 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=96 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=96 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=96 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>GBV victims with symptoms of physical violence (new cases)</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=97 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=97 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=97 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=97 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=97 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=97 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=97 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=97 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=97 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=97 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>GBV victims with symptoms of emotional violence (new cases)</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=98 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=98 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=98 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=98 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=98 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=98 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=98 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=98 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=98 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=98 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>4</td>
    <td>GBV victims with symptoms of economic violence (new cases)</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=99 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=99 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=99 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=99 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=99 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=99 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=99 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=99 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=99 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=99 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>5</td>
    <td>GBV victims referred for care to higher level health facility</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=100 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=100 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=100 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=100 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=100 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=100 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=100 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=100 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=100 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=100 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>6</td>
    <td>GBV victims referred to this health facility by RIB</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=101 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=101 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=101 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=101 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=101 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=101 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=101 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=101 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=101 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=101 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>7</td>
    <td>GBV victims referred to this health facility by community health workers</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=102 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=102 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=102 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=102 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=102 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=102 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=102 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=102 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=102 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=102 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>8</td>
    <td>GBV victims HIV+ sero-conversion 3 months after exposure</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=103 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=103 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=103 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=103 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=103 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=103 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=103 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=103 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=103 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=103 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>9</td>
    <td>GBV victims with irreversible disabilities due to GBV</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=104 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=104 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=104 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=104 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=104 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=104 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=104 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=104 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=104 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=104 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>10</td>
    <td>GBV victim deaths</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=105 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=105 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=105 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=105 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=105 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=105 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=105 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=105 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=105 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=105 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>11</td>
    <td>GBV victims pregnant 2 weeks after exposure</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=106 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=106 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=106 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=106 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=106 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=106 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=106 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=106 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=106 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=106 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>12</td>
    <td>GBV victims received emergency contraception within 72 hours</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=107 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=107 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=107 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=107 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=107 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=107 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=107 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=107 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=107 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=107 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>13</td>
    <td>GBV victims received post exposure HIV prophylaxis within 72 hours </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=108 AND sex='M' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>   
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=108 AND sex='F' AND datediff(diag_client.date,age) < 1825";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=108 AND sex='M' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=108 AND sex='F' AND (datediff(diag_client.date,age) >= 1825 AND datediff(diag_client.date,age) <= 3285)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=108 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=108 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 6205)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
       <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=108 AND sex='M' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=108 AND sex='F' AND (datediff(diag_client.date,age)>=6570 AND datediff(diag_client.date,age)<=7300)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=108 AND sex='M' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=108 AND sex='F' AND datediff(diag_client.date,age) >= 7665";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5" style="font-size:medium;">
    <th>B</th>
    <td colspan="7"><b>Adolescent Sexual Reproductive Health (ASRH)</b></td>
  </tr>   
  <tr bgcolor="#E5E5E5">
    <td rowspan="2"></td>
    <td rowspan="2"></td>
    <td colspan="2"><b>10-14 years</b></td>
    <td colspan="2"><b>15-19 years</b></td>
    <td colspan="2"><b>20-24 years</b></td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td><b>Male</b></td>
    <td><b>Female</b></td>
    <td><b>Male</b></td>
    <td><b>Female</b></td>
    <td><b>Male</b></td>
    <td><b>Female</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Number of young people received in youth corner for ASRH & RIEC sessions at HC</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=109 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 5110)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=109 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 5110)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=109 AND sex='M' AND (datediff(diag_client.date,age) >= 5475 AND datediff(diag_client.date,age) <= 6935)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=109 AND sex='F' AND (datediff(diag_client.date,age) >= 5475 AND datediff(diag_client.date,age) <= 6935)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=109 AND sex='M' AND (datediff(diag_client.date,age) >= 7300 AND datediff(diag_client.date,age) <= 8760)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=109 AND sex='F' AND (datediff(diag_client.date,age) >= 7300 AND datediff(diag_client.date,age) <= 8760)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Number of young people received in youth corner for ASRH individual counselling</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=110 AND sex='M' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 5110)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=110 AND sex='F' AND (datediff(diag_client.date,age) >= 3650 AND datediff(diag_client.date,age) <= 5110)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=110 AND sex='M' AND (datediff(diag_client.date,age) >= 5475 AND datediff(diag_client.date,age) <= 6935)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=110 AND sex='F' AND (datediff(diag_client.date,age) >= 5475 AND datediff(diag_client.date,age) <= 6935)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=110 AND sex='M' AND (datediff(diag_client.date,age) >= 7300 AND datediff(diag_client.date,age) <= 8760)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=110 AND sex='F' AND (datediff(diag_client.date,age) >= 7300 AND datediff(diag_client.date,age) <= 8760)";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
</table>
<br>
<!-- IX. Antenatal Consultations/ Consultations pre-natales -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="3">IX.	Antenatal Consultations/ Consultations pre-natales </th></tr>
  <tr>
    <td  scope="col">1</td >
    <td  scope="col">ANC New Registrations/ CPN Nouvelles inscrites</td >
    <td  scope="col" width="100">
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=111";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td >
  </tr>     
  <tr>
    <td>2</td>
    <td>ANC new registrations  under 15years/ CPN Grossesses chez les femmes de moins de 15 ans</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=112";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>ANC new registrations  aged 15-17 years/ CPN Grossesses chez les femmes de 15-17 ans</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=113";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>4</td>
    <td>ANC new registrations  aged 18-19 years/ CPN Grossesses chez les femmes agees 18-19 ans</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=114";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>5</td>
    <td>ANC First standard visit (Within 12 Weeks)/ CPN Première visite standard (endeans 12 semaines)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=115";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>6</td>
    <td>ANC 4 standard visits / CPN femmes ayant fait 4 visites standard</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=116";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>7</td>
    <td>ANC risk pregnancy detected / CPN grossesses à haut risques dépistées </td>
    <td><?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=117";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?></td>
  </tr>
  <tr>
    <td>8</td>
    <td>Pregnant woman with previous scar referred to Hospital at last ANC (in last trimester)/ Femmes enceintes avec uterus cicatriciel transférées lors de la dernière CPN (dernier trimestre)</td>
    <td><?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=118";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?></td>
  </tr>
  <tr>
    <td>9</td>
    <td>ANC TT 1 given / CPN VAT1</td>
    <td><?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=119";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?></td>
  </tr>
  <tr>
    <td>10</td>
    <td>ANC TT 2 to 5 given / CPN VAT 2 à 5</td>
    <td><?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=120";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?></td>
  </tr>
  <tr>
    <td>11</td>
    <td>ANC TT new registrations fully vaccinated / CPN VAT Nouvelles inscrites complètement vaccinées</td>
    <td><?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=121";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?></td>
  </tr>
  <tr>
    <td>12</td>
    <td>ANC new registrations who received full course of Iron and Folic Acid supplements (90 tablets)/ CPN nouvelles inscrites qui ont reçu  90 Comprimés   de Fer et Acide Folique </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=122";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>13</td>
    <td>ANC Insecticide Treated Bed nets distributed / CPN Moustiquaires Imprégnées d'Insecticide distribuées</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=123";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>14</td>
    <td>ANC new registrations screened for malnutrition (MUAC) / CPN nouvelles inscrites dépistées pour la malnutrition (MUAC)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=124";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>15</td>
    <td>ANC new registrations screened who were malnourished (MUAC < 21 cm) / CPN nouvelles inscrites chez lesquelles la malnutrition est détectée (MUAC < 21 cm)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=125";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>16</td>
    <td>ANC new registrations tested for anemia / CPN nouvelles inscrites testées pour l’anémie</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=126";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>17</td>
    <td>ANC new registrations with anemia Moderate and Severe (Hgb 7gr- 9.9gr/dl and <7gm/dl)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=127";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>18</td>
    <td>ANC new registrations syphilis tested/ CPN nouvelles inscrites testés pour la syphilis</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=128";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>19</td>
    <td>ANC new registrations syphilis tested positive/ CPN nouvelles inscrites testées positives pour la syphilis</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=129";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  
</table>
<br>
<!-- X. Obstetrical Complications/ Obstétrical complication -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="4">X.	Obstetrical Complications/ Obstétrical complication</th></tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col"><b>A</b></td >
    <td  scope="col"><b>Cases and Deaths/ Cas et Décès</b></td >
    <td  scope="col"><b>Received cases</b></td >
    <td  scope="col"><b>Deaths/ Décès </b></td >
  </tr>     
  <tr>
    <td>1</td>
    <td>Total number of abortions</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=130";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Spontaneous abortions</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=131";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>3</td>
    <td>Antepartum Haemorrhage (APH)/ Hémorragie prénatale</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=132";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>4</td>
    <td>Post-partum hemorrhage (PPH) / Hémorragie du Post-partum (PPH)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=133";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>5</td>
    <td>Other Postpartum infection /Infection puerpérale (après accouchement par voie basse)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=134";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>6</td>
    <td>Prolonged or Obstructed labor (Travail prolongé (ou dystocie mécanique)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=135";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>7</td>
    <td>Eclampsia /Eclampsie </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=136";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>8</td>
    <td>Severe Pre-Eclampsia/ Eclampsie / Pre Eclampsie Sévère </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=137";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>9</td>
    <td>Other direct Obstetrical complications/ Autres complications obstetricales directes</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=138";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>10</td>
    <td>Anemia  Severe (< 7gm/dl)/ Anémie Sévère (< 7gr/dl)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=139";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>11</td>
    <td>HIV/Opportunistic Infections /VIH infections opportunistes</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=140";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>12</td>
    <td>Other indirect Obstetrical complications/ Autres complications obstetricales indirectes</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=141";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5">
    <td><b>B</b></td>
    <td><b>Emergency Obstetric and neonatal Care Interventions (Basic):./Les fonctions de Soins obstetricaux  et neonatals d’urgence de base</b></td>
    <td><b>Total</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Intravenous Antibiotics to manage Obstetrical Infections / Cas ayant reçu les Antibiotiques intraveineuses pour traiter les infections puerpérales obstétricales</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=142";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Mother received parenteral uterotonic drugs (oxytocin) to manage PPH/ Femmes ayant reçu l’oxytocine pour traiter l’hémorragie du post partum</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=143";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Manual removal of placenta/ Délivrance manuelle du placenta</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=144";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>4</td>
    <td>Post-Abortion Care (Manual vacuum aspiration or curettage to remove retained products of conception)/ Soins Post-Avortement (Aspiration Manuelle ou curettage)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=145";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>5</td>
    <td>Delivery by Vacuum extraction /Accouchement par ventouse obstétricale</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=146";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>6</td>
    <td>Pre and eclampsia cases receiving magnesium sulfate / Cas de (pré) éclampsie qui ont reçus le sulfate de magnésium</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=147";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td><b>C</b></td>
    <td>Women with obstetrical complications during labor or after delivery referred to high level for emergency care / Les femmes avec complications obstétricales pendant le travail et après accouchement transferees á l’echelon superieur pour les soins d’urgence </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=148";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
</table>
<br>
<!-- XI. Deliveries at health facility/ Accouchement à la formation sanitaire -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="17">XI.	Deliveries at health facility/ Accouchement à la formation sanitaire</th></tr>
  <tr bgcolor="#E5E5E5">
    <td></td>
    <td></td>
    <td><b>Total</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Deliveries at health facility /Accouchements, total </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=149";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Delivery complicated by perineal tear (second-,third,-fourth degree)/Accouchement compliqués par déchirure périnéale du 2-ème-3-ème et 4-ème dégré</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=150";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Cleft palate or Cleft lip/ Bec de lièvre ou Fente palatine</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=151";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>4</td>
    <td>Other congenital malformation/Autre malformation congénitale</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=152";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>5</td>
    <td>Deliveries under 15 years/ Accouchement, femmes moins de 15 ans</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=153";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>6</td>
    <td>Deliveries 15 – 17 years</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=154";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>7</td>
    <td>Deliveries 18 – 19 years</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=155";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>8</td>
    <td>Multiple Pregnancies (women who delivered twins, triplets, etc.)/Grossesses multiples (Jumeaux, triplets, etc.)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=156";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>9</td>
    <td>Women consulted for risk of premature delivery between 24-34 weeks / Femmes qui ont consulté pour ménace d’accouchement premature entre24-34 semaines</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=157";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>10</td>
    <td>Women consulted for risk of premature delivery before 34 weeks who received Corticosteroid / Femmes qui ont consulté pour ménace d’accouchement prématuré avant 34 semianes qui ont recu les corticosteroides</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=158";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>11</td>
    <td>Women consulted with Preterm Premature rupture membranes (PPROM) /Les femmes qui ont consulté avec rupture premature des membranes sur grossesse non a terme </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=159";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>12</td>
    <td>Women consulted with Preterm Premature rupture membranes who received prophylactic antibiotics/Les femmes qui ont consulté avec rupture premature des membranes sur grossesse non a terme qui ont recu les antibiotiques </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=160";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>13</td>
    <td>Women who received oxytocin immediately after birth for active management of third stage of labor / Les femmes qui ont recu l’Oxytocin après l’accouchement pour la prise en charge active du troisième stade du travail</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=161";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>14</td>
    <td>Maternal deaths during labor, delivery and 24 hours after delivery / Décès maternel pendant le travail d’accouchement ou pendant 24 après accouchement</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=162";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>15</td>
    <td>Mothers in labor  referred to  higher level for delivery /Femmes en travail qui ont été transférées   niveau supérieur pour accouchement </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=163";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>16</td>
    <td>Births, live/ Naissances vivantes</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=164";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>17</td>
    <td>Birth weight < 2500gr (alive,) / Poids à la naissance < 2500 gr chez les nouveaux né vivant</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=165";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>18</td>
    <td>Premature newborn (alive, 22-37 weeks) /  les nouveaux né vivant qui sont prématurés (22-37 semaines)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=166";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>19</td>
    <td>Birth Weight  <=2000gr(alive newborns ) Poids à la naissance  2000 gr et moins  ( nouveaux nés vivants)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=167";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>20</td>
    <td>Still births fresh (>=28 weeks or >=1000grams) all/ Tous les morts- nés frais pesant 1000 gr au moins ou grossesses de 28 semaines au moins </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=168";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>21</td>
    <td>Still births macerated ≥28 weeks or ≥1000 grams)/ Morts- nés macérés pesant 1000 gr au moins ou grossesses de 28 semaines au moins) </td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=169";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>22</td>
    <td>Stillbirths fresh (≥2500 grams/ Morts- nés frais pesant 2500gr au moins</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=170";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>23</td>
    <td>Deaths at birth of live born babies ( within 30 minutes)/ Décès a la naissance pour les bebes nes vivants (endéans 30 minutes de la naissance)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=171";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>24</td>
    <td>Newborns breastfed within 1 hour of delivery/Nouveaux-nés mis au sein/allaité endéans la première heure après naissance</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=172";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>25</td>
    <td>Live Newborns  who didn’t cry/breath at birth/Nouveau- nés vivants qui n’ont pas crie (pleuré)/respiré a la naissance</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=173";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>26</td>
    <td>Newborns alive who didn’t cry/breath at birth and were resuscitated successfully (cry/breath within 5 minutes, APGAR score >5 at 5min)/ Les nouveaux nes vivant réanimés avec succès (Ceux qui n’avaient  pas crié/respiré  a la naissance mais qui ont pu crier/respirer endéans 5  minutes après la réanimation, APGAR >5 a 5min)</td>
    <td>
      <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=174";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  
</table>
<br>
<!-- XII. Postnatal care -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="4">XII.	Postnatal care </th></tr>
  <tr bgcolor="#E5E5E5">
    <td></td>
    <td></td>
    <td><b>Mother</b></td>
    <td><b>Newborn</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>PNC1 visit at 24th Hour of birth / CPoN1 endéans 24 heures</td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Mothers screened for anemia during PNC 1 Visit Mères depistées pour anémie pendant la CPoN 1</td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>3</td>
    <td>Mothers received Iron/Folic Acid during PNC1 Visit/ Meres ayant t reçu le fer/acide folique pendant la CPoN1</td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>4</td>
    <td>PNC 2 visits at 3rd Day after birth /CPoN 2 au 3eme jour après la naissance</td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>5</td>
    <td>PNC 3 visits between 7th and 14th Day after birth /CPoN3 entre le 7eme et le 14-eme jour après la naissance</td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>6</td>
    <td>PNC 4 Visit at 6 weeks (42 days) after birth/CPoN4 a 6 semaines (42-eme jour) après la naissance</td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>7</td>
    <td>Mothers screened by MUAC for malnutrition during PNC4 Visit / Les mères depistées pour malnutrition avec MUAC pendant la CPoN 4</td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>8</td>
    <td>Mothers malnourished (MUAC < 21 cm) during PNC4 Visit/ Les mères depistées malnourries pendant la CPoN 4(MUAC < 21 cm)</td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>9</td>
    <td>Mothers screened for anemia during PNC 4 Visit/Les mères depistées pour anémie pendant la CPoN4</td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>10</td>
    <td>Mother with anemia (Hb< 9.5 Gr/Dl) detected during PNC Visits (PNC1 and PNC4) /Les mères detectées anemiques durant les CPoN 1 et CPoN4 )</td>
    <td></td>
    <td></td>
  </tr>
  
</table>
<br>
<!-- XIII. Vaccination -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="4">XIII.	Vaccination </th></tr>
  <tr bgcolor="#E5E5E5">
    <td><b>A</b></td>
    <td><b>Vaccine Antigen/Item distributed</b></td>
    <td style="text-align:center;"><b>0 - 11 Months</b></td>
    <td style="text-align:center;"><b>>= 1 Year</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>BCG</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=185 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=185 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>2</td>
    <td>Polio-Zero (P0)</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=186 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=186 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>3</td>
    <td>Polio-1 (OPV1)</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=188 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=188 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>4</td>
    <td>Polio-2 (OPV2)</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=188 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=188 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>5</td>
    <td>Polio-3 (OPV3)</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=189 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=189 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>6</td>
    <td>IPV</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=190 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=190 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>7</td>
    <td>DTP-HepB-Hib1</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=191 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=191 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>8</td>
    <td>DTP-HepB-Hib2</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=192 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=192 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>9</td>
    <td>DTP-HepB-Hib3</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=193 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=193 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>10</td>
    <td>Pneumococus 1</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=194 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=194 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>11</td>
    <td>Pneumococus 2</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=195 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=195 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>12</td>
    <td>Pneumococus 3</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=196 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=196 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>13</td>
    <td>Rotavirus 1</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=197 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=197 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>14</td>
    <td>Rotavirus 2</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=198 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=198 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>15</td>
    <td>Measles&Rubella (MR)1</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=199 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=199 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr>
    <td>16</td>
    <td>Insecticide Impregnated bed nets distributed to children</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=200 AND datediff(diag_client.date,age) < 335";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=200 AND datediff(diag_client.date,age)>365";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td colspan="4"><b>B. Vaccines for other age groups</b></td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td></td>
    <td></td>
    <td style="text-align:center;"><b>15 Months</b></td>
    <td style="text-align:center;"><b>16 Months +</b></td>
  </tr>
  <tr>
    <td>17</td>
    <td>Measles & Rubella (MR) 2</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=201 AND datediff(diag_client.date,age) = 456";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=201 AND datediff(diag_client.date,age) > 486";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td></td>
    <td></td>
    <td style="text-align:center;"><b>12 years</b></td>
    <td></td>
  </tr>
  <tr>
    <td>18</td>
    <td>HPV 1</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=202 AND datediff(diag_client.date,age) = 4380";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
  <tr>
    <td>19</td>
    <td>HPV 2</td>
    <td>
    <?php 
        $select_query = "SELECT COUNT(diag_client.client_id) AS c FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.date LIKE '%$mon%' AND type=203 AND datediff(diag_client.date,age) = 4380";
        $select_query_run = mysqli_query($link,$select_query);		
        if(!$select_query_run){ die('Error in the SELECT query' . mysqli_error($link));  }		
            while($row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC))		
            {		
              $c=$row['c'];
              if($c==0){
                echo $c;
              }else{
                echo'<b>'.$c.'</b>';
              }
            }
      ?>
    </td>
    <td></td>
  </tr>
</table>
<br>
<!-- XIV. Nutrition Screening (All services)/ Dépistage des maladies nutritionnelles (tous) -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="8">XIV.	Nutrition Screening (All services)/ Dépistage des maladies nutritionnelles (tous) </th></tr>
  <tr bgcolor="#E5E5E5">
    <td rowspan="2"><b>A</b></td>
    <td rowspan="2"></td>
    <td colspan="2"><b>IMMUNIZATION</b></td>
    <td colspan="3"><b>IMCI and OPD</b></td>
    <td><b>FBF</b></td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td><b>< 24 months</b></td>
    <td><b>24 -59 months</b></td>
    <td><b>< 24 months</b></td>
    <td><b>24 -59 months</b></td>
    <td><b>>=5 yrs</b></td>
    <td><b>< 24 months</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Screened for malnutrition(Total)/ Dépistage de la malnutrition</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Number of malnourished patients  detected (Count individuals not malnutrition types below)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>3</td>
    <td>Severe Acute malnutrition / Malnutrition aigüe sévère(sans complications)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>4</td>
    <td>Moderate acute malnutrition / Malnutrition aigüe modérée(sans complications)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>5</td>
    <td>Underweight/Insuffisance pondérale</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>6</td>
    <td>Malnutrition chronic (stunting)/ Malnutrition chronique</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>7</td>
    <td>Referred to outpatient malnutrition program/ Référé au programme de la malnutrition (ambulatoire</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>8</td>
    <td>Referred to inpatient malnutrition program (Hospital)/ Référé au programme de PEC de la malnutrition (Hôpital)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5" style="font-size:medium;"><th colspan="9">B.	Outpatient Rehabilitation of Malnourished/ Réhabilitation externe des malnutris</th></tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col"></td >
    <td  scope="col"></td >
    <td  scope="col"></td >
    <td  scope="col" colspan="3"><b>Severe Acutely Malnourished / Malnutrition aiguë severe </b></td >
    <td  scope="col" colspan="3"><b>Moderate Acutely Malnourished / Malnutrition aiguë moderee</b></td >
  </tr>     
  <tr bgcolor="#E5E5E5">
    <td></td>
    <td></td>
    <td></td>
    <td><b>< 24 months</b></td>
    <td><b>24 -59 months</b></td>
    <td><b>>=5 yrs</b></td>
    <td><b>< 24 months</b></td>
    <td><b>24 -59 months</b></td>
    <td><b>>=5 yrs</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td colspan="2">Present at beginning of month / Présent au début du mois</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td rowspan="3">2</td>
    <td rowspan="3">Admissions /Admissions</td>
    <td>2.1 New Cases / Nouveaux cas</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>    
    <td>2.2 Referred from hospital</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>    
    <td>2.3 Re-admited </td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td rowspan="5">3</td>
    <td rowspan="5">Discharges / Sortant du mois</td>
    <td>3.1 Cured/Improved /Guéri/Ameliore</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>    
    <td>3.2 Referred / Référé</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>    
    <td>3.3 Counter referred to CBNP/Contre refere au CBNP</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>    
    <td>3.4 Abandoned / Abandonnés</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>    
    <td>3.5 Died / Décès</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>  
</table>
<br>
<!-- XV. Family Planning / Planification familiale -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="17">XV.	Family Planning / Planification familiale </th></tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col"><b>A</b></td >
    <td  scope="col"><b>Methods</b></td >
    <td  scope="col"><b>New Acceptors in the program / Nouveaux (elles) Acceptant(es) dans le programme </b></td >
    <td  scope="col"><b>PPFP uptake (Before discharge)/ PF en postpartum avant la sortie de maternité </b></td >
    <td  scope="col"><b>New Users of FP methods / Nouveaux (elles) Utilisateurs(trices) de la methods de PF</b></td >
    <td  scope="col"><b>Stopped FP Method / Arrêt de la methode PF</b></td >
    <td  scope="col"><b>Active users at end of month / Utilisateur /trice a la  fin du mois</b></td >
  </tr>     
  <tr>
    <td>1</td>
    <td>Oral Contraceptives, progestative/ Contraceptifs oraux, progestatif</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Oral Contraceptives, combined /Contraceptifs oraux, combiné</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>3</td>
    <td>Injectables (Depo-Provera/Injectables (Depo-Provera)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>4</td>
    <td>Injectables_DMPA-SC/Injectables_DMPA SC</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>5</td>
    <td>Injectables(norristerat)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>6</td>
    <td>Implants/Implanon NXT  </td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>7</td>
    <td>Implants/Jadelle </td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>8</td>
    <td>IUD_Copper / DIU </td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>9</td>
    <td>IUD_Hormonal </td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>10</td>
    <td>Male condoms / Préservatifs masculins </td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>11</td>
    <td>Female condoms / Préservatifs féminins </td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>12</td>
    <td>Cycle beads / MJF (Collier) </td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>13</td>
    <td>Lactational amenorrhea (LAM) / MAMA </td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>14</td>
    <td>Auto-observation  </td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5">
    <td><b>B</b></td>
    <td><b>Summary by age</b></td>
    <td><b>15-19 Yrs/ Ans</b></td>
    <td><b>20 – 24 Yrs/ Ans</b></td>
    <td><b>25yrs and above</b></td>
  </tr>
  <tr>
    <td></td>
    <td>New Acceptors in the program by age group(All methods) / Nouveaux (elles) Acceptant (es)dans le programme </td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
</table>
<br>
<!-- XVI. Laboratory/ Laboratoire -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="9">XVI.	Laboratory/ Laboratoire </th></tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col" colspan="2"></td >
    <td  scope="col" colspan="4" style="text-align:center;"><b>Results/ Résultats</b></td >
    <td  scope="col" colspan="3" style="text-align:center;"><b>Total</b></td >
  </tr>     
  <tr bgcolor="#E5E5E5">   
    <td colspan="2"><b>Exams/ Examens</b></td>
    <td colspan="3" style="text-align:center;"><b>Positives</b></td>
    <td style="text-align:center;"><b>Negatives</b></td>
    <td style="text-align:center;"><b>< 5Yrs</b></td>
    <td style="text-align:center;"><b>5Yrs+</b></td>
    <td style="text-align:center;"><b>Total</b></td>
  </tr>
  <tr>   
    <td  scope="col" colspan="2">1. Blood Smears Plasmodium</td >
    <td colspan="3"></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>   
    <td  scope="col" colspan="2">2. Rapid Diagnostic Tests for Malaria/ Test rapide du paludisme</td >
    <td colspan="3"></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>   
    <td  scope="col" colspan="2">3. Stools Samples TOTAL/. Examens de selles (nombre d’échantillons analysés)</td >
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>

  </tr>
  <tr>   
    <td rowspan="14">Of which</td>
    <td></td>
    <td colspan="3" style="text-align:center;"><b>Positif/Age group</b></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr bgcolor="#E5E5E5">   
    <td></td>
    <td style="text-align:center;"><b>0-4Yrs</b></td>
    <td style="text-align:center;"><b>5-15Yrs</b></td>
    <td style="text-align:center;"><b>16+Yrs</b></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>       
    <td>3.1 Ascaris</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>3.2 Ascaris</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>3.3 Ascaris</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>3.4 Ascaris</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td bgcolor="#000000" ><br></td>
    <td colspan="3" style="text-align:center;"><b>Positive</b></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>3.5 Taenia (solium and saginata)</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>3.6 Entamoeba histolytica</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>3.7 Giardia lamblia or intestinalis</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>3.8 Enterobius vermicularis (Oxyure)</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>3.9 Strongyloides stercolaris (Angillule)</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>3.10 Trichomonas intestinalis</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>3.11 Other parasites in stools/ Autres parasites intestinaux</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr bgcolor="#E5E5E5">   
    <td colspan="9"><b>4. Urine</b></td>
  </tr>
  <tr>   
    <td rowspan="3"></td>
    <td rowspan="3">Of which</td>
    <td>4.1. Sugar/ Sucre</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>4.2. Albumin/ Albumine</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>4.3. Pregnancy test/ Test de grossesse</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr bgcolor="#E5E5E5">   
    <td colspan="9"><b>5. Bacteriology/ Bactériologie</b></td>
  </tr>
  <tr>   
    <td rowspan="3"></td>
    <td rowspan="3">5.1.Vaginal swab/ Ecouvillon vaginal</td>
    <td>5.1.a Fresh/Frais</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>       
    <td>5.1.b Gram/Gram</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>       
    <td>5.1.c Of which diplococcus gram(-)/don't diplococcus gram(-)</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td rowspan="3"></td>
    <td rowspan="3">5.2. Urethral swab/ Ecouvillon urétral</td>
    <td>5.2.a Fresh/Frais</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>5.2.b Gram/Gram</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>5.2.c Of which diplococcus gram(-)/don't diplococcus gram(-)</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td rowspan="3"></td>
    <td rowspan="3">5.3 Urine</td>
    <td>5.3.a Fresh/Frais</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>5.3.b Gram/Gram</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>5.3.c Of which diplococcus gram(-)/don't diplococcus gram(-)</td>
    <td colspan="2"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr bgcolor="#E5E5E5">   
    <td colspan="9"><b>6. Blood/ Sang</b></td>
  </tr>
  <tr>   
    <td rowspan="9"></td>
    <td>6.1. RPR </td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>6.2. HIV final result/ HIV résultat final</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>6.3. ESR/VS</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>6.4. Full Blood Count (FBC/NFS)</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>6.5. ALAT(GPT)</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>6.6. Creatinine</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>6.7. Blood glucose </td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>6.8. Amylase</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td>6.9. CD4</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td></td>
    <td>6.10. Pregnancy test/ Test de grossesse</td>
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr> 
  <tr>   
    <td  scope="col" colspan="2"><b>7. Other Lab tests/ Autres tests de laboratoires</b></td >
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  <tr>   
    <td  scope="col" colspan="2"><b>8. Total Test Conducted in Laboratory </b></td >
    <td colspan="3"></td>
    <td></td>
    <td colspan="3"></td>
  </tr>
  
</table>
<br>
<!-- XVII. Stock of Tracer Drugs/Gestion de la pharmacie -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="8">XVII.	Stock of Tracer Drugs/Gestion de la pharmacie </th></tr>
  <tr bgcolor="#E5E5E5">
    <td></td>
    <td><b>Tracer drug</b></td>
    <td><b>Quantity at the beginning of the month</b></td>
    <td><b>Quantity received</b></td>
    <td><b>Quantity Dispensed</b></td>
    <td><b>Quantity Expired/ Damaged/Lost</b></td>
    <td><b>Quantity at End of Month</b></td>
    <td><b>Days out of Stock</b></td>
  </tr>
  <tr>
    <td>1</td>
    <td>CoartemArtéméther+ Lumefanthrine tab 20 mg + 120mg  (6x1)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>2</td>
    <td>CoartemArtéméther+ Lumefanthrine tab 20 mg + 120mg  (6x2)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>3</td>
    <td>CoartemArtéméther+ Lumefanthrine tab 20 mg + 120mg  (6x3)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>4</td>
    <td>CoartemArtéméther+ Lumefanthrine tab 20 mg + 120mg  (6x4)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>5</td>
    <td>Artesunate Suppository 200 mg</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>6</td>
    <td>Artesunate Suppository 100 mg</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>7</td>
    <td>Artesunate Vial 60mg/ml</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>8</td>
    <td>Rapid Diagnostic Tests for Malaria (mRDT)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>9</td>
    <td>Quinine vial 300 mg/ml</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>10</td>
    <td>Quinine tab 300 mg</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>11</td>
    <td>Amoxycillin syrup 125mg/5ml</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>12</td>
    <td>Amoxycillin, Tab. 250 mg</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>13</td>
    <td>Mebendazole syrup 100mg/5ml</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>14</td>
    <td>Mebendazole tab 500mg</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>15</td>
    <td>Oral Rehydration Salts packet</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>16</td>
    <td>Cotrimoxazole tab 400 mg + 80 mg</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td></td>
    <td><b>Community Drugs</b></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>1</td>
    <td>Artéméther + Lumefanthrine tab 20 mg/120 mg 6x1</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Artéméther + Lumefanthrine tab 20 mg/120 mg 6x2</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>3</td>
    <td>Artéméther + Lumefanthrine tab 20 mg/120 mg 6x3</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>4</td>
    <td>Artéméther + Lumefanthrine tab 20 mg/120 mg 6x4</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>5</td>
    <td>Rapid Diagnostic Tests for malaria (RDT)</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>6</td>
    <td>Oral Rehydration Salts packet</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>7</td>
    <td>Zinc tab 10 mg </td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>8</td>
    <td>Amoxycillin tab 125 mg</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>9</td>
    <td>Misoprostol</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
</table>
<br>
<!-- XVIII. Finances -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="4">XVIII. Finances</th></tr>
  <tr bgcolor="#E5E5E5">
    <td colspan="2" style="text-align:center;"><b>A) Receipts (from all sources)</b></td>
    <td colspan="2" style="text-align:center;"><b>B) Expenditures</b></td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td><b>Description</b></td>
    <td><b>Total Amount</b></td>
    <td><b>Description</b></td>
    <td><b>Total amount</b></td>
  </tr>
  <tr>
    <td>1. Sales of medicines and supplies</td>
    <td></td>
    <td>1. Purchase of medicines, medical materials</td>
    <td></td>
  </tr>
  <tr>
    <td>2. Curative consultation (OPD)</td>
    <td></td>
    <td>2. Salaries, social security, professional taxes, personnel payments</td>
    <td></td>
  </tr>
  <tr>
    <td>3. Deliveries</td>
    <td></td>
    <td>3. Employee bonuses</td>
    <td></td>
  </tr>
  <tr>
    <td>4. Treatment</td>
    <td></td>
    <td>4. Attendance fees, periderm and travel expenses</td>
    <td></td>
  </tr>
  <tr>
    <td>5. Hospitalization</td>
    <td></td>
    <td>5. Nutritional rehabilitation</td>
    <td></td>
  </tr>
  <tr>
    <td>6. Laboratory</td>
    <td></td>
    <td>6.Fuel, motor oil and car rental (edit)</td>
    <td></td>
  </tr>
  <tr>
    <td>7. Transport of patients (Ambulance)</td>
    <td></td>
    <td>7. Communication (Telephone, Internet…)</td>
    <td></td>
  </tr>
  <tr>
    <td>8. Government Subsidies</td>
    <td></td>
    <td>8.Water and electricity</td>
    <td></td>
  </tr>
  <tr>
    <td>9.Contribution from Partners (External)</td>
    <td></td>
    <td>9. Maintenance and repair of medical equipment</td>
    <td></td>
  </tr>
  <tr>
    <td>9.1. Contributions from Belgium Government</td>
    <td></td>
    <td>10. Maintenance and repair of non-medical equipment</td>
    <td></td>
  </tr>
  <tr>
    <td>9.2. Contributions from US Government</td>
    <td></td>
    <td>11. Maintenance and repair of vehicles  & Motorcycles </td>
    <td></td>
  </tr>
  <tr>
    <td>9.3. Contributions from GAVI</td>
    <td></td>
    <td>12. Maintenance and repair of infrastructure </td>
    <td></td>
  </tr>
  <tr>
    <td>9.4.1. Contributions from Global Fund- RBF HIV</td>
    <td></td>
    <td>14. Car insurance </td>
    <td></td>
  </tr>
  <tr>
    <td>9.4.3. Contributions from Global Fund- RBF Malaria</td>
    <td></td>
    <td>15. Social supports </td>
    <td></td>
  </tr>
  <tr>
    <td>9.5. Contributions from United Kingdom</td>
    <td></td>
    <td>16. Repayment of loan by the health facility </td>
    <td></td>
  </tr>
  <tr>
    <td>9.6. Contributions from UN agencies</td>
    <td></td>
    <td>17. Purchase of medical equipment </td>
    <td></td>
  </tr>
  <tr>
    <td>9.7. Contributions from Other partners</td>
    <td></td>
    <td>18. Office supplies / printed materials / medical records </td>
    <td></td>
  </tr>
  <tr>
    <td>10. Performance Based Financing</td>
    <td></td>
    <td>19. Purchase transport means (car, moto, etc) </td>
    <td></td>
  </tr>
  <tr>
    <td>11. Other receipts (Exclude Insurances)</td>
    <td></td>
    <td>20. Purchase non-medical equipment</td>
    <td></td>
  </tr>
  <tr>
    <td></td>
    <td></td>
    <td>21. Construction</td>
    <td></td>
  </tr>
  <tr>
    <td></td>
    <td></td>
    <td>22. Training</td>
    <td></td>
  </tr>
  <tr>
    <td></td>
    <td></td>
    <td>23.Bank charges</td>
    <td></td>
  </tr>
  <tr>
    <td></td>
    <td></td>
    <td><b>24. Other expenses </b></td>
    <td></td>
  </tr>
  <tr>
    <td><b>Total Receipts (A+C+D)</b></td>
    <td></td>
    <td><b>Total Expenses (B) </b></td>
    <td></td>
  </tr>
   
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#E5E5E5">
    <td><b>C. Mutuelle receipts/Reimboursment</b></td>
    <td>Total Amount</td>
    <td><b>D. Other health insurance receipts (RAMA / MMI / FARG/ Private insurers)/Reimboursment</b></td>
    <td>Total amount</td>
  </tr>
  <tr>
    <td>14.1 Co-payments</td>
    <td></td>
    <td>15.1 Co-payments</td>
    <td></td>
  </tr>
  <tr>
    <td>14.2 Payment for care</td>
    <td></td>
    <td>15.2 Payment for care</td>
    <td></td>
  </tr>
  <tr>
    <td>14.3 Payment for medication</td>
    <td></td>
    <td>16.3 Payment for medication</td>
    <td></td>
  </tr>

</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr>
    <td colspan="2" style="text-align:center;"><b>E) Credits</b></td>
    <td colspan="2" style="text-align:center;"><b>F) Debts</b></td>
  </tr>
  <tr bgcolor="#E5E5E5">
    <td><b>Description</b></td>
    <td><b>Total Amount</b></td>
    <td><b>Description</b></td>
    <td><b>Total amount</b></td>
  </tr>
  <tr>
    <td>1. Credits at the beginning of the month (e)</td>
    <td></td>
    <td>1. Debts at the beginning of the month (i)</td>
    <td></td>
  </tr>
  <tr>
    <td>2. (+) Additional credits during the month (f)</td>
    <td></td>
    <td>2. (+) Total debts this month (j)</td>
    <td></td>
  </tr>
  <tr>
    <td>3. (-) Reimbursements during the month (g)</td>
    <td></td>
    <td>3. (-) Reimbursements this month (k)</td>
    <td></td>
  </tr>
  <tr>
    <td>4. Total credits at the end of the month (H) = (e+f)-(g)</td>
    <td></td>
    <td>4. Debt at the end of the month (L)  = (i+ j) -(k)</td>
    <td></td>
  </tr>
  <tr>
    <td colspan="4">Total credits: all parties who owe the FOSA money, goods (e.g. medicines) or services (ex. consultations) provided.
    Total debts: all parties who whom the FOSA owes money, goods (e.g. medicines) or services (ex. consultations) provided.
    </td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr><th colspan="5">G) Financial Statement</th></tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col"><b>Description</b></td >
    <td  scope="col"><b>Amount</b></td >
    <td  scope="col"><b></b></td >
    <td  scope="col"><b>Description </b></td >
    <td  scope="col"><b>Amount</b></td >
  </tr>     
  <tr>
    <td>1. General bank account (m)</td>
    <td></td>
    <td></td>
    <td>6. Total available at the beginning of the month  (r)</td>
    <td></td>
  </tr>
  <tr>
    <td>2. (+) Pharmacy bank account (n)</td>
    <td></td>
    <td></td>
    <td>7. (+)Balance of receipts and expenses (s) = ((A+C+D)-B)</td>
    <td></td>
  </tr>
  <tr>
    <td>3. (+) General cash on hand (o)</td>
    <td></td>
    <td></td>
    <td> 8. Payment received from CHW</td>
    <td></td>
  </tr>
  <tr>
    <td>4. (+) Pharmacy cash on hand (p)</td>
    <td></td>
    <td></td>
    <td> 9. Community health account</td>
    <td></td>
  </tr>
  <tr>
    <td>5. Total available at the end of month (Q) = m+n+o+p</td>
    <td></td>
    <td>Q=T</td>
    <td>10. Total available at the end of the month (T) =  r + s</td>
    <td></td>
  </tr>
</table>
<br>
<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0">    
  <tr> 
    <td><b>H) Receipts in hand</b></td>
    <td colspan="4"><b>I) Pending Receipts</b></td>
    <td><b>J) Total pending receipts</b></td>
  </tr>
  <tr> 
    <td>1. From the population (C)</td>
    <td>2. Indigents (u)</td>
    <td>3. Other non-paying clients* (v)</td>
    <td>4. Credits for goods and services during the month** (w)</td>
    <td>5. Total receipts not received (X) = u+v+w</td>
    <td>(Y)= (C) + (X)</td>
  </tr>
  <tr> 
    <td colspan="4">* Other non-paying clients: patients other than indigents for whom was not paid for by the patient nor any other organization.</td>
    <td rowspan="2"><b>I) Ratio of pending receipts/receipts in hand</b> (Z) =(X) X100/ (Y)</td>
  </tr>
  <tr> 
    <td colspan="4">** All credits in goods (e.g. medicines) or services (ex. consultations) – financial credits are not counted.</td>
  </tr>
</table>
<br>
<!-- XIX. Long lasting insecticide treated bed nets -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="17">XIX.	Long lasting insecticide treated bed nets</th></tr>
  <tr bgcolor="#E5E5E5">
    <td  scope="col"></td >
    <td  scope="col"><b>Channel of distribution</b></td >
    <td  scope="col"><b>Quantity at the beginning of the month</b></td >
    <td  scope="col"><b>Quantity received </b></td >
    <td  scope="col"><b>Quantity Dispensed</b></td >
    <td  scope="col"><b>Stock at end of month</b></td >
  </tr>     
  <tr>
    <td>1</td>
    <td>LLINs for ANC</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>2</td>
    <td>LLINs for EPI</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>3</td>
    <td>LLINs for Mass campaigns</td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr> 
</table>
<br>
<!-- XX. Staffing Information (Quarterly reporting form) -->

<table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" cellspacing="0" cellpadding="0"> 
  <tr bgcolor="#000000" style="color:white; font-size:x-large;"><th colspan="17">XX.	Staffing Information (Quarterly reporting form)</th></tr>
  <tr bgcolor="#E5E5E5">
    <td></td>
    <td></td>
    <td colspan="2" style="text-align:center;"><b>Gender</b></td>
    <td colspan="6" style="text-align:center;"><b>Age Group</b></td>
    <td colspan="2" style="text-align:center;"><b>Nationality</b></td>
  </tr>     
  <tr>
    <td><b>A</b></td>
    <td><b>Category</b></td>   
    <td><b>Male</b></td>
    <td><b>Female</b></td>   
    <td><b>< 25 Yrs</b></td>
    <td><b>25-34 yrs</b></td>   
    <td><b>35-44 yrs</b></td>
    <td><b>45-54 yrs</b></td>   
    <td><b>55-64 yrs</b></td>
    <td><b>>65 Yrs</b></td>
    <td><b>Rwandan</b></td>
    <td><b>Foreign</b></td>   
  </tr>
  <tr>
    <td>1</td>
    <td>Doctors (Specialist)</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>2</td>
    <td>Doctors (Generalist)</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>3</td>
    <td>Dental Surgeons</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>4</td>
    <td>Nurses</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>5</td>
    <td>Midwives</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>6</td>
    <td>Dentist therapist</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>7</td>
    <td>Pharmacists</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>8</td>
    <td>Lab technicians</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>9</td>
    <td>Ophthalmology clinical Officers</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>10</td>
    <td>Non-Physician Anesthetists (Anesthesia Technician)</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>11</td>
    <td>Nutritionist</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>12</td>
    <td>Mental Health Nurses</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>13</td>
    <td>Medical Imagery Technologists</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>14</td>
    <td>Environmental Health officers</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>15</td>
    <td>Biomedical technician </td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>16</td>
    <td>Physiotherapist</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>17</td>
    <td>Health Information System Staff (Data manager, M&E, supervisors)</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>18</td>
    <td>Social Worker</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>19</td>
    <td>Clinical Psychologist</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>
  <tr>
    <td>20</td>
    <td>Administrative and Support Personnel</td>
    <td></td>   
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
    <td></td>
  </tr>  
</table>
<br>
</body>
</html>