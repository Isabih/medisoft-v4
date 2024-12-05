const cron = require('node-cron');
const { exec } = require('child_process');
const path = require('path');

// Get the current working directory
const currentDir = process.cwd();

// Specify only the PHP files you want to run
const phpFilesToRun = [
    'create_encounters.php',
    'getClientBundle.php',
    'uploaderObservation.php',
    'uploaderMedications.php',
    'uploaderServiceRequest.php'
].map(file => path.join(currentDir, file)); // Get full paths of the specified files

console.log('PHP files to execute:', phpFilesToRun);

// Function to check internet connection
function checkInternetConnection(callback) {
    console.log('Checking internet connection...');
    exec('ping -c 1 google.com', (error, stdout, stderr) => {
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

// Schedule the PHP scripts to run every 5 minutes
cron.schedule('*/5 * * * *', () => {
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
            
            // Loop through each specified PHP file and execute it
            phpFilesToRun.forEach((filePath) => {
                console.log(`Executing: ${filePath}`);
                
                exec(`php ${filePath}`, (error, stdout, stderr) => {
                    if (error) {
                        console.error(`Error running ${path.basename(filePath)}: ${error.message}`);
                        return;
                    }
                    if (stderr) {
                        console.error(`Stderr for ${path.basename(filePath)}: ${stderr}`);
                        return;
                    }
                    console.log(`Output for ${path.basename(filePath)}:\n${stdout}`);
                });
            });
        });
    });
});
