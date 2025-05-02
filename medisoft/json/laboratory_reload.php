<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
$link = mysqli_connect("localhost","root","raymond1","rubungo");
    
    $exam = json_decode(file_get_contents('../../../database/fetched/examins.json'));
    foreach($exam as $labo):endforeach;
    $deal_done=$_GET['labo'];
    $deal=$labo->id;
    $percent=100*$deal/$deal_done;
    echo'<html><head>'; 
    if($deal_done != $deal){
        echo '<meta http-equiv="refresh" content="1" ></head><body>';

        echo ' 
        <div style="background:whitesmoke;width: 1180px;heigth: 60px;margin: 40px;box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">You are downloading EXAMS and thier RESULTS from database to Json you reach: <b style="color:blue">'. $labo->id.'</b> orders</h2>';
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
        if($labo->id==1)
        $k=1;
        else
        $k=$labo->regis+100;

        // if(isset($_POST['labo']))
        // {
        //     $r=$_POST['lab'];
        //     echo $k=($labo->regis+100)+$r;
        // }

        // echo'<form method="POST" action="laboratory_reload.php?labo='.$deal_done.'">';
        //     echo'<br>
        //     <input type="text" name="lab">
        //     <button name="labo" style="color:black; padding: 10px; margin:2px;background:salmon;box-shadow:1% solid black;border-radius:10px;">Laboratory number</button>
        // </form>';
    }
    else{

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px; box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $labo->id.'</i> </h2>';
            if($percent=100){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>DEAL DONE</b>';
            }
        '</div>
        ';
        $k=$labo->regis+10;

    }

    '</body></html>';
    
    // include '../link.php';
$link = mysqli_connect("localhost","root","raymond1","rubungo");

    require 'orders.class.php';

    $start=microtime(true);
 
        $i=0;
        // echo $k;
        echo'<br>';
        $incre=10; 
        
        $query_consult = $link -> query("SELECT order_id,client_id,item, type, quantity, unityp, date, insured, user,time,cases 
        FROM orders WHERE type='laboratoire' AND period='august-2022' ORDER BY date LIMIT 100 OFFSET $k");
        if($query_consult->num_rows>0){
            while($row_consult=$query_consult->fetch_assoc()){ 
                $i++;
                $id=$row_consult['client_id'];
                $oid=$row_consult['order_id'];
                $type=$row_consult['type'];
                $tarif=$row_consult['unityp'];
                $prod_idd=$row_consult['item'];
                
                $date=$row_consult['date'];
                $cases=$row_consult['cases'];
                $insured=$row_consult['insured'];

                $query_act = "SELECT act  FROM acts WHERE act_id=$prod_idd";
                $ret_val_act = mysqli_query($link, $query_act);
                if (!$ret_val_act) {	die('Could not get data: ' . mysqli_error($link));	}
                while ($row_act = mysqli_fetch_array($ret_val_act, MYSQLI_ASSOC)) {
                    $prod=$row_act['act'];
                }

                $query_result = "SELECT pos_neg_result,comment FROM acts,lab_results 
                WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id=$id 
                AND lab_results.date='$date' AND lab_results.exam_id=$prod_idd";
                $ret_val_result = mysqli_query($link, $query_result);
                if (!$ret_val_result) {	die('Could not get data: ' . mysqli_error($link));	}
                while ($row_result = mysqli_fetch_array($ret_val_result, MYSQLI_ASSOC)) {
                    $res=$row_result['pos_neg_result'];
                    $cmt=$row_result['comment'];
                }

                $uid=$row_consult['user'];
                $period=date('F-Y',strtotime($date));
                
                $data=["id"=>$i,"client_id"=>$id,"lab_type"=>$type,"order_id"=>$oid,"lab_u_p"=>$tarif,
                "lab_quantity"=>1,"lab_item"=>$prod,"cases"=>$cases,"result"=>$res,"comment"=>$cmt,
                "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid,"regis"=>$k];
                
                $cache=$link -> query("UPDATE `orders` SET `cache`=1 WHERE order_id=$oid ");
                $client = new Reports('../../../database/fetched/examins.json');
                $client->insertNewClient($data);
            }
        } 



