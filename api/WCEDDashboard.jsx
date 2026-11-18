import React, { useEffect, useState } from "react";

export default function WCEDDashboard() {
  const [data, setData] = useState([]);

  useEffect(() => {
    fetch("/api/wced")
      .then(res => res.json())
      .then(setData);
  }, []);

  const total = data.length;
  const viaPositive = data.filter(d => d.via_result === "Positive").length;
  const hpvPositive = data.filter(d => d.hpv_result === "Positive").length;
  const referrals = data.filter(d => d.referral === "Yes").length;

  return (
    <div className="p-6">
      <h2 className="text-xl font-bold mb-4">WCED Dashboard</h2>

      <div className="grid grid-cols-4 gap-4">
        <Card title="Total Screened" value={total} />
        <Card title="VIA Positive" value={viaPositive} />
        <Card title="HPV Positive" value={hpvPositive} />
        <Card title="Referrals" value={referrals} />
      </div>
    </div>
  );
}

function Card({ title, value }) {
  return (
    <div className="bg-white shadow rounded-xl p-4">
      <h3 className="text-gray-500">{title}</h3>
      <p className="text-2xl font-bold">{value}</p>
    </div>
  );
}