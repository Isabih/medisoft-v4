import React, { useState, useMemo } from 'react';

function DashboardModal({ title, data, onClose }) {
  const exportToCsv = () => {
    if (!data || !data.length) return;
    const headers = ['#', 'Patient Name', 'Patient ID', 'TRACnet Id', 'Gender', 'Age', 'DOB', 'Medication', 'DSDM', 'Line', 'Enrollment Date', 'Recent Visit', 'Next Appt', 'Recent VL Date', 'Recent VL', 'Phone'];
    const rows = data.map((item, i) => [
      i + 1,
      item.name || item.fullName || item.clientName || '',
      item.patientId || item.code || '',
      item.tracnet || '',
      item.gender || item.sex || '',
      item.age || '',
      item.dob || '',
      item.medicationText || item.currentMedications?.join(', ') || item.regimen || '',
      item.dsdmGroup || '',
      item.regimenLine || '',
      item.enrollmentDate || item.artStartDate || '',
      item.lastVisitDate || '',
      item.nextAppointmentDate || '',
      item.lastViralLoadDate || '',
      `${item.lastViralLoad || ''} ${item.viralLoadStatus || ''}`.trim() || '',
      item.phone || item.phoneNumber || ''
    ]);
    const csvContent = [headers, ...rows].map(e => e.map(f => `"${String(f).replace(/"/g, '""')}"`).join(",")).join("\n");
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.setAttribute("href", url);
    link.setAttribute("download", `${title.replace(/[^a-z0-9]/gi, '_').toLowerCase()}_report.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  };

  return (
    <div style={{
      position: 'fixed', top: 0, left: 0, width: '100%', height: '100%',
      background: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)',
      display: 'flex', alignItems: 'center', justifyContent: 'center',
      zIndex: 9999, padding: '20px'
    }}>
      <div style={{
        background: '#fff', borderRadius: '16px', width: '100%', maxWidth: '900px',
        maxHeight: '90vh', display: 'flex', flexDirection: 'column',
        boxShadow: '0 20px 40px rgba(0,0,0,0.2)'
      }}>
        <div style={{
          padding: '20px 24px', borderBottom: '1px solid #e2e8f0', display: 'flex',
          alignItems: 'center', justifyContent: 'space-between'
        }}>
          <div>
            <h2 style={{ margin: 0, fontSize: '18px', fontWeight: '800', color: '#0f172a' }}>{title}</h2>
            <p style={{ margin: 0, fontSize: '13px', color: '#64748b' }}>{data.length} records found</p>
          </div>
          <div style={{ display: 'flex', gap: '10px' }}>
            <button className="btn btn-secondary" onClick={exportToCsv} style={{ padding: '6px 12px', fontSize: '13px', display: 'flex', alignItems: 'center', gap: '6px' }}>
              <i className="fas fa-download"></i> Export CSV
            </button>
            <button onClick={onClose} style={{
              background: 'none', border: 'none', fontSize: '24px', color: '#94a3b8',
              cursor: 'pointer', padding: '0', display: 'flex', alignItems: 'center'
            }}>×</button>
          </div>
        </div>
        <div style={{ padding: '24px', overflowY: 'auto' }}>
          <table className="vl-table" style={{ width: '100%' }}>
            <thead style={{ background: '#f8fafc' }}>
              <tr>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>#</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>Patient Name</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>ID</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>TRACnet Id</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>Gender</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>Age</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>DOB</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>Medication</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>DSDM</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>Line</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>Enrollment Date</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>Recent Visit</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>Next Appt</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>Recent VL Date</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>Recent VL</th>
                <th style={{ padding: '12px', textAlign: 'left', fontSize: '12px', color: '#6B7280', fontWeight: '700' }}>Phone</th>
              </tr>
            </thead>
            <tbody>
              {data.map((item, i) => (
                <tr key={i} style={{ borderBottom: '1px solid #f1f5f9' }}>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#64748b' }}>{i + 1}</td>
                  <td style={{ padding: '12px', fontSize: '13px', fontWeight: '600', color: '#0f172a' }}>{item.name || item.fullName || item.clientName || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.patientId || item.code || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.tracnet || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.gender || item.sex || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.age || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.dob || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.medicationText || item.currentMedications?.join(', ') || item.regimen || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.dsdmGroup || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.regimenLine || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.enrollmentDate || item.artStartDate || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.lastVisitDate || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.nextAppointmentDate || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.lastViralLoadDate || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{`${item.lastViralLoad || ''} ${item.viralLoadStatus || ''}`.trim() || '-'}</td>
                  <td style={{ padding: '12px', fontSize: '13px', color: '#6B7280' }}>{item.phone || item.phoneNumber || '-'}</td>
                </tr>
              ))}
            </tbody>
          </table>
          {data.length === 0 && <div style={{ textAlign: 'center', padding: '40px', color: '#94a3b8' }}>No records to display.</div>}
        </div>
      </div>
    </div>
  );
}

export default function RegimenTreatment({ clients = [] }) {
  const [modalOpen, setModalOpen] = useState(false);
  const [modalTitle, setModalTitle] = useState('');
  const [modalData, setModalData] = useState([]);
  
  const [periodYear, setPeriodYear] = useState(new Date().getFullYear().toString());
  const [periodMonths, setPeriodMonths] = useState('');
  const [startDate, setStartDate] = useState('');
  const [endDate, setEndDate] = useState('');

  const updatePeriodDates = (monthVal, yearVal) => {
    const monthIndex = parseInt(monthVal);
    const yearIndex = parseInt(yearVal);
    if (!isNaN(monthIndex) && monthIndex >= 0 && monthIndex <= 11 && !isNaN(yearIndex)) {
      const start = new Date(yearIndex, monthIndex, 1);
      const end = new Date(yearIndex, monthIndex + 1, 0);
      
      const pad = (n) => n.toString().padStart(2, '0');
      const sDate = `${start.getFullYear()}-${pad(start.getMonth() + 1)}-${pad(start.getDate())}`;
      const eDate = `${end.getFullYear()}-${pad(end.getMonth() + 1)}-${pad(end.getDate())}`;
      
      setStartDate(sDate);
      setEndDate(eDate);
    } else {
      setStartDate('');
      setEndDate('');
    }
  };

  const handleMonthChange = (e) => {
    const val = e.target.value;
    setPeriodMonths(val);
    updatePeriodDates(val, periodYear);
  };

  const handleYearChange = (e) => {
    const val = e.target.value;
    setPeriodYear(val);
    updatePeriodDates(periodMonths, val);
  };

  const handleMetricClick = (title, dataList) => {
    if (!Array.isArray(dataList)) return;
    setModalTitle(title);
    setModalData(dataList);
    setModalOpen(true);
  };

  const formulary = useMemo(() => {
    try {
      const stored = localStorage.getItem('medisoft.hiv.systemSettings');
      if (stored) {
        return JSON.parse(stored).formulary || [];
      }
    } catch {}
    return [];
  }, []);

  function getMedicationLine(client) {
    if (client.currentMedications && client.currentMedications.length > 0) {
      const match = formulary.find(f => f.drug === client.currentMedications[0]);
      if (match && match.line) return match.line;
    } else if (client.medicationText) {
      const match = formulary.find(f => f.drug === client.medicationText);
      if (match && match.line) return match.line;
    }
    return client.regimenLine || '-';
  }

  // Filter out exited clients and apply date range
  const activeClients = useMemo(() => {
    return clients.filter(c => {
      const s = (c.status || '').toLowerCase();
      if (s === 'exited' || s === 'dead' || s === 'lost') return false;
      
      if (startDate && endDate) {
        // Only exclude patients who started ART AFTER the period ended,
        // or whose next appointment ended BEFORE the period started.
        if (c.artStartDate && c.artStartDate > endDate) return false;
        if (c.nextAppointmentDate && c.nextAppointmentDate < startDate) return false;
      }
      return true;
    });
  }, [clients, startDate, endDate]);

  function getRegimenLevel(client) {
    const line = (getMedicationLine(client) || '').toLowerCase();
    if (line.includes('1st') || line.includes('first')) return '1';
    if (line.includes('2nd') || line.includes('second')) return '2';
    if (line.includes('3rd') || line.includes('third')) return '3';
    return '1'; // Default
  }

  function getClientStability(client) {
    const dsdm = (client.dsdmGroup || '').toLowerCase();
    if (dsdm.includes('unstable')) return 'Unstable';
    if (dsdm.includes('3 month') || dsdm.includes('3-month')) return 'Stable at 3 Month';
    if (dsdm.includes('6 month') || dsdm.includes('6-month')) return 'Stable at 6 Month';
    
    if (dsdm.includes('stable')) {
      if (client.lastRefillDate && client.nextAppointmentDate) {
        const d1 = new Date(client.lastRefillDate);
        const d2 = new Date(client.nextAppointmentDate);
        const days = (d2 - d1) / (1000 * 60 * 60 * 24);
        if (days >= 150) return 'Stable at 6 Month';
        return 'Stable at 3 Month';
      }
      return 'Stable at 3 Month';
    }
    return 'Unstable';
  }

  // Buckets
  const buckets = useMemo(() => {
    const res = {
      '1': { 
        pedMale3: [], pedMale6: [], pedMaleUnst: [],
        pedFem3: [], pedFem6: [], pedFemUnst: [],
        adultMale3: [], adultMale6: [], adultMaleUnst: [],
        adultFem3: [], adultFem6: [], adultFemUnst: []
      },
      '2': { 
        pedMale3: [], pedMale6: [], pedMaleUnst: [],
        pedFem3: [], pedFem6: [], pedFemUnst: [],
        adultMale3: [], adultMale6: [], adultMaleUnst: [],
        adultFem3: [], adultFem6: [], adultFemUnst: []
      },
      '3': { 
        pedMale3: [], pedMale6: [], pedMaleUnst: [],
        pedFem3: [], pedFem6: [], pedFemUnst: [],
        adultMale3: [], adultMale6: [], adultMaleUnst: [],
        adultFem3: [], adultFem6: [], adultFemUnst: []
      }
    };

    activeClients.forEach(c => {
      const line = getRegimenLevel(c);
      const isPediatric = Number(c.age ?? 0) < 15;
      const isMale = (c.sex || '').toLowerCase() === 'male';
      const stab = getClientStability(c);

      let keyPrefix = isPediatric ? (isMale ? 'pedMale' : 'pedFem') : (isMale ? 'adultMale' : 'adultFem');
      let stabSuffix = stab === 'Stable at 3 Month' ? '3' : (stab === 'Stable at 6 Month' ? '6' : 'Unst');
      
      if (res[line]) {
        res[line][keyPrefix + stabSuffix].push(c);
      }
    });

    return res;
  }, [activeClients, formulary]);

  const CellLink = ({ title, data }) => (
    <span 
      style={{ color: '#2563eb', cursor: 'pointer', textDecoration: 'underline', fontWeight: 'bold' }} 
      onClick={() => handleMetricClick(title, data)}
    >
      {data.length}
    </span>
  );

  const tdLocked = { background: '#888888', border: '1px solid #111' };
  const tdOpen = { border: '1px solid #e2e8f0', textAlign: 'center', padding: '10px' };

  return (
    <section className="panel">
      {modalOpen && <DashboardModal title={modalTitle} data={modalData} onClose={() => setModalOpen(false)} />}
      
      <div style={{ marginBottom: '1rem', borderBottom: '1px solid #e2e8f0', paddingBottom: '1rem' }}>
        <h2 style={{ marginBottom: '12px' }}>Regimen & Treatment Report</h2>
        <div style={{ display: 'flex', alignItems: 'center', gap: '24px', color: '#6B7280', fontSize: '14px', flexWrap: 'wrap' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
            <strong>Period:</strong>
            <select 
              value={periodMonths} 
              onChange={handleMonthChange} 
              style={{ width: '120px', padding: '6px 10px', border: '1px solid #cbd5e1', borderRadius: '6px', outline: 'none' }} 
            >
              <option value="">-- Month --</option>
              <option value="0">January</option>
              <option value="1">February</option>
              <option value="2">March</option>
              <option value="3">April</option>
              <option value="4">May</option>
              <option value="5">June</option>
              <option value="6">July</option>
              <option value="7">August</option>
              <option value="8">September</option>
              <option value="9">October</option>
              <option value="10">November</option>
              <option value="11">December</option>
            </select>
            <select 
              value={periodYear} 
              onChange={handleYearChange} 
              style={{ width: '90px', padding: '6px 10px', border: '1px solid #cbd5e1', borderRadius: '6px', outline: 'none' }} 
            >
              {[...Array(10)].map((_, i) => {
                const y = new Date().getFullYear() - i;
                return <option key={y} value={y}>{y}</option>;
              })}
            </select>
          </div>
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
            <strong>Date range:</strong>
            <input 
              type="date" 
              value={startDate} 
              onChange={e => { setStartDate(e.target.value); setPeriodMonths(''); }} 
              style={{ padding: '6px 10px', border: '1px solid #cbd5e1', borderRadius: '6px', outline: 'none' }} 
            />
            <span>to</span>
            <input 
              type="date" 
              value={endDate} 
              onChange={e => { setEndDate(e.target.value); setPeriodMonths(''); }} 
              style={{ padding: '6px 10px', border: '1px solid #cbd5e1', borderRadius: '6px', outline: 'none' }} 
            />
          </div>
        </div>
      </div>

      <div style={{ overflowX: 'auto' }}>
        <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '13px' }}>
          <thead>
            <tr>
              <th colSpan="13" style={{ background: '#000', color: '#fff', textAlign: 'left', padding: '10px', fontSize: '16px' }}>Patients on ART regimens</th>
            </tr>
            <tr>
              <th rowSpan="3" style={{ border: '1px solid #e2e8f0', padding: '10px' }}></th>
              <th colSpan="6" style={{ border: '1px solid #e2e8f0', padding: '10px', textAlign: 'center' }}>Pediatric (&lt; 15 years)</th>
              <th colSpan="6" style={{ border: '1px solid #e2e8f0', padding: '10px', textAlign: 'center' }}>Adult (&gt;= 15 years)</th>
            </tr>
            <tr>
              <th colSpan="3" style={{ border: '1px solid #e2e8f0', padding: '10px', textAlign: 'center' }}>Male</th>
              <th colSpan="3" style={{ border: '1px solid #e2e8f0', padding: '10px', textAlign: 'center' }}>Female</th>
              <th colSpan="3" style={{ border: '1px solid #e2e8f0', padding: '10px', textAlign: 'center' }}>Male</th>
              <th colSpan="3" style={{ border: '1px solid #e2e8f0', padding: '10px', textAlign: 'center' }}>Female</th>
            </tr>
            <tr>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Stable at 3 Month</th>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Stable at 6 Month</th>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Unstable</th>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Stable at 3 Month</th>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Stable at 6 Month</th>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Unstable</th>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Stable at 3 Month</th>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Stable at 6 Month</th>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Unstable</th>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Stable at 3 Month</th>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Stable at 6 Month</th>
              <th style={{ border: '1px solid #e2e8f0', padding: '6px', textAlign: 'center', fontSize: '11px' }}>Unstable</th>
            </tr>
          </thead>
          <tbody>
            {[
              { id: '1', label: '1 Patients on 1st line regimen' },
              { id: '2', label: '2 Patients on 2nd line regimen' },
              { id: '3', label: '3 Patients on 3rd line regimen' }
            ].map(row => (
              <tr key={row.id}>
                <td style={{ border: '1px solid #e2e8f0', padding: '10px' }}>{row.label}</td>
                {/* Pediatric Male */}
                <td style={row.id === '3' ? tdLocked : tdOpen}>{row.id !== '3' && <CellLink title={`${row.label} - Pediatric Male Stable 3M`} data={buckets[row.id].pedMale3} />}</td>
                <td style={row.id === '3' ? tdLocked : tdOpen}>{row.id !== '3' && <CellLink title={`${row.label} - Pediatric Male Stable 6M`} data={buckets[row.id].pedMale6} />}</td>
                <td style={tdOpen}><CellLink title={`${row.label} - Pediatric Male Unstable`} data={buckets[row.id].pedMaleUnst} /></td>
                
                {/* Pediatric Female */}
                <td style={row.id === '3' ? tdLocked : tdOpen}>{row.id !== '3' && <CellLink title={`${row.label} - Pediatric Female Stable 3M`} data={buckets[row.id].pedFem3} />}</td>
                <td style={row.id === '3' ? tdLocked : tdOpen}>{row.id !== '3' && <CellLink title={`${row.label} - Pediatric Female Stable 6M`} data={buckets[row.id].pedFem6} />}</td>
                <td style={tdOpen}><CellLink title={`${row.label} - Pediatric Female Unstable`} data={buckets[row.id].pedFemUnst} /></td>
                
                {/* Adult Male */}
                <td style={row.id === '3' ? tdLocked : tdOpen}>{row.id !== '3' && <CellLink title={`${row.label} - Adult Male Stable 3M`} data={buckets[row.id].adultMale3} />}</td>
                <td style={row.id === '3' ? tdLocked : tdOpen}>{row.id !== '3' && <CellLink title={`${row.label} - Adult Male Stable 6M`} data={buckets[row.id].adultMale6} />}</td>
                <td style={tdOpen}><CellLink title={`${row.label} - Adult Male Unstable`} data={buckets[row.id].adultMaleUnst} /></td>
                
                {/* Adult Female */}
                <td style={row.id === '3' ? tdLocked : tdOpen}>{row.id !== '3' && <CellLink title={`${row.label} - Adult Female Stable 3M`} data={buckets[row.id].adultFem3} />}</td>
                <td style={row.id === '3' ? tdLocked : tdOpen}>{row.id !== '3' && <CellLink title={`${row.label} - Adult Female Stable 6M`} data={buckets[row.id].adultFem6} />}</td>
                <td style={tdOpen}><CellLink title={`${row.label} - Adult Female Unstable`} data={buckets[row.id].adultFemUnst} /></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  );
}

