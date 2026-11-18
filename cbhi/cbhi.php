<?php
require_once __DIR__ . '/cbhi_role_guard.php';
?>
<?php if (cbhi_is_cbhi_officer()): ?>
            <a href="../cbhi/cbhi_verify.php" class="btn btn-primary mb-2">
              <i class="fas fa-check-double"></i> Verification
            </a>
            <a href="../cbhi/cbhi_invoice.php" class="btn btn-primary mb-2">
              <i class="fas fa-file-invoice-dollar"></i> Invoice
            </a>
<?php else: ?>
            <a href="../cbhi/cbhi_dash.php" class="btn btn-primary mb-2">
              <i class="fas fa-chart-line"></i> CBHI Claims Processing Dashboard
            </a>
<?php endif; ?>
