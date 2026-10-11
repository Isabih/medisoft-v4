let isHistoryLoaded = false; // Track if data is already loaded
const upid = "<?php echo htmlspecialchars($upid, ENT_QUOTES, 'UTF-8'); ?>"; // Securely pass PHP variable
function openPopup() {
  document.getElementById("historyPopup").style.display = "block"; // Show popup
  if (!isHistoryLoaded) {
    fetchPatientHistory();
  }
}
function closePopup() {
  document.getElementById("historyPopup").style.display = "none";
}
function openPopupNCDs() {
  document.getElementById("ncds_followup").style.display = "block"; // Show popup
  if (!isHistoryLoaded) {
    // fetchPatientHistory();
  }
}
function closePopupNCDs() {
  document.getElementById("ncds_followup").style.display = "none";
}
// Updated fetchPatientHistory to accept a dynamic UPID
function fetchPatientHistory(upid = null) {
  document.getElementById("historyContent").innerHTML = "<p>Loading patient history...</p>";
  // Use the provided UPID or fallback to the PHP-injected UPID
  const upidParam = upid || "<?php echo htmlspecialchars($upid, ENT_QUOTES, 'UTF-8'); ?>";
  fetch(`../app/rhie/fetch_history.php?upid=${encodeURIComponent(upidParam)}`)
    .then(response => response.text())
    .then(data => {
      document.getElementById("historyContent").innerHTML = data;
      isHistoryLoaded = true; // Mark data as loaded
    })
    .catch(error => {
      document.getElementById("historyContent").innerHTML = `<p class="text-danger">Error fetching history: ${error}</p>`;
    });
}
// Handle UPID Search Form Submission
function searchPatientHistory(event) {
  event.preventDefault(); // Prevent page reload
  const upid = document.getElementById("upidInput").value.trim();
  if (upid) {
    isHistoryLoaded = false; // Allow reload
    fetchPatientHistory(upid); // Fetch data for the new UPID
  }
}

function refreshPatientHistory() {
  isHistoryLoaded = false; // Allow reloading if user wants fresh data
  fetchPatientHistory();
}

function fetchObservations(encounterId) {
  const detailsRow = document.getElementById(`details-${encounterId}`);
  const obsContainer = document.getElementById(`obs-${encounterId}`);
  if (!obsContainer) {
    console.error(`Element not found: obs-${encounterId}`);
    return;
  }
  obsContainer.innerHTML = "Fetching observations...";
  detailsRow.style.display = "table-row"; // Show row before fetching
  fetch(`../app/rhie/fetch_observations.php?encounter_id=${encodeURIComponent(encounterId)}`)
    .then(response => response.text())
    .then(data => {
      obsContainer.innerHTML = data;
    })
    .catch(error => {
      obsContainer.innerHTML = `<p class="text-danger">Error fetching observations: ${error}</p>`;
    });
}
function loadPage(page) {
  fetch(`../app/rhie/fetch_history.php?upid=${encodeURIComponent(upid)}&page=${page}`)
    .then(response => response.text())
    .then(data => {
      document.getElementById("historyContent").innerHTML = data;
    })
    .catch(error => {
      console.error("Error fetching page:", error);
    });
}
// Handle UPID Search Form Submission
function searchPatientHistory(event) {
  event.preventDefault();
  const upid = document.getElementById("upidInput").value.trim();
  if (upid) {
    fetchPatientHistory(upid);
  }
}