<link rel="stylesheet" type="text/css" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Pregnancy and Delivery Info</h1>
      <p>Maternal History and Labor Details</p>
    </div>

    <div class="form-container">
      <form action="##" method="post">
        <div class="form-group">
          <label for="term">Term of Pregnancy</label>
          <select id="term" name="term" required>
            <option value="" disabled selected>-- Select Term --</option>
            <option value="term">Term delivery (37-42 weeks)</option>
            <option value="premature">Premature (&lt;37 weeks)</option>
            <option value="post">Post term (&gt;42 weeks)</option>
          </select>
        </div>

        <div class="submit-container">
          <button type="submit" class="submit-btn">Proceed</button>
        </div>
      </form>
    </div>
  </div>
</div>
