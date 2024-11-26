<?php
// $file_path = 'diags.json';
// $update_interval = 60;
// $last_modified = filemtime($file_path);

// // while (true) {
//   // Wait for the specified interval
//   sleep($update_interval);
echo 'hello';  
//   if (filemtime($file_path) > $last_modified) {
//     // File has been updated, save the new modification time
//     $last_modified = filemtime($file_path);        
    $op = shell_exec('npm start');
    // exec('npm start');
    echo $op;
  // }
// }
