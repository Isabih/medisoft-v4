<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Search with Insert</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <script>
        // explain this code
        // This function is triggered when the user types in the search input field.
        async function fetchActs(query) {
            if (query.length < 1) {
                document.getElementById("suggestions").style.display = "none";
                return;
            }


            const url = `http://localhost/medisoft/app/api/get_drug.php?query=${query}`;
            // Fetch data from the API using the query string
            // The API is expected to return a JSON array of drug objects.
            // Each drug object should have properties like description, unit_price, and qtty.
            // The function fetchActs is an asynchronous function that fetches data from a given URL and updates the UI with the results.


            try {
                const response = await fetch(url);
                if (!response.ok) throw new Error("API Error");
                const data = await response.json();
                showSuggestions(data);
            } catch (error) {
                console.error("Error fetching data:", error);
            }
        }

        // This function takes an array of drug objects and displays them as suggestions in a dropdown list.
        // Each suggestion is clickable, and when clicked, it populates the input fields with the selected drug's details.
        // The function showSuggestions is responsible for displaying the suggestions in a dropdown list.
        // It takes an array of drug objects as input and creates a list of clickable items.
        // Each item displays the drug's description and price. When an item is clicked, it populates the input fields with the selected drug's details.

        function showSuggestions(acts) {
            const dropdown = document.getElementById("suggestions");
            dropdown.innerHTML = ""; // Clear previous suggestions
            
            acts.forEach(act => {
                const item = document.createElement("div");
                item.classList.add("list-group-item", "list-group-item-action");
                item.textContent = `${act.description} - ${act.unit_price} FRW`;
                item.onclick = () => insertValue(act);
                dropdown.appendChild(item);
            });

            dropdown.style.display = acts.length > 0 ? "block" : "none";
        }

        function insertValue(act) {
            document.getElementById("search").value = act.description;
            document.getElementById("price").value = act.unit_price;
            document.getElementById("qtty").value = act.qtty;
            document.getElementById("suggestions").style.display = "none";
            updateStockMessage();  // Update stock message
        }

        function updateStockMessage() {
            let availableQty = parseInt(document.getElementById("qtty").value || 0);
            let feedback = document.getElementById("qty-feedback");

            if (availableQty === 0) {
                feedback.innerHTML = `<div class="alert alert-danger">🚨 Stock Out!</div>`;
            } else {
                feedback.innerHTML = `<div class="alert alert-info">📦 Stock Available: <strong>${availableQty}</strong></div>`;
            }
        }

        function checkQuantity() {
            let availableQty = parseInt(document.getElementById("qtty").value || 0);
            let enteredQty = parseInt(document.getElementById("quantity").value || 0);
            let feedback = document.getElementById("qty-feedback");

            if (availableQty === 0) {
                feedback.innerHTML = `<div class="alert alert-danger">🚨 Stock Out!</div>`;
            } else if (enteredQty > availableQty) {
                feedback.innerHTML = `<div class="alert alert-warning">⚠ Warning! Only <strong>${availableQty}</strong> left.</div>`;
            } else {
                feedback.innerHTML = `<div class="alert alert-success">✅ Stock Sufficient: <strong>${availableQty}</strong> left.</div>`;
            }
        }
    </script>

    <style>
        .suggestions-box {
            position: absolute;
            width: 100%;
            z-index: 1000;
            display: none;
        }
    </style>
</head>
<body class="container mt-4">

    <h2 class="mb-3">Live Search with Insert</h2>

    <div class="mb-3">
        <label class="form-label">Search Drug:</label>
        <input type="text" id="search" class="form-control" placeholder="Search Drug..." onkeyup="fetchActs(this.value)">
        <div id="suggestions" class="suggestions-box list-group"></div>
    </div>

    <div class="mb-3">
        <label class="form-label">Price:</label>
        <input type="text" id="price" class="form-control" readonly>
    </div>

    <div class="mb-3">
        <label class="form-label">Available Stock:</label>
        <input type="text" id="qtty" class="form-control" readonly>
    </div>

    <div class="mb-3">
        <label class="form-label">Enter Quantity:</label>
        <input type="number" id="quantity" class="form-control" oninput="checkQuantity()">
    </div>

    <div id="qty-feedback"></div>

</body>
</html>
