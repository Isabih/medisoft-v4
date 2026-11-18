<?php
if (isset($_REQUEST['username']) && isset($_REQUEST['password'])) {
  $username = $_REQUEST['username'];
  $password = $_REQUEST['password'];

  $pack = '
      PHONE=' . $username . '
      PASSWORD=' . $password . '
      ';

  $file = '.env_login';
  file_put_contents($file, $pack);
}

if (isset($_REQUEST['idx'])) {
  $id = $_REQUEST['idx'];
  $pack = 'ID=' . $id;

  $file = '.env_data';
  file_put_contents($file, $pack);
}

if (isset($_REQUEST['age']) && isset($_REQUEST['name'])) {
  $cid = $_REQUEST['client_id'];
  $id = $_REQUEST['id'];
  $age = $_REQUEST['age'];
  $name = $_REQUEST['name'];
  $telephone = $_REQUEST['telephone'];
  $date = $_REQUEST['date'];
  $nurse = $_REQUEST['nurse'];
  $diag = $_REQUEST['diag'];
  $med = $_REQUEST['med'];
  $conso = $_REQUEST['conso'];
  $lab = $_REQUEST['lab'];
  $act = $_REQUEST['act'];
  $consu = $_REQUEST['consu'];
  $ref = $_REQUEST['ref'];
  $hosp = $_REQUEST['hosp'];
  $amb = $_REQUEST['amb'];
  // echo $id.'--'.$age.'--'.$name.'--'.$date.'--'.$nurse.'--'.$diag.'--'.$med.'--'.$lab.'--'.$act.'--'.$conso.'--'.$consu.'--'.$ref.'--'.$hosp.'--'.$amb;

  $env = "
        CID=" . $cid . "
        ID=" . $id . " 
        AGE=" . $age . " 
        CNAME=" . $name . " 
        TELEPHONE=" . $telephone . " 
        DATE=" . $date . " 
        NURSE=" . $nurse . " 
        MED=" . $med . " 
        DIAG=" . $diag . " 
        CONSU=" . $consu . " 
        LAB=" . $lab . " 
        ACT=" . $act . " 
        CONSO=" . $conso . " 
        REF=" . $ref . " 
        HOSP=" . $hosp . " 
        AMB=" . $amb . "";

  $file = '.env_rssb';
  file_put_contents($file, $env);
}
