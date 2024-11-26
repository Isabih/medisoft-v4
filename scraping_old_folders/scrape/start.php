<?php
  
  $id = $_REQUEST['id'];
// echo $id;


 $pack = '{
  "name": "scrape",
  "version": "1.0.0",
  "description": "",
  "main": "index.js",
  "scripts": {
    "start": "set ID='.$id.' && node index.js"
  },
  "keywords": [],
  "author": "",
  "license": "ISC",
  "dependencies": {
    "puppeteer": "^19.8.0"
  }
}';

$file = 'package.json';
file_put_contents($file, $pack);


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

// // // Function to download and install Chromium
// // function downloadAndInstallChromium() {
// //     // Set the URL of the Chromium download
// //     $url = 'https://www.chromium.org/getting-involved/download-chromium';
// //     // Set the path for the downloaded installer file
// //     $installerPath = 'chromium_installer.exe';
// //     // Download the installer file
// //     file_put_contents($installerPath, file_get_contents($url));
// //     // Run the installer silently
// //     shell_exec($installerPath . ' /silent');
// // }




$output = exec("npm start");
echo "Output: " . $output;





// // Execute the "npm start" command
// $output = [];
// putenv('MY_ENV_VARIABLE=123');
// exec('npm start', $output,$a);

// // Print the output of the command
// // echo implode("\n", $output);
// // print_r($output);
// if($a==1){
//   // exec('npm start', $output,$a);
//   $resp = 'error';
// }

// if($a==0){
//   $resp = $output[4];
// }
// // echo '<br>'.$a;
// echo $resp;
?>
