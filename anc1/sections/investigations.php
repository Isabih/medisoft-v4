<?php
$q = $pdo->prepare("
  SELECT lo.*, c.visit_date
  FROM anc_lab_orders lo
  JOIN anc_consultation c ON c.anc_consultation_id=lo.consultation_id
  WHERE lo.patient_id=? AND lo.who='Woman'
  ORDER BY requested_at DESC");
$q->execute([$clientId]);
?>
<h6>Woman's Lab Tests</h6>
<div class="table-responsive">
  <table class="table table-sm table-striped" id="tblLabOrdersWoman">
    <thead>
      <tr><th>Visit</th><th>Test Code</th><th>Name</th><th>Reason</th><th>Billable</th><th>Requested</th><th>Invoiced</th><th>When</th><th></th></tr>
    </thead>
    <tbody>
    <?php while ($r=$q->fetch()): ?>
      <tr data-id="<?= (int)$r['anc_lab_order_id'] ?>">
        <td><?= htmlspecialchars($r['visit_date']) ?></td>
        <td><?= htmlspecialchars($r['lab_test_code']) ?></td>
        <td><?= htmlspecialchars($r['lab_test_name']) ?></td>
        <td><?= htmlspecialchars($r['request_reason']) ?></td>
        <td><?= $r['is_billable']?'Yes':'No' ?></td>
        <td><?= $r['test_requested']?'Yes':'No' ?></td>
        <td><?= $r['invoiced']?'Yes':'No' ?></td>
        <td><?= htmlspecialchars($r['requested_at']) ?></td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-primary me-1 btn-edit-lo" data-who="Woman">Edit</button>
          <button class="btn btn-sm btn-outline-danger btn-del-lo">Delete</button>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
</div>

<form id="formLabOrdersWoman" class="needs-validation mt-2" novalidate>
  <input type="hidden" name="anc_lab_order_id" value="">
  <input type="hidden" name="who" value="Woman">
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Consultation *</label>
      <select name="consultation_id" class="form-select" required>
        <option value=""></option>
        <?php
          $c = $pdo->prepare("SELECT anc_consultation_id, visit_date FROM anc_consultation WHERE patient_id=? ORDER BY visit_date DESC");
          $c->execute([$clientId]);
          while($row = $c->fetch()):
        ?>
          <option value="<?= (int)$row['anc_consultation_id'] ?>"><?= htmlspecialchars($row['visit_date']) ?></option>
        <?php endwhile; ?>
      </select>
      <div class="invalid-feedback">Required</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Date & Time *</label>
      <input type="datetime-local" name="requested_at" class="form-control" required>
      <div class="invalid-feedback">Required</div>
    </div>

    <div class="col-md-6">
      <label class="form-label">Lab Test *</label>
      <input type="text" class="form-control" name="lab_test_code" placeholder="Begin typing for results..." required>
      <div class="invalid-feedback">Required</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Lab Test Name</label>
      <input type="text" class="form-control" name="lab_test_name">
    </div>

    <div class="col-md-12">
      <label class="form-label">Clinical Information</label>
      <textarea class="form-control" name="clinical_info" rows="2"></textarea>
    </div>

    <div class="col-md-6">
      <label class="form-label">Lab Request Reason</label>
      <select name="request_reason" class="form-select" required>
        <option value=""></option>
        <option>Diagnostic</option><option>Urgent</option><option>Control</option><option>Check Up</option>
      </select>
      <div class="invalid-feedback">Required</div>
    </div>
    <div class="col-md-6 d-flex align-items-center">
      <div class="form-check me-4">
        <input class="form-check-input" type="checkbox" name="is_billable" value="1" id="billableW">
        <label class="form-check-label" for="billableW">Is Billable</label>
      </div>
      <div class="form-check me-4">
        <input class="form-check-input" type="checkbox" name="test_requested" value="1" id="requestedW">
        <label class="form-check-label" for="requestedW">Test Requested</label>
      </div>
      <div class="form-check">
        <input class="form-check-input" type="checkbox" name="invoiced" value="1" id="invoicedW">
        <label class="form-check-label" for="invoicedW">Invoiced</label>
      </div>
    </div>

    <div class="col-12">
      <label class="form-label">Non Insured Consumables</label>
      <textarea class="form-control" name="non_insured_consumables" rows="2"></textarea>
    </div>
  </div>

  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Save</button>
    <button class="btn btn-secondary" type="reset">Reset</button>
  </div>
</form>
