<?php
$id = $_REQUEST['id'];
$age = $_REQUEST['age'];
$name = $_REQUEST['name'];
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
    ID=" . $id . " 
    AGE=" . $age . " 
    NAME=" . $name . " 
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

    $file = '../scraping_clients/.env';
    file_put_contents($file, $env);
    
    $file2 = 'run.js';
    file_put_contents($file2, $env);
?>

