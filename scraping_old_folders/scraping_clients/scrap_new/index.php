<?php
// include('link.php');
// if (isset($_POST['insertrssb'])) {
// $date=$_POST['date'];
// $newDate = date("m/d/Y", strtotime($date));  
// $result = array();
// $med = "SELECT products.unit_price,products.description,stock.received  FROM products, stock WHERE products.prod_id=stock.prod_id AND stock.date='$date' ORDER BY stock_id DESC";
// $retvalmed = mysqli_query($link,$med);
// if(! $retvalmed ){ die('Could not get data: ' . mysqli_error($link)); } 
                        
//     while($rowmed = mysqli_fetch_assoc($retvalmed)){										 
//         $result[] = $rowmed;	 	
// 	}

    
// class Package {

// }

// class Env {

// }

// class Dep {
   
// }

// $dep = new Dep();
//    $dep->puppeteer = "^19.8.3";

// $env = new Env();
//    $env->start = "set DATE=".$newDate." && set MED=".json_encode($result)." && node index.js";
//    // $jenv = json_encode($env);

// $package = new Package();
//    $package->name = "scraping_clients";
//    $package->version = "1.0.0";
//    $package->description = "";
//    $package->main = "index.js";
//    $package->scripts = $env;
//    $package->keywords = [];
//    $package->author = "";
//    $package->license = "ISC";
//    $package->dependencies = $dep;
 
//  $json = json_encode($package,JSON_PRETTY_PRINT);
//  $file = 'package.json';
//  file_put_contents($file, $json);


// }

// $output = exec("npm start");
// exec("npm start");
// header('location: .../stockx.php');
// echo shell_exec("npm start $path_to_backup_file 2>&1");
echo shell_exec("npm start");
echo "Drugs sent to RSSB!!!!!!"


?>

