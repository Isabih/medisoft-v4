import { useEffect, useMemo, useState } from 'react';
import {
  Activity,
  AlertCircle,
  AlertTriangle,
  CalendarDays,
  CheckCircle2,
  ClipboardList,
  FileBarChart,
  Phone,
  RefreshCcw,
  Save,
  Search
} from 'lucide-react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import ClientSearchInput from '../components/ClientSearchInput.jsx';
import { Histogram, HorizontalBars, MetricGauge, PieChart } from '../components/SmartCharts.jsx';

const today = new Date().toISOString().slice(0, 10);

const APPOINTMENT_VIEWS = [
  ['dashboard', 'Appointments Dashboard', Activity],
  ['schedule', 'Scheduled Appointment', CalendarDays],
  ['missed', 'Missed Visits Queue', AlertTriangle],
  ['tracing', 'Tracing & Re-engagement', Phone],
  ['all', 'All Appointments Registry', ClipboardList],
  ['reporting', 'Period Performance Report', FileBarChart]
];

const VIEW_COLORS = {
  dashboard: '#0f172a',
  schedule: '#2563eb',
  missed: '#dc2626',
  tracing: '#f97316',
  all: '#6B7280',
  reporting: '#28A745'
};

const DEFAULT_FORM = {
  id: '',
  clientId: '',
  scheduledDate: today,
  visitType: 'Clinical follow-up',
  appointmentStatus: 'Scheduled',
  missedVisitTracing: '',
  outcome: '',
  notes: ''
};

