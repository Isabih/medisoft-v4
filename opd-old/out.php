<!-- Button -->
<button id="rhiHistoryBtn" class="btn btn-info btn-lg" style="width: 80%; box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1); border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#rhiHistoryModal">
    <i class="fas fa-eye"></i> Patient History (RHIE)
</button>

<!-- Modal -->
<div class="modal fade" id="rhiHistoryModal" tabindex="-1" aria-labelledby="rhiHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="rhiHistoryModalLabel">Patient History (RHIE)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Content to Run After Click -->
                <p id="modalContent">Fetching patient history...</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById("rhiHistoryBtn").addEventListener("click", function() {
        // Example: Simulating data fetch
        setTimeout(() => {
            document.getElementById("modalContent").innerHTML = "Patient history loaded!";
        }, 2000); // Simulate delay (replace with actual fetch request)
    });
</script>
