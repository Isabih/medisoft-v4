import React from 'react';
import { Menu, Home, Grid, User, LogOut } from 'lucide-react';
import { useI18n } from '../i18n/I18nProvider.jsx';

export default function Navbar({ title, onNewClient, onLogout, onToggleMobileMenu, user }) {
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
      <div style={{ display: 'flex', alignItems: 'center', gap: '16px' }}>
        {user && (user.name || user.username) && (
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '14px', color: '#64748b' }}>
            <User size={16} />
            <span style={{ fontWeight: '500' }}>{user.name || user.username || 'User'}</span>
            {user.post && <span style={{ marginLeft: '4px', color: '#94a3b8' }}>-</span>}
            {user.post && <span style={{ fontWeight: '600', color: '#475569' }}>{user.post}</span>}
          </div>
        )}
        <nav className="ms-nav" aria-label="Medisoft">
          <a id="medisoftHomeBtn" className="ms-nav-btn" href="../homex.php" title="Medisoft home">
            <Home size={15} />
            <span>Home</span>
          </a>
          <a id="medisoftBtn" className="ms-nav-btn" href="../applicationsx.php" title="Medisoft applications">
            <Grid size={15} />
            <span>Applications</span>
          </a>
          <button type="button" className="ms-nav-btn" onClick={onLogout} title="Logout" style={{ background: 'transparent', border: 'none', cursor: 'pointer', color: '#64748b' }}>
            <LogOut size={15} />
            <span>Logout</span>
          </button>
        </nav>
      </div>
    </header>
  );
}
