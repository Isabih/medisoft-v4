			<!-- Modal -->
			<div id="historyPopup" class="modal" style="display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.7);">
    <div class="modal-content"
        style="background-color: #fff; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; border-radius: 10px; overflow-y: auto; max-height: 90vh;">
        <span class="close" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;"
            onclick="closePopup()">&times;</span>

        <div>
            <h4 class="text-primary">Rwanda Health Information Exchange - History Details</h4>
            <p class="text-warning"><strong>Note:</strong> This is a global patient history fetched from the Ministry of Health system (RHIE).</p>
            <hr>
        </div>

        <div id="modalContent">
            <p>Loading patient history...</p>
        </div>
    </div>
</div>