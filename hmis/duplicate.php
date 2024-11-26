<?php
ini_set('max_execution_time', 0);
include('../link.php');
$period=$_POST['period'];
if(isset($_POST['ticked'])){
    $ticked=$_POST['ticked'];
    $diag=$_POST['diag_name'];
    // echo strlen($diag);
    // echo $ticked;                
    $n=0;
        $w=mysqli_query($link,"SELECT id FROM diagnostic WHERE diagnostic LIKE '$diag'");
        if(!$w){ die('error1'.mysqli_error($link));}
        while($u=mysqli_fetch_assoc($w)){  
            $p=$u['id'];                                                                                
            // echo $p.'+';
            $n++;
                    $e=mysqli_query($link,"UPDATE diag_client SET diag_id=$ticked WHERE diag_id = $p");
                    if(!$e){ die('error'.mysqli_error($link));}

                    $f=mysqli_query($link,"UPDATE diagnostic SET duplicate=1 WHERE id = $ticked");
                    if(!$f){ die('error'.mysqli_error($link));}


                    $typx=$_POST['type'];
                    //  echo $typx;
                    $ti=mysqli_query ($link,"UPDATE diagnostic SET type='$typx',status=1 WHERE id='$ticked'");
                    if(!$ti){die('Error :13 '.mysqli_error($link));}

                    $ti1=mysqli_query ($link,"UPDATE diag_client SET type=$typx WHERE diag_id='$ticked'");
                    if(!$ti1){die('Error :16 '.mysqli_error($link));}

                    $ti2=mysqli_query ($link,"UPDATE diag_client SET type_sec=$typx WHERE diag_id_sec='$ticked'");
                    if(!$ti2){die('Error :17 '.mysqli_error($link));}


            $d=mysqli_query($link,"DELETE FROM diagnostic WHERE id != $ticked AND id = $p");
            if(!$d){ die('error2'.mysqli_error($link));}
        }        

        echo '<center><font color="blue" size="+1"><b>('.$n.') '.strtoupper($diag).' DUPLICATES REMOVED SUCCESSFULLY!!!</b></font></center>';
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="refresh" content="" >
<link href="../css/medisoft.css" rel="stylesheet" type="text/css" media="screen" />
<title>Duplicates Removal</title>

<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon"/>
<script type="text/javascript" src="../highslide/highslide-with-html.js"></script>
<link rel="stylesheet" type="text/css" href="../highslide/highslide.css" />
<script type="text/javascript">
hs.graphicsDir = '../highslide/graphics/';
hs.outlineType = 'rounded-white';
hs.wrapperClassName = 'draggable-header';
</script>
</head>

<body>
    <center>
        <h2><u><b>DUPLICATES ELIMINATION TOOL</b></u></h2>
        <?php
            // $w=mysqli_query($link,"SELECT count(id) FROM diagnostic WHERE diagnostic LIKE '$diag'");
            // $w=mysqli_query($link,"SELECT COUNT(id) AS t FROM diagnostic");
            $w=mysqli_query($link,"SELECT COUNT(DISTINCT diag_id) AS t FROM diag_client,diagnostic WHERE diagnostic.id=diag_id AND duplicate = 0 AND date LIKE '%$period%'");
            if(!$w){ die('error1'.mysqli_error($link));}
            while($u=mysqli_fetch_assoc($w)){  
                $pi=$u['t'];
                echo '<b>Total Number Of Diagnostics: '.$pi.'</b><br>';
            }

            $wa=mysqli_query($link,"SELECT count(id) AS t FROM diagnostic WHERE duplicate =1");
            if(!$wa){ die('error1'.mysqli_error($link));}
            while($u=mysqli_fetch_assoc($wa)){  
                $pia=$u['t'];
                echo '<b>Updated Diagnostics: '.$pia.'</b><br>';
            }
        ?>
        <table style="border:1px solid #000;" width="">
            <tr style="background-color:black;color:antiquewhite;height:30px;">
                <th>N<sup><u>o</u></sup></th>
                <th>Diagnostic</th>
                <th>Similarities</th>
                <th>Set Type</th>
                <th>Operation</th>
            </tr>
            <tr>                
                <?php                        
                    $i=0;            
                    $b=0;                          
                    $q=mysqli_query($link,"SELECT DISTINCT diag_id,diagnostic FROM diag_client,diagnostic WHERE diagnostic.id=diag_id AND duplicate = 0 AND date LIKE '%$period%' ORDER BY diagnostic LIMIT 1");
                    if(!$q){ die('error'.mysqli_error($link));}
                    while($r=mysqli_fetch_assoc($q)){    
                        $i++;
                        $d=$r['diagnostic'];
                        $t=$r['diag_id'];
                        echo '<td style="text-align:center;width:50px;">'.$i.'</td>';
                        echo '<td style="text-align:center;width:300px;">'.$d.'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<a href="duplicatex.php?diagnostic='.$d.'&diag_id='.$t.'" onclick="return hs.htmlExpand(this,{objectType:\'iframe\',width:440,height:110})"><img src="../img/edit2.png"/></a></td>';
                        echo '<td style="width:300px;">';

                        echo '<form action="duplicate.php" method="POST">';
                        $w=mysqli_query($link,"SELECT id,diagnostic FROM `diagnostic` WHERE diagnostic LIKE '$d'");
                        if(!$w){ die('error'.mysqli_error($link));}
                        while($u=mysqli_fetch_assoc($w)){  
                            $p=$u['id'];                                                      
                            $a=$u['diagnostic'];                                
// similar_text(strtoupper(trim($d)),strtoupper(trim($a)),$percent);
// // echo $percent;
// if($percent>95.5){
    $b++;
                            echo $b.'<input type="checkbox" name="ticked" value="'.$p.'"/>
                                  <input type="hidden" name="diag_name" value="'.$a.'"/><input type="hidden" name="period" value="'.$period.'"/>'.$a.'<br>';
// }
                        }
                        echo '</td>';
                        echo '<td style width:1000px;">';
                            echo'<select name="type" style="width:700px;padding:15px;border-radius:10px;">'; 
                            $qry_rnv=mysqli_query($link,"SELECT * FROM diag_type ORDER BY diag_type");                            
                            if(!$qry_rnv){ die("Sorry6, Couldn't Get Data:".mysqli_error($link)); }
                            while($rowv=mysqli_fetch_array($qry_rnv,MYSQLI_ASSOC))
                            { 
                                $idx=$rowv['id'];               
                                echo '<option value="'.$idx.'">'.$rowv['diag_type'].'</option>';        
                            }
                            echo '</select>';
                        echo '</td>';                        
                        echo '<td style="text-align:center;">';                        
                            echo '<input type="submit" class="button" value="next"/>';
                            echo '</form>';
                        echo '</td>';                        
                    }                   
                ?>                            
            </tr>
        </table>
    </center>
</body>
</html>