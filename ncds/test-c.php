<select id="diagnosis" name="diagnosis">
    <option value="" selected>Select Comorbidity</option>
    <option value="2">Diabetes</option>
    <option value="3">Hypertension</option>
    <option value="1">Asthma</option>
</select>

<button id="testBtn">Test Value</button>

<script>
    document.getElementById('testBtn').addEventListener('click', () => {
        const select = document.getElementById('diagnosis');
        console.log('Selected value is:', select.value);
    });
</script>