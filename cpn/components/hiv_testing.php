<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<body>
    <section class="questions">
        <div class="row">
            <div class="col-md-4">
                <details>
                    <summary>
                        Si positive, femme deja sous ARV<br>
                        yes
                        <input type="radio" name="arv" id="1">
                        no
                        <input type="radio" name="arv" id="0"><br>
                    </summary>
                </details><br>

                <details>
                    <summary>
                        Test VIH du partenaire<br>
                        N
                        <input type="radio" name="hiv_part" id="0">
                        P
                        <input type="radio" name="hiv_part" id="1"><br>
                        <input type="date" class="form-control" id="hiv_date" name="hiv_date" required>
                    </summary>
                </details>
            </div>

            <div class="col-md-4">
                <details>
                    <summary>
                        Refere dans le service de PMTCT<br>
                        yes
                        <input type="radio" name="tmptct" id="1">
                        no
                        <input type="radio" name="tmptct" id="0"><br>
                    </summary>
                </details><br>

                <details>
                    <summary>
                        Test Syphillis partenaire<br>
                        N
                        <input type="radio" name="syphillis" id="0">
                        P
                        <input type="radio" name="syphillis" id="1"><br>
                        <input type="date" class="form-control" id="syphillis_date" name="syphillis_date" required>
                    </summary>
                </details>
            </div>

            <div class="col-md-4">
                <details>
                    <summary>
                        2 eme test HIV<br>
                        N
                        <input type="radio" name="2nd_test" id="1">
                        P
                        <input type="radio" name="2nd_test" id="0"><br>
                        <input type="date" class="form-control" id="2nd_test_date" name="2nd_test_date" required>
                    </summary>
                </details>

                <details>
                    <summary>
                        3 eme test HIV<br>
                        N
                        <input type="radio" name="3rd_test" id="0">
                        P
                        <input type="radio" name="3rd_test" id="1"><br>
                        <input type="date" class="form-control" id="3rd_test_date" name="3rd_test_date" required>
                    </summary>
                </details>
            </div>
        </div>
    </section>
</body>
<script>
    document.addEventListener("DOMContentLoaded", () => {
        const getClientIdFromUrl = () => {
            const params = new URLSearchParams(window.location.search);
            return params.get("client_id");
        };

        const getRadioValue = (name) => {
            const radios = document.querySelectorAll(`input[name="${name}"]`);
            for (let radio of radios) {
                if (radio.checked) return radio.id; // returns the ID like "1" or "0"
            }
            return null;
        };

        const collectFormData = () => {
            return {
                client_id: getClientIdFromUrl(),
                arv: getRadioValue("arv"),
                hiv_part: getRadioValue("hiv_part"),
                hiv_date: document.getElementById("hiv_date").value,
                tmptct: getRadioValue("tmptct"),
                syphillis: getRadioValue("syphillis"),
                syphillis_date: document.getElementById("syphillis_date").value,
                second_test: getRadioValue("2nd_test"),
                second_test_date: document.getElementById("2nd_test_date").value,
                third_test: getRadioValue("3rd_test"),
                third_test_date: document.getElementById("3rd_test_date").value
            };
        };

        const saveData = () => {
            const data = collectFormData();

            if (!data.client_id) {
                alert("Client ID missing from URL!");
                return;
            }

            fetch("obstrestic.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify(data)
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        alert("Data saved successfully!");
                    } else {
                        alert("Failed to save data!");
                    }
                })
                .catch(error => {
                    console.error("Error:", error);
                    alert("An error occurred while saving.");
                });
        };

        // Save automatically when any input changes
        document.querySelectorAll("input").forEach(input => {
            input.addEventListener("change", () => {
                saveData();
            });
        });
    });
</script>

</html>


</html>