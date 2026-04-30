async function loadPatient() {
  let upid = document.getElementById("upid").value;

  if (!upid) {
    alert("Enter UPID");
    return;
  }

  try {
    alert("Loading patient data..." + upid);
    let res = await fetch(`../api/referral/get_patient.php?upid=${upid}`);
    let data = await res.json();

    if (!data.entry || data.entry.length === 0) {
      alert("Patient not found");
      return;
    }

    let patient = data.entry[0].resource;

    // ✅ FULL NAME
    let fullName =
      (patient.name?.[0]?.given?.join(" ") || "") +
      " " +
      (patient.name?.[0]?.family || "");

    document.getElementById("client_name").innerText = fullName.trim();

    // ✅ UPID
    document.getElementById("upid_display").innerText = patient.id;

    // ✅ DOB (you can calculate age later if needed)
    document.getElementById("dob").innerText = patient.birthDate || "";

    // ✅ GENDER
    document.getElementById("gender").innerText = patient.gender || "";

    // ✅ PHONE
    document.getElementById("phone").innerText =
      patient.telecom?.[0]?.value || "";

    // ❌ caregiver not in API
    document.getElementById("caregiver").innerText = "-";

    // ✅ ADDRESS MAPPING
    let addr = patient.address?.[0];

    if (addr) {
      let parts = addr.line?.[0]?.split(",") || [];

      document.getElementById("district_cl").innerText = parts[0] || "";
      document.getElementById("sector").innerText = parts[1] || "";
      document.getElementById("cell").innerText = parts[2] || "";
      // document.getElementById("village").innerText = parts[3] || "";
    }
  } catch (e) {
    console.error(e);
    alert("Error loading patient");
  }
}
