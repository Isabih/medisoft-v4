async function fetchConsults(query, insu) {
  // const insu = 2; // Change this dynamically if needed
  const type = "consultation";
  const url =
    base_url +
    `../app/api/get_act.php?type=${type}&insu=${insu}&query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showConsult(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
async function fetchExam(query, insu) {
  // const insu = 2; // Change this dynamically if needed
  const type = "laboratoire";
  const url =
    base_url +
    `../app/api/get_act.php?type=${type}&insu=${insu}&query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showExams(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}

async function fetchRapidExam(query, insu) {
  // const insu = 2; // Change this dynamically if needed
  const type = "laboratoire";
  const url =
    base_url +
    `../app/api/lab_results/get_rapid_exam.php?type=${type}&insu=${insu}&query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showRapidExams(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}

async function fetchDiag(query) {
  const url = base_url + `../app/api/get_diagnostic.php?query=${query}`;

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
  const url = base_url + `../app/api/get_diagnostic_sec.php?query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showSecondDiag(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
async function fetchConsum(query, insu) {
  // const insu = 2; // Change this dynamically if needed
  const type = "consommable";
  const url =
    base_url + `../app/api/get_consumable.php?insu=${insu}&query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showConsum(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
async function fetchConsumDetails(query) {
  // const insu = 2; // Change this dynamically if needed
  const type = "consommable";
  const url = base_url + `../app/api/get_consumable_no_med.php?query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showConsumDetails(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
async function fetchActsDetails(query, insu) {
  const url =
    base_url + `../app/api/get_act_not_insured.php?insu=${insu}&query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showActsDetails(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
async function fetchActs(query, insu) {
  // const insu = 2; // Change this dynamically if needed
  const type = "soins";
  // alert("Fetching acts for type: " + type + ", insurance: " + insu + ", query: " + query);
  const url =
    base_url +
    `../app/api/get_act.php?type=${type}&insu=${insu}&query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showActs(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
async function fetchHosp(query, insu) {
  // const insu = 2; // Change this dynamically if needed
  const type = "hospitalisation";
  const url =
    base_url +
    `../app/api/get_act.php?type=${type}&insu=${insu}&query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showHosp(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
async function fetchAmb(query, insu) {
  // const insu = 2; // Change this dynamically if needed
  const type = "ambulance";
  const url =
    base_url +
    `../app/api/get_act.php?type=${type}&insu=${insu}&query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showAmb(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
function showConsult(consults) {
  const dropdown = document.getElementById("searchResultsConsult");
  dropdown.innerHTML = ""; // Clear previous consults

  consults.forEach((consult) => {
    const item = document.createElement("div");
    item.classList.add("suggestion-item");
    item.textContent = ` - ${consult.price} FRW -->${consult.act}`;
    item.onclick = () => insertValueConsult(consult);
    dropdown.appendChild(item);
  });

  dropdown.style.display = consults.length > 0 ? "block" : "none";
}
function showExams(exams) {
  const dropdown = document.getElementById("searchResultsExams");
  dropdown.innerHTML = ""; // Clear previous suggestions

  exams.forEach((exam) => {
    const item = document.createElement("div");
    item.classList.add("suggestion-item");
    item.textContent = ` - ${exam.price} FRW -->${exam.act}`;
    item.onclick = () => insertValueExam(exam);
    dropdown.appendChild(item);
  });

  dropdown.style.display = exams.length > 0 ? "block" : "none";
}
function showRapidExams(exams) {
  const dropdown = document.getElementById("searchResultsRapidExams");
  dropdown.innerHTML = ""; // Clear previous suggestions

  exams.forEach((exam) => {
    const item = document.createElement("div");
    item.classList.add("suggestion-item");
    item.textContent = ` - ${exam.price} FRW -->${exam.act}`;
    item.onclick = () => insertValueRapidExam(exam);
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
    item.textContent = ` - ${second.id} --:${second.diagnostic} `;
    item.onclick = () => insertValueSecondDiag(second);
    dropdown.appendChild(item);
  });

  dropdown.style.display = seconds.length > 0 ? "block" : "none";
}
function showConsumDetails(consums) {
  const dropdown = document.getElementById("searchResultsConsumDetails");
  dropdown.innerHTML = ""; // Clear previous suggestions

  consums.forEach((consum) => {
    const item = document.createElement("div");
    item.classList.add("list-group-item", "list-group-item-action");

    // item.classList.add("suggestion-item");
    item.textContent = ` - ${consum.unit_price} FRW -->${consum.name_consommable}`;
    item.onclick = () => insertValueConsumDetails(consum);
    dropdown.appendChild(item);
  });

  dropdown.style.display = consums.length > 0 ? "block" : "none";
}
function showConsum(consums) {
  const dropdown = document.getElementById("searchResultsConsum");
  dropdown.innerHTML = ""; // Clear previous suggestions

  consums.forEach((consum) => {
    const item = document.createElement("div");
    item.classList.add("list-group-item", "list-group-item-action");

    // item.classList.add("suggestion-item");
    item.textContent = ` - ${consum.unit_price} FRW -->${consum.name_consommable}`;
    item.onclick = () => insertValueConsum(consum);
    dropdown.appendChild(item);
  });

  dropdown.style.display = consums.length > 0 ? "block" : "none";
}
function showActsDetails(acts) {
  const dropdown = document.getElementById("searchResultsActsDetails");
  dropdown.innerHTML = ""; // Clear previous suggestions

  acts.forEach((act) => {
    const item = document.createElement("div");
    item.classList.add("list-group-item", "list-group-item-action");

    // item.classList.add("suggestion-item");
    item.textContent = ` - ${act.price} FRW -->${act.act}`;
    item.onclick = () => insertValueActsDetails(act);
    dropdown.appendChild(item);
  });

  dropdown.style.display = acts.length > 0 ? "block" : "none";
}
function showActs(acts) {
  const dropdown = document.getElementById("searchResultsActs");
  dropdown.innerHTML = ""; // Clear previous suggestions

  acts.forEach((act) => {
    const item = document.createElement("div");
    item.classList.add("list-group-item", "list-group-item-action");

    // item.classList.add("suggestion-item");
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
//
function showAmb(amb) {
  const dropdown = document.getElementById("searchResultsAmb");
  dropdown.innerHTML = ""; // Clear previous suggestions

  amb.forEach((amb) => {
    const item = document.createElement("div");
    item.classList.add("list-group-item", "list-group-item-action");
    item.textContent = ` - ${amb.price} FRW -->${amb.act}`;
    item.onclick = () => insertValueAmb(amb);
    dropdown.appendChild(item);
  });

  dropdown.style.display = amb.length > 0 ? "block" : "none";
}
//
async function fetchDrugs(query) {
  if (query.length < 1) {
    document.getElementById("searchResultsDrugs").style.display = "none";
    return;
  }

  const url = base_url + `../app/api/get_drug.php?query=${query}`;

  try {
    const response = await fetch(url);
    if (!response.ok) throw new Error("API Error");
    const data = await response.json();
    showDrugs(data);
  } catch (error) {
    console.error("Error fetching data:", error);
  }
}
//
function showDrugs(drugs) {
  const dropdown = document.getElementById("searchResultsDrugs");
  dropdown.innerHTML = ""; // Clear previous searchResultsDrugs

  drugs.forEach((drug) => {
    const item = document.createElement("div");
    item.classList.add("list-group-item", "list-group-item-action");
    item.textContent = `${drug.description} - ${drug.unit_price} FRW`;
    item.onclick = () => insertValueDrug(drug);
    dropdown.appendChild(item);
  });

  dropdown.style.display = drugs.length > 0 ? "block" : "none";
}
//
function updateStockMessage() {
  let availableQty = parseInt(document.getElementById("qtty").value || 0);
  let feedback = document.getElementById("qty-feedback");

  if (availableQty === 0) {
    feedback.innerHTML = `<div class="alert alert-danger">🚨 Stock Out!</div>`;
  } else {
    feedback.innerHTML = `<div class="alert alert-info">📦 Stock Available: <strong>${availableQty}</strong></div>`;
  }
}
//
function checkQuantity() {
  let availableQty = parseInt($("#qtty").val() || 0);
  let enteredQty = parseInt($("#quantity").val() || 0);
  let submitBtn = $("#okConsult");
  let posologieInput = $("input[name='posologie']");
  let durationInput = $("input[name='duration']");

  if (availableQty === 0 || enteredQty === 0 || enteredQty > availableQty) {
    submitBtn.prop("disabled", true);
    posologieInput.prop("disabled", true);
    durationInput.prop("disabled", true);
  } else {
    submitBtn.prop("disabled", false);
    posologieInput.prop("disabled", false);
    durationInput.prop("disabled", false);
  }
}
//
function updateStockMessageConsum() {
  let availableQty = parseInt(document.getElementById("qttyConsum").value || 0);
  let feedback = document.getElementById("qtyconsum-feedback");

  if (availableQty === 0) {
    feedback.innerHTML = `<div class="alert alert-danger">🚨 Stock Out!</div>`;
  } else {
    feedback.innerHTML = `<div class="alert alert-info">📦 Stock Available: <strong>${availableQty}</strong></div>`;
  }
}
//
function checkQuantityConsum() {
  let availableQty = parseInt($("#qttyConsum").val() || 0);
  let enteredQty = parseInt($("#quantityConsum").val() || 0);
  let feedback = $("#qtyconsum-feedback");

  if (enteredQty > availableQty) {
    feedback.html(
      `<div class="alert alert-warning">⚠ Only ${availableQty} available.</div>`,
    );
    $("#okConsult").prop("disabled", true);
  } else if (availableQty > 0 && enteredQty > 0) {
    feedback.html(
      `<div class="alert alert-success">✅ Sufficient stock: <strong>${availableQty}</strong> available.</div>`,
    );
    $("#okConsult").prop("disabled", false);
  } else {
    feedback.html("");
    $("#okConsult").prop("disabled", true);
  }
}
//
function checkQuantityConsumDetail() {
  let availableQtyDetail = parseInt($("#availableQtyDetail").val() || 0);
  let enteredQty = parseInt($("#quantityConsum").val() || 0);
  let feedback = $("#qtyconsum-feedback");

  if (enteredQty > availableQtyDetail) {
    feedback.html(
      `<div class="alert alert-warning">⚠ Only ${availableQtyDetail} available.</div>`,
    );
    $("#okConsult").prop("disabled", true);
  } else if (availableQtyDetail > 0 && enteredQty > 0) {
    feedback.html(
      `<div class="alert alert-success">✅ Sufficient stock: <strong>${availableQtyDetail}</strong> available.</div>`,
    );
    $("#okConsult").prop("disabled", false);
  } else {
    feedback.html("");
    $("#okConsult").prop("disabled", true);
  }
}
// consultation
function checkQuantityConsum() {
  let availableQtyDetail = parseInt($("#qttyConsum").val() || 0);
  let enteredQty = parseInt($("#quantityConsum").val() || 0);
  let feedback = $("#qtyconsum-feedback");

  if (enteredQty > availableQtyDetail) {
    feedback.html(
      `<div class="alert alert-warning">⚠ Only ${availableQtyDetail} available.</div>`,
    );
    $("#okConsult").prop("disabled", true);
  } else if (availableQtyDetail > 0 && enteredQty > 0) {
    feedback.html(
      `<div class="alert alert-success">✅ Sufficient stock: <strong>${availableQtyDetail}</strong> available.</div>`,
    );
    $("#okConsult").prop("disabled", false);
  } else {
    feedback.html("");
    $("#okConsult").prop("disabled", true);
  }
}

function insertValueConsult(consult) {
  document.getElementById("searchConsult").value = consult.act;
  document.getElementById("price").value = consult.price;
  document.getElementById("consult_id").value = consult.act_id;
  document.getElementById("insured").value = consult.insured;
  document.getElementById("searchResultsConsult").style.display = "none";
}
function insertValueExam(exam) {
  document.getElementById("searchExams").value = exam.act;
  document.getElementById("priceExam").value = exam.price;
  document.getElementById("act_id").value = exam.act_id;
  document.getElementById("insured_exam").value = exam.insured;
  document.getElementById("searchResultsExams").style.display = "none";
}
function insertValueRapidExam(exam) {
  document.getElementById("searchRapidExams").value = exam.act;
  document.getElementById("priceRapidExam").value = exam.price;
  document.getElementById("rapid_act_id").value = exam.act_id;
  document.getElementById("rapid_insured_exam").value = exam.insured;
  document.getElementById("searchResultsRapidExams").style.display = "none";
}
function insertValueDiag(diag) {
  document.getElementById("searchDiag").value = diag.english;
  document.getElementById("diagid").value = diag.id;
  document.getElementById("searchResultsDiag").style.display = "none";
}
function insertValueDrug(drug) {
  document.getElementById("searchDrugs").value = drug.description;
  document.getElementById("pricedrug").value = drug.unit_price;
  document.getElementById("drug_id").value = drug.prod_id;
  document.getElementById("qtty").value = drug.qtty;
  document.getElementById("insured_drug").value = drug.insured;
  document.getElementById("searchResultsDrugs").style.display = "none";
  updateStockMessage(); // Update stock message
}
function insertValueSecondDiag(second) {
  document.getElementById("searchSecondDiag").value = second.diagnostic;
  document.getElementById("secdiagid").value = second.id;
  document.getElementById("searchResultsSecondDiag").style.display = "none";
}
function insertValueConsum(consum) {
  document.getElementById("searchConsum").value = consum.name_consommable;
  document.getElementById("priceConsum").value = consum.unit_price;
  document.getElementById("consum_id").value = consum.id;
  document.getElementById("qttyConsum").value = consum.qtty;
  document.getElementById("insured-consum").value = consum.insured;
  document.getElementById("searchResultsConsum").innerHTML = "";
  document
    .getElementById("searchResultsConsum")
    .style.setProperty("display", "none", "important");
  document.getElementById("quantityConsum").value = ""; // Reset quantity input
  $("#okConsult").prop("disabled", true);
}
function insertValueConsumDetails(consum) {
  document.getElementById("searchConsumDetail").value = consum.name_consommable;
  document.getElementById("priceConsumDetail").value = consum.unit_price;
  document.getElementById("consum_id_detail").value = consum.id;
  document.getElementById("availableQtyDetail").value = consum.qtty;
  document.getElementById("insured-consum_detail").value = consum.insured;
  document.getElementById("searchResultsConsumDetails").style.display = "none";
}

function insertValueActs(act) {
  document.getElementById("searchActs").value = act.act;
  document.getElementById("act_med_id").value = act.act_id;
  document.getElementById("priceActs").value = act.price;
  document.getElementById("insured_acts").value = act.insured;
  document.getElementById("searchResultsActs").style.display = "none";
}
function insertValueActsDetails(act) {
  document.getElementById("searchActsDetails").value = act.act;
  document.getElementById("act_med_id_details").value = act.act_id;
  document.getElementById("priceActsDetails").value = act.price;
  document.getElementById("insured_acts_details").value = act.insured;
  document.getElementById("searchResultsActsDetails").style.display = "none";
}
function insertValueHosp(hosp) {
  document.getElementById("searchHosp").value = hosp.act;
  document.getElementById("act_hosp_id").value = hosp.act_id;
  document.getElementById("priceHosp").value = hosp.price;
  document.getElementById("insured_hosp").value = hosp.insured;
  document.getElementById("searchResultsHosp").style.display = "none";
}
function insertValueAmb(amb) {
  document.getElementById("searchAmb").value = amb.act;
  document.getElementById("act_amb_id").value = amb.act_id;
  document.getElementById("priceAmb").value = amb.price;
  document.getElementById("insured_amb").value = amb.insured;
  document.getElementById("searchResultsAmb").style.display = "none";
}
// tabs switch
