<div class="container mt-2">
  <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id) ?>">

  <form id="healthInfoForm">
    <section class="questions">
      <div class="row">
        <div class="col-md-5">
          <label for="contact" class="font-weight-bold">Conduct</label>
          <select class="form-control mt-2" id="contact" name="contact" required>
            <option value="">-- Select conduct --</option>
            <option value="2">second conduct</option>
            <option value="3">third conduct</option>
            <option value="4">forth conduct</option>
            <option value="5">fifth conduct</option>
            <option value="6">sixth conduct</option>
            <option value="7">seventh conduct</option>
            <option value="8">eighth conduct</option>
          </select>
        </div>

        <div class="col-md-4">
          <label>Risk factors</label>
          <textarea name="risk" id="risk" class="form-control" required></textarea>
        </div>

        <div class="col-md-3">
          <label>Urinary infection</label><br>
          <label for="urinary">N <input type="radio" name="urinary" value="0"></label>
          <label for="urinary">Y <input type="radio" name="urinary" value="1"><br></label>

          <label class="mt-2">Provision of folic acid</label><br>
          N <input type="radio" name="pofa" value="0">
          Y <input type="radio" name="pofa" value="1">
        </div>
      </div>
    </section>

    <section class="form-section mt-3">
      <table id="historyTable" class="table table-bordered table-sm bg-white">
        <thead>
          <tr style="font-size: small;">
            <th>Date</th>
            <th>Contact number</th>
            <th>Risk factor</th>
            <th>Provision of folic acid</th>
            <th>Urinary infection</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </section>
  </form>
</div>



