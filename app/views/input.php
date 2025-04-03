<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Search with Insert</title>
    <script>
        async function fetchActs(query) {
            const insu = 1;  // Change this dynamically if needed
            const type = "consultation"; 
            const url = `http://localhost/medisoft/app/api/get_act.php?type=${type}&insu=${insu}&query=${query}`;

            try {
                const response = await fetch(url);
                if (!response.ok) throw new Error("API Error");
                const data = await response.json();
                showSuggestions(data);
            } catch (error) {
                console.error("Error fetching data:", error);
            }
        }

        function showSuggestions(acts) {
            const dropdown = document.getElementById("suggestions");
            dropdown.innerHTML = ""; // Clear previous suggestions
            
            acts.forEach(act => {
                const item = document.createElement("div");
                item.classList.add("suggestion-item");
                item.textContent = `${act.act} - ${act.price} FCFA`;
                item.onclick = () => insertValue(act);
                dropdown.appendChild(item);
            });

            dropdown.style.display = acts.length > 0 ? "block" : "none";
        }

        function insertValue(act) {
            document.getElementById("search").value = act.act;
            document.getElementById("price").value = act.price;
            document.getElementById("suggestions").style.display = "none";
        }
    </script>
    <style>
        .suggestions-box {
            border: 1px solid #ccc;
            max-height: 200px;
            overflow-y: auto;
            background: white;
            position: absolute;
            width: 300px;
            display: none;
        }
        .suggestion-item {
            padding: 10px;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }
        .suggestion-item:hover {
            background: #f0f0f0;
        }
    </style>
</head>
<body>

    <h2>Live Search with Insert</h2>
    <input type="text" id="search" placeholder="Search Act..." onkeyup="fetchActs(this.value)">
    <div id="suggestions" class="suggestions-box"></div>

    <br><br>
    <label>Price:</label>
    <input type="text" id="price" readonly>

</body>
</html>
