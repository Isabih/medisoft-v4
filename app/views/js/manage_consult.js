async function fetchActs(query) {
  const insu = 2;  // Change this dynamically if needed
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
  const dropdown = document.getElementById("searchResultsConsult");
  dropdown.innerHTML = ""; // Clear previous suggestions
  
  acts.forEach(act => {
      const item = document.createElement("div");
      item.classList.add("suggestion-item");
      item.textContent = ` - ${act.price} FRW -->${act.act}`;
      item.onclick = () => insertValue(act);
      dropdown.appendChild(item);
  });

  dropdown.style.display = acts.length > 0 ? "block" : "none";
}

function insertValue(act) {
  document.getElementById("searchConsult").value = act.act;
  document.getElementById("price").value = act.price;
  document.getElementById("searchResultsConsult").style.display = "none";
}