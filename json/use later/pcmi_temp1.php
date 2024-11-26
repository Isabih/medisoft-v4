<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    echo'<html><head>
    <meta http-equiv="refresh" content="" ></head>
    </html>';
    
    include '../link.php';
    require('pcmi_temp.class.php');
    $start=microtime(true);
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR. 'register.json';
    $i=0;
    $k=0;
    
    $data = array(); 
    if(file_exists($cashFile))
    {
        $fh = fopen($cashFile, 'r');
        $file_created_time = strtotime(date("H:i:s",filemtime($cashFile)));
        $current_time = strtotime(date("H:i:s"));
        $interval = abs($current_time - $file_created_time);
        $minutes = round($interval / 2);
        
        if($minutes>1)
        {
            fclose($fh); 
            unlink($cashFile);
        }
        else
        {
            echo file_get_contents("../../database/register.json");
        }
    }
    else
    {
        $i=0;
        $query_client = $link -> query("SELECT DISTINCT evaluations.client_id,insurance,chef,sex,sector,categorie,beneficiary,age,insurance_code,cellule,village,famille,department_aff FROM evaluations,clients WHERE evaluations.client_id=clients.client_id LIMIT 5");
        if($query_client->num_rows>0){
            while($row_client=$query_client->fetch_assoc()){
                $i++;
                $id = $row_client['client_id'];
                $bene=$row_client['beneficiary'];
                $cat=$row_client['categorie'];
                $age=$row_client['age'];
                $insurance_code=$row_client['insurance_code'];
                $sex=$row_client['sex'];
                $chef=$row_client['chef'];
                $sector2=$row_client['sector'];
                $query_sector = "SELECT section FROM sector WHERE sector_code=$sector2";
                $ret_val_sector = mysqli_query($link, $query_sector);
                if (!$ret_val_sector) {	die('Could not get data: ' . mysqli_error($link));	}
                while ($row_sector = mysqli_fetch_array($ret_val_sector, MYSQLI_ASSOC)) {
                    $sector=$row_sector['section'];
                }
                $cellule=$row_client['cellule'];
                $village=$row_client['village'];
                $famile=$row_client['famille'];
                $insurance=$row_client['insurance'];
                $dep=$row_client['department_aff'];
                $today=date('Y-m-d');
                
                $dat[]=["id"=>$i,"client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,
                "bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,
                "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,
                "cat"=>$cat,"dep"=>$dep,"date"=>"","items"=>['pcmi_white'=>[],"opd"=>[],"consultation"=>[]
                ,"medicines"=>[],"verification"=>[]]];
                
                $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                $fh = fopen($cashFile, 'w');
                fwrite($fh,$json);
                fclose($fh);
                echo $json;
            }
        } 
    }
    
    $clt = json_decode(file_get_contents('../../database/register.json'));
    foreach($clt as $pcmi){
        
        $time = date('Y-m-d H:i:s');
        $code=$pcmi->client_id;
        
        if(file_exists($cashFile)){

            ///////////PCMI////////////

            $query_pcmi1 = $link -> query("SELECT id,value,evaluations.client_id,pcmid,comment,user_id,evaluations.date,cache FROM evaluations WHERE evaluations.client_id=$code ORDER BY evaluations.client_id LIMIT 60");
            if($query_pcmi1->num_rows>0){
                while($row_pcmi=$query_pcmi1->fetch_assoc()){            
                    $id_pcmi=$row_pcmi['id'];
                    $value_pcmi=$row_pcmi['value'];
                    $client_pcmi=$row_pcmi['client_id'];
                    $name_pcmi=$row_pcmi['pcmid'];
                    $comment_pcmi=$row_pcmi['comment'];
                    $user_id_pcmi=$row_pcmi['user_id'];            
                    $da=$row_pcmi['date'];
                    $cache=$row_pcmi['cache'];
                    $date_pcmi=date('Y-m-d',strtotime($da));
                    $period_pcmi=date('F-m',strtotime($da));
                    if($client_pcmi==$code){
                        
                        $pcmi = new Pcmi('../../database/register.json');
                        $data1=["pcmid"=>$name_pcmi,"value"=>$value_pcmi,"comment"=>$comment_pcmi,"date"=>$da,"user"=>$user_id_pcmi];
                        $data=[$name_pcmi=>[$data1]];
                        $pcmi->updatepcmi_temp($client_pcmi,'pcmi_white',$da,$data);
                    }
                }
            }
            

            /////////////Consultation//////////////////

            $query_consult = $link -> query("SELECT order_id,client_id,item, type, quantity, unityp, date, insured, user,time,cases 
            FROM orders WHERE type='med' AND client_id='$code' ORDER BY client_id LIMIT 60");
            if($query_consult->num_rows>0){
                while($row_consult=$query_consult->fetch_assoc()){ 
                    
                    $id=$row_consult['client_id'];
                    $type=$row_consult['type'];
                    
                    $oid=$row_consult['order_id'];
                    $tarif=$row_consult['unityp'];
                    $prod=$row_consult['item'];
                    $date=$row_consult['date'];
                    $cases=$row_consult['cases'];
                    $insured=$row_consult['insured'];
                    $uid=$row_consult['user'];
                    $period=date('F-m',strtotime($date));

                    if($client_pcmi==$code){

                        $data_veri=[["item_veri_type"=>$type,"item_order_id"=>$oid,"item_u_p"=>$tarif,"item_quantity"=>1,"item"=>$prod,"date"=>$date,"time"=>$time,"amounted"=>0,"qtyde"=>0,"total"=>$tarif,"comment"=>""]];
                        
                        $data=[["cons_type"=>$type,"cons_order_id"=>$oid,"cons_u_p"=>$tarif,"cons_quantity"=>1,"cons_item"=>$prod,"cases"=>$cases,
                        "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid]];
                        
                        if($type=="consultation")
                        {
                            $pcmi->updatepcmi_temp($id,'consultation',$da,$data);
                            if ($insu == 'MUSA') {
                                $pcmi->updatepcmi_temp($id,'verification','consultation',$da,$data);
                            }
                        }
                    }
                }    
            }

            /////////////medicines////////
            
            $query_consult = $link -> query("SELECT order_id,client_id,item, type, quantity,status, unityp, date, insured, user,time,cases 
            FROM orders WHERE type='consultation' AND quantity=1 AND client_id='$code' ORDER BY client_id LIMIT 60");
            if($query_consult->num_rows>0){
                while($row_consult=$query_consult->fetch_assoc()){ 
                    
                    $id=$row_consult['client_id'];
                    $type=$row_consult['type'];
                    $oid=$row_consult['order_id'];
                    $tarif=$row_consult['unityp'];
                    $qtty=$row_consult['quantity'];
                    $prod=$row_consult['item'];
                    $date=$row_consult['date'];
                    $cases=$row_consult['cases'];
                    $insured=$row_consult['insured'];
                    $insured=$row_consult['insured'];
                    $status=$row_consult['status'];
                    $uid=$row_consult['user'];
                    $period=date('F-m',strtotime($date));

                    if($client_pcmi==$code){

                        $data_veri=[["item_veri_type"=>"medicines","item_order_id"=>$oid,"item_u_p"=>$tarif,
                        "item_quantity"=>$qtty,"item"=>$prod,"date"=>$date,"time"=>$time,"amounted"=>0,
                        "qtyde"=>0,"total"=>$tarif*$qtty,"comment"=>""]];

                        $data=[["med_type"=>"med","med_order_id"=>$oid,"med_u_p"=>$tarif,"med_quantity"=>$qtty,
                        "med_item"=>$prod,"med_id"=>$pid,"service"=>$service,"period"=>$period,"date"=>$date,
                        "status"=>$status,"insured"=>$insured,"user"=>$uid]];
                
                        $pcmi->updatepcmi_temp($id,'medicines',$da,$data);
                        // if ($insu == 'MUSA') {
                        //     $consult->updatepcmi_temp($id,'items','medicines',$data_veri,$prod);
                        // }
                    }
                }    
            }
        }
    }
    
?>
    