<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Copy Table Data for Excel</title>
</head>
<body>

<table border="1" id="myTable">
    <tr>
        <td>Row 1, Cell 1</td>
        <td>Row 1, Cell 2</td>
        <td>Row 1, Cell 3</td>
    </tr>
    <tr>
        <td>Row 2, Cell 1</td>
        <td>Row 2, Cell 2</td>
        <td>Row 2, Cell 3</td>
    </tr>
    <!-- Add more rows as needed -->
</table>

<button onclick="copyToClipboard()">Copy Table Data</button>

<script>
    function copyToClipboard() {
        var table = document.getElementById("myTable");
        var range = document.createRange();
        range.selectNode(table);
        window.getSelection().addRange(range);

        try {
            document.execCommand('copy');
            console.log('Table data copied to clipboard');
        } catch (err) {
            console.error('Unable to copy table data to clipboard', err);
        }

        window.getSelection().removeAllRanges();
    }
</script>

</body>
</html>
