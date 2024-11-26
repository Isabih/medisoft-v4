<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    $eval = json_decode(file_get_contents('../../../database/tables/evaluations_old.json'));
    foreach($eval as $eva):endforeach;
    $deal_done=$_GET['eva_old'];
    // $deal_done=6;
    $deal=$eva->id+1;
    $percent=(100*$deal)/$deal_done; 
    echo'<html><head>';
    if($deal_done != $deal){
        echo '<meta http-equiv="refresh" content="1" ></head><body>';

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px;box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">You are downloading Clients from database to Json, you reach: <b style="color:blue">'. $eva->id.'</b> Clients</h2>';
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
        <table>
            <thead>
                <tr>
                    <td>ID</td>
                    <td>code</td>
                    <td>date</td>
                    <td>periode</td>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>ID</td>
                    <td>code</td>
                    <td>date</td>
                    <td>periode</td>
                </tr>
            </tbody>
        </table>
        '; 
        if($eva->id==1)
        $k=2;
        else
        $k=$eva->regis+50;
    }
    else{

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px; box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $eva->id.'</i> </h2>';
            if($percent=100){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>DEAL DONE</b>';
            }
        '</div>
        ';
        $k=$eva->regis+10;

    }

    '</body></html>';
    
    // include '../link.php';
$link = mysqli_connect("localhost","root","raymond1","rubungo");

    require 'evaluations.class.php';

    $start=microtime(true);
 
        $i=0;
        // echo$k=$eva->id+10;
        echo'<br>';
        $incre=10; 
        
        $i = 0;
        $query1 = $link->query("SELECT * FROM evaluations_old WHERE date BETWEEN '2022-08-01' AND '2022-08-31' 
        ORDER BY date LIMIT 50 OFFSET $k");
        if ($query1->num_rows > 0) {
            while ($row_pcmi = $query1->fetch_assoc()) {
                $i++;
                $id_pcmi = $row_pcmi['id'];
                $value_pcmi = $row_pcmi['value'];
                $client_pcmi = $row_pcmi['client_id'];
                $name_pcmi = $row_pcmi['indicator_id'];
                $comment_pcmi = $row_pcmi['comment'];
                $user_id_pcmi = $row_pcmi['user_id'];
                $da = $row_pcmi['date'];
                $cache = $row_pcmi['cache'];
                $date_pcmi = date('Y-m-d', strtotime($da));
                $period_pcmi = date('F-Y', strtotime($da));
                
                $data = ["id"=>$i,"eval_id"=>$id_pcmi,"client_id" => $client_pcmi, "indicator_id" => $name_pcmi, 
                "value" => $value_pcmi, "comment" => $comment_pcmi, "date" => $da,"period" => $period_pcmi,
                "user" => $user_id_pcmi,"regis"=>$k];

                // $cache=$link -> query("UPDATE `evaluations_old` SET `cache`=1 WHERE client_id=$client_pcmi ");
                
                $client = new Reports('../../../database/tables/evaluations_old.json');
                $client->insertNewClient($data);
            }
        } 



