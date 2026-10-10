<?php

// I. Identification / Identification

function hc()
{
  global $link;
  $address = mysqli_query($link, "SELECT *  FROM address ");
  if (!$address) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($rowaddress = mysqli_fetch_array($address, MYSQLI_ASSOC)) {
    $hc = $rowaddress['hc'];
    return $hc;
  }
}

function ds()
{
  global $link;
  $address = mysqli_query($link, "SELECT *  FROM address ");
  if (!$address) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($rowaddress = mysqli_fetch_array($address, MYSQLI_ASSOC)) {
    $ds = $rowaddress['district'];
    return $ds;
  }
}

function titulaire($incharge)
{
  global $link;
  $select_query = "SELECT * FROM users WHERE post='$incharge'";
  $select_query_run = mysqli_query($link, $select_query);
  if (!$select_query_run) {
    die('Error in the SELECT query' . mysqli_error($link));
  }
  while ($row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC)) {
    $user_id = $row['id'];
    $fullname = $row['fullname'];
    $post = $row['post'];
    $username = $row['username'];
    $password = $row['password'];
    $levels = $row['levels'];

    return $fullname;
  }
}

function count_cases1($mon,$sex, $sign, $age,$case){
  global $link;
  $tot=0;
  $sql=mysqli_query($link,"SELECT COUNT(DISTINCT diag_client.client_id) AS diag_id FROM diag_client,clients,orders WHERE orders.client_id=diag_client.client_id AND datediff(diag_client.date,age) $sign $age AND sex='$sex' AND diag_client.date LIKE '%$mon%' AND orders.cases=$case");
  while($row = mysqli_fetch_array($sql,MYSQLI_ASSOC))		
  {
    $q=$row['diag_id'];  
    $tot+=  $q;         
  }
  return $tot;
}

function count_cases($mon,$sex, $sign, $age,$table,$ind,$case){
  global $link;
  $tot=0;
  $sql=mysqli_query($link,"SELECT COUNT(DISTINCT $table.client_id) AS cases FROM clients,$table WHERE $table.client_id=clients.client_id AND datediff($table.date,age) $sign $age AND sex='$sex' AND $table.date LIKE '%$mon%' AND $table.$ind=$case");
  while($row = mysqli_fetch_array($sql,MYSQLI_ASSOC))		
  {
    $q=$row['cases'];  
    $tot+=  $q;         
  }
  return $tot;
}

function select_diagnosis($mon,$sex,$sign, $age,$diagno){
  global $link;
  if($sex==null){

    $sql=mysqli_query($link,"SELECT COUNT(diag_id) AS diag_id FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_id='$diagno' AND diag_client.date LIKE '%$mon%' AND datediff(diag_client.date,age) $sign $age");
  }else{

    $sql=mysqli_query($link,"SELECT COUNT(diag_id) AS diag_id FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_id='$diagno' AND diag_client.date LIKE '%$mon%' AND sex='$sex' AND datediff(diag_client.date,age) $sign $age");
  }
  while($row = mysqli_fetch_array($sql,MYSQLI_ASSOC))		
  {
    $q=$row['diag_id'];              
    return $q;
  }
}

function select_diagnosis_single($mon,$diagno,$service){
  global $link;
  $tot=0;
  $sql=mysqli_query($link,"SELECT COUNT(diagno) AS diag_id FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_type='$diagno' AND diag_client.date LIKE '%$mon%' AND type='$service'");
  while($row = mysqli_fetch_array($sql,MYSQLI_ASSOC))		
  {
    $q=$row['diag_id'];  
    $tot+=  $q;         
  }
  return $tot;
}

function select_diagnosis_gr_tot($mon,$diagno){
  global $link;
  $sql=mysqli_query($link,"SELECT COUNT(diag_id) AS diag_id FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_id='$diagno' AND diag_client.date LIKE '%$mon%'");
  while($row = mysqli_fetch_array($sql,MYSQLI_ASSOC))		
  {
    $q=$row['diag_id'];             
    return $q;
  }
}

function select_diagnosis_double($mon,$sex,$sign, $age,$sign2, $age2,$diagno){
  global $link;
  $sql=mysqli_query($link,"SELECT COUNT(diag_id) AS diag_id FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_id='$diagno' AND diag_client.date LIKE '%$mon%' AND sex='$sex' AND (datediff(diag_client.date,age) $sign $age AND datediff(diag_client.date,age) $sign2 $age2)");
  while($row = mysqli_fetch_array($sql,MYSQLI_ASSOC))		
  {
    $q=$row['diag_id'];             
    return $q;
  }
}

function select_diagnosis_tot_group($mon,$diagno){
  global $link;
  $sql=mysqli_query($link,"SELECT COUNT(diagno) AS diag_id FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_type='$diagno' AND diag_client.date LIKE '%$mon%'");
  while($row = mysqli_fetch_array($sql,MYSQLI_ASSOC))		
  {
    $q=$row['diag_id'];             
    return $q;
  }
}
// II. Outpatient Consultations / Consultations Externes



// XII. Finances (For financial year June every year)
function insurance_financial(){
  global $link;
  $financial = mysqli_query($link,"SELECT ");
}