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
async function fetchExam(query) {
  const insu = 2;  // Change this dynamically if needed
  const type = "laboratoire"; 
  const url = `http://localhost/medisoft/app/api/get_act.php?type=${type}&insu=${insu}&query=${query}`;

  try {
      const response = await fetch(url);
      if (!response.ok) throw new Error("API Error");
      const data = await response.json();
      showExams(data);
  } catch (error) {
      console.error("Error fetching data:", error);
  }
}
async function fetchDiag(query) {
  
  const url = `http://localhost/medisoft/app/api/get_diagnostic.php?query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showDiag(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
async function fetchSecondDiag(query) {
  const url = `http://localhost/medisoft/app/api/get_diagnostic.php?query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showSecondDiag(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
async function fetchConsum(query) {
  const insu = 2; // Change this dynamically if needed
  const type = "consommable";
  const url = `http://localhost/medisoft/app/api/get_consumable.php?query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showConsum(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
async function fetchActs(query) {
  const insu = 2; // Change this dynamically if needed
  const type = "soins";
  const url = `http://localhost/medisoft/app/api/get_act.php?type=${type}&insu=${insu}&query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showActs(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
async function fetchHosp(query) {
  const insu = 2; // Change this dynamically if needed
  const type = "hospitalisation";
  const url = `http://localhost/medisoft/app/api/get_act.php?type=${type}&insu=${insu}&query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showHosp(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}


function showSuggestions(suggestions) {
  const dropdown = document.getElementById("searchResultsConsult");
  dropdown.innerHTML = ""; // Clear previous suggestions
  
  suggestions.forEach(suggestion => {
      const item = document.createElement("div");
      item.classList.add("suggestion-item");
      item.textContent = ` - ${suggestion.price} FRW -->${suggestion.act}`;
      item.onclick = () => insertValue(suggestion);
      dropdown.appendChild(item);
  });

  dropdown.style.display = acts.length > 0 ? "block" : "none";
}
function showExams(exams) {
  const dropdown = document.getElementById("searchResultsExams");
  dropdown.innerHTML = ""; // Clear previous suggestions

  exams.forEach((exam) => {
    const item = document.createElement("div");
    item.classList.add("suggestion-item");
    item.textContent = ` - ${exam.price} FRW -->${exam.act}`;
    item.onclick = () => insertValueExams(exam);
    dropdown.appendChild(item);
  });

  dropdown.style.display = exams.length > 0 ? "block" : "none";
}
function showDiag(diags) {
  const dropdown = document.getElementById("searchResultsDiag");
  dropdown.innerHTML = ""; // Clear previous suggestions

  diags.forEach((diag) => {
    const item = document.createElement("div");
    item.classList.add("suggestion-item");
    item.textContent = ` - ${diag.id} --:${diag.english} / ${diag.french}`;
    item.onclick = () => insertValueDiag(diag);
    dropdown.appendChild(item);
  });

  dropdown.style.display = diags.length > 0 ? "block" : "none";
}
function showSecondDiag(seconds) {
  const dropdown = document.getElementById("searchResultsSecondDiag");
  dropdown.innerHTML = ""; // Clear previous suggestions

  seconds.forEach((second) => {
    const item = document.createElement("div");
    item.classList.add("suggestion-item");
    item.textContent = ` - ${second.id} --:${second.english} / ${second.french}`;
    item.onclick = () => insertValueSecondDiag(second);
    dropdown.appendChild(item);
  });

  dropdown.style.display = seconds.length > 0 ? "block" : "none";
}
function showConsum(consums) {
  const dropdown = document.getElementById("searchResultsConsum");
  dropdown.innerHTML = ""; // Clear previous suggestions

  consums.forEach((consum) => {
    const item = document.createElement("div");
    item.classList.add("suggestion-item");
    item.textContent = ` - ${consum.unit_price} FRW -->${consum.name_consommable}`;
    item.onclick = () => insertValueConsum(consum);
    dropdown.appendChild(item);
  });

  dropdown.style.display = consums.length > 0 ? "block" : "none";
}
function showActs(acts) {
  const dropdown = document.getElementById("searchResultsActs");
  dropdown.innerHTML = ""; // Clear previous suggestions

  acts.forEach((act) => {
    const item = document.createElement("div");
    item.classList.add("suggestion-item");
    item.textContent = ` - ${act.price} FRW -->${act.act}`;
    item.onclick = () => insertValueActs(act);
    dropdown.appendChild(item);
  });

  dropdown.style.display = acts.length > 0 ? "block" : "none";
}
function showHosp(hosps) {
  const dropdown = document.getElementById("searchResultsHosp");
  dropdown.innerHTML = ""; // Clear previous suggestions

  hosps.forEach((hosp) => {
    const item = document.createElement("div");
    item.classList.add("suggestion-item");
    item.textContent = ` - ${hosp.price} FRW -->${hosp.act}`;
    item.onclick = () => insertValueHosp(hosp);
    dropdown.appendChild(item);
  });

  dropdown.style.display = hosps.length > 0 ? "block" : "none";
}

function insertValue(suggestion) {
  document.getElementById("searchConsult").value = suggestion.act;
  document.getElementById("price").value = suggestion.price;
  document.getElementById("searchResultsConsult").style.display = "none";
}
function insertValueExam(exam) {
  document.getElementById("searchExams").value = exam.act;
  document.getElementById("priceExam").value = exam.price;
  document.getElementById("searchResultsExams").style.display = "none";
}
function insertValueDiag(diag) {
  document.getElementById("searchDiag").value = diag.english;
  document.getElementById("diagid").value = diag.id;
  document.getElementById("searchResultsDiag").style.display = "none";
}
function insertValueSecondDiag(second) {
  document.getElementById("searchSecondDiag").value = second.english;
  document.getElementById("diagid").value = second.id;
  document.getElementById("searchResultsSecondDiag").style.display = "none";
}
function insertValueConsum(consum) {
  document.getElementById("searchConsum").value = consum.act;
  document.getElementById("priceConsum").value = consum.price;
  document.getElementById("searchResultsConsum").style.display = "none";
}
function insertValueActs(act) {
  document.getElementById("searchActs").value = act.act;
  document.getElementById("priceActs").value = act.price;
  document.getElementById("searchResultsActs").style.display = "none";
}
function insertValueHosp(hosp) {
  document.getElementById("searchHosp").value = hosp.act;
  document.getElementById("priceHosp").value = hosp.price;
  document.getElementById("searchResultsHosp").style.display = "none";
}