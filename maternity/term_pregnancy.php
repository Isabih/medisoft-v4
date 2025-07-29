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
      </form>
      
        <?php
// Ensure these are set
$client_id = $_GET['client_id'] ?? null;
$service = $_GET['service'] ?? 5;
$date = $_GET['date'] ?? date('Y-m-d');
?>

<!-- Then include the invoice -->
<div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
    
    <?php
    require __DIR__ . '/../app/views/manage_invoice.php';
    ?>
</div>
      
    </div>
  </div>
</div>
