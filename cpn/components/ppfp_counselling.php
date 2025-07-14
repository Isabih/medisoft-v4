<!-- ppfp_counselling.php -->
<form id="ppfpForm">
    <input type="hidden" name="client_id" id="client_id" value="294"> <!-- dynamically assigned -->

    <section class="questions">
        <div class="row">
            <div class="col-md-4">
                <details>
                    <summary>
                        PPFP Counselling<br>
                        <label>
                            yes <input type="radio" name="ppfp" value="1">
                        </label>
                        <label>
                            no <input type="radio" name="ppfp" value="0">
                        </label>
                        <br>
                    </summary>
                </details>
            </div>

            <div class="col-md-4">
                <details>
                    <summary>
                        <label>If Yes, select method:</label>
                        <select class="form-control" id="fp_method" name="fp_method">
                            <option value="">-- Select FP method --</option>
                            <option value="ip">IP</option>
                            <option value="pc">PC</option>
                            <option value="s">S</option>
                            <option value="i">I</option>
                            <option value="cm">CM</option>
                            <option value="cf">CF</option>
                            <option value="b">B</option>
                            <option value="a">A</option>
                            <option value="lam">LAM</option>
                            <option value="cl">CL</option>
                            <option value="m">M</option>
                            <option value="t">T</option>
                            <option value="v">V</option>
                        </select>
                    </summary>
                </details>
            </div>
        </div>
    </section>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const client_id = document.getElementById('client_id').value;
    const radios = document.querySelectorAll('input[name="ppfp"]');
    const methodSelect = document.getElementById('fp_method');

    function saveData() {
        const ppfp = document.querySelector('input[name="ppfp"]:checked')?.value;
        const fp_method = methodSelect.value;

        // Only proceed if PPFP is selected
        if (ppfp === undefined) return;

        fetch('app/api/cpn/save_ppfp.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({
                client_id,
                ppfp,
                fp_method
            })
        })
        .then(res => res.json())
        .then(data => {
            console.log(data); // Optional: log or show success message
        })
        .catch(err => console.error('Error saving PPFP:', err));
    }

    radios.forEach(radio => {
        radio.addEventListener('change', () => {
            // If "no", immediately save with blank method
            if (radio.value === "0") {
                methodSelect.value = "";
                saveData();
            }
        });
    });

    methodSelect.addEventListener('change', saveData);
});
</script>
