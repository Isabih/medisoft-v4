import React, { useEffect, useState } from 'react';
import { useI18n } from '../i18n/I18nProvider.jsx';
import axiosClient, { apiRoute } from '../api/axiosClient.js';

import {
  Activity,
  CalendarDays,
  ClipboardList,
  FileBarChart,
  FlaskConical,
  HeartPulse,
  ListChecks,
  LogOut,
  Pill,
  Scissors,
  Settings,
  ShieldCheck,
  UserPlus,
  Users,
  AlertTriangle as AlertIcon,
  TableProperties,
  Download as DownloadIcon
} from 'lucide-react';

const sections = [
  {
    title: 'Client Flow',
    items: [
      ['dashboard', 'Dashboard', Activity],
      ['worklist', 'Worklist', ClipboardList],
      ['clients', 'Client Directory', ListChecks],
      ['imported-clients', 'OpenMRS Imported', DownloadIcon],
      ['register', 'Client Registration', UserPlus],
      ['appointments', 'Appointments', CalendarDays]
    ]
  },
  {
    title: 'HIV Services',
    items: [
      ['hiv-enrollment', 'HIV Enrollment', Users],
      ['enroll', 'ART Initiation', ClipboardList],
      ['hiv-followup', 'HIV Follow-up', ClipboardList],
      ['pmtct', 'PMTCT', HeartPulse],
      ['family-planning', 'Family Planning', Users],
      ['tb-screening', 'TB Screening', FlaskConical]
    ]
  },
  {
    title: 'Prevention',
    items: [
      ['hiv-cbs', 'Case-Based Surveillance', Activity]
    ]
  },
  {
    title: 'Clinical Services',
    items: [
      ['labs', 'Lab Requests & Results', FlaskConical],
      ['lab-management', 'Laboratory Management', ClipboardList],
      ['viral-load', 'Viral Load Monitoring', Activity],
      // ARV Pharmacy moved to its own section
      ['regimen', 'Regimen & Treatment', Pill],
      ['exit', 'Exit from Care', LogOut]
    ]
  },

  // ARV Pharmacy Management Section
  {
    title: 'ARV Pharmacy',
    items: [
      ['refills', 'ARV Pharmacy', Pill]
    ]
  },
  {
    title: 'Reporting',
    items: [
      ['reports', 'Reports & Dashboards', FileBarChart],
      ['registers', 'HIV Clinical Registers', TableProperties],
      ['system-admin', 'System Administration', Settings],
      ['logout', 'Logout', LogOut]
    ]
  }
];

export default function Sidebar({ activePage, onNavigate, userRole, onLogout, isMobileMenuOpen, clients = [] }) {
  const { t } = useI18n();

  /* ── Count imported clients (source field set by OpenMRS importer) ─── */
  const importedCount = clients.filter(c => {
    const src = (c.source || c.entryPoint || '').toLowerCase();
    return src.includes('openmrs') || src.includes('migration');
  }).length;

  /* ── Count total active clients for the directory badge ──────────── */
  const activeCount = clients.filter(c => {
    const s = (c.status || '').toLowerCase();
    return s !== 'exited' && s !== 'dead' && s !== 'lost';
  }).length;

  /* ── Released lab results badge - polls the lab queue ────────────── */
  const [releasedLabs, setReleasedLabs] = useState(0);
  useEffect(() => {
    let alive = true;
    async function poll() {
      try {
        const d = await axiosClient.get('', apiRoute('labs'));
        if (alive) setReleasedLabs((d.records || []).filter((l) => l.status === 'Released').length);
      } catch { /* offline - keep last count */ }
    }
    poll();
    const iv = setInterval(poll, 45000);
    return () => { alive = false; clearInterval(iv); };
  }, []);

  return (
    <aside className={`sidebar ${isMobileMenuOpen ? 'mobile-open' : ''}`}>
      <div className="brand">
        <img src="img/medisoft.JPG" alt="Medisoft" style={{ width: '42px', height: '42px', borderRadius: '4px', objectFit: 'contain', background: '#fff' }} />
        <div>
          <strong>{t('Medisoft HIV')}</strong>
          <span>{t('Care and Treatment')}</span>
        </div>
      </div>
      <nav>
        {sections.map((section) => (
          <div className="nav-section" key={section.title}>
            <span>{t(section.title)}</span>
            {section.items.map(([key, label, Icon]) => {

              /* Badge counts shown next to specific nav items */
              let badge = null;
              if (key === 'clients' && activeCount > 0) {
                badge = (
                  <span style={{
                    marginLeft: 'auto',
                    background: '#1d4ed8',
                    color: '#fff',
                    fontSize: '10px',
                    fontWeight: 700,
                    borderRadius: '9999px',
                    padding: '1px 7px',
                    minWidth: '20px',
                    textAlign: 'center',
                    lineHeight: '16px',
                  }}>
                    {activeCount > 9999 ? '9999+' : activeCount}
                  </span>
                );
              }
              if (key === 'labs' && releasedLabs > 0) {
                badge = (
                  <span style={{
                    marginLeft: 'auto',
                    background: '#047857',
                    color: '#fff',
                    fontSize: '10px',
                    fontWeight: 700,
                    borderRadius: '9999px',
                    padding: '1px 7px',
                    minWidth: '20px',
                    textAlign: 'center',
                    lineHeight: '16px',
                  }}>
                    {releasedLabs > 99 ? '99+' : releasedLabs}
                  </span>
                );
              }
              if (key === 'imported-clients' && importedCount > 0) {
                badge = (
                  <span style={{
                    marginLeft: 'auto',
                    background: '#0369a1',
                    color: '#fff',
                    fontSize: '10px',
                    fontWeight: 700,
                    borderRadius: '9999px',
                    padding: '1px 7px',
                    minWidth: '20px',
                    textAlign: 'center',
                    lineHeight: '16px',
                  }}>
                    {importedCount > 9999 ? '9999+' : importedCount}
                  </span>
                );
              }

              return (
                <button
                  key={key}
                  className={activePage === key ? 'active' : ''}
                  style={{ display: 'flex', alignItems: 'center', width: '100%' }}
                  onClick={() => {
                    if (key === 'logout') {
                      if (onLogout) onLogout();
                    } else if (key === 'imported-clients') {
                      /* Navigate to Client Directory pre-filtered to OpenMRS imports */
                      onNavigate('clients', { filter: 'imported' });
                    } else {
                      onNavigate(key);
                    }
                  }}
                >
                  <Icon size={17} />
                  <span style={{ flex: 1 }}>{t(label)}</span>
                  {badge}
                </button>
              );
            })}
          </div>
        ))}
      </nav>
    </aside>
  );
}
