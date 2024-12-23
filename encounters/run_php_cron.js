// install node 
// sudo apt install git
//sudo apt install curl
//curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
//sudo apt-get install -y nodejs
//run this runner
//npm install node-cron
//node run_php_cron.js

const cron = require('node-cron');
const { exec } = require('child_process');
const path = require('path');

// Get the current working directory
const currentDir = process.cwd();

// Specify only the PHP files to run, ensuring execution order for the first two
const phpFilesToRun = [
    'getClientBundle.php',          // First script
    'create_encounters.php',        // Second script
    'uploaderObservation.php',      // Others can follow in any order
    'uploaderMedications.php',
    'uploaderServiceRequest.php',
    'uploaderAmburance.php',
    'uploaderHospital.php',
    'uploaderObservation.php',
    'uploaderTransfer.php',
    'uploaderConsomable.php',
    'uploaderActs.php',
].map(file => path.join(currentDir, file)); // Get full paths of the specified files

console.log('PHP files to execute:', phpFilesToRun);

// Function to check internet connection
function checkInternetConnection(callback) {
    console.log('Checking internet connection...');
    exec('ping -c 4 google.com', (error, stdout, stderr) => {
        if (error) {
            console.error('No internet connection. Skipping execution.');
            callback(false);
        } else {
            console.log('Internet connection available.');
            callback(true);
        }
    });
}

// Function to get internet speed
function getInternetSpeed(callback) {
    console.log('Checking internet speed...');
    exec('speedtest-cli --simple', (error, stdout, stderr) => {
        if (error) {
            console.error('Could not check internet speed:', error.message);
            callback(null);
        } else {
            const match = stdout.match(/Download:\s(\d+\.\d+)/); // Extract download speed
            if (match) {
                const speedMbps = parseFloat(match[1]);
                console.log(`Internet speed: ${speedMbps} Mbps`);
                callback(speedMbps);
            } else {
                console.log('Could not determine internet speed.');
                callback(null);
            }
        }
    });
}

// Function to execute PHP scripts in sequence
function executeScriptsInOrder(files, callback) {
    if (files.length === 0) {
        console.log('All scripts executed.');
        callback();
        return;
    }

    const filePath = files.shift(); // Get the first file from the list
    console.log(`Executing: ${filePath}`);
    exec(`php ${filePath}`, (error, stdout, stderr) => {
        if (error) {
            console.error(`Error running ${path.basename(filePath)}: ${error.message}`);
        } else if (stderr) {
            console.error(`Stderr for ${path.basename(filePath)}: ${stderr}`);
        } else {
            console.log(`Output for ${path.basename(filePath)}:\n${stdout}`);
        }
        executeScriptsInOrder(files, callback); // Execute the next script
    });
}

// Schedule the PHP scripts to run every 5 minutes
cron.schedule('*/1 * * * *', () => {
    console.log('Running scheduled task...');
    
    // Check internet connection
    checkInternetConnection((isConnected) => {
        if (!isConnected) {
            console.log('Skipping script execution due to no internet.');
            return;
        }
        
        // Check internet speed (optional)
        getInternetSpeed((speed) => {
            if (speed !== null) {
                console.log(`Proceeding with script execution (Speed: ${speed} Mbps)...`);
            }
            
            // Execute PHP scripts in order
            executeScriptsInOrder([...phpFilesToRun], () => {
                console.log('All specified scripts executed.');
            });
        });
    });
});