function hexToRgba(hex, alpha = 0.08) {
  const h = hex.replace('#', '');
  const r = parseInt(h.substring(0, 2), 16);
  const g = parseInt(h.substring(2, 4), 16);
  const b = parseInt(h.substring(4, 6), 16);
  return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

function formatDate(value) {
  if (!value) return '-';
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString('en-GB');
}

function clientLabel(client) {
  if (!client) return '';
  return `${client.fullName || 'Unnamed client'} - ${client.patientId || client.code || client.id}`;
}

function countBy(rows, getter, fallback = 'Unknown') {
  return rows.reduce((counts, row) => {
    const label = typeof getter === 'function' ? getter(row) : row[getter];
    const key = label || fallback;
    counts[key] = (counts[key] || 0) + 1;
    return counts;
  }, {});
}

function percent(value, total) {
  return total > 0 ? Math.round((value / total) * 100) : 0;
}

export default function Appointments({ clients = [], onSaved }) {
  const [activeView, setActiveView] = useState('dashboard');
  const [appointments, setAppointments] = useState([]);
  const [form, setForm] = useState(DEFAULT_FORM);
  const [editingId, setEditingId] = useState('');
  
  // Scheduled Appointment View Filters & Form Toggle
  const [scheduledFromDate, setScheduledFromDate] = useState(`${today.slice(0, 4)}-01-01`);
  const [scheduledToDate, setScheduledToDate] = useState(`${today.slice(0, 4)}-12-31`);
  const [scheduledTypeFilter, setScheduledTypeFilter] = useState('all');
  const [isFormOpen, setIsFormOpen] = useState(false);
  
  // Search and filter states for all registry
  const [searchTerm, setSearchTerm] = useState('');
  const [statusFilter, setStatusFilter] = useState('all');
  
  // Period reporting states
  const [reportFromDate, setReportFromDate] = useState(`${today.slice(0, 7)}-01`);
  const [reportToDate, setReportToDate] = useState(today);
  const [reportStatus, setReportStatus] = useState('all');

  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  async function loadAppointments() {
    setLoading(true);
    setError('');
    try {
      const data = await axiosClient.get('', apiRoute('appointments'));
      setAppointments(data.appointments || []);
    } catch (err) {
      setError(err.message || 'Unable to load appointments.');
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    loadAppointments();
  }, []);

  const clientMap = useMemo(
    () => new Map(clients.map((c) => [c.id, c])),
    [clients]
  );

  const selectedClient = useMemo(
    () => clients.find((c) => c.id === form.clientId),
    [clients, form.clientId]
  );

  // Computed metrics and statuses
  const rows = useMemo(() => {
    return appointments.map((apt) => {
      const client = clientMap.get(apt.clientId) || {};
      const scheduledDate = apt.scheduledDate || '';
      const isPast = scheduledDate && scheduledDate < today;
      let computedStatus = apt.status || 'Scheduled';
      
      // Auto-mark scheduled past dates as Missed if not already updated
      if (computedStatus === 'Scheduled' && isPast) {
        computedStatus = 'Missed';
      }

      return {
        ...apt,
        status: computedStatus,
        clientStatus: client.status,
        clientName: client.fullName || 'Unknown client',
        patientId: client.patientId || client.code || client.id || '-',
        phone: client.phone || 'No phone',
        sex: client.sex || '-',
        age: client.age ?? '-',
        dsdmGroup: client.dsdmGroup || 'General care'
      };
    });
  }, [appointments, clientMap]);

  const kpis = useMemo(() => {
    const scheduled = rows.filter((r) => r.status === 'Scheduled').length;
    const attended = rows.filter((r) => r.status === 'Attended').length;
    const missed = rows.filter((r) => r.status === 'Missed').length;
    const traced = rows.filter((r) => r.status === 'Missed' && r.missedVisitTracing).length;
    const returned = rows.filter((r) => r.status === 'Missed' && String(r.outcome || '').toLowerCase().includes('returned')).length;

    return {
      total: rows.length,
      scheduled,
      attended,
      missed,
      traced,
      returned
    };
  }, [rows]);

  // Report results based on period
  const reportRows = useMemo(() => {
    return rows.filter((r) => {
      const date = r.scheduledDate || '';
      if (!date) return false;
      const inDateRange = date >= reportFromDate && date <= reportToDate;
      const matchesStatus = reportStatus === 'all' || String(r.status).toLowerCase() === reportStatus;
      return inDateRange && matchesStatus;
    });
  }, [rows, reportFromDate, reportToDate, reportStatus]);

  const reportMetrics = useMemo(() => {
    const total = reportRows.length;
    const attended = reportRows.filter((r) => r.status === 'Attended').length;
    const missed = reportRows.filter((r) => r.status === 'Missed').length;
    const traced = reportRows.filter((r) => r.status === 'Missed' && r.missedVisitTracing).length;
    const returned = reportRows.filter((r) => r.status === 'Missed' && String(r.outcome || '').toLowerCase().includes('returned')).length;

    const attendedRate = percent(attended, attended + missed);
    const missedRate = percent(missed, attended + missed);
    const tracingRate = percent(traced, missed);

    return {
      total,
      attended,
      missed,
      traced,
      returned,
      attendedRate,
      missedRate,
      tracingRate
    };
  }, [reportRows]);

  // Filters for Scheduled Appointment management view
  const managedRows = useMemo(() => {
    return rows.filter((r) => {
      const date = r.scheduledDate || '';
      if (!date) return false;
      
      const inDateRange = date >= scheduledFromDate && date <= scheduledToDate;
      const matchesType = scheduledTypeFilter === 'all' || String(r.visitType).toLowerCase() === scheduledTypeFilter.toLowerCase();
      
      const s = (r.clientStatus || '').toLowerCase();
      const isActive = s !== 'exited' && s !== 'dead' && s !== 'lost';
      
      return inDateRange && matchesType && isActive;
    });
  }, [rows, scheduledFromDate, scheduledToDate, scheduledTypeFilter]);

  function editAppointment(apt) {
    setEditingId(apt.id);
    setForm({
      id: apt.id,
      clientId: apt.clientId || '',
      scheduledDate: apt.scheduledDate || today,
      visitType: apt.visitType || 'Clinical follow-up',
      appointmentStatus: apt.status || 'Scheduled',
      missedVisitTracing: apt.missedVisitTracing || '',
      outcome: apt.outcome || '',
      notes: apt.notes || ''
    });
    setIsFormOpen(true);
    setActiveView('schedule');
    setMessage('');
    setError('');
  }

  function newAppointment() {
    setEditingId('');
    setForm(DEFAULT_FORM);
    setIsFormOpen(true);
    setMessage('');
    setError('');
  }

  async function saveAppointment(event) {
    event.preventDefault();
    if (!form.clientId) {
      setError('Client is required.');
      return;
    }

    setSaving(true);
    setMessage('');
    setError('');

    try {
      const payload = {
        id: editingId,
        clientId: form.clientId,
        scheduledDate: form.scheduledDate,
        visitType: form.visitType,
        appointmentStatus: form.appointmentStatus,
        missedVisitTracing: form.missedVisitTracing,
        outcome: form.outcome,
        notes: form.notes
      };

      const data = await axiosClient.post('', payload, apiRoute('appointments'));
      setMessage(data.message || 'Appointment saved successfully.');
      setEditingId('');
      setForm(DEFAULT_FORM);
      setIsFormOpen(false);
      await loadAppointments();
      await onSaved?.();
    } catch (err) {
      setError(err.message || 'Failed to save appointment.');
    } finally {
      setSaving(false);
    }
  }

  function exportReportToCSV() {
    if (reportRows.length === 0) return;
    const headers = ['Appointment ID', 'Client Name', 'Patient ID', 'Scheduled Date', 'Visit Type', 'Status', 'Tracing Details', 'Outcome', 'Notes'];
    const body = reportRows.map((r) => [
      r.id,
      r.clientName,
      r.patientId,
      r.scheduledDate,
      r.visitType,
      r.status,
      r.missedVisitTracing || '',
      r.outcome || '',
      r.notes || ''
    ]);

    const csvContent = [headers, ...body].map((e) => e.map(val => `"${String(val).replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', `medisoft_appointments_report_${reportFromDate}_to_${reportToDate}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  function exportToCSV() {
    if (managedRows.length === 0) return;
    const headers = ['Appointment ID', 'Patient ID', 'Client Name', 'Sex / Gender', 'Age', 'DOB', 'Medication', 'DSDM', 'Line', 'Enrollment Date', 'Recent Visit', 'Next Appt', 'Recent VL Date', 'Recent VL', 'Phone', 'Scheduled Date', 'Visit Type'];
    const body = managedRows.map((r) => [
      r.id || '-',
      r.patientId || '-',
      r.clientName || '-',
      r.sex || '-',
      r.age || '-',
      r.dob || '-',
      r.medicationText || r.currentMedications?.join(', ') || r.regimen || '-',
      r.dsdmGroup || '-',
      r.regimenLine || '-',
      r.enrollmentDate || r.artStartDate || '-',
      r.lastVisitDate || '-',
      r.nextAppointmentDate || '-',
      r.lastViralLoadDate || '-',
      r.lastViralLoad || '-',
      r.phone || '-',
      r.scheduledDate ? formatDate(r.scheduledDate) : '-',
      r.visitType || '-'
    ]);
    const csvContent = [headers, ...body].map((e) => e.map(val => `"${String(val).replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', `scheduled_appointments_${scheduledFromDate}_to_${scheduledToDate}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  function exportToExcel() {
    if (managedRows.length === 0) return;
    const headers = ['Appointment ID', 'Patient ID', 'Client Name', 'Sex / Gender', 'Age', 'DOB', 'Medication', 'DSDM', 'Line', 'Enrollment Date', 'Recent Visit', 'Next Appt', 'Recent VL Date', 'Recent VL', 'Phone', 'Scheduled Date', 'Visit Type'];
    const body = managedRows.map((r) => [
      r.id || '-',
      r.patientId || '-',
      r.clientName || '-',
      r.sex || '-',
      r.age || '-',
      r.dob || '-',
      r.medicationText || r.currentMedications?.join(', ') || r.regimen || '-',
      r.dsdmGroup || '-',
      r.regimenLine || '-',
      r.enrollmentDate || r.artStartDate || '-',
      r.lastVisitDate || '-',
      r.nextAppointmentDate || '-',
      r.lastViralLoadDate || '-',
      r.lastViralLoad || '-',
      r.phone || '-',
      r.scheduledDate ? formatDate(r.scheduledDate) : '-',
      r.visitType || '-'
    ]);
    
    let excelTemplate = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">`;
    excelTemplate += `<head><meta charset="utf-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Appointments</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head><body>`;
    excelTemplate += `<table border="1"><thead><tr style="background-color: #2563eb; color: white; font-weight: bold;">`;
    headers.forEach(h => { excelTemplate += `<th>${h}</th>`; });
    excelTemplate += `</tr></thead><tbody>`;
    body.forEach(row => {
      excelTemplate += `<tr>`;
      row.forEach(cell => { excelTemplate += `<td>${cell}</td>`; });
      excelTemplate += `</tr>`;
    });
    excelTemplate += `</tbody></table></body></html>`;

    const blob = new Blob([excelTemplate], { type: 'application/vnd.ms-excel' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', `scheduled_appointments_${scheduledFromDate}_to_${scheduledToDate}.xls`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  function exportToPDF() {
    if (managedRows.length === 0) return;
    const printWindow = window.open('', '_blank');
    if (!printWindow) {
      alert('Please allow popups to export to PDF');
      return;
    }

    const rowsHtml = managedRows.map(r => `
      <tr>
        <td>${r.id}</td>
        <td>${r.patientId}</td>
        <td><strong>${r.clientName}</strong></td>
        <td>${r.sex}</td>
        <td>${r.age}</td>
        <td>${r.phone}</td>
        <td>${formatDate(r.scheduledDate)}</td>
        <td>${r.visitType}</td>
      </tr>
    `).join('');

    const html = `
      <html>
        <head>
          <title>Scheduled Appointments Report</title>
          <style>
            body { font-family: 'Inter', system-ui, sans-serif; color: #1e293b; padding: 24px; }
            .header { display: flex; justify-content: space-between; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 20px; }
            .header h1 { margin: 0; font-size: 20px; color: #2563eb; }
            .header p { margin: 4px 0 0; font-size: 12px; color: #64748b; }
            .meta-info { font-size: 12px; color: #334155; margin-bottom: 16px; display: flex; gap: 20px; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 11px; }
            th { background-color: #f8fafc; color: #6B7280; font-weight: 600; text-align: left; padding: 8px; border: 1px solid #cbd5e1; }
            td { padding: 8px; border: 1px solid #e2e8f0; }
            tr:nth-child(even) { background-color: #f8fafc; }
            @media print {
              button { display: none; }
              body { padding: 0; }
            }
          </style>
        </head>
        <body>
          <div class="header">
            <div>
              <h1>Medisoft HIV Care</h1>
              <p>Scheduled Appointments Registry</p>
            </div>
            <div style="text-align: right;">
              <p style="font-weight: 600; color: #0f172a;">Date Generated: ${new Date().toLocaleDateString('en-GB')}</p>
              <p>Filter Period: ${formatDate(scheduledFromDate)} to ${formatDate(scheduledToDate)}</p>
            </div>
          </div>
          <div class="meta-info">
            <span><strong>Total Scheduled:</strong> ${managedRows.length}</span>
            <span><strong>Type Filter:</strong> ${scheduledTypeFilter === 'all' ? 'All Types' : scheduledTypeFilter}</span>
          </div>
          <table>
            <thead>
              <tr>
                <th>Appointment ID</th>
                <th>Patient ID</th>
                <th>Client Name</th>
                <th>Sex / Gender</th>
                <th>Age</th>
                <th>DOB</th>
                <th>Medication</th>
                <th>DSDM</th>
                <th>Line</th>
                <th>Enrollment Date</th>
                <th>Recent Visit</th>
                <th>Next Appt</th>
                <th>Recent VL Date</th>
                <th>Recent VL</th>
                <th>Phone</th>
                <th>Scheduled Date</th>
                <th>Visit Type</th>
              </tr>
            </thead>
            <tbody>
              ${rowsHtml}
            </tbody>
          </table>
          <script>
            window.onload = function() {
              window.print();
            };
          </script>
        </body>
      </html>
    `;

    printWindow.document.write(html);
    printWindow.document.close();
  }

  // Filter queues
  const searchedRows = useMemo(() => {
    const query = searchTerm.trim().toLowerCase();
    return rows.filter((r) => {
      const matchesStatus = statusFilter === 'all' || String(r.status).toLowerCase() === statusFilter;
      if (!matchesStatus) return false;
      if (!query) return true;
      return [
        r.clientName,
        r.patientId,
        r.scheduledDate,
        r.visitType,
        r.status,
        r.missedVisitTracing,
        r.outcome
      ].some(val => String(val || '').toLowerCase().includes(query));
    });
  }, [rows, searchTerm, statusFilter]);

  const missedQueue = useMemo(() => rows.filter((r) => r.status === 'Missed'), [rows]);
  const tracingQueue = useMemo(() => rows.filter((r) => r.status === 'Missed' && r.missedVisitTracing), [rows]);

  function DashboardView() {
    return (
      <div className="stack">
        <div className="kpi-dashboard">
          {[
            ['Active Scheduled', kpis.scheduled, 'Upcoming scheduled clinic visits', CalendarDays, '#2563eb'],
            ['Attended Visits', kpis.attended, 'Dispensed or reviewed successfully', CheckCircle2, '#16a34a'],
            ['Missed Appointments', kpis.missed, 'Past scheduled date & unrecorded', AlertTriangle, '#dc2626'],
            ['Visits Traced', kpis.traced, 'Missed visits active tracing initiated', Phone, '#f97316'],
            ['Returned to Care', kpis.returned, 'Re-engaged cohort in this registry', RefreshCcw, '#0891b2']
          ].map(([label, value, hint, Icon, color]) => (
            <div className="kpi-card" style={{ borderTopColor: color }} key={label}>
              <div className="kpi-header">
                <div style={{ color }}><Icon size={24} /></div>
                <span className="kpi-label">{label}</span>
              </div>
              <div className="kpi-value" style={{ color }}>{value}</div>
              <p className="kpi-hint">{hint}</p>
            </div>
          ))}
        </div>

        <div className="analytics-grid">
          <PieChart 
            title="Appointment Statuses" 
            data={countBy(rows, 'status')} 
          />
          <HorizontalBars 
            title="Visit Type Distribution" 
            data={countBy(rows, 'visitType')} 
          />
          <Histogram 
            title="Monthly Scheduled Trends" 
            data={countBy(rows, (r) => String(r.scheduledDate).slice(0, 7))} 
          />
          <HorizontalBars 
            title="Tracing & Traced Outcomes" 
            data={countBy(rows.filter((r) => r.missedVisitTracing), 'outcome', 'In progress / Pending')} 
          />
        </div>

        <section className="panel">
          <div className="section-title">
            <h2>Critical Tracing Queue</h2>
            <span>{missedQueue.length} Overdue Missed Appointments</span>
          </div>
          <div className="table-scroll">
            <table className="vl-table cbs-table">
              <thead>
                <tr>
                  <th>Client</th>
                  <th>Patient ID</th>
                  <th>Missed Date</th>
                  <th>Visit Type</th>
                  <th>Tracing Action</th>
                  <th>Outcome</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {missedQueue.slice(0, 8).map((r) => (
                  <tr key={r.id}>
                    <td><strong>{r.clientName}</strong><small>{r.phone}</small></td>
                    <td>{r.patientId}</td>
                    <td className="text-danger"><strong>{formatDate(r.scheduledDate)}</strong></td>
                    <td>{r.visitType}</td>
                    <td>{r.missedVisitTracing || <span className="vl-pill warning">Needs Tracing</span>}</td>
                    <td>{r.outcome || '-'}</td>
                    <td>
                      <button type="button" className="secondary-btn" onClick={() => editAppointment(r)}>
                        Initiate Tracing
                      </button>
                    </td>
                  </tr>
                ))}
                {missedQueue.length === 0 && (
                  <tr>
                    <td colSpan="7" className="empty-state">No missed appointments. Perfect clinic retention!</td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </section>
      </div>
    );
  }

  function ScheduledAppointmentView() {
    if (isFormOpen) {
      return (
        <form className="panel form-grid cbs-case-form" onSubmit={saveAppointment}>
          <div className="section-title span-2">
            <div>
              <h2>{editingId ? 'Edit Appointment Details' : 'Schedule New Appointment'}</h2>
              <span>Record, classify, and track clinical or pharmacy appointments</span>
            </div>
            <div className="cbs-form-actions">
              <button type="button" className="secondary-btn" onClick={() => setIsFormOpen(false)}>Back to List</button>
              <button type="button" className="secondary-btn" onClick={newAppointment}>New</button>
              <button type="submit" disabled={saving}>
                <Save size={16} />
                {saving ? 'Saving...' : 'Save Appointment'}
              </button>
            </div>
          </div>

          <label className="span-2">
            Client
            <ClientSearchInput 
              clients={clients} 
              value={form.clientId} 
              onChange={(val) => setForm((c) => ({ ...c, clientId: val }))} 
            />
          </label>

          {selectedClient && (
            <div className="client-banner span-2" style={{ margin: '0 0 10px' }}>
              <strong>{selectedClient.fullName}</strong>
              <span>{selectedClient.sex} / {selectedClient.age ?? 'N/A'} years</span>
              <span>{selectedClient.patientId || selectedClient.code}</span>
              <span>{selectedClient.phone || 'No phone'}</span>
            </div>
          )}

          <label>
            Scheduled Date
            <input 
              type="date" 
              value={form.scheduledDate} 
              onChange={(e) => setForm((c) => ({ ...c, scheduledDate: e.target.value }))} 
              required 
            />
          </label>

          <label>
            Visit Type
            <select 
              value={form.visitType} 
              onChange={(e) => setForm((c) => ({ ...c, visitType: e.target.value }))}
            >
              <option>Clinical follow-up</option>
              <option>Pharmacy Refill</option>
              <option>Laboratory Exams</option>
              <option>EAC Session</option>
            </select>
          </label>

          <label>
            Status
            <select 
              value={form.appointmentStatus} 
              onChange={(e) => setForm((c) => ({ ...c, appointmentStatus: e.target.value }))}
            >
              <option value="Scheduled">Scheduled</option>
              <option value="Attended">Attended</option>
              <option value="Missed">Missed</option>
            </select>
          </label>

          <label>
            Tracing Action
            <input 
              value={form.missedVisitTracing} 
              onChange={(e) => setForm((c) => ({ ...c, missedVisitTracing: e.target.value }))} 
              placeholder="e.g. Phone call, Home visit, CHW tracking"
            />
          </label>

          <label className="span-2">
            Outcome
            <input 
              value={form.outcome} 
              onChange={(e) => setForm((c) => ({ ...c, outcome: e.target.value }))} 
              placeholder="e.g. Returned to care, Transferred out, Lost to follow-up, Deceased"
            />
          </label>

          <label className="span-2">
            Notes
            <textarea 
              rows="3" 
              value={form.notes} 
              onChange={(e) => setForm((c) => ({ ...c, notes: e.target.value }))} 
              placeholder="Appointment specific details..."
            />
          </label>
        </form>
      );
    }

    return (
      <section className="panel">
        <div className="section-title">
          <div>
            <h2>Scheduled Appointments Registry</h2>
            <span>Manage scheduled appointments in all this HIV Care module</span>
          </div>
          <button type="button" className="primary-btn" onClick={newAppointment}>
            Schedule New Appointment
          </button>
        </div>

        <div className="form-grid filters" style={{ marginBottom: '14px', background: '#f8fafc', padding: '12px', borderRadius: '8px' }}>
          <label>
            From Date
            <input type="date" value={scheduledFromDate} onChange={(e) => setScheduledFromDate(e.target.value)} />
          </label>
          <label>
            To Date
            <input type="date" value={scheduledToDate} onChange={(e) => setScheduledToDate(e.target.value)} />
          </label>
          <label className="span-2">
            Filter by Appointment Type
            <select value={scheduledTypeFilter} onChange={(e) => setScheduledTypeFilter(e.target.value)}>
              <option value="all">All types</option>
              <option value="clinical follow-up">Clinical follow-up</option>
              <option value="pharmacy refill">Pharmacy Refill</option>
              <option value="laboratory exams">Laboratory Exams</option>
              <option value="eac session">EAC Session</option>
            </select>
          </label>
        </div>

        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '8px', marginBottom: '12px', alignItems: 'center', flexWrap: 'wrap' }}>
          <span style={{ marginRight: 'auto', fontSize: '13px', color: '#64748b', fontWeight: '500' }}>
            Showing <strong>{managedRows.length}</strong> scheduled appointments
          </span>
          <button 
            type="button" 
            className="secondary-btn" 
            onClick={exportToCSV} 
            disabled={managedRows.length === 0}
            style={{ borderColor: '#cbd5e1', color: '#334155', minHeight: '34px', padding: '4px 12px' }}
          >
            Export CSV
          </button>
          <button 
            type="button" 
            className="secondary-btn" 
            onClick={exportToExcel} 
            disabled={managedRows.length === 0}
            style={{ borderColor: '#22c55e', color: '#16a34a', background: '#f0fdf4', minHeight: '34px', padding: '4px 12px' }}
          >
            Export Excel
          </button>
          <button 
            type="button" 
            className="secondary-btn" 
            onClick={exportToPDF} 
            disabled={managedRows.length === 0}
            style={{ borderColor: '#ef4444', color: '#dc2626', background: '#fef2f2', minHeight: '34px', padding: '4px 12px' }}
          >
            Export PDF
          </button>
        </div>

        <div className="table-scroll">
          <table className="vl-table cbs-table">
            <thead>
              <tr>
                <th>Patient</th>
                <th>Patient ID</th>
                <th>Sex / Gender</th>
                <th>Age</th>
                <th>DOB</th>
                <th>Medication</th>
                <th>DSDM</th>
                <th>Line</th>
                <th>Enrollment Date</th>
                <th>Recent Visit</th>
                <th>Next Appt</th>
                <th>Recent VL Date</th>
                <th>Recent VL</th>
                <th>Phone</th>
                <th>Scheduled Date</th>
                <th>Visit Type</th>
                <th>Status</th>
                <th>Notes / Outcome</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {managedRows.map((r) => (
                <tr key={r.id}>
                  <td><strong>{r.clientName}</strong></td>
                  <td>{r.patientId}</td>
                  <td>{r.sex}</td>
                  <td>{r.age}</td>
                  <td>{r.dob || '-'}</td>
                  <td>{r.medicationText || r.currentMedications?.join(', ') || r.regimen || '-'}</td>
                  <td>{r.dsdmGroup || '-'}</td>
                  <td>{r.regimenLine || '-'}</td>
                  <td>{r.enrollmentDate || r.artStartDate || '-'}</td>
                  <td>{r.lastVisitDate || '-'}</td>
                  <td>{r.nextAppointmentDate || '-'}</td>
                  <td>{r.lastViralLoadDate || '-'}</td>
                  <td>{r.lastViralLoad || '-'}</td>
                  <td>{r.phone}</td>
                  <td><strong>{formatDate(r.scheduledDate)}</strong></td>
                  <td><span className="vl-pill info">{r.visitType}</span></td>
                  <td>
                    <span className={`vl-pill ${r.status === 'Attended' ? 'success' : r.status === 'Missed' ? 'danger' : 'warning'}`}>
                      {r.status}
                    </span>
                  </td>
                  <td>{r.outcome || r.notes || '-'}</td>
                  <td>
                    <button type="button" className="secondary-btn" onClick={() => editAppointment(r)}>
                      Edit / Manage
                    </button>
                  </td>
                </tr>
              ))}
              {managedRows.length === 0 && (
                <tr>
                  <td colSpan="10" className="empty-state">No appointments found matching this date range and type filter.</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    );
  }

  function MissedView() {
    return (
      <section className="panel">
        <div className="section-title">
          <div>
            <h2>Missed Visits List</h2>
            <span>{missedQueue.length} Active Defaulting Patients</span>
          </div>
          <div className="toolbar" style={{ margin: 0 }}>
            <input 
              value={searchTerm} 
              onChange={(e) => setSearchTerm(e.target.value)} 
              placeholder="Search missed queue..." 
              style={{ width: '220px', minHeight: '34px', padding: '4px 8px' }}
            />
          </div>
        </div>
        <div className="table-scroll">
          <table className="vl-table cbs-table">
            <thead>
              <tr>
                <th>Patient</th>
                <th>Patient ID</th>
                <th>Scheduled Date</th>
                <th>Visit Type</th>
                <th>Tracing Details</th>
                <th>Outcome</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {missedQueue
                .filter((r) => {
                  const query = searchTerm.toLowerCase().trim();
                  if (!query) return true;
                  return [r.clientName, r.patientId, r.scheduledDate, r.visitType].some(v => String(v || '').toLowerCase().includes(query));
                })
                .map((r) => (
                  <tr key={r.id}>
                    <td><strong>{r.clientName}</strong><small>{r.phone}</small></td>
                    <td>{r.patientId}</td>
                    <td className="text-danger"><strong>{formatDate(r.scheduledDate)}</strong></td>
                    <td>{r.visitType}</td>
                    <td>{r.missedVisitTracing || <span className="vl-pill warning">Needs Tracing</span>}</td>
                    <td>{r.outcome || '-'}</td>
                    <td>
                      <button type="button" className="secondary-btn" onClick={() => editAppointment(r)}>
                        Update Tracing
                      </button>
                    </td>
                  </tr>
                ))}
              {missedQueue.length === 0 && (
                <tr>
                  <td colSpan="7" className="empty-state">No missed visits. Excellent!</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    );
  }

  function TracingView() {
    return (
      <section className="panel">
        <div className="section-title">
          <div>
            <h2>Tracing & Re-engagement Cohort</h2>
            <span>{tracingQueue.length} Active Tracing Actions</span>
          </div>
        </div>
        <div className="table-scroll">
          <table className="vl-table cbs-table">
            <thead>
              <tr>
                <th>Patient</th>
                <th>Scheduled Date</th>
                <th>Visit Type</th>
                <th>Tracing Detail</th>
                <th>Outcome</th>
                <th>Notes</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {tracingQueue.map((r) => (
                <tr key={r.id}>
                  <td><strong>{r.clientName}</strong><small>{r.phone}</small></td>
                  <td>{formatDate(r.scheduledDate)}</td>
                  <td>{r.visitType}</td>
                  <td><span className="vl-pill warning">{r.missedVisitTracing}</span></td>
                  <td><span className="vl-pill danger">{r.outcome || 'Pending Outcome'}</span></td>
                  <td>{r.notes || '-'}</td>
                  <td>
                    <button type="button" className="secondary-btn" onClick={() => editAppointment(r)}>
                      Edit Details
                    </button>
                  </td>
                </tr>
              ))}
              {tracingQueue.length === 0 && (
                <tr>
                  <td colSpan="7" className="empty-state">No active traces in progress.</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    );
  }

  function AllView() {
    return (
      <section className="panel">
        <div className="section-title">
          <div>
            <h2>All Appointments Registry</h2>
            <span>{searchedRows.length} total records</span>
          </div>
          <div className="toolbar" style={{ margin: 0, gap: '10px' }}>
            <input 
              value={searchTerm} 
              onChange={(e) => setSearchTerm(e.target.value)} 
              placeholder="Search registry..." 
              style={{ width: '220px', minHeight: '34px', padding: '4px 8px' }}
            />
            <select 
              value={statusFilter} 
              onChange={(e) => setStatusFilter(e.target.value)}
              style={{ minHeight: '34px', padding: '4px 8px' }}
            >
              <option value="all">Status: All</option>
              <option value="scheduled">Scheduled</option>
              <option value="attended">Attended</option>
              <option value="missed">Missed</option>
            </select>
          </div>
        </div>
        <div className="table-scroll">
          <table className="vl-table cbs-table">
            <thead>
              <tr>
                <th>Patient</th>
                <th>Patient ID</th>
                <th>Scheduled Date</th>
                <th>Visit Type</th>
                <th>Status</th>
                <th>Tracing Details</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {searchedRows.map((r) => (
                <tr key={r.id}>
                  <td><strong>{r.clientName}</strong><small>{r.phone}</small></td>
                  <td>{r.patientId}</td>
                  <td><strong>{formatDate(r.scheduledDate)}</strong></td>
                  <td>{r.visitType}</td>
                  <td>
                    <span className={`vl-pill ${r.status === 'Attended' ? 'success' : r.status === 'Missed' ? 'danger' : 'warning'}`}>
                      {r.status}
                    </span>
                  </td>
                  <td>{r.outcome || r.missedVisitTracing || '-'}</td>
                  <td>
                    <button type="button" className="secondary-btn" onClick={() => editAppointment(r)}>
                      Edit
                    </button>
                  </td>
                </tr>
              ))}
              {searchedRows.length === 0 && (
                <tr>
                  <td colSpan="7" className="empty-state">No appointments found in the registry.</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </section>
    );
  }

  function ReportingView() {
    return (
      <div className="stack">
        <div className="panel form-grid" style={{ marginBottom: '14px' }}>
          <div className="section-title span-2" style={{ margin: 0 }}>
            <div>
              <h2>Period Performance Reporting</h2>
              <span>Generate appointment schedule and clinic default rate indicators per selected dates</span>
            </div>
          </div>
          <label>
            From Date
            <input type="date" value={reportFromDate} onChange={(e) => setReportFromDate(e.target.value)} />
          </label>
          <label>
            To Date
            <input type="date" value={reportToDate} onChange={(e) => setReportToDate(e.target.value)} />
          </label>
          <label className="span-2">
            Status Filter
            <select value={reportStatus} onChange={(e) => setReportStatus(e.target.value)}>
              <option value="all">All statuses</option>
              <option value="scheduled">Scheduled only</option>
              <option value="attended">Attended only</option>
              <option value="missed">Missed only</option>
            </select>
          </label>
        </div>

        <div className="analytics-grid">
          <MetricGauge title="Retention / Attendance Rate" value={reportMetrics.attendedRate} total={100} helper="Dispensed successfully within period" />
          <MetricGauge title="Default / Missed Rate" value={reportMetrics.missedRate} total={100} helper="Missed scheduled date in period" />
          <MetricGauge title="Default Tracing Rate" value={reportMetrics.tracingRate} total={100} helper="Traced missed visits in period" />
          <HorizontalBars 
            title="Outcome Distribution" 
            data={{
              'Attended successfully': reportMetrics.attended,
              'Defaulted (Traced & active)': reportMetrics.traced,
              'Returned to care': reportMetrics.returned,
              'Deceased / Exited': reportRows.filter((r) => String(r.outcome).match(/died|deceased|exited/i)).length
            }} 
          />
        </div>

        <section className="panel">
          <div className="section-title">
            <div>
              <h2>Period Report List</h2>
              <span>{reportRows.length} appointments scheduled from {formatDate(reportFromDate)} to {formatDate(reportToDate)}</span>
            </div>
            <button type="button" className="primary-btn" onClick={exportReportToCSV} disabled={reportRows.length === 0}>
              Export Report (CSV)
            </button>
          </div>
          <div className="table-scroll">
            <table className="vl-table cbs-table">
              <thead>
                <tr>
                  <th>Client</th>
                  <th>Patient ID</th>
                  <th>Scheduled Date</th>
                  <th>Visit Type</th>
                  <th>Status</th>
                  <th>Tracing & Outcomes</th>
                </tr>
              </thead>
              <tbody>
                {reportRows.map((r) => (
                  <tr key={r.id}>
                    <td><strong>{r.clientName}</strong><small>{r.phone}</small></td>
                    <td>{r.patientId}</td>
                    <td>{formatDate(r.scheduledDate)}</td>
                    <td>{r.visitType}</td>
                    <td>
                      <span className={`vl-pill ${r.status === 'Attended' ? 'success' : r.status === 'Missed' ? 'danger' : 'warning'}`}>
                        {r.status}
                      </span>
                    </td>
                    <td>{r.outcome || r.missedVisitTracing || '-'}</td>
                  </tr>
                ))}
                {reportRows.length === 0 && (
                  <tr>
                    <td colSpan="6" className="empty-state">No appointments found in this reporting window.</td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </section>
      </div>
    );
  }

  function ActiveView() {
    switch (activeView) {
      case 'dashboard':
        return <DashboardView />;
      case 'schedule':
        return <ScheduledAppointmentView />;
      case 'missed':
        return <MissedView />;
      case 'tracing':
        return <TracingView />;
      case 'all':
        return <AllView />;
      case 'reporting':
        return <ReportingView />;
      default:
        return <DashboardView />;
    }
  }

  return (
    <div className="vl-page cbs-page stack">
      {message && <div className="success">{message}</div>}
      {error && <div className="alert">{error}</div>}

      <div className="vl-toolbar">
        <button type="button" className="secondary-btn" onClick={loadAppointments} disabled={loading}>
          <RefreshCcw size={16} />
          {loading ? 'Refreshing...' : 'Refresh Registry'}
        </button>
      </div>

      <div className="vl-menu cbs-menu" role="tablist" aria-label="Appointments Smart Menu">
        {APPOINTMENT_VIEWS.map(([key, label, Icon]) => {
          const color = VIEW_COLORS[key] || '#d1d5db';
          const active = activeView === key;
          return (
            <button
              key={key}
              type="button"
              role="tab"
              aria-selected={active}
              className={active ? 'active' : ''}
              onClick={() => {
                setActiveView(key);
                if (key === 'schedule') {
                  setIsFormOpen(false); // Default to management list on Scheduled Appointment tab
                }
              }}
              style={active ? { borderLeft: `4px solid ${color}`, background: hexToRgba(color, 0.08) } : { borderLeft: '4px solid transparent' }}
            >
              <Icon size={16} style={{ color }} />
              {label}
            </button>
          );
        })}
      </div>

      <div className="vl-layout cbs-layout">
        <div className="vl-main" style={{ width: '100%' }}>
          <ActiveView />
        </div>
      </div>
    </div>
  );
}

