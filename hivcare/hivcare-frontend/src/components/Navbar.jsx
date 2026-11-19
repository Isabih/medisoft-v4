import React from 'react';
import { Menu, Home, Grid } from 'lucide-react';
import { useI18n } from '../i18n/I18nProvider.jsx';

export default function Navbar({ title, onNewClient, onLogout, onToggleMobileMenu }) {
  const { t } = useI18n();
  return (
    <header className="navbar">
      <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
        <button type="button" className="hamburger-btn" onClick={onToggleMobileMenu} style={{ background: 'transparent', color: '#1e293b', padding: 0, minHeight: 'auto', outline: 'none' }}>
          <Menu size={24} />
        </button>
        <div>
          <span>{t('Rwanda HIV Care and Treatment')}</span>
          <h1>{title}</h1>
        </div>
      </div>
      <nav className="ms-nav" aria-label="Medisoft">
        <a id="medisoftHomeBtn" className="ms-nav-btn" href="../homex.php" title="Medisoft home">
          <Home size={15} />
          <span>Home</span>
        </a>
        <a id="medisoftBtn" className="ms-nav-btn" href="../applicationsx.php" title="Medisoft applications">
          <Grid size={15} />
          <span>Applications</span>
        </a>
      </nav>
    </header>
  );
}
