<?php
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    echo'<html><head>
    <meta http-equiv="refresh" content="" ></head>
        <h2 style="margin: 40px;"> 
            Ugiye Kwongera ummubare waba Client muri Json 
            <i style="color:red">nukanda Refresh</i>
        </h2>
    </html>';
    require 'report.class.php';
    include '../../link.php';

    $clt = json_decode(file_get_contents('../../database/register.json'));
    foreach($clt as $pcmi){
            
        $time = date('Y-m-d H:i:s');
        $code=$pcmi->client_id;
        $clt = new Reports('../../../database/register.json');

        ///////////PCMI////////////
    
        foreach($eval as $pc):
    
            $client_pcmi= $pc->client_id;
            $name_pcmi= $pc->pcmid;
            $value_pcmi= $pc->value;
            $comment_pcmi= $pc->comment;
            $da= $pc->date;
            $user_id_pcmi= $pc->user;
    
            if($client_pcmi==$code){
    
                $data1=["pcmid"=>$name_pcmi,"value"=>$value_pcmi,"comment"=>$comment_pcmi,
                "date"=>$da,"user"=>$user_id_pcmi];
                $data=['pcmi'.$name_pcmi=>[$data1]];
                $user=[["nuser_id"=>$user_id_pcmi,"date"=>$da,]];
                $clt->updatepcmi_temp($client_pcmi,'pcmi_white',$da,$data); 
                $clt->updatepcmi_temp($client_pcmi,'users',$da,$user);
    
            }
        endforeach;
    }
