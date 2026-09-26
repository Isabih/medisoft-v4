<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Receipt</title>

    <style>
        body {
            font-family: Tahoma, Geneva, sans-serif;
            font-size: 12px;
            text-align: center;
        }

        .line {
            border-top: 1px dashed black;
            margin: 5px 0;
        }
    </style>

</head>

<body>
    <?php

    $serverName = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    $apiBaseUrl = $isHttps . '://' . $serverName;

    // App root derived from the request instead of hardcoded (journal/ is a
    // direct child of the install root), so it still resolves after a move.
    $appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
    $apiRoot = $apiBaseUrl . $appRoot . '/app/api/';
    $receiptprintBase = $apiRoot . 'cashier/analysis/';

    $receiptprinturl = $receiptprintBase . 'receipt_print_api.php';

    ?>
    <div id="receipt">

        <div id="header"></div>

        <div class="line"></div>

        <div id="items"></div>

        <div class="line"></div>

        <div id="totals"></div>

    </div>

    <script>
        const params = new URLSearchParams(window.location.search);
        const receipt = params.get("receipt");
        const RECEIPT_PRINT = <?= json_encode($receiptprinturl); ?>;


        fetch(RECEIPT_PRINT + `?receipt=${receipt}`)
            .then(res => res.json())
            .then(data => {

                // Support both API formats
                const items = data.items ?? data;

                if (!items || !items.length) {
                    document.getElementById("items").innerHTML = "No items found";
                    return;
                }

                let itemsHTML = "";
                let total = 0;

                items.forEach(row => {

                    // Determine item name
                    let name =
                        row.name_consommable ||
                        row.product_name ||
                        row.act_name ||
                        "";

                    if (!name) return; // skip empty items

                    const qty = parseFloat(row.quantity ?? 0);
                    const price = parseFloat(row.unityp ?? 0);
                    const line = qty * price;

                    itemsHTML += `${name} (${qty} * ${price}) = ${line}<br>    `;

                    total += line;
                });

                const first = items[0];

                document.getElementById("header").innerHTML = `
                RECEIPT #: ${first.receipt_id ?? receipt}<br>
                CLIENT (#${first.client_id ?? ""})<br>
                ${first.beneficiary ?? ""}
                `;

                document.getElementById("items").innerHTML = itemsHTML;

                document.getElementById("totals").innerHTML = `<strong>TOTAL: ${total} FRW</strong>  `;

                // Wait a moment so DOM updates before printing
                setTimeout(() => {
                    window.print();
                }, 300);

            })
            .catch(err => {
                console.error("Print error:", err);
            });
    </script>

</body>

</html>