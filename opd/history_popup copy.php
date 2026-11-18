<div id="historyPopup" class="modal"
     style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
    
    <div class="modal-content"
         style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
        <span class="close"
              style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;"
              onclick="closePopup()">&times;</span>

        <div>
            <h4 class="text-primary">Rwanda Health Information Exchange - History Details</h4>
            <p class="text-warning"><strong>Note:</strong> This is a global patient history fetched from the
                Ministry of Health system (RHIE).</p>
            <hr>
            <button class="btn btn-warning" onclick="refreshPatientHistory()">🔄 Refresh Data</button>

        </div>

        <div id="historyContent">
            
            <p>Loading patient history...</p>
        </div>
    </div>
</div>

<script>
    function openPopup(upid) {
        document.getElementById("historyPopup").style.display = "block";
        loadPatientHistory(upid);
    }

    function closePopup() {
        document.getElementById("historyPopup").style.display = "none";
    }

    function loadPatientHistory(upid) {
        fetch(`fetch_history.php?upid=${upid}`)
            .then(response => response.text())
            .then(data => {
                document.getElementById("historyContent").innerHTML = data;
            })
            .catch(error => {
                document.getElementById("historyContent").innerHTML = `<p class="text-danger">Error loading history: ${error}</p>`;
            });
    }

    function refreshPatientHistory(upid) {
        fetch(`save_patient_data.php?upid=${upid}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadPatientHistory(upid);
                } else {
                    document.getElementById("historyContent").innerHTML = `<p class="text-danger">${data.error}</p>`;
                }
            })
            .catch(error => {
                document.getElementById("historyContent").innerHTML = `<p class="text-danger">Error refreshing history: ${error}</p>`;
            });
    }
</script>


<script>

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

</script>

<script>
    function loadPage(page) {
        fetch(`fetch_history.php?page=${page}`)
            .then(response => response.text())
            .then(data => {
                document.getElementById("historyContent").innerHTML = data;
            })
            .catch(error => {
                console.error("Error fetching page:", error);
            });
    }
</script>
