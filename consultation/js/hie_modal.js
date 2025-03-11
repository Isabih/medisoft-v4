function showRhiHistory() {
  const popup = document.getElementById('historyPopup');
  if (popup) {
    popup.style.display = 'block'; // Show the modal
  } else {
    alert('History popup is not found. Please check your modal setup.');
  }
}

function closePopup() {
  const popup = document.getElementById('historyPopup');
  if (popup) {
    popup.style.display = 'none'; // Hide the modal
  }
}

	// Function to apply date filter
	function applyFilter() {
		const fromDate = document.getElementById('fromDate').value;
		const toDate = document.getElementById('toDate').value;
		const tables = ['encountersTable', 'medicationsTable'];

		tables.forEach(tableId => {
			const table = document.getElementById(tableId);
			if (table) {
				Array.from(table.rows).slice(1).forEach(row => {
					const dateCell = row.cells[1];
					if (dateCell) {
						const rowDate = new Date(dateCell.textContent.trim());
						const from = fromDate ? new Date(fromDate) : null;
						const to = toDate ? new Date(toDate) : null;
						row.style.display = (from && rowDate < from) || (to && rowDate > to) ? 'none' : '';
					}
				});
			}
		});
}
  
	function resetFilter() {
		document.getElementById('fromDate').value = '';
		document.getElementById('toDate').value = '';
		applyFilter(); // Show all rows
	}

	// Function to search the table data
	function searchTable() {
		const query = document.getElementById('searchInput').value.toLowerCase();
		const tables = ['encountersTable', 'medicationsTable'];

		tables.forEach(tableId => {
			const table = document.getElementById(tableId);
			if (table) {
				const rows = table.getElementsByTagName('tr');
				for (let i = 1; i < rows.length; i++) {
					const cells = rows[i].getElementsByTagName('td');
					let match = false;

					// Check if any cell in the row matches the search query
					for (let j = 0; j < cells.length; j++) {
						if (cells[j].textContent.toLowerCase().includes(query)) {
							match = true;
							break;
						}
					}

					rows[i].style.display = match ? '' : 'none'; // Show/hide rows based on match
				}
			}
		});
	}

	// Function to close the popup
	function closePopup() {
		document.getElementById('historyPopup').style.display = 'none';
}
  
function printPopupContent() {
  const popupContent = document.querySelector('#historyPopup .modal-content');
  if (popupContent) {
    // Create a new window for printing
    const printWindow = window.open('', '_blank', 'width=800,height=600');
    printWindow.document.write(`
      <html>
      <head>
        <title>Print Rwanda Health Information Exchange . History</title>
        <link href="../bootstrap/css/bootstrap.min.css" rel="stylesheet">
        <style>
          body { font-family: Arial, sans-serif; margin: 20px; }
          .table { width: 100%; margin-bottom: 1rem; color: #212529; }
          .table-bordered { border: 1px solid #dee2e6; }
          .table thead th { vertical-align: bottom; border-bottom: 2px solid #dee2e6; }
          .table-bordered th, .table-bordered td { border: 1px solid #dee2e6; }
        </style>
      </head>
      <body>
        ${popupContent.innerHTML} <!-- Include only the content inside the modal -->
      </body>
      </html>
    `);
    printWindow.document.close(); // Close the document
    printWindow.focus(); // Focus on the new window
    printWindow.print(); // Trigger the print dialog
    printWindow.close(); // Close the print window after printing
  } else {
    alert('Popup content not found!');
  }
}

function toggleDetails(rowId) {
  document.querySelectorAll("[id^=details]").forEach(el => el.style.display = "none");
  const row = document.getElementById(rowId);
  row.style.display = row.style.display === 'none' ? '' : 'none';
}

