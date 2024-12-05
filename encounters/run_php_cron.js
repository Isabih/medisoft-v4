const cron = require('node-cron');
const { exec } = require('child_process');
const path = require('path');

// Get the current working directory
const currentDir = process.cwd();

// Specify only the PHP files you want to run
const phpFilesToRun = [
    'create_encounters.php',
    'getClientBundle.php',
    'uploaderObservation.php'
    'uploaderMedications.php',
    'uploaderObservation.php',
    'uploaderServiceRequest.php'


].map(file => path.join(currentDir, file)); // Get full paths of the specified files

console.log('PHP files to execute:', phpFilesToRun);

// Schedule the PHP scripts to run every 5 minutes
cron.schedule('*/5 * * * *', () => {
    console.log('Running scheduled PHP scripts...');
    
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

// npm install node-cron
// node run_php_cron.js
