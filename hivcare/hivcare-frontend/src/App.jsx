import React, { useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import axiosClient, { apiRoute } from './api/axiosClient.js';
import Sidebar from './components/Sidebar.jsx';
import Navbar from './components/Navbar.jsx';
import Dashboard from './pages/Dashboard.jsx';
import Clients from './pages/Clients.jsx';
import RegimenTreatment from './pages/RegimenTreatment.jsx';
import Login from './pages/Login.jsx';
import RegisterClient from './pages/RegisterClient.jsx';
import UpdatePatientModal from './components/UpdatePatientModal.jsx';
import RegisterClientModal from './components/RegisterClientModal.jsx';
import EnrollClient from './pages/EnrollClient.jsx';
import LabRequest from './pages/LabRequest.jsx';
import LaboratoryManagement from './pages/LaboratoryManagement.jsx';
import ViralLoad from './pages/ViralLoad.jsx';
import CbsSurveillance from './pages/CbsSurveillance.jsx';
import DrugRefill from './pages/DrugRefill.jsx';
import Pmtct from './pages/Pmtct.jsx';
import ArvStockDashboard from './pages/ArvStockDashboard.jsx';
import ArvReceiveStock from './pages/ArvReceiveStock.jsx';
import ArvDrugHistory from './pages/ArvDrugHistory.jsx';
import ArvDispensingReport from './pages/ArvDispensingReport.jsx';
import ArvStockAlerts from './pages/ArvStockAlerts.jsx';
import Appointments from './pages/Appointments.jsx';
import SystemAdmin from './pages/SystemAdmin.jsx';
import Reports from './pages/Reports.jsx';
import Registers from './pages/Registers.jsx';
import ExitCare from './pages/ExitCare.jsx';
import WorkflowPage from './pages/WorkflowPage.jsx';
import Worklist from './pages/Worklist.jsx';
import FamilyPlanning from './pages/FamilyPlanning.jsx';
import ClientProfile from './pages/ClientProfile.jsx';
import { workflowDefinitions } from './workflows/medisoftWorkflows.js';
import { I18nProvider, useI18n } from './i18n/I18nProvider.jsx';
import { applyDomLanguage, resetDomTranslationSnapshot } from './i18n/applyDomTranslations.js';
import './style.css';

function AppShell() {
  const [activePage, setActivePage] = useState('dashboard');
  /* 12 Dec 2026: Client Registration opens in a popup over the current page (sidebar entry and New client button) */
  const [showRegister, setShowRegister] = useState(false);
  const [selectedClientId, setSelectedClientId] = useState(null);
  const [selectedNavFilter, setSelectedNavFilter] = useState(null);
  const [clients, setClients] = useState([]);
  const [summary, setSummary] = useState({});
  const [error, setError] = useState('');
  const [refreshSignal, setRefreshSignal] = useState(0);
  const [toast, setToast] = useState('');
  const [isMobileMenuOpen, setIsMobileMenuOpen] = useState(false);
  const [isAuthenticated, setIsAuthenticated] = useState(false);
  const [isInitializing, setIsInitializing] = useState(true);
  const toastTimer = useRef(null);
  const { pageTitle, uiLanguage } = useI18n();

  // Read injected user data from PHP session immediately on load
  const injectedUser = useMemo(() => {
    if (typeof window !== 'undefined' && window.__MEDISOFT_USER) {
      return window.__MEDISOFT_USER;
    }
    return null;
  }, []);

  function showToast(message, ms = 4000) {
    setToast(message);
    if (toastTimer.current) clearTimeout(toastTimer.current);
    toastTimer.current = setTimeout(() => {
      setToast('');
      toastTimer.current = null;
    }, ms);
  }

  function clearToast() {
    if (toastTimer.current) {
      clearTimeout(toastTimer.current);
      toastTimer.current = null;
    }
    setToast('');
  }

  function patchClient(savedClient) {
    if (!savedClient) return;
    setClients(prev => prev.map(c =>
      (c.id === savedClient.id || c.patientId === savedClient.patientId || c.code === savedClient.code)
        ? { ...c, ...savedClient }
        : c
    ));
    setRefreshSignal(s => s + 1);
  }

  async function refresh(savedClient) {
    // If a single updated client is passed, patch it in-place and skip the
    // full bootstrap call.  This keeps the Medication column (and any other
    // field) up-to-date immediately without the overhead of re-fetching the
    // entire patient list (which omits medications as an intentional optimisation).
    if (savedClient && typeof savedClient === 'object' && savedClient.id) {
      patchClient(savedClient);
      return;
    }
    try {
      setError('');
      
      // Try to get user from session API endpoint
      let sessionUser = null;
      try {
        const sessionResponse = await axiosClient.get('auth/session-user');
        if (sessionResponse.data.ok && sessionResponse.data.data) {
          sessionUser = sessionResponse.data.data;
        }
      } catch (sessionErr) {
        // Session API failed, will fall back to other methods
      }

      // Check for injected user data from PHP session (like OPD service=1)
      const injectedUser = window.__MEDISOFT_USER || null;

      const startupData = await axiosClient.get('', apiRoute('bootstrap'));

      // Use session user first, then injected user, then API user
      const finalUser = sessionUser || injectedUser || startupData.user || {};

      setClients(startupData.clients || []);
      setSummary({
        ...(startupData.summary || {}),
        workflowCounts: startupData.workflowCounts || {},
        dataQuality: startupData.dataQuality || {},
        waitingQueue: startupData.waitingQueue || [],
        servedReport: startupData.servedReport || [],
        user: finalUser
      });
      setRefreshSignal((s) => s + 1);
      setIsAuthenticated(true);
    } catch (err) {
      if (err.status === 401 || err.message?.includes('401')) {
        setIsAuthenticated(false);
      } else {
        setError(err.message);
      }
    } finally {
      setIsInitializing(false);
    }
  }

  useEffect(() => { refresh(); return () => { if (toastTimer.current) clearTimeout(toastTimer.current); }; }, []);

  const timeoutMinutes = useMemo(() => {
    try {
      const stored = localStorage.getItem('medisoft.hiv.systemSettings');
      if (stored) {
        const parsed = JSON.parse(stored);
        if (parsed?.program?.sessionTimeout) {
          const val = Number(parsed.program.sessionTimeout);
          // Cap at 30,000 minutes (approx 20 days) to prevent 32-bit integer overflow in setTimeout
          if (val > 0) return Math.min(val, 30000);
        }
      }
    } catch {}
    return 10;
  }, [refreshSignal]);

  const timeoutMs = timeoutMinutes * 60 * 1000;

  useEffect(() => {
    let timer;
    function resetTimer() {
      if (timer) clearTimeout(timer);
      timer = setTimeout(async () => {
        try {
          await axiosClient.post('', {}, apiRoute('auth/logout'));
        } catch (e) {}
        setIsAuthenticated(false);
        setSummary({});
      }, timeoutMs);
    }

    const events = ['mousemove', 'keydown', 'mousedown', 'scroll', 'click'];
    events.forEach((event) => window.addEventListener(event, resetTimer));
    resetTimer();

    return () => {
      if (timer) clearTimeout(timer);
      events.forEach((event) => window.removeEventListener(event, resetTimer));
    };
  }, [timeoutMs]);

  useEffect(() => {
    if (uiLanguage === 'fr') {
      resetDomTranslationSnapshot();
      requestAnimationFrame(() => applyDomLanguage('fr'));
    }
  }, [activePage, uiLanguage, refreshSignal]);

  const title = useMemo(() => pageTitle(activePage), [activePage, pageTitle]);

  const navigate = (key, options) => {
    if (key === 'register') {
      setShowRegister(true);
      setIsMobileMenuOpen(false);
      return;
    }
    if (options?.toast) showToast(options.toast);
    if (options?.clientId || options?.prefillClientId) setSelectedClientId(options.clientId || options.prefillClientId);
    /* 12 Dec 2026: a page opened without a client (sidebar, menu) starts empty. The client of the last profile
       stayed selected and was filled in every form opened afterwards (HIV Enrollment showed BASESA Jeanne...).
       The profile pages themselves keep it (Back / Cancel return to the same client). */
    else if (!['client-profile', 'edit-demographics'].includes(key)) setSelectedClientId(null);
    if (options?.filter !== undefined) setSelectedNavFilter(options.filter);
    else setSelectedNavFilter(null);
    setActivePage(key);
    setIsMobileMenuOpen(false);
  };

  async function handleLogout() {
    try {
      await axiosClient.post('', {}, apiRoute('auth/logout'));
    } catch (e) {}
    setIsAuthenticated(false);
    setSummary({});
    // Redirect to Medisoft login page (absolute path)
    window.location.replace('/medisoft/login.php');
  }

  if (isInitializing) {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', gap: 16, justifyContent: 'center', alignItems: 'center', height: '100vh', background: '#0f172a', color: '#fff' }}>
        <style>{'@keyframes hivcare-spin { to { transform: rotate(360deg); } }'}</style>
        <div style={{ width: 44, height: 44, border: '4px solid rgba(255,255,255,0.28)', borderTopColor: '#fff', borderRadius: '50%', animation: 'hivcare-spin 0.9s linear infinite' }} />
        <div style={{ fontSize: 15, fontWeight: 600 }}>Loading HIV Care data...</div>
      </div>
    );
  }

  if (!isAuthenticated) {
    window.location.href = '/medisoft/login.php';
    return null;
  }

  const commonProps = { clients, onNavigate: navigate, onSaved: refresh, waitingQueue: summary.waitingQueue || [] };
  const workflowDefinition = workflowDefinitions[activePage];
  return (
    <div className="app-shell">
      {isMobileMenuOpen && <div className="sidebar-overlay" onClick={() => setIsMobileMenuOpen(false)} />}
      <Sidebar activePage={activePage} onNavigate={navigate} userRole={summary.user?.role} onLogout={handleLogout} isMobileMenuOpen={isMobileMenuOpen} clients={clients} />
      <main>
        <Navbar title={title} onNewClient={() => navigate('register')} onLogout={handleLogout} onToggleMobileMenu={() => setIsMobileMenuOpen(!isMobileMenuOpen)} user={summary.user} />
        {error && <div className="alert">{error}</div>}
        {activePage === 'dashboard' && <Dashboard summary={summary} clients={clients} onNavigate={navigate} />}
        {activePage === 'worklist' && <Worklist {...commonProps} />}
        {activePage === 'clients' && <Clients clients={clients} onNavigate={navigate} onSaved={refresh} initialFilter={selectedNavFilter} />}
        {activePage === 'client-profile' && <ClientProfile clientId={selectedClientId} onNavigate={navigate} />}
        {workflowDefinition && activePage !== 'hiv-cbs' && activePage !== 'family-planning' && <WorkflowPage key={activePage} definition={workflowDefinition} prefillClientId={selectedClientId} {...commonProps} />}
        {activePage === 'family-planning' && <FamilyPlanning {...commonProps} />}
        {activePage === 'hiv-cbs' && <CbsSurveillance {...commonProps} />}
        {/* 12 Dec 2026: Edit demographics opens in a popup over the client profile (was a full page) */}
        {activePage === 'edit-demographics' && (
          <>
            <ClientProfile clientId={selectedClientId} onNavigate={navigate} />
            <UpdatePatientModal clientId={selectedClientId} clients={clients}
              onClose={() => navigate('client-profile')}
              onSaved={() => { refresh(); navigate('client-profile', { toast: 'Profile updated successfully' }); }} />
          </>
        )}
        {activePage === 'register' && <RegisterClient {...commonProps} />}
        {showRegister && (
          <RegisterClientModal clients={clients} waitingQueue={summary.waitingQueue || []}
            onClose={() => setShowRegister(false)} onSaved={refresh} />
        )}
        {activePage === 'enroll' && <EnrollClient {...commonProps} />}
        {activePage === 'labs' && <LabRequest {...commonProps} />}
        {activePage === 'lab-management' && <LaboratoryManagement {...commonProps} />}
        {activePage === 'viral-load' && <ViralLoad {...commonProps} />}
        {activePage === 'refills' && <DrugRefill {...commonProps} />}
        {activePage === 'appointments' && <Appointments {...commonProps} />}
        {activePage === 'regimen' && <RegimenTreatment clients={clients} />}
        {activePage === 'pmtct' && <Pmtct {...commonProps} onNavigate={navigate} refreshSignal={refreshSignal} />}
        {activePage === 'tb-screening' && <Clients clients={clients} />}
        {activePage === 'arv-stock-dashboard' && <ArvStockDashboard refreshSignal={refreshSignal} toast={toast} clearToast={clearToast} onNavigate={navigate} />}
        {activePage === 'arv-receive-stock' && <ArvReceiveStock onSaved={refresh} onNavigate={navigate} />}
        {activePage === 'arv-drug-history' && <ArvDrugHistory />}
        {activePage === 'arv-dispensing-report' && <ArvDispensingReport />}
        {activePage === 'arv-stock-alerts' && <ArvStockAlerts />}
        {activePage === 'exit' && <ExitCare {...commonProps} prefillClientId={selectedClientId} />}
        {activePage === 'reports' && <Reports />}
        {activePage === 'registers' && <Registers {...commonProps} />}
        {activePage === 'system-admin' && <SystemAdmin />}
      </main>
    </div>
  );
}

createRoot(document.getElementById('root')).render(
  <I18nProvider>
    <AppShell />
  </I18nProvider>
);
