import React from 'react';

export default function StatCard({ label, value, hint, tone = 'default', onClick }) {
  const isClickable = !!onClick;
  return (
    <article 
      className={`stat-card ${tone}`} 
      data-zero={Number(value) === 0 ? '1' : undefined}
      title={isClickable ? `${label}: open the list` : undefined}
      onClick={onClick}
      style={{ cursor: isClickable ? 'pointer' : 'default', transition: isClickable ? 'transform 0.1s, box-shadow 0.1s' : 'none' }}
      onMouseEnter={e => { if (isClickable) e.currentTarget.style.transform = 'translateY(-2px)'; }}
      onMouseLeave={e => { if (isClickable) e.currentTarget.style.transform = 'none'; }}
    >
      <span>{label}</span>
      <strong>{value ?? 0}</strong>
      {hint && <small>{hint}</small>}
    </article>
  );
}
