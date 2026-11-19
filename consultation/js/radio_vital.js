document.addEventListener("DOMContentLoaded", function () {
  // Load saved value
  fetch(
    `../app/api/opd/get_radio_vital.php?patient_id=${patient_id}&vital_id=${vital_id}&service=${service}&date_sql=${date_sql}`
  )
    .then((res) => res.json())
    .then((data) => {
      if (data.status === "success" && data.value) {
        document.querySelector(
          `input[name="zone"][value="${data.value}"]`
        ).checked = true;
      }
    });

  // Save on change
  document.querySelectorAll('input[name="zone"]').forEach((radio) => {
    radio.addEventListener("change", function () {
      let formData = new FormData();
      formData.append("patient_id", patient_id);
      formData.append("vital_id", vital_id);
      formData.append("service", service);
      formData.append("date_sql", date_sql);
      formData.append("value", this.value);

      fetch("../app/api/opd/save_radio_vital.php", {
        method: "POST",
        body: formData,
      })
        .then((res) => res.json())
        .then((data) => {
          document.getElementById("status").innerText = data.message;
        });
    });
  });
});
