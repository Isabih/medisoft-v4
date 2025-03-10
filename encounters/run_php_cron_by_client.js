const cron = require("node-cron");
const { exec } = require("child_process");
const path = require("path");
const os = require("os");
const mysql = require("mysql2");

// MySQL Connection Setup
const db = mysql.createConnection({
  host: "127.0.0.1", // Same as DB_HOST
  user: "root", // Same as DB_USER
  password: "raymond1", // Same as DB_PASS
  database: "gihogwe", // Same as DB_NAME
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

// Function to get the next available client ID and its encounters
function getNextClientEncounters(callback) {
  db.query(
    "SELECT e.client_id, e.encount_id FROM encounters e WHERE e.rhie_status = 2 ORDER BY e.time ASC LIMIT 10",
    (err, results) => {
      if (err) {
        console.error("Error fetching encounters:", err);
        callback(null, []);
        return;
      }

      if (results.length === 0) {
        console.log("No pending encounters found.");
        callback(null, []);
        return;
      }

      const encountersByClient = {};
      results.forEach(({ client_id, encount_id }) => {
        if (!encountersByClient[client_id]) {
          encountersByClient[client_id] = [];
        }
        encountersByClient[client_id].push(encount_id);
      });

      const clientID = Object.keys(encountersByClient)[0];
      const encounterIDs = encountersByClient[clientID];

      db.query("UPDATE encounters SET rhie_status = 3 WHERE client_id = ? AND rhie_status = 2", [clientID], (err) => {
        if (err) {
          console.error("Error updating encounter statuses:", err);
          callback(null, []);
        } else {
          callback(clientID, encounterIDs);
        }
      });
    }
  );
}

// Function to execute PHP scripts for each encounter separately
function executeScriptsWithClient(clientID, encounterIDs, files, callback) {
  if (!clientID || encounterIDs.length === 0) {
    console.log("No encounters available. Skipping execution.");
    callback();
    return;
  }

  const encounterID = encounterIDs.shift(); // Get the first encounter ID

  if (files.length === 0) {
    console.log(`All scripts executed for Encounter ${encounterID}.`);
    executeScriptsWithClient(clientID, encounterIDs, getPhpFilesToRun(), callback);
    return;
  }

  const filePath = files.shift();
  const phpCommand = os.platform() === "win32" ? "php.exe" : "php";
  console.log(`Executing: ${filePath} for Client ID: ${clientID}, Encounter ID: ${encounterID}`);

  exec(`${phpCommand} "${filePath}" ${clientID} ${encounterID}`, (error, stdout, stderr) => {
    if (error) {
      console.error(`Error running ${path.basename(filePath)}: ${error.message}`);
    } else if (stderr) {
      console.error(`Stderr for ${path.basename(filePath)}: ${stderr}`);
    } else {
      console.log(`Output for ${path.basename(filePath)}:\n${stdout}`);
    }

    // Recursively execute remaining scripts
    executeScriptsWithClient(clientID, encounterIDs, files, callback);
  });
}

// Function to return PHP files to execute
function getPhpFilesToRun() {
  return [
    "client_registry_uploader.php",
    "uploaderEncounterVital.php",
    "uploaderVitalObservation.php",
    "uploaderEncounterConsult.php",
    "uploaderDiagObservation.php",
    "uploaderPlaintObservation.php",
    "uploaderEncounterLabo.php",
    "uploaderExamObservation.php",
    "uploaderEncounterMed.php",
    "uploaderMedObservation.php",
    // Add other scripts if needed
  ].map((file) => path.join(process.cwd(), file));
}

// Function to mark a single encounter as completed
function markEncounterAsCompleted(encounterID) {
  db.query("UPDATE encounters SET rhie_status = 1 WHERE encount_id = ?", [encounterID], (err) => {
    if (err) {
      console.error("Error marking encounter as completed:", err);
    } else {
      console.log(`Encounter ID ${encounterID} marked as completed.`);
    }
  });
}

// Schedule the job to run every minute
cron.schedule("*/1 * * * *", () => {
  console.log("Running scheduled task...");

  checkInternetConnection((isConnected) => {
    if (!isConnected) {
      console.log("Skipping script execution due to no internet.");
      return;
    }

    getNextClientEncounters((clientID, encounterIDs) => {
      if (!clientID || encounterIDs.length === 0) return;

      executeScriptsWithClient(clientID, encounterIDs, getPhpFilesToRun(), () => {
        console.log(`All scripts for Client ${clientID} completed.`);
      });
    });
  });
});
