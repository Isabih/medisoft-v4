import React, { useState, useMemo } from 'react';
import ResumeToCareModal from '../components/ResumeToCareModal.jsx';
import EditClinicalInfoModal from '../components/EditClinicalInfoModal.jsx';
import { exportTableXlsx } from '../utils/xlsxExport.js';

export default function Clients({ clients = [], onNavigate, onSaved, initialFilter = null }) {
  const [searchQuery, setSearchQuery] = useState('');
  /*
   * activeTab values:
   *   'Active'   – current active clients (default)
   *   'Exited'   – exited / dead clients
   *   'Imported' – all clients imported from OpenMRS (any status)
   */
  const [activeTab, setActiveTab] = useState(initialFilter === 'imported' ? 'Imported' : 'Active');
  const [currentPage, setCurrentPage] = useState(1);
  const [showResumeModal, setShowResumeModal] = useState(false);
  const [selectedResumeClient, setSelectedResumeClient] = useState(null);
  const [showEditModal, setShowEditModal] = useState(false);
  const [selectedEditClient, setSelectedEditClient] = useState(null);
  const itemsPerPage = 50;

  /* Switch to Imported tab when the nav filter changes */
  React.useEffect(() => {
    if (initialFilter === 'imported') setActiveTab('Imported');
  }, [initialFilter]);

  React.useEffect(() => {
    setCurrentPage(1);
  }, [searchQuery, activeTab]);
  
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

  const filteredClients = useMemo(() => {
    // First, filter by tab status
    let result = clients;
    if (activeTab === 'Active') {
      result = result.filter(c => {
        const s = (c.status || '').toLowerCase();
        return s !== 'exited' && s !== 'dead' && s !== 'lost';
      });
    } else if (activeTab === 'Exited') {
      result = result.filter(c => {
        const s = (c.status || '').toLowerCase();
        return s === 'exited' || s === 'dead' || s === 'lost';
      });
    } else if (activeTab === 'Imported') {
      /* Show ALL clients that came from an OpenMRS import (any status) */
      result = result.filter(c => {
        const src = (c.source || c.entryPoint || '').toLowerCase();
        return src.includes('openmrs') || src.includes('migration');
      });
    }

    if (!searchQuery.trim()) return result;
    const lowerQuery = searchQuery.toLowerCase();
    return result.filter(client => {
      const searchString = `${client.fullName} ${client.patientId} ${client.code} ${client.nationalId} ${client.tracnet} ${client.upid}`.toLowerCase();
      return searchString.includes(lowerQuery);
    });
  }, [clients, searchQuery, activeTab]);

  function exportToExcel() {
    const headers = [
      'No.', 'Client Name', 'UPID', 'TRACnet ID', 'Patient ID', 'National ID', 'Gender', 'Age', 
      'Medication', 'DSDM Group', 'Regimen Line', 'Enrollment Date', 'Recent Visit', 'Next Appt', 'Recent VL Date', 'VL Status'
    ];
    
    const rows = filteredClients.map((c, idx) => [
      idx + 1,
      c.fullName || '',
      c.upid || '',
      c.tracnet || '',
      c.patientId || c.code || '',
      c.nationalId || '',
      c.sex || '',
      c.age || '',
      c.medicationText || '',
      c.dsdmGroup || '',
      getMedicationLine(c) || '',
      c.artStartDate || '',
      c.lastRefillDate || '',
      c.nextAppointmentDate || '',
      c.lastViralLoadDate || '',
      `${c.lastViralLoad || ''} ${c.viralLoadStatus || ''}`.trim()
    ]);

    exportTableXlsx(
      `Clients_${activeTab}_${new Date().toISOString().split('T')[0]}`,
      `Clients ${activeTab}`,
      headers,
      rows
    );
  }

  const totalPages = Math.ceil(filteredClients.length / itemsPerPage);
  const paginatedClients = filteredClients.slice((currentPage - 1) * itemsPerPage, currentPage * itemsPerPage);

  /* Counts for tab badges */
  const activeCount = useMemo(() =>
    clients.filter(c => { const s = (c.status || '').toLowerCase(); return s !== 'exited' && s !== 'dead' && s !== 'lost'; }).length,
    [clients]
  );
  const exitedCount = useMemo(() =>
    clients.filter(c => { const s = (c.status || '').toLowerCase(); return s === 'exited' || s === 'dead' || s === 'lost'; }).length,
    [clients]
  );
  const importedCount = useMemo(() =>
    clients.filter(c => { const src = (c.source || c.entryPoint || '').toLowerCase(); return src.includes('openmrs') || src.includes('migration'); }).length,
    [clients]
  );

  function tabStyle(key) {
    const active = activeTab === key;
    return {
      background: 'none', border: 'none', padding: '0 0 8px 0',
      color: active ? '#2563eb' : '#64748b',
      fontWeight: active ? '600' : '400',
      borderBottom: active ? '2px solid #2563eb' : '2px solid transparent',
      cursor: 'pointer', fontSize: '15px',
      display: 'flex', alignItems: 'center', gap: '6px',
    };
  }

  function TabBadge({ n, color = '#1d4ed8' }) {
    if (!n) return null;
    return (
      <span style={{
        background: color, color: '#fff', fontSize: '10px', fontWeight: 700,
        borderRadius: '9999px', padding: '1px 7px', lineHeight: '16px',
      }}>{n > 9999 ? '9999+' : n}</span>
    );
  }

  return (
    <section className="panel">
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-end', marginBottom: '1rem', borderBottom: '1px solid #e2e8f0', paddingBottom: '1rem' }}>
        <div>
          <h2 style={{ marginBottom: '12px' }}>Client Directory</h2>
          <div style={{ display: 'flex', gap: '20px' }}>
            <button onClick={() => setActiveTab('Active')} style={tabStyle('Active')}>
              Current Active <TabBadge n={activeCount} />
            </button>
            <button onClick={() => setActiveTab('Exited')} style={tabStyle('Exited')}>
              Exited from Care <TabBadge n={exitedCount} color="#64748b" />
      <div style={{ color: '#64748b', marginBottom: '1rem', fontSize: '0.9rem' }}>
        Showing {filteredClients.length} clients in {activeTab === 'Active' ? 'Active Care' : activeTab === 'Exited' ? 'Exited state' : 'OpenMRS Imported'}
      </div>

      {/* Banner shown only on the Imported tab */}
      {activeTab === 'Imported' && (
        <div style={{
          background: '#eff6ff', borderLeft: '4px solid #2563eb', borderRadius: '6px',
          padding: '12px 16px', marginBottom: '1rem', fontSize: '13px', color: '#1e40af',
          display: 'flex', alignItems: 'flex-start', gap: '10px',
        }}>
          <i className="fas fa-cloud-download-alt" style={{ marginTop: '2px', flexShrink: 0 }} />
          <div>
            <strong>OpenMRS Imported clients</strong> — these {importedCount} records were migrated from OpenMRS.
            Only patients whose <code style={{ background: '#dbeafe', padding: '1px 4px', borderRadius: '3px' }}>date_completed IS NULL</code> in <code style={{ background: '#dbeafe', padding: '1px 4px', borderRadius: '3px' }}>patient_program</code> were imported (active enrolments only).
            Clients with a status of <em>Exited</em> or <em>Dead</em> visible here were flagged by post-import clinical events.
          </div>
        </div>
      )}  OpenMRS Imported <TabBadge n={importedCount} color="#0369a1" />
            </button>
          </div>
        </div>
        
        <div style={{ display: 'flex', gap: '8px' }}>
          <input 
            type="text" 
            placeholder="Search by name, ID, NID..." 
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            style={{ padding: '8px 12px', border: '1px solid #cbd5e1', borderRadius: '6px', width: '250px' }}
          />
          <button className="btn btn-secondary" onClick={exportToExcel} style={{ padding: '8px 16px', display: 'flex', alignItems: 'center', gap: '6px', backgroundColor: '#10b981', color: 'white', border: 'none' }}>
            <i className="fas fa-file-excel"></i> Export Excel
          </button>
        </div>
      </div>
      
      <div style={{ color: '#64748b', marginBottom: '1rem', fontSize: '0.9rem' }}>
        Showing {filteredClients.length} clients in {activeTab === 'Active' ? 'Active Care' : 'Exited state'}
      </div>

      <div style={{ overflowX: 'auto' }}>
        <table style={{ width: '100%', borderCollapse: 'collapse' }}>
          <thead>
            <tr style={{ borderBottom: '2px solid #e2e8f0', textAlign: 'left' }}>
              <th style={{ padding: '12px 8px' }}>Client</th>
              <th style={{ padding: '12px 8px' }}>UPID</th>
              <th style={{ padding: '12px 8px' }}>TRACnet ID</th>
              <th style={{ padding: '12px 8px' }}>Gender</th>
              <th style={{ padding: '12px 8px' }}>Age</th>
              <th style={{ padding: '12px 8px' }}>DOB</th>
              <th style={{ padding: '12px 8px' }}>Medication</th>
              <th style={{ padding: '12px 8px' }}>DSDM</th>
              <th style={{ padding: '12px 8px' }}>Line</th>
              <th style={{ padding: '12px 8px' }}>Enrollment Date</th>
              <th style={{ padding: '12px 8px' }}>Recent Visit</th>
              <th style={{ padding: '12px 8px' }}>Next Appt</th>
              <th style={{ padding: '12px 8px' }}>Recent VL Date</th>
              <th style={{ padding: '12px 8px' }}>VL</th>
              <th style={{ padding: '12px 8px' }}>Status</th>
              {activeTab === 'Imported' && <th style={{ padding: '12px 8px' }}>Source</th>}
              <th style={{ padding: '12px 8px', textAlign: 'right' }}>Actions</th>
            </tr>
          </thead>
          <tbody>
            {paginatedClients.map((client) => (
              <tr key={client.id} style={{ borderBottom: '1px solid #f1f5f9' }}>
                <td style={{ padding: '12px 8px' }}>
                  <strong style={{ display: 'block', color: '#1e293b' }}>{client.fullName}</strong>
                  <small style={{ color: '#64748b' }}>{client.patientId || client.code} · {client.nationalId || '-'}</small>
                </td>
                <td style={{ padding: '12px 8px' }}>
                  {client.upid
                    ? <span style={{ fontFamily: 'monospace', fontSize: '12px', background: '#f1f5f9', padding: '2px 6px', borderRadius: '4px', color: '#0f172a' }}>{client.upid}</span>
                    : <span style={{ color: '#94a3b8' }}>—</span>}
                </td>
                <td style={{ padding: '12px 8px' }}>{client.tracnet || '-'}</td>
                <td style={{ padding: '12px 8px' }}>{client.sex || '-'}</td>
                <td style={{ padding: '12px 8px' }}>{client.age || '-'}</td>
                <td style={{ padding: '12px 8px' }}>{client.dob || '-'}</td>
                <td style={{ padding: '12px 8px' }}>{client.medicationText}</td>
                <td style={{ padding: '12px 8px' }}>{client.dsdmGroup}</td>
                <td style={{ padding: '12px 8px' }}>{getMedicationLine(client)}</td>
                <td style={{ padding: '12px 8px' }}>{client.enrollmentDate || '-'}</td>
                <td style={{ padding: '12px 8px' }}>{client.lastVisitDate || '-'}</td>
                <td style={{ padding: '12px 8px' }}>{client.nextAppointmentDate || '-'}</td>
                <td style={{ padding: '12px 8px' }}>{client.lastViralLoadDate || '-'}</td>
                <td style={{ padding: '12px 8px' }}>{client.lastViralLoad || '-'} {client.viralLoadStatus}</td>
                <td style={{ padding: '12px 8px' }}>
                    <span className={`status-badge ${(client.statusLabel === 'Active' || client.statusLabel === 'Missed visit') ? 'success' : 'warning'}`}>
                      {client.statusLabel === 'Missed visit' ? 'Active' : client.statusLabel}
                    </span>
                  </td>
                  {activeTab === 'Imported' && (
                    <td style={{ padding: '12px 8px' }}>
                      {(() => {
                        const src = (client.source || client.entryPoint || '').toLowerCase();
                        const isImported = src.includes('openmrs') || src.includes('migration');
                        return isImported ? (
                          <span style={{
                            background: '#dbeafe', color: '#1d4ed8', fontSize: '11px', fontWeight: 600,
                            borderRadius: '4px', padding: '2px 7px', whiteSpace: 'nowrap',
                          }}>
                            <i className="fas fa-cloud-download-alt" style={{ marginRight: '4px' }} />
                            OpenMRS
                          </span>
                        ) : (
                          <span style={{ color: '#94a3b8', fontSize: '11px' }}>—</span>
                        );
                      })()}
                    </td>
                  )}
                  <td style={{ padding: '12px 8px', textAlign: 'right' }}>
                      {onNavigate && (
                        <button 
                          className="btn btn-secondary" 
                          onClick={() => onNavigate('client-profile', { clientId: client.id })}
                          style={{ padding: '4px 8px', display: 'inline-flex', alignItems: 'center', gap: '4px', marginRight: '8px' }}
                        >
                          <i className="fas fa-eye"></i> Profile
                        </button>
                      )}
                      {activeTab === 'Active' && (
                        <button 
                          className="btn btn-secondary" 
                          onClick={() => { setSelectedEditClient(client); setShowEditModal(true); }}
                          style={{ padding: '4px 8px', display: 'inline-flex', alignItems: 'center', gap: '4px', marginRight: '8px', backgroundColor: '#eff6ff', color: '#3b82f6', borderColor: '#bfdbfe' }}
                        >
                          <i className="fas fa-edit"></i> Edit
                        </button>
                      )}
                      {activeTab === 'Exited' && (
                      <button 
                        className="btn btn-secondary" 
                        onClick={() => { setSelectedResumeClient(client); setShowResumeModal(true); }}
                        style={{ padding: '4px 8px', display: 'inline-flex', alignItems: 'center', gap: '4px', backgroundColor: '#f0fdf4', color: '#16a34a', borderColor: '#22c55e' }}
                      >
                        <i className="fas fa-undo"></i> Resume
                      </button>
                    )}
                  </td>
              </tr>
            ))}
            {filteredClients.length === 0 && (
              <tr>
                <td colSpan="16" style={{ padding: '20px', textAlign: 'center', color: '#64748b' }}>
                  No clients found matching "{searchQuery}"
                </td>
              </tr>
            )}
          </tbody>
        </table>
        
        {totalPages > 1 && (
          <div style={{ display: 'flex', justifyContent: 'flex-end', alignItems: 'center', gap: '10px', marginTop: '1rem', padding: '10px' }}>
            <button 
              onClick={() => setCurrentPage(p => Math.max(1, p - 1))}
              disabled={currentPage === 1}
              className="btn btn-secondary"
              style={{ padding: '6px 12px', cursor: currentPage === 1 ? 'not-allowed' : 'pointer' }}
            >
              Previous
            </button>
            <span style={{ fontSize: '0.9rem', color: '#64748b' }}>Page {currentPage} of {totalPages}</span>
            <button 
              onClick={() => setCurrentPage(p => Math.min(totalPages, p + 1))}
              disabled={currentPage === totalPages}
              className="btn btn-secondary"
              style={{ padding: '6px 12px', cursor: currentPage === totalPages ? 'not-allowed' : 'pointer' }}
            >
              Next
            </button>
          </div>
        )}
      </div>
      {showResumeModal && selectedResumeClient && (
        <ResumeToCareModal 
          client={selectedResumeClient} 
          onClose={() => setShowResumeModal(false)} 
          onSaved={() => {
            setShowResumeModal(false);
            if (onNavigate) {
              onNavigate('clients'); // Trigger a refresh or navigation back to the directory
            } else {
              window.location.reload();
            }
          }}
        />
      )}
      {showEditModal && selectedEditClient && (
        <EditClinicalInfoModal 
          client={selectedEditClient}
          formulary={formulary}
          onNavigate={onNavigate}
          onClose={() => setShowEditModal(false)} 
          onSaved={(savedClient) => {
            setShowEditModal(false);
            if (onSaved) {
              onSaved(savedClient);
            } else if (onNavigate) {
              onNavigate('clients');
            } else {
              window.location.reload();
            }
          }}
        />
      )}
    </section>
  );
}
