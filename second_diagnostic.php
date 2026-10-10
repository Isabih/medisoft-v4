<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insert Diagnostic</title>
    <!-- Bootstrap CSS -->
    <!-- jQuery and Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    
    <script src="assets/libs/popper.js/dist/umd/popper.min.js"></script>
    <script src="assets/libs/bootstrap/dist/js/bootstrap.min.js"></script>
    <!-- jQuery UI CSS for autocomplete -->
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <!-- jQuery UI JS for autocomplete -->
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <style>
        .form-container {
            max-width: 600px;
            /* margin: auto; */
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .form-group {
            margin-bottom: 0;
        }

        .btn-custom {
            display: flex;
            align-items: center;
            height: 100%;
        }
    </style>
</head>

<body>
    <div class="container mt-5" style="float: left;">
        <div class="form-container">
            <h5 class="text-center mb-4">Add New Diagnostic</h5>
            <form id="insertForm" action="insert_diagnostic.php" method="post">
                <div class="form-group row">
                    <div class="col-sm-8">
                        <div class="d-flex align-items-center">
                            <label for="diagnostic" class="col-form-label mr-2">Diagnostic:</label>
                            <input type="text" class="form-control flex-grow-1" id="diagnostic" name="diagnostic"
                                required>
                            <button class="btn btn-success btn-custom ml-2" type="submit"><span>+</span></button>
                        </div>
                    </div>
                </div>
            </form>
            <div id="error-message"></div>
            <div id="diagnostic-list"></div>
        </div>
    </div>

    <script>
        $(function() {
            $('#diagnostic').autocomplete({
                source: function(request, response) {
                    $.getJSON('search_diagnostic.php', {
                        term: request.term
                    }, function(data) {
                        response(data);
                    });
                },
                minLength: 1,
                select: function(event, ui) {
                    event.preventDefault();
                    $('#diagnostic').val(ui.item.value);
                }
            });

            $('#diagnostic').on('input', function() {
                $.getJSON('search_diagnostic.php', {
                    term: $(this).val()
                }, function(data) {
                    let list = '<ul class="list-group">';
                    data.forEach(function(diagnostic) {
                        list += '<li class="list-group-item">' + diagnostic + '</li>';
                    });
                    list += '</ul>';
                    $('#diagnostic-list').html(list);
                });
            });

            $('#insertForm').on('submit', function(e) {
                e.preventDefault();

                let diagnostic = $('#diagnostic').val().trim();

                if (diagnostic === '') {
                    $('#error-message').html('<div class="alert alert-danger">Diagnostic field cannot be empty.</div>');
                    return;
                }

                $('#error-message').html('');

                $.post('insert_diagnostic.php', {
                    diagnostic: diagnostic
                }, function(response) {
                    $('#insertForm')[0].reset();
                    $('#diagnostic-list').html('');
                    $('#error-message').html(response);
                });
            });
        });
    </script>

</body>

</html>