<form action="appoint.php" method="post" onsubmit="setTodayDate()">
    <!-- Hidden Inputs -->
    <input type="hidden" name="client_id" value="<?= $_get['client_id']?>">
    <input type="hidden" name="date"  value="<?= $_get['date']?>">
    <input type="hidden" name="service" value="10" >

    <!-- Visible Inputs -->
    <label for="cormobidity">Cormobidity</label>
    <select name="cormobidity" id="cormobidity">
        <option value="none">None</option>
        <option value="diabetes">Diabetes</option>
        <option value="hypertension">Hypertension</option>
        <option value="asthma">Asthma</option>
    </select>

    <label for="app_date">Appointment Date</label>
    <input type="date" name="app_date" id="app_date" required>

    <br><br>
    <button type="submit">Send</button>
</form>

<script>
    // Set today's date in the hidden input before submitting the form
    function setTodayDate() {
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('today_date').value = today;
    }
</script>