import React, { useEffect, useMemo, useState } from 'react';
import { Construction, ExternalLink, FileSpreadsheet, TableProperties } from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { Histogram, HorizontalBars, MetricGauge, PieChart } from '../components/SmartCharts.jsx';
import { exportTableXlsx } from '../utils/xlsxExport.js';

const formatDateInput = (date) => {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
};

const defaultReportRange = (periodType = 'month', anchor = new Date()) => {
  const start = new Date(anchor);
  const end = new Date(anchor);

  if (periodType === 'year') {
    start.setMonth(0, 1);
    end.setMonth(11, 31);
  } else if (periodType === 'quarter') {
    const quarterStartMonth = Math.floor(anchor.getMonth() / 3) * 3;
    start.setMonth(quarterStartMonth, 1);
    end.setMonth(quarterStartMonth + 3, 0);
  } else {
    start.setDate(1);
    end.setMonth(anchor.getMonth() + 1, 0);
  }

  return {
    fromDate: formatDateInput(start),
    toDate: formatDateInput(end)
  };
};

const currentPeriodDate = (() => {
  const date = new Date();
  return `${String(date.getDate()).padStart(2, '0')}/${String(date.getMonth() + 1).padStart(2, '0')}/${date.getFullYear()}`;
})();

const currentReportRange = defaultReportRange('month');

const reportTypes = [
  { key: 'moh', label: 'HIV Clinic Summary Report', icon: TableProperties },
  { key: 'cdc', label: 'CDC TA Report', icon: FileSpreadsheet },
  { key: 'ahf', label: 'AHF Report', icon: Construction },
  { key: 'exit-movement', label: 'HIV+ Client Movement', icon: TableProperties }
];

function tone(code, index) {
  const value = String(code || '').toUpperCase();
  if (value.includes('MISSED') || value.includes('DUE') || value.includes('UNSUPP')) return 'amber';
  if (value.includes('DIED') || value.includes('FAILED') || value.includes('LTFU')) return 'red';
  if (value.includes('NEW') || value.includes('SUPP') || value.includes('ACTIVE')) return 'green';
  if (index % 3 === 1) return 'violet';
  return '';
}

function readableName(value) {
  return String(value || '').replace(/([A-Z])/g, ' $1').replace(/^./, (letter) => letter.toUpperCase());
}

function isValidDateRange(fromDate, toDate) {
  return /^\d{4}-\d{2}-\d{2}$/.test(fromDate || '')
    && /^\d{4}-\d{2}-\d{2}$/.test(toDate || '')
    && fromDate <= toDate;
}

function displayDate(value) {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) return currentPeriodDate;
  const [year, month, day] = value.split('-');
  return `${day}/${month}/${year}`;
}

function indicatorValue(indicators = [], code) {
  return indicators.find((indicator) => indicator.code === code)?.value ?? 0;
}

// API indicator values can be scalars, empty arrays or full client lists.
// Rendering an array of objects crashes React ("Objects are not valid as a
// React child") and blanks the whole page - collapse them to a count instead.
function renderValue(value) {
  if (Array.isArray(value)) return value.length;
  if (value && typeof value === 'object') return JSON.stringify(value);
  return value ?? 0;
}

function numberValue(value) {
  if (typeof value === 'number') return value;
  const parsed = Number(String(value || '').replace('%', ''));
  return Number.isFinite(parsed) ? parsed : 0;
}

function Breakdown({ name, values = {} }) {
  const rows = Object.entries(values).sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0]));
  const max = Math.max(1, ...rows.map((row) => row[1]));
  return (
    <section className="mini-card">
      <h3>{readableName(name)}</h3>
      {rows.length ? rows.map(([label, count]) => (
        <div className="bar-row" key={label}>
          <strong>{label}</strong>
          <div><i style={{ width: `${Math.max(8, (count / max) * 100)}%` }} /></div>
          <span>{count}</span>
        </div>
      )) : <p>No records for this period.</p>}
    </section>
  );
}

