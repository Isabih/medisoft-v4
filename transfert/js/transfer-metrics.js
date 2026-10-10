(function () {
  const BASE = window.TRANSFER_METRICS_BASE || "../transfert/api/";
  let chart = null;

  const monthSelect = document.getElementById("metricsMonth");
  const yearSelect = document.getElementById("metricsYear");
  const applyBtn = document.getElementById("applyMetricsBtn");
  const printBtn = document.getElementById("printMetricsBtn");

  function fillYearOptions() {
    if (!yearSelect) return;
    yearSelect.innerHTML = "";
    const current = new Date().getFullYear();
    for (let y = current; y >= current - 5; y--) {
      const opt = document.createElement("option");
      opt.value = String(y);
      opt.textContent = String(y);
      yearSelect.appendChild(opt);
    }
  }

  function setCards(summary) {
    const map = {
      cardTotal: summary.total,
      cardReferral: summary.referral,
      cardNormal: summary.normal_transfer,
      cardCounter: summary.counter_referral,
      cardCompleted: summary.completed,
      cardTransport: summary.with_transport,
    };
    Object.entries(map).forEach(([id, val]) => {
      const el = document.getElementById(id);
      if (el) el.textContent = val ?? 0;
    });
  }

  function renderChart(metrics) {
    const canvas = document.getElementById("transferChart");
    if (!canvas || typeof Chart === "undefined") return;

    if (chart) chart.destroy();

    chart = new Chart(canvas, {
      type: "bar",
      data: {
        labels: metrics.labels,
        datasets: [
          {
            label: "Referral",
            data: metrics.by_type.referral,
            backgroundColor: "rgba(11, 94, 215, 0.75)",
            stack: "transfers",
          },
          {
            label: "Normal Transfer",
            data: metrics.by_type.normal_transfer,
            backgroundColor: "rgba(25, 135, 84, 0.75)",
            stack: "transfers",
          },
          {
            label: "Counter Referral",
            data: metrics.by_type.counter_referral,
            backgroundColor: "rgba(111, 66, 193, 0.75)",
            stack: "transfers",
          },
        ],
      },
      options: {
        responsive: true,
        plugins: {
          legend: { position: "top" },
          title: {
            display: true,
            text: "Daily transfers — " + metrics.month_name,
          },
        },
        scales: {
          x: { stacked: true, title: { display: true, text: "Day of month" } },
          y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } },
        },
      },
    });

    const titleEl = document.getElementById("metricsTitle");
    if (titleEl) titleEl.textContent = "Transfer Metrics — " + metrics.month_name;
  }

  function loadMetrics() {
    const params = new URLSearchParams({
      year: yearSelect?.value || new Date().getFullYear(),
      month: monthSelect?.value || new Date().getMonth() + 1,
    });

    fetch(BASE + "transfer_metrics.php?" + params.toString())
      .then((r) => r.json())
      .then((res) => {
        if (res.status !== "success" || !res.metrics) return;
        setCards(res.metrics.summary || {});
        renderChart(res.metrics);
      })
      .catch(console.error);
  }

  fillYearOptions();
  if (yearSelect) yearSelect.value = String(new Date().getFullYear());
  if (monthSelect) monthSelect.value = String(new Date().getMonth() + 1);
  applyBtn?.addEventListener("click", loadMetrics);
  printBtn?.addEventListener("click", () => window.print());
  document.addEventListener("DOMContentLoaded", loadMetrics);
})();
