<?php

// $connect = new PDO("mysql:host=localhost;dbname=rapidb", "root", "raymond1");

if(isset($_POST["type"]))
{ 
 if($_POST["type"] == "category_data")
 {
  $query = "
  SELECT * FROM acts WHERE type='laboratoire' 
  ORDER BY act ASC
  ";
  $statement = $connect->prepare($query);
  $statement->execute();
  $data = $statement->fetchAll();
  foreach($data as $row)
  {
   $output[] = array(
    'id'  => $row["act_id"],
    'name'  => $row["act"]
   );
  }
  echo json_encode($output);
 }
}

?>