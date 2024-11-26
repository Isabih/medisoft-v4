
<?php
    ini_set('memory_limit', '500M');
    ini_set('max_execution_time', 30000);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
    <title>DATA COLLECTION TOOL ON UTMS-AUGUST 2019</title>
    <?php 
        include('../link.php');
        include('function.php') ?>
</head>

<body>
    <?php
          $med1 = "SELECT *  FROM address ";
          $retvalmed1 = mysqli_query($link,$med1);
          if(! $retvalmed1 )
          {
          die('Could not get data: ' . mysqli_error($link));
          }    
          while($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
          {
          $ds=$rowmed1['district'];
          $hc=$rowmed1['hc'];
          }
        ?>
        REPUBLIC OF RWANDA <br />
        <img src="../img/header.JPG" /><br />
        MINISTRY OF HEALTH<br />
        <?php echo $ds; ?>  DISTRICT<br />
        <?php echo $hc; ?>  HC<br />
    <br />

    MOIS DE:<?php echo $period ?>
    <!---------------------------------------------------------------------------------------------------------------------->
    <table width="0" style="font-size:15px; border-collapse: collapse;"  border="1" cellspacing="0" cellpadding="3">
        <tr bgcolor="#CCCCCC">
            <td rowspan="" width="20"><strong>NO</strong></td>  
            <td><strong>INDICATION</strong></td>
            <?php
                for($d1=1;$d1<=31;$d1++)
                {						   
                    echo'<td><strong>'.$d1.'</strong></td>';
                }
            ?> 
            <td rowspan="" width="20"><strong>TOTAL</strong></td> 
        </tr>
        <!---------------------------------------------------------------------------------------------------------------------->
        <tr >
            <td rowspan="" width="20"><strong>1</strong></td>  
            <td><strong>Vente de medicament et consommables</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gmetot=0;
			    while($date<=$date2)
                {
					$medoc=bytype($period,$date,"med");
                    // $conso=bytype($period,$date,2);
                    // $me = $medoc + $conso;
					echo '<td colspan="">'.$medoc.'</td>' ;
					$date++;      
					$gmetot+=$medoc;
				}
				echo '<td><strong>'.$gmetot.'</strong></td>' ;
			?>       
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>2</strong></td>  
            <td><strong>Consultations curatives</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gmedt=0;
                $me=0;
			    while($date<=$date2)
                {
					$me1=tout($period,$date,"Consultation Infirmier (A2+A1)-nuit, weekend, jour");
                    $me2=tout($period,$date,"Consultation Infirmier (A2+A1)");
                    $me = $me1 +$me2;
					echo '<td colspan="">'.$me.'</td>' ;
					$date++;      
					$gmedt+=$me;
				}
				echo '<td><strong>'.$gmedt.'</strong></td>' ;
			?>          
        </tr>
        <tr >
            <td rowspan="3" width="20"><strong>3</strong></td>  
            <td><strong>Accouchements</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gaccouch = 0;
                while($date<=$date2)
                {
                    $sansepisio=tout($period,$date,"Accouchement eutocique sans episio");
                    $avecepisio=tout($period,$date,"Accouchement eutocique avec episio");
                    $dysto=tout($period,$date,"Accouchement dystocique");
                    $apres4=tout($period,$date,"Accouchement Apres 4 CPN (Acte)");
                    $accouch=$sansepisio + $avecepisio + $dysto + $apres4;
					echo '<td colspan="">'.$accouch.'</td>' ;
					$date++;      
					$gaccouch+=$accouch;
				}  
				echo '<td><strong>'.$gaccouch.'</strong></td>' ; 
			 ?>          
        </tr>
        <tr >
            <td><strong>CARNET</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"Carnet");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>           
        </tr>
        <tr >
            <td><strong>Fiche</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gfishe=0;
			    while($date<=$date2)
                {
					$fishe=tout($period,$date,"fish musa");
					echo '<td colspan="">'.$fishe.'</td>' ;
					$date++;      
					$gfishe+=$fishe;
				}
				echo '<td><strong>'.$gfishe.'</strong></td>' ;
			?>           
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>4</strong></td>  
            <td><strong>Soins</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gsoins=0;
			    while($date<=$date2)
                {
                    $sansepisio=tout($period,$date,"Accouchement eutocique sans episio");
                    $avecepisio=tout($period,$date,"Accouchement eutocique avec episio");
                    $dysto=tout($period,$date,"Accouchement dystocique");
                    $apres4=tout($period,$date,"Accouchement Apres 4 CPN (Acte)");
                    $accouch=$sansepisio + $avecepisio + $dysto + $apres4;
                    $soin=bytype($period,$date,"soins");
                    $soins=$soin-$accouch;
					echo '<td colspan="">'.$soins.'</td>' ;
					$date++;      
					$gsoins+=$soins;
				}
				echo '<td><strong>'.$gsoins.'</strong></td>' ;
			?>          
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>5</strong></td>  
            <td><strong>Hospitalisation</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $ghosp=0;
			    while($date<=$date2)
                {
					$hosp=bytype($period,$date,"hospitalisation");
					echo '<td colspan="">'.$hosp.'</td>' ;
					$date++;      
					$ghosp+=$hosp;
				}
				echo '<td><strong>'.$ghosp.'</strong></td>' ;
			?>           
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>6</strong></td>  
            <td><strong>Rehabilitation nutritionnelle</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>                        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>7</strong></td>  
            <td><strong>Laboratoire</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $glabo=0;
			    while($date<=$date2)
                {
					$labo=bytype($period,$date,"laboratoire");
					echo '<td colspan="">'.$labo.'</td>' ;
					$date++;      
					$glabo+=$labo;
				}
				echo '<td><strong>'.$glabo.'</strong></td>' ;
			?>         
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>8</strong></td>  
            <td><strong>Actes medico legaux</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>8</strong></td>  
            <td><strong>Ticket moderateur MEDIPLAN</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="2" width="20"><strong>9</strong></td>  
            <td><strong>Ticket moderateur RAMA</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $grama=0;
			    while($date<=$date2)
                {
					$rama=tout($period,$date,"TM-RSSB");
					echo '<td colspan="">'.$rama.'</td>' ;
					$date++;      
					$grama+=$rama;
				}
				echo '<td><strong>'.$grama.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td><strong>Ticket moderateur MMI</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gmmi=0;
			    while($date<=$date2)
                {
					$mmi=tout($period,$date,"TM-MMI");
					echo '<td colspan="">'.$mmi.'</td>' ;
					$date++;      
					$gmmi+=$mmi;
				}
				echo '<td><strong>'.$gmmi.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>10</strong></td>  
            <td><strong>Cons prenuptiales et PF</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>11</strong></td>  
            <td><strong>CPN et consultations postnatales</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcpn=0;
			    while($date<=$date2)
                {
					$cpn=tout($period,$date,"Consultation CPN");
					echo '<td colspan="">'.$cpn.'</td>' ;
					$date++;      
					$gcpn+=$cpn;
				}
				echo '<td><strong>'.$gcpn.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>12</strong></td>  
            <td><strong>Suivi croissance et vaccination</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>13</strong></td>  
            <td><strong>Sante scolaire</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>14</strong></td>  
            <td><strong>Rembourssement de soins </strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="2" width="20"><strong>15</strong></td>  
            <td><strong>curatifs et preventifs par la mutuelle</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td><strong>Rembourssement des medicaments par la mutuelle</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>16</strong></td>  
            <td><strong>Transport pour reference</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>17</strong></td>  
            <td><strong>Recettes provenant des activites communautaires </strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>18</strong></td>  
            <td><strong>Interets bancaires et autres</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>20</strong></td>  
            <td><strong>Rembourssements d'un pret par un tiers</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="2" width="20"><strong>21</strong></td>  
            <td><strong>Emprunt contracte et encaisse par la FOSA </strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td><strong>TM MUSA</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gmusa=0;
			    while($date<=$date2)
                {
					$musa=tout($period,$date,"MUSA-TM");
					echo '<td colspan="">'.$musa.'</td>' ;
					$date++;      
					$gmusa+=$musa;
				}
				echo '<td><strong>'.$gmusa.'</strong></td>' ;
			?>         
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>22</strong></td>  
            <td><strong>Subsides de l'Etat</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>

        <tr >
            <td rowspan="" width="20"><strong>23</strong></td>  
            <td><strong>Contribution intervenants</strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gcarnet=0;
			    while($date<=$date2)
                {
					$carnet=tout($period,$date,"22");
					echo '<td colspan="">'.$carnet.'</td>' ;
					$date++;      
					$gcarnet+=$carnet;
				}
				echo '<td><strong>'.$gcarnet.'</strong></td>' ;
			?>        
        </tr>
        <tr >
            <td rowspan="" width="20"><strong>24</strong></td>  
            <td><strong>Autres entrees(A) </strong></td>            
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                $gautre=0;
			    while($date<=$date2)
                {
                    $carnet=tout($period,$date,"Carnet");
                    $fishe=tout($period,$date,"fish musa");
                    $conso=bytype($period,$date,"consommable");
                    $autre = $conso-($carnet+$fishe);
					echo '<td colspan="">'.$autre.'</td>' ;
					$date++;      
					$gautre+=$autre;
				}
				echo '<td><strong>'.$gautre.'</strong></td>' ;
			?>        
        </tr>
  
        <tr bgcolor="#CCCCCC">
            <td colspan="2" width="20"><strong>TOTAL</strong></td> 
            <!-- <td colspan="">0</td> -->
            <?php 
                $date=date("Y-m-d", strtotime($period));
                $date2=date("Y-m-t", strtotime($period));
                // $gmusa=0;
                while($date<=$date2)
                {
                    $medoc=bytype($period,$date,"med");
                    $me1=tout($period,$date,"Consultation Infirmier (A2+A1)-nuit, weekend, jour");
                    $me2=tout($period,$date,"Consultation Infirmier (A2+A1)");
                    $me = $me1 +$me2;
                    $carnet=tout($period,$date,"Carnet");
                    $fishe=tout($period,$date,"fish musa");
                    $soins=bytype($period,$date,"soins");
					$hosp=bytype($period,$date,"hospitalisation");
                    $labo=bytype($period,$date,"laboratoire");
					$cpn=tout($period,$date,"Consultation CPN");
                    $rama=tout($period,$date,"TM-RSSB");
					$mmi=tout($period,$date,"TM-MMI");
                    $musa=tout($period,$date,"MUSA-TM");
                    $conso=bytype($period,$date,"consommable");
                    $autre = $conso-($carnet+$fishe);

                    $tol=$medoc + $me + $accouch + $carnet + $fishe + $soins + $hosp + $labo + $cpn + $rama + $mmi + $musa + $autre;
                    echo '<td colspan="">'.$tol.'</td>' ;
                    $date++;      
                    // $gmusa+=$musa;
                }
                $lol= $gmetot + $gmedt + $gaccouch + $gcarnet + $gfishe + $gsoins + $ghosp + $cpn + $grama + $gmmi + $gmusa + $glabo + $gautre;
                
				echo '<td><strong>'.$lol.'</strong></td>' ;
			?> 
        </tr>
    </table> <br>
</body>
</html>