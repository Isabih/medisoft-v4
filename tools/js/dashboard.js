function refreshDashboard() {
  fetch("php/dashboard_cards.php?" + new Date().getTime())
    .then((response) => response.text())

    .then((html) => {
      document.getElementById("facility-grid").innerHTML = html;
    })

    .catch((error) => {
      console.error(error);
    });
}

// Refresh every 10 seconds
setInterval(refreshDashboard, 2000);
