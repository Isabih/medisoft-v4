<div id="historyPopup" class="modal"
    style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">

    <div class="modal-content"
        style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
        <span class="close" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;"
            onclick="closePopup()">&times;</span>

        <div>
            <h4 class="text-primary">Rwanda Health Information Exchange - History Details</h4>
            <p class="text-warning"><strong>Note:</strong> This is a global patient history fetched from the
                Ministry of Health system (RHIE).</p>
            <hr>

            <!-- UPID Search Form -->
            <form id="upidForm" onsubmit="searchPatientHistory(event)" method="post">
                <label for="upidInput"><strong>Enter UPID:</strong></label>
                <input type="text" id="upidInput" name="upid" class="form-control" placeholder="Enter UPID..." required>
                <button type="submit" class="btn btn-primary mt-2" name="search">🔍 Search</button>
            </form>
            <button class="btn btn-warning" onclick="refreshPatientHistory()">🔄 Refresh Data</button>

        </div>

        <div id="historyContent">
            <p>Loading patient history...</p>
        </div>
    </div>
</div>

<script>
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

    // function fetchPatientHistory() {
    //     document.getElementById("historyContent").innerHTML = "<p>Loading patient history...</p>";

    //     fetch(`fetch_history.php?upid=${encodeURIComponent(upid)}`)
    //         .then(response => response.text())
    //         .then(data => {
    //             document.getElementById("historyContent").innerHTML = data;
    //             isHistoryLoaded = true; // Mark data as loaded
    //         })
    //         .catch(error => {
    //             document.getElementById("historyContent").innerHTML = `<p class="text-danger">Error fetching history: ${error}</p>`;
    //         });
    // }
    // Updated fetchPatientHistory to accept a dynamic UPID
function fetchPatientHistory(upid = null) {
    document.getElementById("historyContent").innerHTML = "<p>Loading patient history...</p>";

    // Use the provided UPID or fallback to the PHP-injected UPID
    const upidParam = upid || "<?php echo htmlspecialchars($upid, ENT_QUOTES, 'UTF-8'); ?>";

    fetch(`fetch_history.php?upid=${encodeURIComponent(upidParam)}`)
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

        fetch(`fetch_observations.php?encounter_id=${encodeURIComponent(encounterId)}`)
            .then(response => response.text())
            .then(data => {
                obsContainer.innerHTML = data;
            })
            .catch(error => {
                obsContainer.innerHTML = `<p class="text-danger">Error fetching observations: ${error}</p>`;
            });
    }

    function loadPage(page) {
        fetch(`fetch_history.php?upid=${encodeURIComponent(upid)}&page=${page}`)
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
</script>