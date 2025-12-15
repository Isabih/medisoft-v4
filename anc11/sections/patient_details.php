<?php
// fetch latest anc_patient_details for this patient to decide if we need to prompt
$stmt = $pdo->prepare("SELECT * FROM anc_patient_details WHERE patient_id=? ORDER BY anc_patient_details_id DESC LIMIT 1");
$stmt->execute([$clientId]);
$pd = $stmt->fetch();
?>
<div class="mb-3">
  <?php if (!$pd): ?>
    <div class="alert alert-warning">
      Patient detail of pregnant woman needed. Please complete the form below.
    </div>
  <?php endif; ?>

  <h6 class="mb-2">Existing Records</h6>
  <div class="table-responsive">
    <table class="table table-sm table-striped align-middle" id="tblPatientDetails">
      <thead>
        <tr>
          <th>Date</th><th>Gravida</th><th>Abortions</th><th>LMP</th><th>EDD</th><th>Marital</th><th>Blood</th><th>Phone</th><th>Partner</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php
        $q = $pdo->prepare("SELECT * FROM anc_patient_details WHERE patient_id=? ORDER BY visit_date DESC, anc_patient_details_id DESC");
        $q->execute([$clientId]);
        while ($r = $q->fetch()):
      ?>
        <tr data-id="<?= (int)$r['anc_patient_details_id'] ?>">
          <td><?= htmlspecialchars($r['visit_date']) ?></td>
          <td><?= (int)$r['gravida'] ?></td>
          <td><?= (int)$r['abortions'] ?></td>
          <td><?= htmlspecialchars($r['lmp_date']) ?></td>
          <td><?= htmlspecialchars($r['edd_date']) ?></td>
          <td><?= htmlspecialchars($r['marital_status']) ?></td>
          <td><?= htmlspecialchars($r['blood_group']) ?></td>
          <td><?= htmlspecialchars($r['phone_number']) ?></td>
          <td><?= $r['accompanied_by_partner'] ? 'Yes' : 'No' ?></td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-primary me-1 btn-edit-pd">Edit</button>
            <button class="btn btn-sm btn-outline-danger btn-del-pd">Delete</button>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<hr>

<form id="formPatientDetails" class="needs-validation" novalidate>
  <input type="hidden" name="anc_patient_details_id" value="">
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">UPID</label>
      <input type="text" name="upid" class="form-control">
    </div>
    <div class="col-md-6">
      <label class="form-label">Religion</label>
      <input type="text" name="religion" class="form-control">
    </div>

    <div class="col-md-6">
      <label class="form-label">Marital Status *</label>
      <select name="marital_status" class="form-select" required>
        <option value=""></option>
        <option>Single</option><option>Married</option><option>Separated</option>
        <option>Divorced</option><option>Cohabitant</option>
      </select>
      <div class="invalid-feedback">Required</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Blood Group</label>
      <select name="blood_group" class="form-select">
        <option value=""></option>
        <option>A+</option><option>A-</option><option>B+</option><option>B-</option>
        <option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
      </select>
    </div>

    <div class="col-md-6">
      <label class="form-label">Phone Number</label>
      <input type="text" name="phone_number" class="form-control">
    </div>
    <div class="col-md-6">
      <label class="form-label">Accompanied by her partner *</label>
      <select name="accompanied_by_partner" class="form-select" required>
        <option value=""></option>
        <option value="1">Yes</option>
        <option value="0">No</option>
      </select>
      <div class="invalid-feedback">Required</div>
    </div>

    <div class="col-md-6">
      <label class="form-label">Partner's Name</label>
      <input type="text" name="partner_name" class="form-control">
    </div>
    <div class="col-md-6">
      <label class="form-label">Date *</label>
      <input type="date" name="visit_date" class="form-control" required>
      <div class="invalid-feedback">Required</div>
    </div>

    <div class="col-md-4">
      <div class="form-check mt-4">
        <input class="form-check-input" type="checkbox" id="invoiced" name="invoiced" value="1">
        <label class="form-check-label" for="invoiced">Invoiced</label>
      </div>
    </div>

    <div class="col-md-4">
      <label class="form-label">Gravida (G) *</label>
      <input type="number" name="gravida" class="form-control" required>
      <div class="invalid-feedback">Required</div>
    </div>
    <div class="col-md-4">
      <label class="form-label">Number of abortions *</label>
      <input type="number" name="abortions" class="form-control" required>
      <div class="invalid-feedback">Required</div>
    </div>

    <div class="col-md-6">
      <label class="form-label">LMP Date *</label>
      <input type="date" name="lmp_date" class="form-control" required>
      <div class="invalid-feedback">Required</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">EDD Date *</label>
      <input type="date" name="edd_date" class="form-control" required>
      <div class="invalid-feedback">Required</div>
    </div>
  </div>

  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Save</button>
    <button class="btn btn-secondary" type="reset">Reset</button>
  </div>
</form>
