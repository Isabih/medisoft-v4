<?php
/**
 * care/sections/orientation-modal.php — the "Internal Orientation – Transfer Patient" dialog shared by the
 * consultation pages (7 Oct 2026, code quality pass phase 6; the identical markup was copied in
 * cpn/cpn.php, opd/opd-adult.php and maternity/maternity.php).
 *
 * A Bootstrap modal with a Service dropdown (every service except 12/16/17) and a reason box; the Submit
 * button calls submitTransferReason() in care/js/host-orientation.js, which reads window.HZ_XFER
 * {code, service, date} and POSTs to APIs/opd/internal_transfer.php. Opens its own PDO through link2.php's
 * Database to fill the dropdown, as the three inline copies did; needs nothing else from the page.
 *
 * PCIME keeps its own older copy (native alert(), no in-dialog message) — a different variant, not merged here.
 */
require_once __DIR__ . '/../../link2.php';
if (!function_exists('hz_service_label')) {
    require_once __DIR__ . '/../api/hz_clinical.php';   // service 3 is shown as "Eye-care" (hz_service_label)
}
$hz_om_db = new Database();
$hz_om_pdo = $hz_om_db->connect();
?>
<div class="modal fade" id="internalOrientationModal" tabindex="-1" aria-labelledby="internalOrientationModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="internalOrientationModalLabel">Internal Orientation - Transfer Patient</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="transferReasonForm">
                    <div class="mb-3">
                        <label for="toServiceSelect" class="form-label">Service to Transfer To:</label>
                        <select name="to_service" id="toServiceSelect" class="form-control" required>
                            <option value="">Select Service</option>
                            <?php
                            if ($hz_om_pdo) {
                                $hz_om_stmt = $hz_om_pdo->query("SELECT id, service FROM services WHERE id NOT IN (12,16,17) ORDER BY service ASC");
                                while ($hz_om_row = $hz_om_stmt->fetch(PDO::FETCH_ASSOC)) {
                                    echo '<option value="' . $hz_om_row['id'] . '">' . htmlspecialchars(hz_service_label($hz_om_row['id'], $hz_om_row['service'])) . '</option>';
                                }
                            }
                            ?>
                        </select>
                        <label for="transferReason" class="form-label">Transfer Reason:</label>
                        <textarea class="form-control" id="transferReason" name="reason" rows="4"
                            placeholder="Enter reason for internal orientation..." required></textarea>
                    </div>
                </form>
                <div class="hz-wl-dlg-msg" id="hzXferMsg" hidden></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="hzXferGo" onclick="submitTransferReason()">Submit Transfer</button>
            </div>
        </div>
    </div>
</div>
