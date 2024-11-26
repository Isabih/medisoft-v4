<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    echo'<html><head>
    <meta http-equiv="refresh" content="" ></head>
    </html>';
    
    include '../link.php';
    require('consult.class.php');
    $start=microtime(true);
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR. 'pcmi_client.json';
    $i=0;
    $k=0;
    
    $data = array(); 
    // if(file_exists($cashFile))
    // {
    //     $fh = fopen($cashFile, 'r');
    //     $file_created_time = strtotime(date("H:i:s",filemtime($cashFile)));
    //     $current_time = strtotime(date("H:i:s"));
    //     $interval = abs($current_time - $file_created_time);
    //     $minutes = round($interval / 2);
        
    //     if($minutes>1)
    //     {
    //         fclose($fh); 
    //         unlink($cashFile);
    //     }
    //     else
    //     {
    //         echo file_get_contents("../../database/pcmi_clients.json");
    //     }
    // }

    
    $clt = json_decode(file_get_contents('../../database/pcmi_client.json'));
    foreach($clt as $pcmi){
        
        $time = date('Y-m-d H:i:s');
        echo $code=$pcmi->client_id;
        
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
                        
                        $pcmi = new Consult('../../database/pcmi_clients.json');
                        $data1=["pcmid"=>$name_pcmi,"value"=>$value_pcmi,"comment"=>$comment_pcmi,"date"=>$da,"user"=>$user_id_pcmi];
                        $data=[$name_pcmi=>[$data1]];
                        $pcmi->updatepcmi_temp($code,'pcmi_white',$da,$data);
                    }
                }
            }
        }
    }      

