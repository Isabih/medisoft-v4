<?php
    error_reporting(1|0);
    include('../link.php');
    // ========Mustapha code================
    require('../pcmi/pcmi.class.php'); 
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR.'pcmi.json';
    $data = array(); 
    //======================================
    session_start();
    if(isset($_REQUEST['value']))
    {
      $value=$_REQUEST['value'];
      $client=$_REQUEST['client'];
      $name=$_REQUEST['name'];
      $jname=$_REQUEST['name'];
      $comment=$_REQUEST['comment'];
      $type=$_REQUEST['type'];
      $action=$_REQUEST['action'];
      $date=$_REQUEST['date'];
      $date=date('Y-m-d',strtotime($date));
      $period=date('F-m',strtotime($date));
      $user_id=$_SESSION['user_id'];
      // $comment=$_REQUEST['comment'];
      
      if($type=='text' || $type=='textarea' || $type=='date' || $type=='select-one'){
        $jname='pcmi'.$_REQUEST['name'];
        $js_name=$_REQUEST['name'];
        if($comment=='true'){
          
          $qry=mysqli_query($link,"SELECT * FROM evaluations WHERE client_id=$client AND pcmid=$name AND date='$date' AND user_id=$user_id");
          if(!$qry){ die('Could Not Get Data:11 '.mysqli_error($link)); }
          if($qry_ret=mysqli_num_rows($qry)>0){
            $que=mysqli_query($link,"UPDATE evaluations SET comment='$value' WHERE client_id=$client AND pcmid=$name AND date='$date' AND user_id=$user_id");
            if(!$que){ die('Could Not UPDATE Data: '.mysqli_error($link)); }
          }else{            
            $maxa=0;
            $query=mysqli_query($link,"INSERT INTO evaluations (client_id,page,pcmid,value,comment,date,user_id)VALUES($client,$maxa,$name,Null,'$value','$date',$user_id)");
            if(!$query){ die('Could Not Insert Data:311 '.mysqli_error($link));}
            if($query){echo 'Yeah Man !';}                          
          }
        }else{
          $qry=mysqli_query($link,"SELECT * FROM evaluations WHERE client_id=$client AND pcmid=$name AND date='$date'AND user_id=$user_id");
          if(!$qry){ die('Could Not Get Data:2 '.mysqli_error($link)); }
          if($qry_ret=mysqli_num_rows($qry)>0){
            $que=mysqli_query($link,"UPDATE evaluations SET value=$value  WHERE client_id=$client AND pcmid=$name AND date='$date' AND user_id=$user_id");
            if(!$que){ die('Could Not UPDATE Data: 2'.mysqli_error($link)); }
          }else{            
            $mabxa=0;
            $query=mysqli_query($link,"INSERT INTO evaluations (client_id,page,pcmid,value,comment,date,user_id)VALUES($client,$mabxa,$name,$value,'','$date',$user_id)");
            if(!$query){ die('Could Not Insert Data:322 '.mysqli_error($link));}
            if($query){echo 'Yeah Man !';}                
          }    
        }
        //=================================================
        // Mustapha code ibifasha JSON :
        //=================================================
        if(file_exists($cashFile))
        {
          $pcmi = new Pcmi('../../database/pcmi.json');
          
          $time = date('Y-m-d H:i:s'); 
          $today=date('Y-m-d');
          $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>1,"verified"=>1,"done"=>0,"served"=>1,"voucher_no"=>$vn,"From"=>"PCMI"]];
          
          $data1=["pcmid"=>$js_name,"value"=>$value,"comment"=>$comment,"date"=>$date,"time"=>$time,"user"=>$user_id,"status"=>""];
          $data=[$jname=>[$data1]];
          
            $pcmi->updatepcmi($client,'items',$data,$js_name,$jname,$date);
            // $pcmi->updatepcmi($client,'items',$data,$js_name,$jname); 
          
          $pcmi->updateinfo($client,'items',$info,1,$time,$date,1,1,$period,$vn,$today);
          
        }
        //=========================================
        // Mustapha code bigarukiraha
        //=========================================
      }else{
        $js_name=$value;
        if($action=='true'){
          $qry=mysqli_query($link,"SELECT * FROM evaluations WHERE client_id=$client AND pcmid=$value AND date='$date' AND user_id=$user_id");
          if(!$qry){ die('Could Not Get Data:3 '.mysqli_error($link)); }
          if($qry_ret=mysqli_num_rows($qry)>0)
          {}
          else{            
            $mabxa=0;
            $query=mysqli_query($link,"INSERT INTO evaluations (client_id,page,pcmid,value,comment,date,user_id)VALUES($client,$mabxa,$value,Null,'','$date',$user_id)");
            if(!$query){ die('Could Not Insert Data:324 '.mysqli_error($link));}
            if($query){echo 'Yeah Man !';}             
          }
          //================================================= 
          // Mustapha code ibifasha JSON :
          //=================================================
          if(file_exists($cashFile))
          {
            $pcmi = new Pcmi('../../database/pcmi.json');
            
            $time = date('Y-m-d H:i:s'); 
            $today=date('Y-m-d');
            $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>1,"verified"=>1,"done"=>0,"served"=>1,"voucher_no"=>$vn,"From"=>"PCMI"]];
            
            $data1=["pcmid"=>$value,"value"=>$value,"comment"=>$comment,"date"=>$date,"time"=>$time,"user"=>$user_id,"status"=>""];
            $data=[$jname=>[$data1]];
            
            $pcmi->updatepcmi($client,'items',$data,$js_name,$jname,$date);
            
            $pcmi->updateinfo($client,'items',$info,1,$time,$date,1,1,$period,$vn,$today);
            
          }
          //=========================================
          // Mustapha code bigarukiraha
          //=========================================
        }else{
          $que=mysqli_query($link,"DELETE FROM evaluations WHERE client_id=$client AND pcmid=$value AND date='$date' AND user_id=$user_id");
          if(!$que){ die('Could Not Delete Data: '.mysqli_error($link)); }
          
          if(file_exists($cashFile))
          {
            $pcmi = new Pcmi('../../database/pcmi.json');
            
            $time = date('Y-m-d H:i:s'); 
            $today=date('Y-m-d');
            $info=[["time"=>$time,"day"=>$today,"period"=>$period,"checked"=>1,"verified"=>1,"done"=>0,"served"=>1,"voucher_no"=>$vn,"From"=>"PCMI"]];
            
            $data1=["pcmid"=>$js_name,"value"=>$value,"comment"=>$comment,"date"=>$date,"time"=>$time,"user"=>$user_id];
            $data=[$jname=>[$data1]];
            
            $pcmi->deletepcmi($client,'items',$data,$name,$js_name);
            
          }
        }
      }
    } 
?>