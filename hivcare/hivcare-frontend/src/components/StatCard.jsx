import React from 'react';

export default function StatCard({ label, value, hint, tone = 'default', onClick }) {
  const isClickable = !!onClick;
  return (
    <article 
      className={`stat-card ${tone}`} 
      onClick={onClick}
      style={{ cursor: isClickable ? 'pointer' : 'default', transition: isClickable ? 'transform 0.1s, box-shadow 0.1s' : 'none' }}
      onMouseEnter={e => { if (isClickable) e.currentTarget.style.transform = 'translateY(-2px)'; }}
      onMouseLeave={e => { if (isClickable) e.currentTarget.style.transform = 'none'; }}
    >
      <span>{label}</span>
      <strong style={{ textDecoration: isClickable ? 'underline' : 'none' }}>{value ?? 0}</strong>
      {hint && <small>{hint}</small>}
    </article>
  );
}
