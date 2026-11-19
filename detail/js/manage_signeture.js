const canvas = document.getElementById("signatureCanvas");
const ctx = canvas.getContext("2d");
let drawing = false;

// Drawing logic
canvas.addEventListener("mousedown", (e) => {
  drawing = true;
  ctx.beginPath();
  ctx.moveTo(e.offsetX, e.offsetY);
});
canvas.addEventListener("mousemove", (e) => {
  if (drawing) {
    ctx.lineTo(e.offsetX, e.offsetY);
    ctx.stroke();
  }
});
canvas.addEventListener("mouseup", () => (drawing = false));
canvas.addEventListener("mouseleave", () => (drawing = false));

// Clear signature
document.getElementById("clearSig").addEventListener("click", () => {
  ctx.clearRect(0, 0, canvas.width, canvas.height);
});

// Save and upload signature
document.getElementById("saveSig").addEventListener("click", () => {
  const dataURL = canvas.toDataURL("image/png");
  const code = document.getElementById("clientId").value;
  const date = document.getElementById("clientDate").value;

  fetch(base_url + "../app/api/insert_signature.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded",
    },
    body: new URLSearchParams({
      image: dataURL,
      client: code,
      date: date,
    }),
  })
    .then((response) => response.text())
    .then((result) => {
      alert(result + " Signature uploaded successfully.");

      const sigLink = document.getElementById("signatureLink");
      const lowerResult = result.toLowerCase();

      // If success or already exists, stop blinking and show green
      if (
        lowerResult.includes("✅") ||
        lowerResult.includes("already exists")
      ) {
        sigLink.classList.remove("bg-danger", "blinking");
        sigLink.classList.add("bg-success");
        sigLink.textContent = "Signature Available ✔️";
      }

      // Close all modals
      document.querySelectorAll(".modal.show").forEach((modalEl) => {
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();
      });
    })
    .catch((err) => {
      alert("❌ Error uploading signature.");
      console.error(err);
    });
});

// Fetch and display signature if exists
document.addEventListener("DOMContentLoaded", () => {
  const clientId = document.getElementById("clientId").value;
  const date = document.getElementById("clientDate").value;
  const sigLink = document.getElementById("signatureLink");

  fetch(
    base_url`../app/api/check_signature.php?client=${clientId}&date=${date}`
  )
    .then((response) => response.text())
    .then((result) => {
      if (result.trim() === "exists") {
        sigLink.classList.remove("bg-danger", "blinking");
        sigLink.classList.add("bg-success");
        sigLink.innerHTML = "Signature Available ✔️";
      } else {
        sigLink.classList.add("bg-danger", "blinking");
        sigLink.classList.remove("bg-success");
        sigLink.innerHTML = `<font size="-1">Click To Upload Client's Signature</font><br>
                  <font size="-4"><strong>NB:</strong> NI ICYAHA GIHANWA N'AMATEGEKO GUSINYIRA UNDI</font>`;
      }
    })
    .catch((err) => console.error("Failed to check signature:", err));
});
