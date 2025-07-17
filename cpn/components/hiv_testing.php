<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <section class="questions">
        <div class="row">
            <div class="col-md-4">
                <details>
                    <summary>
                        Si positive,femme deja sous ARV<br>
                        yes
                        <input type="radio" name="arv" id="1">
                        no
                        <input type="radio" name="arv" id="0">
                        <br>
                    </summary>
                </details><br>
                <details>
                    <summary>
                        Test VIH du partenaire<br>
                        N
                        <input type="radio" name="hiv_part" id="hiv_part">
                        P
                        <input type="radio" name="hiv_part" id="hiv_part">
                        <br>
                        <input type="date" class="form-control" id="hiv_date" name="hiv_date" required>
                    </summary>
                </details>

            </div>
            <div class="col-md-4 ">
                <details>
                    <summary>
                        Refere dans le service de PMTCT<br>
                        yes
                        <input type="radio" name="tmptct" id="tmptct">
                        no
                        <input type="radio" name="tmptct" id="tmptct">
                        <br>
                    </summary>
                </details>
                <br>
                <details>
                    <summary>
                        Test Syphillis partenaire<br>
                        N
                        <input type="radio" name="syphillis" id="syphillis">
                        P
                        <input type="radio" name="syphillis" id="syphillis">
                        <br>
                        <input type="date" class="form-control" id="syphillis_date" name="syphillis_date" required>
                    </summary>
                </details>

            </div>
            <div class="col-md-4 ">
                <details>
                    <summary>
                        2 eme test HIV<br>
                        N
                        <input type="radio" name="2nd_test" id="2nd_test">
                        P
                        <input type="radio" name="2nd_test" id="2nd_test">
                        <br>
                        <input type="date" class="form-control" id="2nd_test_date" name="date" required>
                    </summary>
                </details>
                <details>
                    <summary>
                        3 eme test HIV<br>
                        N
                        <input type="radio" name="3rd_test" id="3rd_test">
                        P
                        <input type="radio" name="3rd_test" id="3rd_test">
                        <br>
                        <input type="date" class="form-control" id="3rd_test_date" name="3rd_test_date" required>
                    </summary>
                </details>
            </div>
        </div>
    </section>

    <script>
        $(document).ready(function() {
            // client_id should be dynamically set or passed from the server
            const client_id = 'CLIENT_ID_HERE';

            // Auto-submit on any input change
            $('input').on('change', function() {
                let formData = {
                    client_id: client_id,
                    arv: $('input[name="arv"]:checked').attr('id'),
                    hiv_part: $('input[name="hiv_part"]:checked').attr('id'),
                    hiv_date: $('#hiv_date').val(),
                    tmptct: $('input[name="tmptct"]:checked').attr('id'),
                    syphillis: $('input[name="syphillis"]:checked').attr('id'),
                    syphillis_date: $('#syphillis_date').val(),
                    second_test: $('input[name="2nd_test"]:checked').attr('id'),
                    second_test_date: $('#2nd_test_date').val(),
                    third_test: $('input[name="3rd_test"]:checked').attr('id'),
                    third_test_date: $('#3rd_test_date').val()
                };

                $.ajax({
                    url: 'http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', //  API endpoint
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        console.log('Auto-saved:', response);
                        if (response.success) {
                            console.log('Data saved successfully');
                        } else {
                            console.warn('Save failed:', response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Error saving data:', error);
                    }
                });
            });
        });
    </script>

</body>

</html>