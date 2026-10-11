const districtSelect = document.getElementById("district");
const sectorSelect = document.getElementById("sector");
const cellSelect = document.getElementById("cell");
const villageSelect = document.getElementById("village");

const sectorWrapper = document.getElementById("sectorWrapper");
const cellWrapper = document.getElementById("cellWrapper");
const villageWrapper = document.getElementById("villageWrapper");

// Fetch districts on page load
fetch("insurances/php/fetch_districts.php")
  .then((response) => response.json())
  .then((data) => {
    if (data.error) {
      console.error(data.error);
      return;
    }
    data.forEach((district) => {
      const option = document.createElement("option");
      option.value = district.district_id;
      option.textContent = district.district;
      districtSelect.appendChild(option);
    });
  })
  .catch((error) => console.error("Error fetching districts:", error));

districtSelect.addEventListener("change", () => {
  const districtId = districtSelect.value;
  sectorSelect.innerHTML =
    '<option value="" disabled selected>Select a sector</option>';
  cellSelect.innerHTML =
    '<option value="" disabled selected>Select a cell</option>';
  villageSelect.innerHTML =
    '<option value="" disabled selected>Select a village</option>';

  sectorWrapper.style.display = "block";
  cellWrapper.style.display = "none";
  villageWrapper.style.display = "none";

  fetch(`insurances/php/fetch_sectors.php?district_id=${districtId}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.error) {
        console.error(data.error);
        return;
      }
      data.forEach((sector) => {
        const option = document.createElement("option");
        option.value = sector.sector_id;
        option.textContent = sector.sector;
        sectorSelect.appendChild(option);
      });
    })
    .catch((error) => console.error("Error fetching sectors:", error));
});

sectorSelect.addEventListener("change", () => {
  const sectorId = sectorSelect.value;
  cellSelect.innerHTML =
    '<option value="" disabled selected>Select a cell</option>';
  villageSelect.innerHTML =
    '<option value="" disabled selected>Select a village</option>';

  cellWrapper.style.display = "block";
  villageWrapper.style.display = "none";

  fetch(`insurances/php/fetch_cells.php?sector_id=${sectorId}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.error) {
        console.error(data.error);
        return;
      }
      data.forEach((cell) => {
        const option = document.createElement("option");
        option.value = cell.cell_id;
        option.textContent = cell.cell;
        cellSelect.appendChild(option);
      });
    })
    .catch((error) => console.error("Error fetching cells:", error));
});

cellSelect.addEventListener("change", () => {
  const cellId = cellSelect.value;
  villageSelect.innerHTML =
    '<option value="" disabled selected>Select a village</option>';

  villageWrapper.style.display = "block";

  fetch(`insurances/php/fetch_villages.php?cell_id=${cellId}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.error) {
        console.error(data.error);
        return;
      }
      data.forEach((village) => {
        const option = document.createElement("option");
        option.value = village.village_id;
        option.textContent = village.village;
        villageSelect.appendChild(option);
      });
    })
    .catch((error) => console.error("Error fetching villages:", error));
});
