<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    $posologies = json_decode(file_get_contents('../../../database/fetched/posologie.json'));
    foreach($posologies as $poso):endforeach;
    $deal_done=$_GET['posol'];
    $deal=$poso->id+1;
    $percent=100*$deal/$deal_done;
    echo'<html><head>';
    if($deal_done != $deal){
        echo '<meta http-equiv="refresh" content="1" ></head><body>';

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px;box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">You are downloading data from database to Json you reach: <b style="color:blue">'. $poso->id.'</b> orders</h2>';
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
        if($poso->id==1)
        $k=2;
        else
        $k=$poso->regis+50;
    }
    else{

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px; box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $poso->id.'</i> </h2>';
            if($percent=100){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>DEAL DONE</b>';
            }
        '</div>
        ';
        $k=$poso->regis+10;

    }

    '</body></html>';
    
    // include '../link.php';
$link = mysqli_connect("localhost","root","raymond1","rubungo");
    // require('pcmi_temp.class.php');
    require 'posologies.class.php';

    $start=microtime(true);
 
        $i=0;
        // echo$k=$poso->id+10;
        echo'<br>';
        $incre=10; 
        
        $query1 = $link -> query("SELECT * FROM posologie WHERE date BETWEEN '2022-08-01' AND '2022-08-31' LIMIT 50 OFFSET $k");

        if($query1->num_rows>0){
            while($row_client=$query1->fetch_assoc()){
                $i++;
                $id = $row_client['id'];
                $clid = $row_client['client_id'];
                $prod_id=$row_client['prod_id'];
                $item=$row_client['item'];
                $posologie=$row_client['posologie'];
                $date=$row_client['date'];
                $period=date('F-Y',strtotime($date));
                
                $data=["id"=>$i,"posolo_id"=> $id,"client_id"=>$clid,"prod_id"=>$prod_id,
                "item"=>$item,"posologie"=>$posologie,"date"=>$date,"period"=>$period,"regis"=>$k];
                
                // $cache=$link -> query("UPDATE `posologie` SET `cache`=1 WHERE client_id=$id ");

                
                $client = new Reports('../../../database/fetched/posologie.json');
                $client->insertNewClient($data);
            }
        } 



