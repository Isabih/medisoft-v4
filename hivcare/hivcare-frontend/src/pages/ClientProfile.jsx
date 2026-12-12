import React, { useEffect, useState } from 'react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  Title,
  Tooltip,
  Legend
} from 'chart.js';
import { Pie, Bar, Line } from 'react-chartjs-2';


import { 
  calculateHeightForAgeZScore, 
  calculateWeightForAgeZScore, 
  calculateWeightForHeightZScore, 
  calculateBMIForAgeZScore 
} from '../utils/whoZScoreCalculator';
import NewVisitForm from '../components/NewVisitForm.jsx';
import NewLabForm from '../components/NewLabForm.jsx';
import EditClinicalInfoModal from '../components/EditClinicalInfoModal.jsx';

ChartJS.register(
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  Title,
  Tooltip,
  Legend
);

export default function ClientProfile({ clientId, onNavigate, inModal = false }) {   /* inModal: shown in the Client Directory popup (12 Dec 2026) */
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [showVisitModal, setShowVisitModal] = useState(false);
  const [showLabModal, setShowLabModal] = useState(false);
  const [showClinicalEditModal, setShowClinicalEditModal] = useState(false);

  const fetchClient = async () => {
    try {
      setLoading(true);
      const res = await axiosClient.get('', apiRoute('clients/show', { id: clientId }));
      setData(res);
    } catch (err) {
      setError(err.message || 'Failed to load client details.');
    } finally {
      setLoading(false);
    }
  };

  const handleDeleteClient = async () => {
    const confirmed = window.confirm("Are you sure do u want to delete this client with all related informations?");
    if (!confirmed) return;

    try {
      setLoading(true);
      await axiosClient.post('', { id: clientId }, apiRoute('clients/delete'));
      alert("Client and all related information deleted successfully.");
      onNavigate('clients', { deleted: true });
    } catch (err) {
      setError(err.message || 'Failed to delete client.');
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchClient();
  }, [clientId]);

  if (loading) return <div style={{ padding: '20px' }}>Loading client profile...</div>;
  if (error) return <div className="alert">{error}</div>;
  if (!data || !data.client) return <div className="alert">Client not found.</div>;

  const { client, events = [], labs = [], viralLoads = [] } = data;

  // Process data for charts
  const labTimelineMap = {};
  viralLoads.forEach(vl => {
    if (!labTimelineMap[vl.date]) labTimelineMap[vl.date] = { date: vl.date };
    labTimelineMap[vl.date].viralLoad = Number(vl.result) || null;
  });
  labs.forEach(lab => {
    if (lab.testName === 'CD4 Count') {
      if (!labTimelineMap[lab.date]) labTimelineMap[lab.date] = { date: lab.date };
      labTimelineMap[lab.date].cd4 = Number(lab.result) || null;
    }
  });

  const labData = Object.values(labTimelineMap).sort((a, b) => new Date(a.date) - new Date(b.date));
  const labLabels = labData.map(d => d.date);
  
  const vlChartData = {
    labels: labLabels,
    datasets: [
      {
        label: 'Viral Load',
        data: labData.map(d => d.viralLoad),
        borderColor: '#ef4444',
        backgroundColor: '#ef4444',
        yAxisID: 'y',
        spanGaps: true
      }
    ]
  };

  const vlChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    interaction: {
      mode: 'index',
      intersect: false,
    },
    scales: {
      y: { type: 'linear', display: true, position: 'left', title: { display: true, text: 'Viral Load' } },
    },
  };

  const cd4ChartData = {
    labels: labLabels,
    datasets: [
      {
        label: 'CD4 Count',
        data: labData.map(d => d.cd4),
        borderColor: '#3b82f6',
        backgroundColor: '#3b82f6',
        yAxisID: 'y',
        spanGaps: true
      }
    ]
  };

  const cd4ChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    interaction: {
      mode: 'index',
      intersect: false,
    },
    scales: {
      y: { type: 'linear', display: true, position: 'left', title: { display: true, text: 'CD4 Count' } },
    },
  };

  // Process Growth Chart Data
  const growthTimelineMap = {};
  let lastHeight = null;
  labs.forEach(lab => {
    if (lab.testName === 'Weight' || lab.testName === 'Height') {
      if (!growthTimelineMap[lab.date]) growthTimelineMap[lab.date] = { date: lab.date };
      if (lab.testName === 'Weight') growthTimelineMap[lab.date].weight = Number(lab.result) || null;
      if (lab.testName === 'Height') growthTimelineMap[lab.date].height = Number(lab.result) || null;
    }
  });
  
  const growthDataRaw = Object.values(growthTimelineMap).sort((a, b) => new Date(a.date) - new Date(b.date));
  const growthData = growthDataRaw.map(d => {
    if (d.height) lastHeight = d.height;
    let bmi = null;
    if (d.weight && lastHeight) {
      bmi = (d.weight / ((lastHeight / 100) * (lastHeight / 100))).toFixed(1);
    }
    return { ...d, bmi: Number(bmi) };
  });

  const growthLabels = growthData.map(d => d.date);

  // Table Data Preparation
  const allExams = [...viralLoads.map(vl => ({
    id: vl.id || Math.random(), date: vl.date, testName: 'HIV VIRAL LOAD', result: vl.result
  })), ...labs.filter(lab => lab.testName !== 'Weight' && lab.testName !== 'Height' && lab.testName !== 'Length')].sort((a, b) => new Date(b.date) - new Date(a.date));

  // Prepare Pivot Table Data
  const pivotExamDates = Array.from(new Set(allExams.map(e => e.date))).sort((a, b) => new Date(a) - new Date(b));
  const pivotTestNames = Array.from(new Set(allExams.map(e => e.testName))).sort();
  const pivotData = {};
  pivotTestNames.forEach(tn => { pivotData[tn] = {}; });
  allExams.forEach(e => { pivotData[e.testName][e.date] = e.result; });

  const anthropometricTableData = [...growthData].sort((a, b) => new Date(b.date) - new Date(a.date));

  const growthChartData = {
    labels: growthLabels,
    datasets: [
      {
        label: 'BMI',
        data: growthData.map(d => d.bmi),
        borderColor: '#16a34a',
        backgroundColor: '#16a34a',
        yAxisID: 'y',
        spanGaps: true
      }
    ]
  };

  const growthChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    interaction: {
      mode: 'index',
      intersect: false,
    },
    scales: {
      y: { type: 'linear', display: true, position: 'left', title: { display: true, text: 'BMI' } },
    },
  };

  // Group other labs dynamically for graphing
  const otherLabsMap = {};
  labs.forEach(lab => {
    if (lab.testName === 'CD4 Count' || lab.testName === 'Weight' || lab.testName === 'Height') return;
    if (!otherLabsMap[lab.testName]) {
      otherLabsMap[lab.testName] = [];
    }
    otherLabsMap[lab.testName].push({
      date: lab.date,
      value: Number(lab.result)
    });
  });

  // Sort each lab's data by date
  Object.keys(otherLabsMap).forEach(testName => {
    otherLabsMap[testName].sort((a, b) => new Date(a.date) - new Date(b.date));
  });

  const getDynamicChartData = (testName, points) => {
    return {
      labels: points.map(p => p.date),
      datasets: [
        {
          label: testName,
          data: points.map(p => p.value),
          borderColor: '#4f46e5',
          backgroundColor: '#4f46e5',
          yAxisID: 'y',
          spanGaps: true
        }
      ]
    };
  };

  const getDynamicChartOptions = (testName) => {
    return {
      responsive: true,
      maintainAspectRatio: false,
      interaction: {
        mode: 'index',
        intersect: false,
      },
      scales: {
        y: { type: 'linear', display: true, position: 'left', title: { display: true, text: testName } },
      },
    };
  };

  return (
    <div className="client-profile" style={{ padding: '20px', maxWidth: '1200px', margin: '0 auto' }}>
      
      {/* Header section with back button and actions */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '20px' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '15px' }}>
          {!inModal && (
          <button className="btn btn-secondary" onClick={() => onNavigate('clients')} style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
            <i className="fas fa-arrow-left"></i> Back to Clients
          </button>
          )}
          {!inModal && <h2 style={{ margin: 0 }}>Client Profile</h2>}
        </div>
        <div style={{ display: 'flex', gap: '10px' }}>
          <button 
            onClick={() => onNavigate('adult-hiv-followup', { clientId })}
            style={{ padding: '8px 16px', border: 'none', background: '#0284c7', color: '#fff', borderRadius: '8px', cursor: 'pointer', fontWeight: '600', display: 'flex', alignItems: 'center', gap: '6px' }}
          >
            <i className="fas fa-notes-medical"></i> Log Visit
          </button>
          <button 
            onClick={() => setShowLabModal(true)}
            style={{ padding: '8px 16px', border: 'none', background: '#7c3aed', color: '#fff', borderRadius: '8px', cursor: 'pointer', fontWeight: '600', display: 'flex', alignItems: 'center', gap: '6px' }}
          >
            <i className="fas fa-vial"></i> Log Lab Result
          </button>
          <button 
            onClick={() => onNavigate('exit', { prefillClientId: clientId })}
            style={{ padding: '8px 16px', border: 'none', background: '#e11d48', color: '#fff', borderRadius: '8px', cursor: 'pointer', fontWeight: '600', display: 'flex', alignItems: 'center', gap: '6px' }}
          >
            <i className="fas fa-sign-out-alt"></i> Exit from Care
          </button>
          <button 
            onClick={() => setShowClinicalEditModal(true)}
            style={{ padding: '8px 16px', border: '1px solid #cbd5e1', background: '#fff', color: '#6B7280', borderRadius: '8px', cursor: 'pointer', fontWeight: '600', display: 'flex', alignItems: 'center', gap: '6px' }}
          >
            <i className="fas fa-notes-medical"></i> Edit Profile
          </button>
          <button 
            onClick={() => onNavigate('edit-demographics', { clientId })}
            style={{ padding: '8px 16px', border: '1px solid #cbd5e1', background: '#fff', color: '#6B7280', borderRadius: '8px', cursor: 'pointer', fontWeight: '600', display: 'flex', alignItems: 'center', gap: '6px' }}
          >
            <i className="fas fa-user-edit"></i> Edit Demographics
          </button>
          <button 
            onClick={handleDeleteClient}
            style={{ padding: '8px 16px', border: 'none', background: '#dc2626', color: '#fff', borderRadius: '8px', cursor: 'pointer', fontWeight: '600', display: 'flex', alignItems: 'center', gap: '6px' }}
          >
            <i className="fas fa-trash-alt"></i> Delete Client
          </button>
        </div>
      </div>

      {/* Profile Card */}
      <div className="panel" style={{ background: '#fff', padding: '24px', borderRadius: '12px', border: '1px solid #e2e8f0', marginBottom: '24px' }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', flexWrap: 'wrap', gap: '20px' }}>
          
          <div style={{ flex: 1, minWidth: '300px' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '12px', marginBottom: '16px' }}>
              <div style={{ width: '60px', height: '60px', borderRadius: '50%', background: '#e0e7ff', color: '#4f46e5', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '24px', fontWeight: 'bold' }}>
                {client.fullName.charAt(0)}
              </div>
              <div>
                <h1 style={{ margin: 0, fontSize: '24px', color: '#1e293b' }}>{client.fullName}</h1>
                <span style={{ color: '#64748b', fontSize: '14px' }}>{client.sex} · {client.age || 'Unknown Age'}</span>
              </div>
            </div>
            
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px', marginTop: '20px' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-user-tag"></i> <strong>Patient ID:</strong> {client.patientId || client.code}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-id-card"></i> <strong>NID Number:</strong> {client.nida || '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-id-badge"></i> <strong>TRACnet ID:</strong> {client.tracnet || '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-phone"></i> <strong>Phone:</strong> {client.phone || '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-map-marker-alt"></i> <strong>Address:</strong> {client.address || [client.district, client.sector, client.cell].filter(Boolean).join(', ') || '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-syringe"></i> <strong>Regimen:</strong> {client.currentRegimen || client.medicationText || '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-heartbeat"></i> <strong>Status:</strong> <span className={`status-badge ${client.status === 'Active' ? 'success' : 'warning'}`}>{client.status || client.statusLabel}</span>
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-lungs"></i> <strong>TB Status:</strong> {client.tbStatus || '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-users"></i> <strong>Fam. Planning:</strong> {client.familyPlanning || '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-male"></i> <strong>Father's Name:</strong> {client.fatherName || '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-female"></i> <strong>Mother's Name:</strong> {client.motherName || '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-ring"></i> <strong>Spouse:</strong> {client.spouse || '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-user-friends"></i> <strong>Marital Status:</strong> {client.marital || '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-user-graduate"></i> <strong>Peer Educator:</strong> {client.peerEducatorName ? `${client.peerEducatorName} (${client.peerEducatorPhone || '-'})` : '-'}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px', color: '#6B7280' }}>
                <i className="fas fa-address-book"></i> <strong>Contact Person:</strong> {client.contactPersonName ? `${client.contactPersonName} (${client.contactPersonPhone || '-'})` : '-'}
              </div>
            </div>
          </div>
          
        </div>
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '24px', marginBottom: '24px' }}>
        {/* Viral Load Chart */}
        <div className="panel" style={{ background: '#fff', padding: '24px', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
          <h3 style={{ marginTop: 0, display: 'flex', alignItems: 'center', gap: '8px' }}>
            <i className="fas fa-chart-line" style={{ color: "#ef4444" }}></i> Viral Load History
          </h3>
          {labData.length > 0 ? (
            <div style={{ width: '100%', height: 300 }}>
              <Line data={vlChartData} options={vlChartOptions} />
            </div>
          ) : (
            <div style={{ padding: '40px', textAlign: 'center', color: '#94a3b8' }}>No viral load history available</div>
          )}
        </div>

        {/* CD4 Chart */}
        <div className="panel" style={{ background: '#fff', padding: '24px', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
          <h3 style={{ marginTop: 0, display: 'flex', alignItems: 'center', gap: '8px' }}>
            <i className="fas fa-chart-line" style={{ color: "#3b82f6" }}></i> CD4 History
          </h3>
          {labData.length > 0 ? (
            <div style={{ width: '100%', height: 300 }}>
              <Line data={cd4ChartData} options={cd4ChartOptions} />
            </div>
          ) : (
            <div style={{ padding: '40px', textAlign: 'center', color: '#94a3b8' }}>No CD4 history available</div>
          )}
        </div>

        {/* Growth Chart */}
        <div className="panel" style={{ background: '#fff', padding: '24px', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
          <h3 style={{ marginTop: 0, display: 'flex', alignItems: 'center', gap: '8px' }}>
            <i className="fas fa-weight" style={{ color: "#16a34a" }}></i> BMI Growth Chart
          </h3>
          {growthData.length > 0 ? (
            <div style={{ width: '100%', height: 300 }}>
              <Line data={growthChartData} options={growthChartOptions} />
            </div>
          ) : (
            <div style={{ padding: '40px', textAlign: 'center', color: '#94a3b8' }}>No growth data available</div>
          )}
        </div>
      </div>

      {/* Other Lab Charts */}
      {Object.keys(otherLabsMap).length > 0 && (
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '24px', marginBottom: '24px' }}>
          {Object.entries(otherLabsMap).map(([testName, points]) => (
            <div key={testName} className="panel" style={{ background: '#fff', padding: '24px', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
              <h3 style={{ marginTop: 0, display: 'flex', alignItems: 'center', gap: '8px' }}>
                <i className="fas fa-chart-line" style={{ color: "#4f46e5" }}></i> {testName} History
              </h3>
              <div style={{ width: '100%', height: 300 }}>
                <Line data={getDynamicChartData(testName, points)} options={getDynamicChartOptions(testName)} />
              </div>
            </div>
          ))}
        </div>
      )}

      {/* Anthropometric Data Table */}
      <div style={{ marginBottom: '24px' }}>
        <h3 style={{ margin: '0 0 5px 0', fontSize: '18px', fontWeight: 'bold', textTransform: 'uppercase', color: '#000' }}>
          RESUME DES MESURES
        </h3>
        {anthropometricTableData.length > 0 ? (
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse', border: '1px solid #a0c4e8', fontSize: '11px', fontFamily: 'Arial, sans-serif' }}>
              <thead>
                <tr style={{ background: '#e0effa', borderBottom: '1px solid #a0c4e8' }}>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'bold', color: '#000' }}>Date de mesures</th>
                  <th rowSpan={2} style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'bold', color: '#000', verticalAlign: 'top' }}>Age</th>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'bold', color: '#000' }}>Poids</th>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'bold', color: '#000' }}>Taille</th>
                  <th colSpan={2} style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'bold', color: '#000' }}>
                    Z-score<br/><span style={{fontWeight: 'normal'}}>(mettre dans les courbes en-dessous)</span>
                  </th>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'bold', color: '#000' }}>Poids pour taille</th>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'bold', color: '#000' }}>BMI pour age</th>
                  <th rowSpan={2} style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'bold', color: '#000', verticalAlign: 'top' }}>BMI</th>
                </tr>
                <tr style={{ background: '#e0effa', borderBottom: '1px solid #a0c4e8' }}>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'normal', color: '#000' }}>jj/mm/aaaa</th>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'normal', color: '#000' }}>(kg)</th>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'normal', color: '#000' }}>(cm)</th>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'bold', color: '#000' }}>Taille<br/>pour age</th>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'bold', color: '#000' }}>Poids<br/>pour age</th>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'normal', color: '#000' }}>(%)</th>
                  <th style={{ border: '1px solid #a0c4e8', padding: '4px', textAlign: 'left', fontWeight: 'normal', color: '#000' }}>(z-score)</th>
                </tr>
              </thead>
              <tbody>
                {anthropometricTableData.map((record, idx) => {
                  let ageAtMeasure = '';
                  if (client?.dob && record.date) {
                    const dob = new Date(client.dob);
                    const measureDate = new Date(record.date);
                    if (!isNaN(dob.getTime()) && !isNaN(measureDate.getTime())) {
                      let years = measureDate.getFullYear() - dob.getFullYear();
                      if (measureDate.getMonth() < dob.getMonth() || (measureDate.getMonth() === dob.getMonth() && measureDate.getDate() < dob.getDate())) {
                        years--;
                      }
                      ageAtMeasure = years >= 0 ? years : '';
                    }
                  }
                  let zHfa = null;
                  let zWfa = null;
                  let zBmi = null;
                  let zWfh = null;

                  if (client?.dob && record.date) {
                    zHfa = calculateHeightForAgeZScore(client.dob, record.date, client.sex, record.height);
                    zWfa = calculateWeightForAgeZScore(client.dob, record.date, client.sex, record.weight);
                    zBmi = calculateBMIForAgeZScore(client.dob, record.date, client.sex, record.bmi);
                    zWfh = calculateWeightForHeightZScore(client.sex, record.weight, record.height);
                  }
                  

                  return (
                    <tr key={idx} style={{ background: '#fff', borderBottom: '1px solid #a0c4e8' }}>
                      <td style={{ border: '1px solid #a0c4e8', padding: '4px', color: '#0000ee' }}>{record.date}</td>
                      <td style={{ border: '1px solid #a0c4e8', padding: '4px', color: '#0000ee' }}>{ageAtMeasure}</td>
                      <td style={{ border: '1px solid #a0c4e8', padding: '4px', color: '#0000ee' }}>{record.weight ? Number(record.weight).toFixed(1) : ''}</td>
                      <td style={{ border: '1px solid #a0c4e8', padding: '4px', color: '#0000ee' }}>{record.height ? Number(record.height).toFixed(1) : ''}</td>
                      <td style={{ border: '1px solid #a0c4e8', padding: '4px', color: '#0000ee' }}>
                        {zHfa !== null ? zHfa.toFixed(2) : ''}
                      </td>
                      <td style={{ border: '1px solid #a0c4e8', padding: '4px', color: '#0000ee' }}>
                        {zWfa !== null ? zWfa.toFixed(2) : ''}
                      </td>
                      <td style={{ border: '1px solid #a0c4e8', padding: '4px', color: '#0000ee' }}>
                        {zWfh !== null ? zWfh.toFixed(2) : ''}
                      </td>
                      <td style={{ border: '1px solid #a0c4e8', padding: '4px', color: '#0000ee' }}>
                        {zBmi !== null ? zBmi.toFixed(2) : ''}
                      </td>
                      <td style={{ border: '1px solid #a0c4e8', padding: '4px', color: '#0000ee' }}>{record.bmi || ''}</td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        ) : (
          <div style={{ padding: '20px', textAlign: 'center', color: '#94a3b8', border: '1px solid #a0c4e8', background: '#e0effa' }}>No anthropometric data found.</div>
        )}
      </div>

      {/* All Exams Pivot Table */}
      <div className="panel" style={{ background: '#fff', padding: '24px', borderRadius: '12px', border: '1px solid #e2e8f0', marginBottom: '24px' }}>
        <h3 style={{ marginTop: 0, marginBottom: '20px', display: 'flex', alignItems: 'center', gap: '8px' }}>
          <i className="fas fa-microscope" style={{ color: "#0284c7" }}></i> All Laboratory Exams
        </h3>
        {allExams.length > 0 ? (
          <div style={{ overflowX: 'auto', paddingBottom: '12px' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse', border: '1px solid #cbd5e1' }}>
              <thead>
                <tr>
                  <th style={{ padding: '8px 12px', color: '#0f172a', border: '1px solid #cbd5e1', background: '#f8fafc', minWidth: '220px', textAlign: 'left', fontWeight: 'bold' }}>TEST NAME</th>
                  {pivotExamDates.map(date => (
                    <th key={date} style={{ padding: '8px 12px', color: '#0f172a', border: '1px solid #cbd5e1', background: '#f8fafc', whiteSpace: 'nowrap', textAlign: 'center', fontWeight: 'bold' }}>{date}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {pivotTestNames.map(testName => (
                  <tr key={testName}>
                    <td style={{ padding: '8px 12px', color: '#0284c7', fontWeight: 'bold', border: '1px solid #cbd5e1', background: '#f8fafc', textTransform: 'uppercase', textDecoration: 'underline' }}>
                      {testName}
                    </td>
                    {pivotExamDates.map(date => (
                      <td key={date} style={{ padding: '8px 12px', color: '#334155', border: '1px solid #cbd5e1', textAlign: 'center' }}>
                        {pivotData[testName][date] || ''}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <div style={{ padding: '20px', textAlign: 'center', color: '#94a3b8' }}>No laboratory exams found.</div>
        )}
      </div>

      {/* Encounters Timeline */}
      <div className="panel" style={{ background: '#fff', padding: '24px', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
        <h3 style={{ marginTop: 0, marginBottom: '20px', display: 'flex', alignItems: 'center', gap: '8px' }}>
          <i className="fas fa-calendar-alt" style={{ color: "#64748b" }}></i> Clinical Encounters History
        </h3>
        
        {events.length > 0 ? (
          <table style={{ width: '100%', borderCollapse: 'collapse' }}>
            <thead>
              <tr style={{ borderBottom: '2px solid #e2e8f0', textAlign: 'left' }}>
                <th style={{ padding: '12px 8px', color: '#6B7280' }}>Date</th>
                <th style={{ padding: '12px 8px', color: '#6B7280' }}>Encounter Type</th>
                <th style={{ padding: '12px 8px', color: '#6B7280' }}>Source</th>
              </tr>
            </thead>
            <tbody>
              {events.map((event, idx) => (
                <tr key={event.id || idx} style={{ borderBottom: '1px solid #f1f5f9' }}>
                  <td style={{ padding: '12px 8px', color: '#334155', fontWeight: '500' }}>{event.date}</td>
                  <td style={{ padding: '12px 8px', color: '#334155' }}>{event.summary || event.type}</td>
                  <td style={{ padding: '12px 8px' }}>
                    {event.details?.source?.includes('OpenMRS DB Backup') ? (
                      <span style={{ background: '#FEF3E2', color: '#b45309', padding: '4px 8px', borderRadius: '4px', fontSize: '12px', fontWeight: '500' }}>{event.details.source}</span>
                    ) : (
                      <span style={{ color: '#64748b', fontSize: '14px' }}>Local</span>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : (
          <div style={{ padding: '20px', textAlign: 'center', color: '#94a3b8' }}>No historical encounters found.</div>
        )}
      </div>

      {showVisitModal && (
        <NewVisitForm 
          clientId={clientId} 
          onClose={() => setShowVisitModal(false)} 
          onSaved={fetchClient} 
        />
      )}

      {showLabModal && (
        <NewLabForm 
          clientId={clientId} 
          onClose={() => setShowLabModal(false)} 
          onSaved={fetchClient} 
        />
      )}

      {showClinicalEditModal && (
        <EditClinicalInfoModal
          client={client}
          onNavigate={onNavigate}
          onClose={() => setShowClinicalEditModal(false)}
          onSaved={() => {
            setShowClinicalEditModal(false);
            fetchClient();
          }}
        />
      )}
    </div>
  );
}

