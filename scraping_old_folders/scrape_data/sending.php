<?php  
  $id = $_REQUEST['id'];
  $pack = 'ID='.$id;

$file = '.env';
file_put_contents($file, $pack);

$file2 = 'run.js';
file_put_contents($file2, $pack);
// // Check if Node.js is installed
// $node_version = shell_exec('node -v');

// if (!$node_version) {
//   echo "Node.js is not installed on this machine. Go to the Node.js website (https://nodejs.org) and download the Windows installer. Run the installer and follow the prompts to complete the installation.";
//   exit;
// }

// // Check if Puppeteer is installed
// $puppeteer_version = shell_exec('npm list puppeteer');

// if (strpos($puppeteer_version, 'puppeteer@') === false) {
//   // Install Puppeteer
//   echo "Puppeteer is not installed, installing now...\n";
//   shell_exec('npm install puppeteer');
// }

// // Run npm start
// echo "Running npm start...\n";
// $output = shell_exec('npm start');

// // // Output the result
// echo "<pre>$output</pre>";

// // // <?php
// // // Check if Chromium is installed
// // if (!isChromiumInstalled()) {
// //     // Chromium is not installed, download and install it
// //     downloadAndInstallChromium();
// // }

// // // Function to check if Chromium is installed
// // function isChromiumInstalled() {
// //     $output = null;
// //     $returnValue = null;
// //     // Use the "where" command to check if Chromium is in the PATH
// //     exec('where chrome', $output, $returnValue);
// //     return $returnValue === 0;
// // }

?>
