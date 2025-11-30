<?php
// show table of existing general info (per consultation)
$q = $pdo->prepare("
  SELECT gi.*, c.visit_date
  FROM anc_general_info gi
  JOIN anc_consultation c ON c.anc_consultation_id = gi.consultation_id
  WHERE gi.patient_id=? ORDER BY c.visit_date DESC, gi.anc_general_info_id DESC");
$q->execute([$clientId]);
?>
<hr class="my-4">
<h6>General Information Of Pregnant Woman</h6>
<div class="table-responsive">
  <table class="table table-sm table-striped" id="tblGeneralInfo">
    <thead>
    <tr><th>Visit</th><th>Allergies</th><th>Hypertension</th><th>HIV</th><th>STI</th><th>Alcohol</th><th>Tobacco</th><th></th></tr>
    </thead>
    <tbody>
    <?php while($r = $q->fetch()): ?>
      <tr data-id="<?= (int)$r['anc_general_info_id'] ?>" data-cons="<?= (int)$r['consultation_id'] ?>">
        <td><?= htmlspecialchars($r['visit_date']) ?></td>
        <td><?= htmlspecialchars($r['medical_allergies']) ?><?= $r['allergy_spec'] ? ' ('.htmlspecialchars($r['allergy_spec']).')':'' ?></td>
        <td><?= htmlspecialchars($r['hypertension_history']) ?></td>
        <td><?= htmlspecialchars($r['hiv_test']) ?></td>
        <td><?= htmlspecialchars($r['sti_screening']) ?></td>
        <td><?= htmlspecialchars($r['alcohol_use']) ?></td>
        <td><?= htmlspecialchars($r['tobacco_use']) ?></td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-primary me-1 btn-edit-gi">Edit</button>
          <button class="btn btn-sm btn-outline-danger btn-del-gi">Delete</button>
        </td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
</div>

<form id="formGeneralInfo" class="needs-validation" novalidate>
  <input type="hidden" name="anc_general_info_id" value="">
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

    <?php
    // helper to render Y/N selects quickly
    function yn($name, $label, $required=false){
      echo '<div class="col-md-6"><label class="form-label">'.$label.($required?' *':'').'</label>
            <select name="'.$name.'" class="form-select"'.($required?' required':'').'>
            <option value=""></option><option>Yes</option><option>No</option></select>'.
            ($required?'<div class="invalid-feedback">Required</div>':'').'</div>';
    }
    yn('surgical_cervical_trauma','Surgical history or cervical trauma or cerclage',true);
    yn('kidney_history','History of kidney problems',true);
    yn('taking_medicines','Is she currently taking medicines?',true);
    yn('diabetes_history','History of Diabetes',true);
    yn('lung_disease_history','Lung disease history',true);
    yn('medical_allergies','Any medical allergies',true);
    ?>
    <div class="col-md-6">
      <label class="form-label">Specify allergies</label>
      <input type="text" name="allergy_spec" class="form-control">
    </div>
    <?php
    yn('hypertension_history','History/current hypertension?',true);
    yn('alcohol_use','Does she take alcohol?',true);
    yn('mental_illness','Mental illness',true);
    yn('tobacco_use','Does she take tobacco?',true);
    ?>
    <div class="col-md-6">
      <label class="form-label">HIV Test *</label>
      <select name="hiv_test" class="form-select" required>
        <option value=""></option>
        <option>Negative</option><option>Positive</option><option>Unknown</option>
      </select>
      <div class="invalid-feedback">Required</div>
    </div>

    <div class="col-md-6">
      <label class="form-label">TORCH Screening</label>
      <select name="torch_screening[]" class="form-select" multiple>
        <option>Toxoplasmosis</option><option>Rubella</option><option>Cytomegalovirus</option>
        <option>Herpes</option><option>Hepatitis</option>
      </select>
      <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
    </div>

    <div class="col-md-6">
      <label class="form-label">STI Screening *</label>
      <select name="sti_screening" class="form-select" required>
        <option value=""></option>
        <option>Negative</option><option>Positive</option><option>Not Done</option><option>Not Applicable</option>
      </select>
      <div class="invalid-feedback">Required</div>
    </div>
  </div>

  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Save</button>
    <button class="btn btn-secondary" type="reset">Reset</button>
  </div>
</form>
