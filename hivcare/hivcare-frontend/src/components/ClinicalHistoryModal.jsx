import React, { useState, useEffect } from 'react';
import { X } from 'lucide-react';
import { HorizontalBars } from './SmartCharts.jsx';
import axiosClient, { apiRoute } from '../api/axiosClient.js';

function ClinicalHistoryTable({ history = [] }) {
  if (history.length === 0) return <p className="empty-state">No clinical history found.</p>;
  return (
    <div className="table-scroll">
      <table>
        <thead>
          <tr>
            <th>Visit Date</th>
            <th>Visit Type</th>
            <th>ARV Regimen</th>
            <th>Outcome</th>
          </tr>
        </thead>
        <tbody>
          {history.map((record, idx) => (
            <tr key={idx}>
              <td>{record.date}</td>
              <td>{record.type}</td>
              <td>{record.regimen}</td>
              <td>{record.outcome}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

function BiologicalTable({ biology = [] }) {
  if (biology.length === 0) return <p className="empty-state">No biological follow-up found.</p>;
  return (
    <div className="table-scroll">
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Test</th>
            <th>Result</th>
          </tr>
        </thead>
        <tbody>
          {biology.map((record, idx) => (
            <tr key={idx}>
              <td>{record.date}</td>
              <td>{record.test}</td>
              <td>{record.result}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

export default function ClinicalHistoryModal({ config, client, onClose }) {
  const [activeSection, setActiveSection] = useState(0);
  const [loading, setLoading] = useState(false);
  const [warning, setWarning] = useState('');

  const [history, setHistory] = useState([]);
  const [bmiData, setBmiData] = useState({});
  const [biology, setBiology] = useState([]);

  useEffect(() => {
    if (!client?.id) return;
    setLoading(true);
    setWarning('');
    axiosClient.get('', apiRoute('clinical-history', { clientId: client.id }))
      .then(data => {
        setHistory(data.history || []);
        setBmiData(data.bmiData || {});
        setBiology(data.biology || []);
      })
      .catch(err => {
        console.error('Clinical history fetch failed:', err.message);
        setWarning('Could not load data from server. Showing locally available data.');
      })
      .finally(() => setLoading(false));
  }, [client?.id]);

  const sections = config?.sections || [];
  const currentSection = sections[activeSection];

  return (
    <div className="modal-overlay" onClick={onClose}>
      <div className="modal-dialog" onClick={(e) => e.stopPropagation()} style={{ width: '800px', maxWidth: '95vw' }}>
        <header className="modal-header">
          <div>
            <h2>{config?.title || 'Clinical History'}</h2>
            {client && <span>Client: {client.fullName || client.patientId}</span>}
          </div>
          <button type="button" className="icon-btn" onClick={onClose} aria-label="Close modal">
            <X size={20} />
          </button>
        </header>

        <div className="tabs" style={{ padding: '0 24px', borderBottom: '1px solid #e2e8f0', marginBottom: '16px' }}>
          {sections.map((sec, index) => (
            <button
              key={sec.key}
              type="button"
              className={activeSection === index ? 'active' : 'available'}
              onClick={() => setActiveSection(index)}
            >
              {sec.label}
              {sec.guideline && <span style={{ fontSize: '10px', marginLeft: '6px', background: '#e0e7ff', color: '#4338ca', padding: '2px 6px', borderRadius: '10px' }}>{sec.guideline}</span>}
            </button>
          ))}
        </div>

        <div className="modal-body" style={{ minHeight: '350px' }}>
          {loading ? (
            <div className="empty-state">Loading clinical data...</div>
          ) : (
            <>
              {warning && (
                <div style={{
                  background: '#fef9c3',
                  border: '1px solid #fde047',
                  borderRadius: '6px',
                  padding: '8px 14px',
                  marginBottom: '12px',
                  fontSize: '13px',
                  color: '#854d0e',
                  display: 'flex',
                  alignItems: 'center',
                  gap: '8px'
                }}>
                  ⚠️ {warning}
                </div>
              )}

              {currentSection?.type === 'history' && (
                <section className="child-table">
                  <ClinicalHistoryTable history={history} />
                </section>
              )}

              {currentSection?.type === 'chart' && (
                <HorizontalBars
                  title="BMI Evolution Trend"
                  subtitle="Recent progression (MoH/RBC: <18.5 Underweight | 18.5–24.9 Normal | 25–29.9 Overweight | ≥30 Obese)"
                  data={bmiData}
                  emptyLabel="No BMI history available yet. BMI is auto-calculated from weight and height during follow-up visits."
                />
              )}

              {currentSection?.type === 'biological' && (
                <section className="child-table">
                  <BiologicalTable biology={biology} />
                </section>
              )}
            </>
          )}
        </div>
        
        <footer className="modal-footer">
          <button type="button" className="secondary-btn" onClick={onClose}>Close</button>
        </footer>
      </div>
    </div>
  );
}
