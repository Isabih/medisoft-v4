<?php
    error_reporting(1|0);
    include('../link.php');
    // ========Mustapha code================
    require('../pcmi/pcmi.class.php');
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR.'pcmi-red.json'; 
    $data = array(); 
    //======================================
    session_start();
    if(isset($_REQUEST['value']))
    {
      $value=$_REQUEST['value']; 
      $client=$_REQUEST['client'];
      $name=$_REQUEST['name'];
      $comment=$_REQUEST['comment'];
      $type=$_REQUEST['type'];
      $action=$_REQUEST['action'];
      $da=$_REQUEST['date'];
      $date=date('Y-m-d',strtotime($da));
      $period=date('F-m',strtotime($da));
      $user_id=$_SESSION['user_id'];
      // $comment=$_REQUEST['comment'];
      $clt = json_decode(file_get_contents('../../database/pcmi-red.json'));

      if($type=='text' || $type=='textarea' || $type=='date' || $type=='select-one')
      {
        $jname='red'.$_REQUEST['name'];
        $js_name=$_REQUEST['name'];
        if($comment=='true'){
          $qry=mysqli_query($link,"SELECT * FROM evaluations_red WHERE client_id=$client AND pcmid=$name AND date='$date' AND user_id=$user_id");
          if(!$qry){ die('Could Not Get Data:1a '.mysqli_error($link)); }
          if($qry_ret=mysqli_num_rows($qry)>0){
            $que=mysqli_query($link,"UPDATE evaluations_red SET comment='$value' WHERE client_id=$client AND pcmid=$name AND date='$date' AND user_id=$user_id");
            if(!$que){ die('Could Not UPDATE Data: '.mysqli_error($link)); }
          }else{
            $qry=mysqli_query($link,"SELECT MAX(page) AS maxpage FROM evaluations_red");
            if(!$qry){ die('Could Not Get Data:1b '.mysqli_error($link)); }
            while($row=mysqli_fetch_array($qry,MYSQLI_ASSOC)){
              $max=$row['maxpage'];
              $qery=mysqli_query($link,"SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_red WHERE page=$max");
              if(!$qery){ die('Could Not Get Data:1c '.mysqli_error($link)); }
              while($rowq=mysqli_fetch_array($qery,MYSQLI_ASSOC)){
                $pages=$rowq['pages'];
                if($pages <= 4){
                  $query=mysqli_query($link,"INSERT INTO evaluations_red (client_id,page,pcmid,value,comment,date,user_id)VALUES($client,$max,$name,Null,'$value','$date',$user_id)");
                  if(!$query){ die('Could Not Insert Data:1 '.mysqli_error($link));}
                  if($query){echo 'Yeah Man !';}
                }else{
                  $maxa=$max+1;
                  $query=mysqli_query($link,"INSERT INTO evaluations_red (client_id,page,pcmid,value,comment,date,user_id)VALUES($client,$maxa,$value,Null,'','$date',$user_id)");
                  if(!$query){ die('Could Not Insert Data:3 '.mysqli_error($link));}
                  if($query){echo 'Yeah Man !';}
                }
              }
            }          
          }
        }else{
          $qry=mysqli_query($link,"SELECT * FROM evaluations_red WHERE client_id=$client AND pcmid=$name AND date='$date'AND user_id=$user_id");
          if(!$qry){ die('Could Not Get Data:2 '.mysqli_error($link)); }
          if($qry_ret=mysqli_num_rows($qry)>0){
            $que=mysqli_query($link,"UPDATE evaluations_red SET value=$value  WHERE client_id=$client AND pcmid=$name AND date='$date' AND user_id=$user_id");
            if(!$que){ die('Could Not UPDATE Data: 2'.mysqli_error($link)); }
          }else{
            $qrey=mysqli_query($link,"SELECT MAX(page) AS maxpage FROM evaluations_red");
            if(!$qrey){ die('Could Not Get Data:1d '.mysqli_error($link)); }
            while($rowf=mysqli_fetch_array($qrey,MYSQLI_ASSOC)){
              $mabx=$rowf['maxpage'];
              if($mabx==NULL){ $mabx=1; }
              $qeryb=mysqli_query($link,"SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_red WHERE page=$mabx");
              if(!$qeryb){ die('Could Not Get Data:1e '.mysqli_error($link)); }
              while($rowq=mysqli_fetch_array($qeryb,MYSQLI_ASSOC)){
                $pagesb=$rowq['pages'];
                if($pagesb <= 4){
                  $query=mysqli_query($link,"INSERT INTO evaluations_red (client_id,page,pcmid,value,comment,date,user_id)VALUES($client,$mabx,$name,$value,'','$date',$user_id)");
                  if(!$query){ die('Could Not Insert Data:2 '.mysqli_error($link));}
                  if($query){echo 'Yeah Man !';}  
                }else{
                  $mabxa=$mabx+1;
                  $query=mysqli_query($link,"INSERT INTO evaluations_red (client_id,page,pcmid,value,comment,date,user_id)VALUES($client,$mabxa,$value,Null,'','$date',$user_id)");
                  if(!$query){ die('Could Not Insert Data:3 '.mysqli_error($link));}
                  if($query){echo 'Yeah Man !';}
                }
              }
            }
          }     
        }
        //=================================================
        // Mustapha code ibifasha JSON :
        //=================================================
        if(file_exists($cashFile))
          {
            $pcmi = new Pcmi('../../database/pcmi-red.json');
            if($action=='true'){
              $namee=$value;
            }elseif($comment=='true'){
              $namee=$name;
            }else{
              $namee=$value;
            }
            foreach($clt as $agee){
              if($agee->client_id == $client ){

                $age=$agee->age;
              }
            }
            $time = date('Y-m-d H:i:s'); 
            $today=date('Y-m-d');
            $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>1,"verified"=>1,"done"=>0,"served"=>1,"From"=>"RED","voucher_no"=>$vn]];
            
            $data1=["pcmid"=>$name,"value"=>$value,"comment"=>$comment,"date"=>$date,"time"=>$time,"user"=>$user_id,"status"=>""];
            $data=[$jname=>[$data1]];
            
            $pcmi->update_pcmi_red($client,'items',$data,$js_name,$jname,$date);
            
            $pcmi->updateinfo($client,'items',$info,1,$time,$date,1,1,$period,$vn,$today,$age);
            
          }
        //=========================================
        // Mustapha code bigarukiraha
        //=========================================
          
      }else{
        $js_name=$value;
        $jname='red'.$js_name;

        if($action=='true'){
          $qry=mysqli_query($link,"SELECT * FROM evaluations_red WHERE client_id=$client AND pcmid=$value AND date='$date' AND user_id=$user_id");
          if(!$qry){ die('Could Not Get Data:3 '.mysqli_error($link)); }
          if($qry_ret=mysqli_num_rows($qry)>0)
          {}
          else{
            $qrey=mysqli_query($link,"SELECT MAX(page) AS maxpage FROM evaluations_red");
            if(!$qrey){ die('Could Not Get Data:1f '.mysqli_error($link)); }
            while($rowf=mysqli_fetch_array($qrey,MYSQLI_ASSOC)){
              $mabx=$rowf['maxpage'];
              if($mabx==NULL){ $mabx=1; }
              $qeryb=mysqli_query($link,"SELECT COUNT(DISTINCT client_id) AS pages FROM evaluations_red WHERE page=$mabx");
              if(!$qeryb){ die('Could Not Get Data:1g '.mysqli_error($link)); }
              while($rowq=mysqli_fetch_array($qeryb,MYSQLI_ASSOC)){
                $pagesb=$rowq['pages'];
                if($pagesb <= 4){
                  $query=mysqli_query($link,"INSERT INTO evaluations_red (client_id,page,pcmid,value,comment,date,user_id)VALUES($client,$mabx,$value,Null,'','$date',$user_id)");
                  if(!$query){ die('Could Not Insert Data:3 '.mysqli_error($link));}
                  if($query){echo 'Yeah Man !';}
                }else{
                  $mabxa=$mabx+1;
                  $query=mysqli_query($link,"INSERT INTO evaluations_red (client_id,page,pcmid,value,comment,date,user_id)VALUES($client,$mabxa,$value,Null,'','$date',$user_id)");
                  if(!$query){ die('Could Not Insert Data:3 '.mysqli_error($link));}
                  if($query){echo 'Yeah Man !';}
                }
              }
            }
          }
          //=================================================
          // Mustapha code ibifasha JSON : 
          //=================================================
          if(file_exists($cashFile))
          {
            $pcmi = new Pcmi('../../database/pcmi-red.json');
            
            foreach($clt as $agee){
              if($agee->client_id == $client ){

                $age=$agee->age;
              }
            }

            $time = date('Y-m-d H:i:s'); 
            $today=date('Y-m-d');
            $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>1,"verified"=>1,"done"=>0,"served"=>1,"voucher_no"=>$vn,"From"=>"RED"]];
            
            $data1=["pcmid"=>$js_name,"value"=>$value,"comment"=>$comment,"date"=>$date,"time"=>$time,"user"=>$user_id,"status"=>""];
            $data=[$jname=>[$data1]];
            
            $pcmi->update_pcmi_red($client,'items',$data,$js_name,$jname,$date);
            
            $pcmi->updateinfo($client,'items',$info,1,$time,$date,1,1,$period,$vn,$today,$age);
            
          }
          //=========================================
          // Mustapha code bigarukiraha
          //=========================================

        }else{
          $que=mysqli_query($link,"DELETE FROM evaluations_red WHERE client_id=$client AND pcmid=$value AND date='$date' AND user_id=$user_id");
          if(!$que){ die('Could Not Delete Data: '.mysqli_error($link)); }

          //=================================================
          // Mustapha code ibifasha JSON :
          //================================================
          if(file_exists($cashFile))
          {
            $pcmi = new Pcmi('../../database/pcmi-red.json');
            
            $time = date('Y-m-d H:i:s'); 
            $today=date('Y-m-d');
            $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>1,"verified"=>1,"done"=>0,"served"=>1,"voucher_no"=>$vn,"From"=>"PCMI"]];
            
            $data1=["pcmid"=>$js_name,"value"=>$value,"comment"=>$comment,"date"=>$date,"time"=>$time,"user"=>$user_id];
            $data=[$jname=>[$data1]];

            $pcmi->delete_pcmi_red($client,'items',$jname,$js_name);
            
          }
          //=========================================
          // Mustapha code bigarukiraha
          //=========================================
        }
      }
    }
  ?>

