const cron = require("node-cron");
const { exec } = require("child_process");
const path = require("path");
const os = require("os");
const mysql = require("mysql2");

// MySQL Connection Setup
const db = mysql.createConnection({
  host: "127.0.0.1",  // Same as DB_HOST
  user: "root",       // Same as DB_USER
  password: "raymond1",  // Same as DB_PASS
  database: "gihogwe"    // Same as DB_NAME
});

// Function to check internet connection
function checkInternetConnection(callback) {
  console.log("Checking internet connection...");
  const pingCommand = os.platform() === "win32" ? "ping -n 4 google.com" : "ping -c 4 google.com";

  exec(pingCommand, (error) => {
    if (error) {
      console.error("No internet connection. Skipping execution.");
      callback(false);
    } else {
      console.log("Internet connection available.");
      callback(true);
    }
  });
}

// Function to get internet speed (optional)
function getInternetSpeed(callback) {
  console.log("Checking internet speed...");
  exec("speedtest-cli --simple", (error, stdout) => {
    if (error) {
      console.error("Could not check internet speed:", error.message);
      callback(null);
    } else {
      const match = stdout.match(/Download:\s(\d+\.\d+)/);
      if (match) {
        const speedMbps = parseFloat(match[1]);
        console.log(`Internet speed: ${speedMbps} Mbps`);
        callback(speedMbps);
      } else {
        console.log("Could not determine internet speed.");
        callback(null);
      }
    }
  });
}

// Function to get the next available client ID
function getNextClientID(callback) {
  db.query("SELECT DISTINCT e.client_id FROM encounters e WHERE e.rhie_status = 2 LIMIT 1", (err, results) => {
    if (err) {
      console.error("Error fetching client ID:", err);
      callback(null);
      return;
    }

    if (results.length === 0) {
      console.log("No pending client IDs found.");
      callback(null);
      return;
    }

    const clientID = results[0].client_id;

    // Mark as "processing" to avoid duplicate execution
    db.query("UPDATE encounters SET rhie_status = 4 WHERE client_id = ?", [clientID], (err) => {
      if (err) {
        console.error("Error updating client ID status:", err);
        callback(null);
      } else {
        callback(clientID);
      }
    });
  });
}

// Function to mark client ID as completed
function markClientAsCompleted(clientID) {
  db.query("UPDATE encounters SET rhie_status = 1 WHERE client_id = ?", [clientID], (err) => {
    if (err) {
      console.error("Error marking client ID as completed:", err);
    } else {
      console.log(`Client ID ${clientID} marked as completed.`);
    }
  });
}

// Function to execute PHP scripts in sequence with client ID
function executeScriptsWithClientID(clientID, files, callback) {
  if (!clientID) {
    console.log("No client ID available. Skipping execution.");
    callback();
    return;
  }

  if (files.length === 0) {
    console.log("All scripts executed.");
    markClientAsCompleted(clientID); // Mark client as completed
    callback();
    return;
  }

  const filePath = files.shift();
  const phpCommand = os.platform() === "win32" ? "php.exe" : "php";
  console.log(`Executing: ${filePath} with Client ID: ${clientID}`);

  exec(`${phpCommand} "${filePath}" ${clientID}`, (error, stdout, stderr) => {
    if (error) {
      console.error(`Error running ${path.basename(filePath)}: ${error.message}`);
    } else if (stderr) {
      console.error(`Stderr for ${path.basename(filePath)}: ${stderr}`);
    } else {
      console.log(`Output for ${path.basename(filePath)}:\n${stdout}`);
    }
    executeScriptsWithClientID(clientID, files, callback);
  });
}

// Schedule the job to run every minute
cron.schedule("*/1 * * * *", () => {
  console.log("Running scheduled task...");

  // Step 1: Check internet connection
  checkInternetConnection((isConnected) => {
    if (!isConnected) {
      console.log("Skipping script execution due to no internet.");
      return;
    }

    // Step 2: Check internet speed (optional)
    getInternetSpeed((speed) => {
      if (speed !== null) {
        console.log(`Proceeding with script execution (Speed: ${speed} Mbps)...`);
      }

      // Step 3: Get the next client ID
      getNextClientID((clientID) => {
        if (!clientID) return;

        const phpFilesToRun = [
          "uploaderEncounterConsult.php",
          "uploaderDiagObservation.php",
          "uploaderPlaintObservation.php",
          "uploaderEncounterVital.php",
          "uploaderVitalObservation.php"
        ].map((file) => path.join(process.cwd(), file));

        // Step 4: Execute scripts for the client
        executeScriptsWithClientID(clientID, [...phpFilesToRun], () => {
          console.log("All scripts for client executed.");
        });
      });
    });
  });
});
