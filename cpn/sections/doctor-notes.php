<div class="modal-dialog modal-lg">
  <div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title" id="drsNoteModalLabel">Doctor's Note</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <div class="modal-body">
      <!-- Doctor's Note Form -->
      <div class="card shadow-sm p-3">
        <div class="card-body">
          <h4 class="card-title text-center">Doctor's Note</h4>
          <?php
          if (isset($_GET['code']) || isset($_POST['code'])) {
            $code = $_GET['code'] ?? $_POST['code'];
          } else {
            echo "<p class='text-danger text-center'>Choose Client First</p>";
          }
          ?>
          <?php doctor($link); ?>
          <?php if (isset($code) && !empty($code)): ?>
            <form action="" method="post">
              <div class="mb-3">
                <label class="fw-bold">Client ID:</label>
                <span class="text-primary"><?= htmlspecialchars($code); ?></span>
              </div>
              <div class="mb-3">
                <label class="fw-bold">Doctor:</label>
                <span class="text-primary"><?= isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : ''; ?></span>
              </div>
              <div class="mb-3">
                <label for="note" class="fw-bold">Note:</label>
                <textarea name="note" class="form-control" rows="4" placeholder="Enter doctor's note here..."></textarea>
              </div>
              <input type="hidden" name="client_id" value="<?= htmlspecialchars($code); ?>">
              <input type="hidden" name="doctor_id" value="<?= isset($_SESSION['user_id']) ? htmlspecialchars($_SESSION['user_id']) : ''; ?>">
              <input type="hidden" name="date" value="<?= htmlspecialchars($date); ?>">
              <input type="hidden" name="code" value="<?= htmlspecialchars($code); ?>">
              <input type="hidden" name="service" value="<?= htmlspecialchars($service); ?>">
              <button class="btn btn-primary" type="submit" name="noted">Submit</button>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <!-- Client's Notes Section -->
      <div class="card shadow-sm mt-4">
        <div class="card-body">
          <h4 class="card-title">Client's Notes</h4>
          <?php
          if (isset($code)) {
            $sql = "SELECT id, note, date FROM doctors_notes WHERE client_id = '$code'";
            $result = mysqli_query($link, $sql);

            if ($result && mysqli_num_rows($result) > 0) {
              echo "<table class='table table-striped table-bordered'>";
              echo "<thead class='table-dark'><tr><th>ID</th><th>Note</th><th>Date</th><th>Action</th></tr></thead>";
              echo "<tbody>";
              while ($row = mysqli_fetch_assoc($result)) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                echo "<td>" . htmlspecialchars($row['note']) . "</td>";
                echo "<td>" . htmlspecialchars($row['date']) . "</td>";
                echo '<td>';
                echo '<form method="POST" action="">';
                echo '<input type="hidden" name="note_id" value="' . htmlspecialchars($row['id']) . '">';
                echo '<input type="hidden" name="client_id" value="' . htmlspecialchars($code) . '">';
                echo '<input type="hidden" name="date" value="' . htmlspecialchars($date) . '">';
                echo '<button type="submit" class="btn btn-danger btn-sm">X</button>';
                echo '</form>';
                echo '</td>';
                echo "</tr>";
              }
              echo "</tbody>";
              echo "</table>";
            } else {
              echo "<p class='text-center text-muted'>No notes found for this client.</p>";
            }
          }
          ?>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
    </div>
  </div>
</div>