function fetchExternalData() {
  const upid = document.getElementById('upidInput').value.trim();
  if (!upid) {
    alert("Please enter a valid UPID.");
    return;
  }

  // API URLs
  const clientUrl = `$hie_url/clientregistry/Patient?identifier=${encodeURIComponent(upid)}`;
  const encountersUrl = `$hie_url/shr/Encounter?searchSet=ANY&value=${encodeURIComponent(upid)}&page=1&size=10000`;

  // Fetch Patient Data
  fetch(clientUrl, {
      headers: {
        "Authorization": "Basic " + btoa("$hie_username:$hie_password")
      }
    })
    .then(response => response.json())
    .then(patientData => {
      if (!patientData.entry || !patientData.entry[0]) {
        throw new Error("Patient not found.");
      }
      const patient = patientData.entry[0].resource;
      const patientInfo = `
          <div class="p-2 bg-light rounded">
              <strong>Client:</strong> ${patient.name[0]?.family ?? 'N/A'} ${patient.name[0]?.given[0] ?? 'N/A'} |
              <strong>Gender:</strong> ${patient.gender ?? 'N/A'} |
              <strong>DOB:</strong> ${patient.birthDate ?? 'N/A'}
          </div>
      `;

      document.getElementById('externalEncountersList').innerHTML = patientInfo + "<h5>Encounters:</h5>";

      // Fetch Encounters
      return fetch(encountersUrl, {
        headers: {
          "Authorization": "Basic " + btoa("$hie_username:$hie_password")
        }
      });
    })
    .then(response => response.json())
    .then(encountersData => {
      if (!encountersData.entry) {
        document.getElementById('externalEncountersList').innerHTML += "<p>No Encounters found.</p>";
        return;
      }

      let encountersHTML = '<div class="accordion" id="externalEncounterAccordion">';
      const groupedEncounters = {};

      // Group Encounters by Date & Location
      encountersData.entry.forEach(entry => {
        const encounter = entry.resource;
        const date = encounter.period?.start ? encounter.period.start.split("T")[0] : "Unknown Date";
        const location = encounter.location?.[0]?.location?.display ?? "Unknown Location";

        if (!groupedEncounters[date]) {
          groupedEncounters[date] = {};
        }
        if (!groupedEncounters[date][location]) {
          groupedEncounters[date][location] = [];
        }
        groupedEncounters[date][location].push(encounter);
      });

      // Generate HTML for grouped encounters
      Object.keys(groupedEncounters).sort().reverse().forEach(date => {
        Object.keys(groupedEncounters[date]).forEach(location => {
          const encounters = groupedEncounters[date][location];
          const accordionId = "collapse" + btoa(date + location);

          encountersHTML += `
                  <div class="card">
                      <div class="card-header bg-info h3">
                          <h5 class="mb-0">
                              <button class="btn btn-link text-white" type="button" data-toggle="collapse" data-target="#${accordionId}">
                                  📍 <font size=+1>${location}</font> | 📅 <font size=+1>${date}</font> | 
                                  <strong>(${encounters.length} Encounter${encounters.length > 1 ? 's' : ''})</strong>
                              </button>
                          </h5>
                      </div>
                      <div id="${accordionId}" class="collapse" data-parent="#externalEncounterAccordion">
                          <div class="card-body">
                              <table class="table table-bordered">
                                  <thead>
                                      <tr>
                                          <th>#</th>
                                          <th>Type</th>
                                          <th>Actions</th>
                                      </tr>
                                  </thead>
                                  <tbody>`;

          let index = 1;
          encounters.forEach(encounter => {
            const encounterId = encounter.id ?? "N/A";
            const type = encounter.type?.[0]?.coding?.[0]?.display ?? "N/A";
            const observationsUrl = `$hie_url/shr/Observation?searchSet=encounter&value=${encodeURIComponent(encounterId)}`;

            encountersHTML += `
                      <tr>
                          <td>${index++}</td>
                          <td>${type}</td>
                          <td>
                              <button class="btn btn-info btn-sm" onclick="fetchObservations('${observationsUrl}', '${encounterId}')">
                                  <i class="fas fa-eye"></i> View More
                              </button>
                          </td>
                      </tr>
                      <tr id="details-${encounterId}" style="display: none;">
                          <td colspan="3">
                              <div id="obs-${encounterId}">Loading observations...</div>
                          </td>
                      </tr>`;
          });

          encountersHTML += `</tbody></table></div></div></div>`;
        });
      });

      encountersHTML += "</div>";
      document.getElementById('externalEncountersList').innerHTML += encountersHTML;
    })
    .catch(error => {
      document.getElementById('externalEncountersList').innerHTML = `<p class="text-danger">${error.message}</p>`;
    });
}

function fetchObservations(url, encounterId) {
  fetch(url, {
      headers: {
        "Authorization": "Basic " + btoa("$hie_username:$hie_password")
      }
    })
    .then(response => response.json())
    .then(data => {
      const observations = data.entry?.map(entry => `<li>${entry.resource.code?.coding?.[0]?.display ?? "N/A"}: ${entry.resource.valueQuantity?.value ?? "N/A"}</li>`).join("") || "<li>No Observations</li>";
      document.getElementById(`obs-${encounterId}`).innerHTML = `<ul>${observations}</ul>`;
      document.getElementById(`details-${encounterId}`).style.display = "table-row";
    });
}

function closeExternalPopup() {
  document.getElementById('externalEncounterPopup').style.display = "none";
}
function openExternalPopup() {
  document.getElementById('externalEncounterPopup').style.display = "block";
}