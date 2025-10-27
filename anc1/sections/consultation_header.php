<?php
// list consultations
$q = $pdo->prepare("SELECT * FROM anc_consultation WHERE patient_id=? ORDER BY visit_date DESC, anc_consultation_id DESC");
$q->execute([$clientId]);
$consultations = $q->fetchAll();
?>
<div class="mb-3">
  <h6 class="mb-2">Consultations</h6>
  <div class="table-responsive">
    <table class="table table-sm table-striped" id="tblConsultations">
      <thead><tr><th>Date</th><th>Practitioner</th><th>Catchment</th><th>Risky?</th><th>Comment</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($consultations as $c): ?>
        <tr data-id="<?= (int)$c['anc_consultation_id'] ?>">
          <td><?= htmlspecialchars($c['visit_date']) ?></td>
          <td><?= htmlspecialchars($c['practitioner_name']) ?></td>
          <td><?= htmlspecialchars($c['catchment_area']) ?></td>
          <td><?= is_null($c['is_risky']) ? '' : ($c['is_risky'] ? 'Yes' : 'No') ?></td>
          <td><?= htmlspecialchars($c['comment']) ?></td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-primary me-1 btn-edit-cons">Edit</button>
            <button class="btn btn-sm btn-outline-danger btn-del-cons">Delete</button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<form id="formConsultation" class="needs-validation" novalidate>
  <input type="hidden" name="anc_consultation_id" value="">
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Practitioner Name</label>
      <input type="text" name="practitioner_name" class="form-control">
    </div>
    <div class="col-md-6">
      <label class="form-label">Catchment Area *</label>
      <input type="text" name="catchment_area" class="form-control" required>
      <div class="invalid-feedback">Required</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Visit Date *</label>
      <input type="date" name="visit_date" class="form-control" required>
      <div class="invalid-feedback">Required</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Is the pregnancy considered risky?</label>
      <select name="is_risky" class="form-select">
        <option value=""></option><option value="1">Yes</option><option value="0">No</option>
      </select>
    </div>
    <div class="col-12">
      <label class="form-label">Comment</label>
      <textarea name="comment" class="form-control" rows="2"></textarea>
    </div>
  </div>
  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Save</button>
    <button class="btn btn-secondary" type="reset">Reset</button>
  </div>
</form>
