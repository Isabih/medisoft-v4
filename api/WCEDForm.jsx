import React, { useState, useEffect } from "react";

export default function WCEDForm() {
  const [form, setForm] = useState({
    patientId: "",
    patientName: "",
    age: "",
    hivStatus: "",
    screeningType: "",
    hpvResult: "",
    viaResult: "",
    breastExam: "",
    breastFindings: "",
    treatment: "",
    referral: "No",
    referralReason: "",
    nextVisit: "",
  });

  // Auto follow-up logic
  useEffect(() => {
    if (form.hpvResult === "Negative") {
      setForm((f) => ({ ...f, nextVisit: addYears(5) }));
    }
    if (form.viaResult === "Negative") {
      setForm((f) => ({ ...f, nextVisit: addYears(3) }));
    }
    if (form.viaResult === "Positive") {
      setForm((f) => ({ ...f, nextVisit: addYears(1) }));
    }
  }, [form.hpvResult, form.viaResult]);

  const addYears = (years) => {
    const d = new Date();
    d.setFullYear(d.getFullYear() + years);
    return d.toISOString().split("T")[0];
  };

  const handleChange = (e) => {
    const { name, value } = e.target;

    // Smart validation rules
    if (name === "viaResult" && value === "Suspicious") {
      setForm((f) => ({ ...f, referral: "Yes" }));
    }

    if (name === "breastExam" && value === "Abnormal") {
      setForm((f) => ({ ...f, referral: "Yes" }));
    }

    setForm({ ...form, [name]: value });
  };

  const handleSubmit = (e) => {
    e.preventDefault();

    console.log("Submitting:", form);

    // Replace with your Medisoft API endpoint
    fetch("/api/wced", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(form),
    })
      .then((res) => res.json())
      .then((data) => alert("Saved successfully"))
      .catch((err) => alert("Error saving data"));
  };

  return (
    <div className="max-w-3xl mx-auto p-6 bg-white shadow rounded-2xl">
      <h2 className="text-xl font-bold mb-4">WCED Screening Form</h2>

      <form onSubmit={handleSubmit} className="space-y-4">
        {/* Patient Info */}
        <input name="patientId" placeholder="Patient ID" onChange={handleChange} className="input" />
        <input name="patientName" placeholder="Patient Name" onChange={handleChange} className="input" />
        <input name="age" type="number" placeholder="Age" onChange={handleChange} className="input" />

        <select name="hivStatus" onChange={handleChange} className="input">
          <option value="">HIV Status</option>
          <option>Positive</option>
          <option>Negative</option>
          <option>Unknown</option>
        </select>

        {/* Cervical Screening */}
        <select name="screeningType" onChange={handleChange} className="input">
          <option value="">Screening Type</option>
          <option>HPV</option>
          <option>VIA</option>
        </select>

        {form.screeningType === "HPV" && (
          <select name="hpvResult" onChange={handleChange} className="input">
            <option value="">HPV Result</option>
            <option>Positive</option>
            <option>Negative</option>
          </select>
        )}

        {(form.screeningType === "VIA" || form.hpvResult === "Positive") && (
          <select name="viaResult" onChange={handleChange} className="input">
            <option value="">VIA Result</option>
            <option>Positive</option>
            <option>Negative</option>
            <option>Suspicious</option>
          </select>
        )}

        {/* Breast Exam */}
        <select name="breastExam" onChange={handleChange} className="input">
          <option value="">Breast Exam</option>
          <option>Normal</option>
          <option>Abnormal</option>
        </select>

        {form.breastExam === "Abnormal" && (
          <textarea name="breastFindings" placeholder="Findings" onChange={handleChange} className="input" />
        )}

        {/* Treatment */}
        {form.viaResult === "Positive" && (
          <select name="treatment" onChange={handleChange} className="input">
            <option value="">Treatment</option>
            <option>Cryotherapy</option>
            <option>Not Eligible</option>
          </select>
        )}

        {/* Referral */}
        <select name="referral" onChange={handleChange} value={form.referral} className="input">
          <option>No</option>
          <option>Yes</option>
        </select>

        {form.referral === "Yes" && (
          <select name="referralReason" onChange={handleChange} className="input">
            <option value="">Referral Reason</option>
            <option>Suspicious Cancer</option>
            <option>Large Lesion</option>
            <option>Breast Lump</option>
          </select>
        )}

        {/* Follow-up */}
        <input type="date" name="nextVisit" value={form.nextVisit} onChange={handleChange} className="input" />

        <button type="submit" className="bg-blue-600 text-white px-4 py-2 rounded-xl">
          Save Screening
        </button>
      </form>
    </div>
  );
}

// Simple Tailwind helper
const style = document.createElement('style');
style.innerHTML = `.input{width:100%;padding:10px;border:1px solid #ccc;border-radius:10px;}`;
document.head.appendChild(style);