function ReportSelector({ active, onChange }) {
  return (
    <div className="report-type-switch">
      {reportTypes.map(({ key, label, icon: Icon }) => (
        <button key={key} type="button" className={active === key ? 'active' : ''} onClick={() => onChange(key)}>
          <Icon size={17} />
          {label}
        </button>
      ))}
    </div>
  );
}

function ReportFilters({ periodType, onPeriodTypeChange, fromDate, setFromDate, toDate, setToDate, report, view, setView, medication, setMedication, line, setLine, dsdm, setDsdm }) {
  const filterOptions = report?.filterOptions || {};
  const views = filterOptions.views || [{ value: 'all', label: 'All HIV clients' }];
  const medications = filterOptions.medications || [];
  const regimenLines = filterOptions.regimenLines || ['First line', 'Second line', 'Third line'];
  const dsdmGroups = filterOptions.dsdmGroups || [];

  return (
    <section className="panel">
      <div className="report-filters">
        <label>Period<select value={periodType} onChange={(event) => onPeriodTypeChange(event.target.value)}>
          <option value="month">Month</option>
          <option value="quarter">Quarter</option>
          <option value="year">Year</option>
        </select></label>
        <label>From Date<input type="date" value={fromDate} onChange={(event) => setFromDate(event.target.value)} /></label>
        <label>To Date<input type="date" value={toDate} onChange={(event) => setToDate(event.target.value)} /></label>
        <label>View<select value={view} onChange={(event) => setView(event.target.value)}>
          {views.map((option) => (
            <option key={option.value} value={option.value}>{option.label}</option>
          ))}
        </select></label>
        <label>Current medication<select value={medication} onChange={(event) => setMedication(event.target.value)}>
          <option value="all">Medication: All</option>
          {medications.map((item) => <option key={item} value={item}>{item}</option>)}
        </select></label>
        <label>Regimen line<select value={line} onChange={(event) => setLine(event.target.value)}>
          <option value="all">Line: All</option>
          {regimenLines.map((item) => <option key={item} value={item}>{item}</option>)}
        </select></label>
        <label>DSDM group<select value={dsdm} onChange={(event) => setDsdm(event.target.value)}>
          <option value="all">DSDM: All</option>
          {dsdmGroups.map((item) => <option key={item} value={item}>{item}</option>)}
        </select></label>
      </div>
      {report?.generatedAt && <p>Period: {report.period?.label} | Generated: {report.generatedAt}</p>}
    </section>
  );
}

function IndicatorCards({ indicators = [] }) {
  return (
    <div className="stats">
      {indicators.map((card, index) => (
        <article className={`stat-card ${tone(card.code, index)}`} key={card.code}>
          <span>{card.label}</span>
          <strong>{renderValue(card.value)}</strong>
          <small>{card.code}</small>
        </article>
      ))}
    </div>
  );
}

