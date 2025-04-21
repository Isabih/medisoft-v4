

document.getElementById("payer-btn").addEventListener("click", function () {
  const button = this;

  // Check if already clicked (to print instead)
  if (button.classList.contains("btn-success")) {
    document.getElementById("receipt-iframe").contentWindow.print();
    return;
  }

  // Gather form data
  const client_id = document.querySelector('input[name="client_id"]').value;
  const receipt_date = document.querySelector('input[name="date"]').value;

  // Disable the button while processing
  button.disabled = true;
  button.innerHTML = "<span>Processing...</span>";

  // Send the data to insert into receipt
  fetch("http://localhost/hie/medisoft/app/api/insert_receipt.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      client_id: client_id,
      receipt_date: receipt_date,
      all: 1,
    }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.status === "success") {
        // Change button appearance
        button.classList.remove("btn-primary");
        button.classList.add("btn-success");
        button.innerHTML = "<span>PRINT</span>";
        button.disabled = false;

        // Style iframe (optional)
        const iframe = document.getElementById("receipt-iframe");
        iframe.style.border = "2px solid green";
      } else {
        alert("Error: " + data.message);
        button.innerHTML = "<span>PAYER</span>";
        button.disabled = false;
      }
    })
    .catch((err) => {
      console.error(err);
      alert("Failed to insert receipt");
      button.innerHTML = "<span>PAYER</span>";
      button.disabled = false;
    });
});
