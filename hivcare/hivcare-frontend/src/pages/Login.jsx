import React, { useState } from 'react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';

export default function Login({ onLoginSuccess }) {
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [serverIp, setServerIp] = useState('');
  const [dbName, setDbName] = useState('');
  const [showAdvanced, setShowAdvanced] = useState(false);
  const [error, setError] = useState('');
  const [isLoading, setIsLoading] = useState(false);

  async function handleLogin(e) {
    e.preventDefault();
    setError('');
    
    if (!username.trim() || !password) {
      setError('Please enter both username and password.');
      return;
    }

    setIsLoading(true);
    try {
      const res = await axiosClient.post('', { 
        username, 
        password,
        serverIp: showAdvanced ? '127.0.0.1' : '',
        dbName: showAdvanced ? 'kinyinya_0025' : ''
      }, apiRoute('auth/login'));
      if (res.ok) {
        onLoginSuccess(res.user);
      } else {
        setError(res.message || 'Invalid credentials.');
      }
    } catch (err) {
      setError(err.message || 'Login failed. Please try again.');
    } finally {
      setIsLoading(false);
    }
  }

  return (
    <div style={{
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      minHeight: '100vh',
      background: 'linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%)',
      fontFamily: "'Inter', sans-serif"
    }}>
      <div style={{
        background: '#ffffff',
        borderRadius: '24px',
        padding: '40px',
        width: '100%',
        maxWidth: '420px',
        boxShadow: '0 25px 50px -12px rgba(0, 0, 0, 0.5)',
        position: 'relative',
        overflow: 'hidden'
      }}>
        {/* Decorative elements */}
        <div style={{ position: 'absolute', top: '-60px', right: '-60px', width: '150px', height: '150px', borderRadius: '50%', background: 'rgba(200, 30, 67, 0.05)', pointerEvents: 'none' }} />
        <div style={{ position: 'absolute', bottom: '-40px', left: '-40px', width: '100px', height: '100px', borderRadius: '50%', background: 'rgba(99, 102, 241, 0.05)', pointerEvents: 'none' }} />

        <div style={{ textAlign: 'center', marginBottom: '32px', position: 'relative', zIndex: 1 }}>
          <div style={{ 
            width: '64px', height: '64px', borderRadius: '16px', 
            background: 'linear-gradient(135deg, #2C7BE5, #1B5DB8)',
            display: 'flex', alignItems: 'center', justifyContent: 'center',
            margin: '0 auto 20px', fontSize: '28px', color: '#fff',
            boxShadow: '0 10px 25px rgba(200, 30, 67, 0.4)'
          }}>
            <i className="fas fa-heartbeat"></i>
          </div>
          <h1 style={{ margin: 0, fontSize: '24px', fontWeight: '800', color: '#0f172a', letterSpacing: '-0.5px' }}>
            Medisoft HIV Care
          </h1>
          <p style={{ margin: '8px 0 0', color: '#64748b', fontSize: '14px' }}>
            Secure Clinical Access Portal
          </p>
        </div>

        {error && (
          <div style={{
            background: '#fef2f2', borderLeft: '4px solid #ef4444',
            padding: '12px 16px', borderRadius: '4px', marginBottom: '24px',
            color: '#E63946', fontSize: '13px', display: 'flex', alignItems: 'center', gap: '8px'
          }}>
            <i className="fas fa-exclamation-circle"></i> {error}
          </div>
        )}

        <form onSubmit={handleLogin} style={{ position: 'relative', zIndex: 1 }}>
          <div style={{ marginBottom: '20px' }}>
            <label style={{ display: 'block', marginBottom: '8px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>
              Username
            </label>
            <div style={{ position: 'relative' }}>
              <i className="fas fa-user" style={{ position: 'absolute', left: '16px', top: '50%', transform: 'translateY(-50%)', color: '#94a3b8' }}></i>
              <input
                type="text"
                value={username}
                onChange={e => setUsername(e.target.value)}
                placeholder="Enter your Medisoft username"
                disabled={isLoading}
                style={{
                  width: '100%', padding: '14px 16px 14px 44px', boxSizing: 'border-box',
                  border: '1px solid #e2e8f0', borderRadius: '12px', fontSize: '14px',
                  background: '#f8fafc', color: '#0f172a', outline: 'none', transition: 'all 0.2s',
                }}
                onFocus={(e) => e.target.style.borderColor = '#2C7BE5'}
                onBlur={(e) => e.target.style.borderColor = '#e2e8f0'}
              />
            </div>
          </div>

          <div style={{ marginBottom: '28px' }}>
            <label style={{ display: 'block', marginBottom: '8px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>
              Password
            </label>
            <div style={{ position: 'relative' }}>
              <i className="fas fa-lock" style={{ position: 'absolute', left: '16px', top: '50%', transform: 'translateY(-50%)', color: '#94a3b8' }}></i>
              <input
                type="password"
                value={password}
                onChange={e => setPassword(e.target.value)}
                placeholder="Enter your password"
                disabled={isLoading}
                style={{
                  width: '100%', padding: '14px 16px 14px 44px', boxSizing: 'border-box',
                  border: '1px solid #e2e8f0', borderRadius: '12px', fontSize: '14px',
                  background: '#f8fafc', color: '#0f172a', outline: 'none', transition: 'all 0.2s',
                }}
                onFocus={(e) => e.target.style.borderColor = '#2C7BE5'}
                onBlur={(e) => e.target.style.borderColor = '#e2e8f0'}
              />
            </div>
          </div>

          <div 
            onClick={() => setShowAdvanced(!showAdvanced)}
            style={{ 
              marginBottom: '20px', 
              fontSize: '13px', 
              color: '#2C7BE5', 
              cursor: 'pointer',
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px'
            }}
          >
            <i className={`fas fa-chevron-${showAdvanced ? 'up' : 'down'}`}></i>
            Advanced Server Settings
          </div>

          {showAdvanced && (
            <div style={{ background: '#f8fafc', padding: '16px', borderRadius: '12px', marginBottom: '28px', border: '1px solid #e2e8f0' }}>
              <div style={{ marginBottom: '16px' }}>
                <label style={{ display: 'block', marginBottom: '8px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>
                  Server IP Address
                </label>
                <div style={{ position: 'relative' }}>
                  <i className="fas fa-server" style={{ position: 'absolute', left: '16px', top: '50%', transform: 'translateY(-50%)', color: '#94a3b8' }}></i>
                  <input
                    type="text"
                    value={serverIp}
                    onChange={e => setServerIp(e.target.value)}
                    placeholder="e.g. 192.168.1.100 or 127.0.0.1"
                    disabled={isLoading}
                    style={{
                      width: '100%', padding: '12px 16px 12px 44px', boxSizing: 'border-box',
                      border: '1px solid #cbd5e1', borderRadius: '8px', fontSize: '14px',
                      background: '#fff', color: '#0f172a', outline: 'none', transition: 'all 0.2s',
                    }}
                    onFocus={(e) => e.target.style.borderColor = '#2C7BE5'}
                    onBlur={(e) => e.target.style.borderColor = '#cbd5e1'}
                  />
                </div>
              </div>

              <div>
                <label style={{ display: 'block', marginBottom: '8px', fontSize: '13px', fontWeight: '600', color: '#334155' }}>
                  Database Name
                </label>
                <div style={{ position: 'relative' }}>
                  <i className="fas fa-database" style={{ position: 'absolute', left: '16px', top: '50%', transform: 'translateY(-50%)', color: '#94a3b8' }}></i>
                  <input
                    type="text"
                    value={dbName}
                    onChange={e => setDbName(e.target.value)}
                    placeholder="e.g. kinyinya_0025"
                    disabled={isLoading}
                    style={{
                      width: '100%', padding: '12px 16px 12px 44px', boxSizing: 'border-box',
                      border: '1px solid #cbd5e1', borderRadius: '8px', fontSize: '14px',
                      background: '#fff', color: '#0f172a', outline: 'none', transition: 'all 0.2s',
                    }}
                    onFocus={(e) => e.target.style.borderColor = '#2C7BE5'}
                    onBlur={(e) => e.target.style.borderColor = '#cbd5e1'}
                  />
                </div>
              </div>
            </div>
          )}

          <button
            type="submit"
            disabled={isLoading}
            style={{
              width: '100%', padding: '14px', border: 'none', borderRadius: '12px',
              background: isLoading ? '#e2e8f0' : 'linear-gradient(135deg, #2C7BE5, #1B5DB8)',
              color: isLoading ? '#94a3b8' : '#fff', fontSize: '15px', fontWeight: '700',
              cursor: isLoading ? 'not-allowed' : 'pointer', transition: 'all 0.2s',
              boxShadow: isLoading ? 'none' : '0 10px 20px -5px rgba(200, 30, 67, 0.4)',
              display: 'flex', justifyContent: 'center', alignItems: 'center', gap: '8px'
            }}
          >
            {isLoading ? (
              <><i className="fas fa-spinner fa-spin"></i> Authenticating...</>
            ) : (
              <><i className="fas fa-sign-in-alt"></i> Secure Login</>
            )}
          </button>
        </form>

        <div style={{ textAlign: 'center', marginTop: '24px', fontSize: '12px', color: '#94a3b8' }}>
          &copy; {new Date().getFullYear()} MoH / RBC / Medisoft v2
        </div>
      </div>
    </div>
  );
}

