import React from 'react';

const CHART_COLORS = ['#2C7BE5', '#0f766e', '#2563eb', '#D97706', '#6d28d9', '#28A745', '#be123c', '#6B7280'];

function entriesFromData(data = {}, limit = 8) {
  return Object.entries(data)
    .map(([label, value]) => [label, Number(value || 0)])
    .filter(([, value]) => value > 0)
    .sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0]))
    .slice(0, limit);
}

function polarToCartesian(cx, cy, radius, angleInDegrees) {
  const angleInRadians = ((angleInDegrees - 90) * Math.PI) / 180;
  return {
    x: cx + radius * Math.cos(angleInRadians),
    y: cy + radius * Math.sin(angleInRadians)
  };
}

function describeArc(cx, cy, radius, startAngle, endAngle) {
  const start = polarToCartesian(cx, cy, radius, endAngle);
  const end = polarToCartesian(cx, cy, radius, startAngle);
  const largeArcFlag = endAngle - startAngle <= 180 ? '0' : '1';
  return `M ${cx} ${cy} L ${start.x} ${start.y} A ${radius} ${radius} 0 ${largeArcFlag} 0 ${end.x} ${end.y} Z`;
}

export function PieChart({ title, subtitle, data, emptyLabel = 'No data yet', explanation, explanationColor = '#2563eb' }) {
  const entries = entriesFromData(data);
  const total = entries.reduce((sum, [, value]) => sum + value, 0);
  let cursor = 0;

  return (
    <section className="chart-card" style={{ display: 'flex', flexDirection: 'column', justifyContent: 'space-between', height: '100%' }}>
      <div>
        <div className="section-title compact">
          <div>
            <h3>{title}</h3>
            {subtitle && <span>{subtitle}</span>}
          </div>
        </div>
        {entries.length ? (
          <div className="pie-layout">
            <svg className="pie-chart" viewBox="0 0 180 180" role="img" aria-label={title}>
              {entries.map(([label, value], index) => {
                const start = cursor;
                const end = cursor + (value / total) * 360;
                cursor = end;
                return (
                  <path
                    key={label}
                    d={describeArc(90, 90, 76, start, end)}
                    fill={CHART_COLORS[index % CHART_COLORS.length]}
                  />
                );
              })}
              <circle cx="90" cy="90" r="42" fill="white" />
              <text x="90" y="86" textAnchor="middle" className="chart-total">{total}</text>
              <text x="90" y="105" textAnchor="middle" className="chart-caption">Total</text>
            </svg>
            <div className="chart-legend">
              {entries.map(([label, value], index) => (
                <div key={label}>
                  <i style={{ backgroundColor: CHART_COLORS[index % CHART_COLORS.length] }} />
                  <span>{label}</span>
                  <strong>{value}</strong>
                </div>
              ))}
            </div>
          </div>
        ) : <p className="empty-state">{emptyLabel}</p>}
      </div>
      {explanation && (
        <div style={{ marginTop: '16px', background: '#f8fafc', padding: '12px 16px', borderRadius: '8px', borderLeft: `4px solid ${explanationColor}`, fontSize: '12px', color: '#6B7280', lineHeight: '1.5' }}>
          {explanation}
        </div>
      )}
    </section>
  );
}

export function Histogram({ title, subtitle, data, emptyLabel = 'No data yet', explanation, explanationColor = '#0f766e' }) {
  const entries = entriesFromData(data);
  const max = Math.max(1, ...entries.map(([, value]) => value));

  return (
    <section className="chart-card" style={{ display: 'flex', flexDirection: 'column', justifyContent: 'space-between', height: '100%' }}>
      <div>
        <div className="section-title compact">
          <div>
            <h3>{title}</h3>
            {subtitle && <span>{subtitle}</span>}
          </div>
        </div>
        {entries.length ? (
          <div className="histogram" role="img" aria-label={title}>
            {entries.map(([label, value], index) => (
              <div className="histogram-col" key={label}>
                <div className="histogram-track">
                  <i
                    style={{
                      height: `${Math.max(8, (value / max) * 100)}%`,
                      backgroundColor: CHART_COLORS[index % CHART_COLORS.length]
                    }}
                  />
                </div>
                <strong>{value}</strong>
                <span>{label}</span>
              </div>
            ))}
          </div>
        ) : <p className="empty-state">{emptyLabel}</p>}
      </div>
      {explanation && (
        <div style={{ marginTop: '16px', background: '#f8fafc', padding: '12px 16px', borderRadius: '8px', borderLeft: `4px solid ${explanationColor}`, fontSize: '12px', color: '#6B7280', lineHeight: '1.5' }}>
          {explanation}
        </div>
      )}
    </section>
  );
}

export function HorizontalBars({ title, subtitle, data, emptyLabel = 'No data yet', explanation, explanationColor = '#2563eb' }) {
  const entries = entriesFromData(data);
  const max = Math.max(1, ...entries.map(([, value]) => value));

  return (
    <section className="chart-card" style={{ display: 'flex', flexDirection: 'column', justifyContent: 'space-between', height: '100%' }}>
      <div>
        <div className="section-title compact">
          <div>
            <h3>{title}</h3>
            {subtitle && <span>{subtitle}</span>}
          </div>
        </div>
        {entries.length ? (
          <div className="smart-bars">
            {entries.map(([label, value], index) => (
              <div className="smart-bar-row" key={label}>
                <span>{label}</span>
                <div>
                  <i
                    style={{
                      width: `${Math.max(8, (value / max) * 100)}%`,
                      backgroundColor: CHART_COLORS[index % CHART_COLORS.length]
                    }}
                  />
                </div>
                <strong>{value}</strong>
              </div>
            ))}
          </div>
        ) : <p className="empty-state">{emptyLabel}</p>}
      </div>
      {explanation && (
        <div style={{ marginTop: '16px', background: '#f8fafc', padding: '12px 16px', borderRadius: '8px', borderLeft: `4px solid ${explanationColor}`, fontSize: '12px', color: '#6B7280', lineHeight: '1.5' }}>
          {explanation}
        </div>
      )}
    </section>
  );
}

export function MetricGauge({ title, value = 0, total = 0, helper, explanation, explanationColor = '#16a34a' }) {
  const percent = total > 0 ? Math.max(0, Math.min(100, (Number(value || 0) / total) * 100)) : 0;
  const stroke = 2 * Math.PI * 52;

  return (
    <section className="chart-card gauge-card" style={{ display: 'flex', flexDirection: 'column', justifyContent: 'space-between', height: '100%' }}>
      <div>
        <div className="section-title compact">
          <div>
            <h3>{title}</h3>
            {helper && <span>{helper}</span>}
          </div>
        </div>
        <svg className="gauge" viewBox="0 0 140 140" role="img" aria-label={title}>
          <circle cx="70" cy="70" r="52" className="gauge-bg" />
          <circle
            cx="70"
            cy="70"
            r="52"
            className="gauge-value"
            strokeDasharray={`${(percent / 100) * stroke} ${stroke}`}
          />
          <text x="70" y="68" textAnchor="middle" className="chart-total">{Math.round(percent)}%</text>
          <text x="70" y="88" textAnchor="middle" className="chart-caption">{value}/{total}</text>
        </svg>
      </div>
      {explanation && (
        <div style={{ marginTop: '16px', background: '#f8fafc', padding: '12px 16px', borderRadius: '8px', borderLeft: `4px solid ${explanationColor}`, fontSize: '12px', color: '#6B7280', lineHeight: '1.5' }}>
          {explanation}
        </div>
      )}
    </section>
  );
}