function IndicatorSection({ section }) {
  return (
    <section className="panel">
      <h2>{section.name}</h2>
      {section.description && <p>{section.description}</p>}
      <table>
        <thead><tr><th>Code</th><th>Indicator</th><th>Value</th><th>Notes</th></tr></thead>
        <tbody>
          {(section.indicators || section.rows || []).map((indicator) => (
            <tr key={indicator.code}>
              <td>{indicator.code}</td>
              <td>{indicator.label}</td>
              <td><strong>{renderValue(indicator.value)}</strong></td>
              <td>{indicator.description || indicator.note || '-'}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </section>
  );
}

function MohReport({ report }) {
  const suppressionNumerator = numberValue(indicatorValue(report?.cdcTaReport?.summary, 'TX_PVLS_N'));
  const suppressionDenominator = numberValue(indicatorValue(report?.cdcTaReport?.summary, 'TX_PVLS_D'));
  const mohReportFormatUrl = './HIV_monthly_report.html';

  return (
    <div className="stack hiv-summary-report">
      <section className="panel">
        <div className="report-head">
          <div>
            <h2>HIV Clinic Summary Report</h2>
          </div>
          <a className="link-button" href={mohReportFormatUrl} target="_blank" rel="noreferrer">
            <ExternalLink size={16} />
            Open HIV Clinic Format
          </a>
        </div>
        <IndicatorCards indicators={report?.dashboardCards || []} />
      </section>

      <div className="report-chart-grid">
        <PieChart title="ART by Regimen Line" subtitle="MoH/RBC ART cohort" data={report?.breakdowns?.clientsByRegimenLine} />
        <HorizontalBars title="Viral Load Status" subtitle="VL monitoring" data={report?.breakdowns?.viralLoadStatus} />
        <MetricGauge title="Viral Suppression" value={suppressionNumerator} total={suppressionDenominator} helper="TX_PVLS numerator / denominator" />
        <Histogram title="CDC TA Core Counts" subtitle="HTS, TX" data={report?.breakdowns?.cdcTaCore} />
      </div>

      <section className="panel report-format-panel">
        <div className="report-head">
          <div>
            <h2>{report?.monthlyReport?.title || 'HIV Monthly Report Form'}</h2>
            <p>{report?.monthlyReport?.periodLabel || '-'} | Period date: {report?.monthlyReport?.periodDate || '-'}</p>
          </div>
          <a className="link-button" href={mohReportFormatUrl} target="_blank" rel="noreferrer">
            <ExternalLink size={16} />
            Full Page
          </a>
        </div>
        <iframe className="report-format-frame" src={mohReportFormatUrl} title="HIV Clinic monthly report format" />
      </section>

      <section className="panel">
        <h2>{report?.clientView?.label || 'Client View'}</h2>
        <p>{report?.clientView?.count || 0} matching clients</p>
        <table>
          <thead><tr><th>Client</th><th>Age</th><th>DOB</th><th>Medication</th><th>Line</th><th>DSDM</th><th>Enrollment Date</th><th>Recent Visit</th><th>Next Appt</th><th>Recent VL Date</th><th>Recent VL</th><th>Pregnancy</th><th>Status</th></tr></thead>
          <tbody>
            {(report?.clientView?.clients || []).map((client) => (
              <tr key={client.id}>
                <td>{client.fullName}<small>{client.patientId || client.code || client.id}</small></td>
                <td>{client.age || '-'}</td>
                <td>{client.dob || '-'}</td>
                <td>{client.medicationText || client.currentMedications?.join(', ') || client.regimen || '-'}</td>
                <td>{client.regimenLine || '-'}</td>
                <td>{client.dsdmGroup || '-'}</td>
                <td>{client.enrollmentDate || client.artStartDate || '-'}</td>
                <td>{client.lastVisitDate || '-'}</td>
                <td>{client.nextAppointmentDate || '-'}</td>
                <td>{client.lastViralLoadDate || '-'}</td>
                <td>{client.lastViralLoad || client.viralLoadStatus || '-'}</td>
                <td>{client.pregnancyStatus || '-'}</td>
                <td>{client.statusLabel || '-'}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </section>

      {(report?.sections || []).map((section) => <IndicatorSection section={section} key={section.name} />)}

      <section className="panel">
        <h2>Dashboard Breakdowns</h2>
        <div className="grid-3">
          {Object.entries(report?.breakdowns || {}).map(([name, values]) => (
            <Breakdown key={name} name={name} values={values} />
          ))}
        </div>
      </section>
    </div>
  );
}

function CdcReport({ report }) {
  const cdc = report?.cdcTaReport || {};
  const core = report?.breakdowns?.cdcTaCore || {};
  const pvlsN = numberValue(indicatorValue(cdc.summary, 'TX_PVLS_N'));
  const pvlsD = numberValue(indicatorValue(cdc.summary, 'TX_PVLS_D'));

  return (
    <div className="stack">
      <section className="panel">
        <div className="report-head">
          <div>
            <h2>{cdc.title || 'CDC TA PEPFAR Report'}</h2>
            <p>{cdc.sourceFile || 'CDC TA PEPFAR REPORT.xlsx'} | {cdc.periodLabel || '-'}</p>
          </div>
          <a className="link-button" href="./CDC_PEPFAR_report.html" target="_blank" rel="noreferrer">
            <ExternalLink size={16} />
            Open HTML Report
          </a>
          <a className="link-button" href="./CDC%20TA%20PEPFAR%20REPORT.xlsx" target="_blank" rel="noreferrer">
            <ExternalLink size={16} />
            Open Workbook
          </a>
        </div>
        <IndicatorCards indicators={cdc.summary || []} />
      </section>

      <div className="report-chart-grid">
        <Histogram title="CDC TA Core Indicators" subtitle="HTS_TST, TX_NEW, TX_CURR" data={core} />
        <MetricGauge title="TX_PVLS" value={pvlsN} total={pvlsD} helper="Suppressed VL over VL denominator" />
      </div>

      {(cdc.tabs || []).map((tab) => (
        <section className="panel" key={tab.name}>
          <div className="section-title">
            <div>
              <h2>{tab.name}</h2>
              <span>Workbook sheets: {(tab.sheets || []).join(', ')}</span>
            </div>
          </div>
          <table>
            <thead><tr><th>Code</th><th>PEPFAR / CDC TA indicator</th><th>Value</th><th>Notes</th></tr></thead>
            <tbody>
              {(tab.indicators || []).map((indicator) => (
                <tr key={indicator.code}>
                  <td>{indicator.code}</td>
                  <td>{indicator.label}</td>
                  <td><strong>{renderValue(indicator.value)}</strong></td>
                  <td>{indicator.description || '-'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>
      ))}
    </div>
  );
}

function AhfReport() {
  return (
    <section className="panel under-construction">
      <Construction size={42} />
      <h2>AHF Report</h2>
      <p>Under construction. The report button is ready and separated from MoH/RBC and CDC TA layouts.</p>
    </section>
  );
}

export default function Reports() {
  const [periodType, setPeriodType] = useState('month');
  const [fromDate, setFromDate] = useState(currentReportRange.fromDate);
  const [toDate, setToDate] = useState(currentReportRange.toDate);
  const [reportType, setReportType] = useState('moh');
  const [view, setView] = useState('all');
  const [medication, setMedication] = useState('all');
  const [line, setLine] = useState('all');
  const [dsdm, setDsdm] = useState('all');
  const [report, setReport] = useState(null);
  const [error, setError] = useState('');

  function handlePeriodTypeChange(nextPeriodType) {
    setPeriodType(nextPeriodType);
    const anchor = fromDate ? new Date(`${fromDate}T00:00:00`) : new Date();
    const range = defaultReportRange(nextPeriodType, anchor);
    setFromDate(range.fromDate);
    setToDate(range.toDate);
  }

  useEffect(() => {
    let active = true;
    async function load() {
      if (!isValidDateRange(fromDate, toDate)) return;
      try {
        setError('');
        if (reportType === 'exit-movement') {
          const data = await axiosClient.get('', apiRoute('exits', {
            fromDate,
            toDate
          }));
          if (active) setReport(data);
        } else {
          const data = await axiosClient.get('', apiRoute('reports', {
            periodType,
            fromDate,
            toDate,
            periodDate: displayDate(toDate),
            view,
            medication,
            line,
            dsdm
          }));
          if (active) setReport(data);
        }
      } catch (err) {
        if (active) setError(err.message);
      }
    }
    load();
    return () => { active = false; };
  }, [periodType, fromDate, toDate, view, medication, line, dsdm, reportType]);

  const reportView = useMemo(() => {
    if (!report) return null;
    if (reportType === 'exit-movement') return <ClientMovementReport report={report} />;
    if (reportType === 'cdc') return <CdcReport report={report} />;
    if (reportType === 'ahf') return <AhfReport />;
    return <MohReport report={report} />;
  }, [report, reportType]);

  return (
    <div className="stack">
      <ReportSelector active={reportType} onChange={setReportType} />
      <ReportFilters
        periodType={periodType}
        onPeriodTypeChange={handlePeriodTypeChange}
        fromDate={fromDate}
        setFromDate={setFromDate}
        toDate={toDate}
        setToDate={setToDate}
        report={report}
        view={view}
        setView={setView}
        medication={medication}
        setMedication={setMedication}
        line={line}
        setLine={setLine}
        dsdm={dsdm}
        setDsdm={setDsdm}
      />
      {error && <div className="alert">{error}</div>}
      {!report && !error && <div className="under-construction">
        <Construction size={48} />
        <p>Loading report data...</p>
      </div>}
      {reportView}
    </div>
  );
}

function ClientMovementReport({ report }) {
  const exits = report?.exits || [];
  const ins = report?.ins || [];
  const [movementTab, setMovementTab] = useState('in');

  const exportToExcel = () => {
    if (movementTab === 'in') {
      const headers = [
        'No', 'TRACnet ID', 'Names', 'Age (DOB)', 'Sex',
        'Movement Type', 'Movement Date', 'Enrollment Date', 'ART Initiation Date',
        'ART Regimen', 'DSDM Groups', 'From Facility', 'Observation'
      ];
      const rows = ins.map((m, i) => [
        i + 1,
        m.clientNationalId || '',
        m.clientName || '',
        m.clientAge ? `${m.clientAge} (${m.clientDob || 'N/A'})` : (m.clientDob || ''),
        m.clientSex || '',
        m.movementType || '',
        m.movementDate || '',
        m.enrollmentDate || '',
        m.artStartDate || '',
        m.artRegimen || '',
        m.dsdmGroup || '',
        m.fromFacility || '',
        m.notes || ''
      ]);
      exportTableXlsx('HIV_Client_Movement_In', 'Client Movement In', headers, rows);
      return;
    }

    const headers = [
      'No', 'TRACnet ID', 'Names', 'Age (DOB)', 'Sex',
      'Enrollment Date', 'ART Initiation Date', 'ART Regimen', 'DSDM Groups',
      'Transfer Out Date', 'Lost to follow up Date', 'Death Date', 'Refused Date',
      'If Transfer Out (To which Health Facility)', 'Observation'
    ];

    const rows = exits.map((exit, i) => {
      const isTransfer = String(exit.reason || '').toLowerCase().includes('transfer');
      const isLost = String(exit.reason || '').toLowerCase().includes('lost');
      const isDeath = String(exit.reason || '').toLowerCase().includes('died') || String(exit.reason || '').toLowerCase().includes('death');
      const isRefused = String(exit.reason || '').toLowerCase().includes('refus');

      const dobStr = exit.clientAge ? `${exit.clientAge} (${exit.clientDob || 'N/A'})` : (exit.clientDob || '');

      return [
        i + 1,
        exit.clientNationalId || '',
        exit.clientName || '',
        dobStr,
        exit.clientSex || '',
        exit.enrollmentDate || '',
        exit.artStartDate || '',
        exit.artRegimen || '',
        exit.dsdmGroup || '',
        isTransfer ? exit.exitDate : '',
        isLost ? exit.exitDate : '',
        isDeath ? exit.exitDate : '',
        isRefused ? exit.exitDate : '',
        exit.receivingFacility || '',
        exit.notes || ''
      ];
    });

    exportTableXlsx('HIV_Client_Movement_Out', 'Client Movement Out', headers, rows);
  };

  const activeCount = movementTab === 'in' ? ins.length : exits.length;

  return (
    <div className="stack">
      <section className="panel">
        <div className="report-head" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
          <div>
            <h2>HIV+ Client Movement</h2>
            <p>Client movements into and out of HIV care during the selected period.</p>
          </div>
          <button type="button" className="primary" onClick={exportToExcel} disabled={activeCount === 0}>
            <FileSpreadsheet size={16} /> Export to Excel
          </button>
        </div>

        <div className="report-type-switch" style={{ marginBottom: '1rem' }}>
          <button type="button" className={movementTab === 'in' ? 'active' : ''} onClick={() => setMovementTab('in')}>
            In patients ({ins.length})
          </button>
          <button type="button" className={movementTab === 'out' ? 'active' : ''} onClick={() => setMovementTab('out')}>
            Out patients ({exits.length})
          </button>
        </div>

        {movementTab === 'in' ? (
          <div className="table-responsive">
            <table>
              <thead>
                <tr>
                  <th>No</th>
                  <th>TRACnet ID</th>
                  <th>Names</th>
                  <th>Age</th>
                  <th>DOB</th>
                  <th>Sex</th>
                  <th>Movement Type</th>
                  <th>Movement Date</th>
                  <th>Enrollment Date</th>
                  <th>ART Initiation Date</th>
                  <th>ART Regimen</th>
                  <th>DSDM Groups</th>
                  <th>From Facility</th>
                  <th>Observation</th>
                </tr>
              </thead>
              <tbody>
                {ins.length === 0 ? (
                  <tr>
                    <td colSpan="14" style={{ textAlign: 'center' }}>No client movements into care found for this period.</td>
                  </tr>
                ) : (
                  ins.map((m, idx) => (
                    <tr key={idx}>
                      <td>{idx + 1}</td>
                      <td><div>{m.clientNationalId || 'N/A'}</div></td>
                      <td>{m.clientName}</td>
                      <td>{m.clientAge || '-'}</td>
                      <td>{m.clientDob || '-'}</td>
                      <td>{m.clientSex}</td>
                      <td>{m.movementType || '-'}</td>
                      <td>{m.movementDate || '-'}</td>
                      <td>{m.enrollmentDate || '-'}</td>
                      <td>{m.artStartDate || '-'}</td>
                      <td>{m.artRegimen || '-'}</td>
                      <td>{m.dsdmGroup || '-'}</td>
                      <td>{m.fromFacility || '-'}</td>
                      <td>{m.notes || '-'}</td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        ) : (
          <div className="table-responsive">
            <table>
              <thead>
                <tr>
                  <th>No</th>
                  <th>TRACnet ID</th>
                  <th>Names</th>
                  <th>Age</th>
                  <th>DOB</th>
                  <th>Sex</th>
                  <th>Enrollment Date</th>
                  <th>ART Initiation Date</th>
                  <th>ART Regimen</th>
                  <th>DSDM Groups</th>
                  <th>Transfer Out Date</th>
                  <th>LTFU Date</th>
                  <th>Death Date</th>
                  <th>Refused Date</th>
                  <th>Transfer Facility</th>
                  <th>Observation</th>
                </tr>
              </thead>
              <tbody>
                {exits.length === 0 ? (
                  <tr>
                    <td colSpan="16" style={{ textAlign: 'center' }}>No client movements found for this period.</td>
                  </tr>
                ) : (
                  exits.map((exit, idx) => {
                    const isTransfer = String(exit.reason || '').toLowerCase().includes('transfer');
                    const isLost = String(exit.reason || '').toLowerCase().includes('lost');
                    const isDeath = String(exit.reason || '').toLowerCase().includes('died') || String(exit.reason || '').toLowerCase().includes('death');
                    const isRefused = String(exit.reason || '').toLowerCase().includes('refus');

                    return (
                      <tr key={idx}>
                        <td>{idx + 1}</td>
                        <td>
                          <div>{exit.clientNationalId || 'N/A'}</div>
                        </td>
                        <td>{exit.clientName}</td>
                        <td>{exit.clientAge || '-'}</td>
                        <td>{exit.clientDob || '-'}</td>
                        <td>{exit.clientSex}</td>
                        <td>{exit.enrollmentDate || '-'}</td>
                        <td>{exit.artStartDate || '-'}</td>
                        <td>{exit.artRegimen || '-'}</td>
                        <td>{exit.dsdmGroup || '-'}</td>
                        <td>{isTransfer ? exit.exitDate : '-'}</td>
                        <td>{isLost ? exit.exitDate : '-'}</td>
                        <td>{isDeath ? exit.exitDate : '-'}</td>
                        <td>{isRefused ? exit.exitDate : '-'}</td>
                        <td>{isTransfer ? (exit.receivingFacility || '-') : '-'}</td>
                        <td>{exit.notes || '-'}</td>
                      </tr>
                    );
                  })
                )}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </div>
  );
}
