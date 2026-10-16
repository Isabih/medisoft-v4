import React from 'react';

function formatQueueTime(value) {
  if (!value) return '-';
  const date = new Date(String(value).replace(' ', 'T'));
  if (Number.isNaN(date.getTime())) return value;
  return new Intl.DateTimeFormat(undefined, { hour: '2-digit', minute: '2-digit' }).format(date);
}

export default function WaitingQueuePanel({ queue = [], serviceName = 'Service', onServePatient }) {
  const isEmpty = !queue || queue.length === 0;

  return (
    <div style={{
      background: 'linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%)',
      border: '1px solid #cbd5e1',
      borderRadius: '12px',
      padding: '16px',
      marginBottom: '24px',
      boxShadow: '0 4px 6px -1px rgba(0,0,0,0.05)'
    }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' }}>
        <div>
          <h4 style={{ margin: 0, color: '#1e293b', fontSize: '15px', fontWeight: '600' }}>Active {serviceName} Waiting Queue</h4>
          <p style={{ margin: '2px 0 0', color: '#64748b', fontSize: '12px' }}>There are {queue.length} patient(s) waiting for {serviceName} services today</p>
        </div>
        <span className="vl-pill warning" style={{ fontSize: '11px', padding: '3px 8px' }}>Today's Workload</span>
      </div>
      <div className="table-scroll" style={{ maxHeight: '180px', border: '1px solid #e2e8f0', borderRadius: '8px', background: 'white' }}>
        {isEmpty ? (
          <div style={{ padding: '24px', textAlign: 'center', color: '#64748b', fontSize: '13px' }}>
            <p style={{ margin: 0 }}>No patients currently waiting for {serviceName}.</p>
          </div>
        ) : (
          <table style={{ margin: 0, width: '100%' }}>
            <thead>
              <tr style={{ background: '#f8fafc' }}>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Patient Name</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Patient ID / Code</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Gender</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Age</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>DOB</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Medication</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>DSDM</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Line</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Enrollment Date</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Recent Visit</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Next Appt</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Sent at</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280', textAlign: 'left' }}>Source / Queue Type</th>
                <th style={{ fontSize: '11px', padding: '8px 12px', color: '#6B7280' }} aria-label="Actions" />
              </tr>
            </thead>
            <tbody>
              {queue.map((item) => (
                <tr key={item.id} style={{ borderBottom: '1px solid #f1f5f9' }}>
                  <td style={{ padding: '8px 12px', fontSize: '13px' }}><strong>{item.clientName}</strong></td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#64748b' }}>
                    <div>{item.patientId || item.patientCode || item.patient_code || item.code || item.clientId || '-'}</div>
                    {item.upid && <div style={{ fontSize: '10px', color: '#94a3b8' }}>UPID: {item.upid}</div>}
                    {item.nationalId && <div style={{ fontSize: '10px', color: '#94a3b8' }}>NIDA: {item.nationalId}</div>}
                  </td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.sex}</td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.age}</td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.dob || '-'}</td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.medicationText || item.currentMedications?.join(', ') || item.regimen || '-'}</td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.dsdmGroup || '-'}</td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.regimenLine || '-'}</td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.enrollmentDate || item.artStartDate || '-'}</td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.lastVisitDate || '-'}</td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{item.nextAppointmentDate || '-'}</td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#6B7280' }}>{formatQueueTime(item.createdAt || item.queuedAt || item.queuedDate)}</td>
                  <td style={{ padding: '8px 12px', fontSize: '12px', color: '#64748b' }}><span className="vl-pill info" style={{ fontSize: '10px', padding: '1px 5px' }}>{item.source || 'Waiting'}</span></td>
                  <td style={{ padding: '8px 12px', textAlign: 'right' }}>
                    <button
                      type="button"
                      className="primary-btn compact-action"
                      onClick={() => onServePatient && onServePatient(item.clientId || item.patientId || item.id, item)}
                      style={{ minHeight: '28px', padding: '0 8px', fontSize: '11px', background: '#2563eb', color: 'white', borderRadius: '4px' }}
                    >
                      Serve Patient
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </div>
  );
}
