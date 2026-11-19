const searchInput = document.getElementById('searchInput');
const tableBody = document.getElementById('tableBody');
searchInput.addEventListener('input', function() {
  const searchValue = this.value.toLowerCase();

  // Loop through each row in the table body
  const rows = tableBody.getElementsByTagName('tr');
  for (let i = 0; i < rows.length; i++) {
    const row = rows[i];
    const cells = row.getElementsByTagName('td');

    // Check if any cell in the row contains the search value
    let found = false;
    for (let j = 0; j < cells.length; j++) {
      const cellValue = cells[j].textContent.toLowerCase();
      if (cellValue.includes(searchValue)) {
        found = true;
        break;
      }
    }

    // Show or hide the row based on search result
    if (found) {
      row.style.display = '';
    } else {
      row.style.display = 'none';
    }
  }
});

function toggleFamilyHead() {
  let insurance = document.getElementById("insurance").value;
  let familyHeadContainer = document.getElementById("familyHeadContainer");

  if (insurance === "MUSA") {
    familyHeadContainer.style.display = "block";
  } else {
    familyHeadContainer.style.display = "none";
  }
}