<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    $diagnostic = json_decode(file_get_contents('../../../database/fetched/diagnostic.json'));
    foreach($diagnostic as $diag):endforeach;
    $deal_done=$_GET['diag'];
    // $deal_done=6;
    $deal=$diag->id+1;
    $percent=(100*$deal)/$deal_done; 
    echo'<html><head>';
    if($deal_done != $deal){
        echo '<meta http-equiv="refresh" content="1" ></head><body>';

        echo ' 
        <div style="background:whitesmoke;width: 980px;heigth: 60px;margin: 40px;box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">You are downloading DIAGNOSTICS from database to Json, you reach: <b style="color:blue">'. $diag->id.'</b> Clients</h2>';
            if($percent<=10){
                echo'<div style="background:red;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:#333;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=10 && $percent<=30){
                echo'<div style="background:salmon;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=30 && $percent<=50){
                echo'<div style="background:orange;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=50 && $percent<=80){
                echo'<div style="background:lightgreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:#333;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=80 && $percent<=95){
                echo'<div style="background:seagreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=95 && $percent<=99){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }

        '</div>
        '; 
        if($diag->id==1)
        $k=2;
        else
        $k=$diag->regis+50;
    }
    else{

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px; box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $diag->id.'</i> </h2>';
            if($percent=100){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>DEAL DONE</b>';
            }
        '</div>
        ';
        $k=$diag->regis+10;

    }

    '</body></html>';
    
    // include '../link.php';
$link = mysqli_connect("localhost","root","raymond1","rubungo");

    require 'diagnostic.class.php';

    $start=microtime(true);
 
        $i=0;
        // echo $k;
        echo'<br>';
        $incre=10; 
        
        $query_consult = $link -> query("SELECT client_id,id,diag_id,diag_id_sec,date,ref,user 
        FROM diag_client WHERE date BETWEEN '2022-08-01' AND '2022-08-31' ORDER BY date LIMIT 50 OFFSET $k");
        if($query_consult->num_rows>0){
            while($row_consult=$query_consult->fetch_assoc()){ 
                $i++;
                $diag_id=$row_consult['id'];
                $id=$row_consult['client_id'];
                $did=$row_consult['diag_id'];
                $did_sec=$row_consult['diag_id_sec'];
                $date=$row_consult['date'];
                $ref=$row_consult['ref'];
                if($did!=0){
                    $query_diag = "SELECT diagnostic FROM diagnostic WHERE id=$did";
                    $ret_val_diag = mysqli_query($link, $query_diag);
                    if (!$ret_val_diag) {	die('Could not get data: ' . mysqli_error($link));	}
                    while ($row_diag = mysqli_fetch_array($ret_val_diag, MYSQLI_ASSOC)) {
                        $diagnostic=$row_diag['diagnostic'];
                    }
                }else{

                    $query_diag = "SELECT diagnostic FROM diagnostic WHERE id=$did_sec";
                    $ret_val_diag = mysqli_query($link, $query_diag);
                    if (!$ret_val_diag) {	die('Could not get data: ' . mysqli_error($link));	}
                    while ($row_diag = mysqli_fetch_array($ret_val_diag, MYSQLI_ASSOC)) {
                        $diagnostic=$row_diag['diagnostic'];
                    }
                }
                // $diagnostic=$row_consult['diagnostic'];
                $user=$row_consult['user'];                   
                $period=date('F-Y',strtotime($date));
                
                $data=["id"=>$i,"client_id"=>$id,"diagnosis_id"=>$diag_id,"main_diag_id"=>$did,
                "sec_diag_id"=>$did_sec,"diagnostic"=>$diagnostic,"ref"=>$ref,"date"=>$date,
                "period"=>$period,"user"=>$user,"regis"=>$k];
                
                $client = new Reports('../../../database/fetched/diagnostic.json');
                $client->insertNewClient($data);
            }
        } 



