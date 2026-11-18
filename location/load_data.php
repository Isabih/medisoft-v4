<?php

$connect = new PDO("mysql:host=localhost;dbname=rapidb", "root", "raymond1");

if(isset($_POST["type"]))
{ 
 if($_POST["type"] == "location_data")
 {
  $query = "
  SELECT DISTINCT district,distrcode FROM sector 
  ORDER BY district ASC
  ";
  $statement = $connect->prepare($query);
  $statement->execute();
  $data = $statement->fetchAll();
  foreach($data as $row)
  {
   $output[] = array(
    'id'  => $row["distrcode"],
    'name'  => $row["district"]
   );
  }
  echo json_encode($output);
 }
//  elseif($_POST["type"] == "location_data")
 else
 {
  $query = "
  SELECT DISTINCT * FROM sector 
  WHERE distrcode = '".$_POST["location_id"]."' 
  ORDER BY section ASC
  ";
  $statement = $connect->prepare($query);
  $statement->execute();
  $data = $statement->fetchAll();
  foreach($data as $row)
  {
   $output[] = array(
    'id'  => $row["sector_code"],
    'name'  => $row["section"]
   );
  }
  echo json_encode($output);
 }
//  else{}
}

?>