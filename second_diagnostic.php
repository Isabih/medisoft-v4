<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insert Diagnostic</title>
    <!-- 12 Nov 2026: the Bootstrap CSS link was missing, so the page showed as an unstyled form. Scripts now come from
         this server (they also work without internet); jQuery UI keeps its CDN stylesheet only for the suggestion list. -->
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <script src="js/jquery-3.6.0.min.js"></script>
    <script src="assets/libs/popper.js/dist/umd/popper.min.js"></script>
    <script src="assets/libs/bootstrap/dist/js/bootstrap.min.js"></script>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <script src="dist/js/jquery-ui.min.js"></script>
    <style>
        /* 18 Dec 2026: bigger box (not the full page), larger text, input and list */
        body { background: #f4f6fb; font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; font-size: 16px; }
        .form-container {
            max-width: 860px;
            padding: 24px 28px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
        }
        .form-container h5 { color: #1B3B6F; font-weight: 700; font-size: 22px; }
        .form-container .col-form-label { font-size: 17px; font-weight: 600; white-space: nowrap; }
        #diagnostic { height: 48px; font-size: 17px; padding: 8px 14px; }
        .form-container .btn-custom { min-width: 56px; height: 48px; justify-content: center; font-size: 22px; font-weight: 700; }
        .ui-autocomplete { font-size: 16px; }
        .btn-success { background: #1B3B6F; border-color: #1B3B6F; }
        .btn-success:hover { background: #122C56; border-color: #122C56; }
        #diagnostic-list { margin-top: 14px; }
        #diagnostic-list .list-group { max-height: 420px; overflow-y: auto; }
        #diagnostic-list .list-group-item { padding: 10px 16px; font-size: 16px; }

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
    <div class="container-fluid mt-3">
        <div class="form-container">
            <h5 class="mb-3">Add New Diagnostic</h5>
            <form id="insertForm" action="insert_diagnostic.php" method="post">
                <div class="form-group row">
                    <div class="col-12">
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
            if ($.fn.autocomplete) $('#diagnostic').autocomplete({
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