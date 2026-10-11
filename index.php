<?php
// localhost/medisoft/ goes straight to the login page (11 Oct 2026). The marketing page below is still
// available at index.php?landing. Nothing is printed before the redirect, so the header always works.
if (!isset($_GET['landing'])) {
    header('Location: login.php', true, 302);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Medisoft — Advanced EMR</title>
<meta name="description" content="From CBHI claims to lab results to NCD tracking, Medisoft runs your hospital end to end. Offline-first, RSSB-aligned, RHIE-ready. Built in Rwanda by Dynasoft.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root {
  --navy: #0E2A5C;
  --navy-deep: #081C40;
  --navy-light: #1F3F7A;
  --orange: #2563EB;
  --orange-deep: #1D4ED8;
  --red: #E63946;
  --green: #16A34A;
  --green-soft: #DCFCE7;
  --sky: #EAF1FB;
  --bg: #FAFBFD;
  --white: #FFFFFF;
  --text: #1A1F36;
  --muted: #5A6478;
  --border: #E5EAF2;
  --shadow: 0 10px 30px rgba(14, 42, 92, 0.08);
  --shadow-lg: 0 24px 60px rgba(14, 42, 92, 0.14);
}
* { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }
body {
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  color: var(--text);
  background: var(--white);
  line-height: 1.6;
  -webkit-font-smoothing: antialiased;
}
.container { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
img { max-width: 100%; height: auto; display: block; }
a { color: inherit; text-decoration: none; }
button { font-family: inherit; cursor: pointer; }

/* TOP BAR */
.topbar {
  background: var(--navy-deep);
  color: white;
  padding: 10px 0;
  font-size: 13.5px;
  text-align: center;
}
.topbar .badge {
  display: inline-block;
  background: var(--orange);
  color: white;
  font-size: 10px;
  font-weight: 800;
  padding: 3px 9px;
  border-radius: 999px;
  margin-right: 10px;
  letter-spacing: 0.8px;
  vertical-align: middle;
}
.topbar a { color: var(--orange); font-weight: 600; margin-left: 6px; }

/* HEADER */
header {
  position: sticky;
  top: 0;
  z-index: 100;
  background: rgba(255,255,255,0.92);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border-bottom: none;
}
/* Animated black + red brand line at the bottom of the header */
header::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 10px;
  background:
    linear-gradient(90deg,
      #1A1F36 0%,
      #1A1F36 38%,
      #E63946 50%,
      #1A1F36 62%,
      #1A1F36 100%);
  background-size: 220% 100%;
  background-position: 0% 50%;
  animation: brandLine 7s linear infinite;
  /* Subtle red glow under the moving highlight */
  box-shadow: 0 1px 6px rgba(230, 57, 70, 0.18);
  pointer-events: none;
}
@keyframes brandLine {
  0%   { background-position: -110% 50%; }
  100% { background-position: 110% 50%; }
}
@media (prefers-reduced-motion: reduce) {
  header::after {
    animation: none;
    background:
      linear-gradient(90deg, #1A1F36 0%, #1A1F36 45%, #E63946 50%, #1A1F36 55%, #1A1F36 100%);
    background-size: 100% 100%;
    background-position: 0 0;
  }
}
.nav {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 0;
  gap: 24px;
}
.brand { display: flex; align-items: center; gap: 12px; }
.brand-logo {
  height: 64px;
  width: auto;
  display: block;
  flex-shrink: 0;
  object-fit: contain;
}
.brand-logo-footer {
  height: 72px;
  background: white;
  padding: 8px 14px;
  border-radius: 10px;
}
.brand-name {
  font-weight: 800;
  font-size: 22px;
  color: var(--navy);
  letter-spacing: -0.5px;
  line-height: 1;
}
.brand-tag {
  font-size: 9.5px;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 1.2px;
  margin-top: 3px;
  font-weight: 600;
}
.nav-links { display: flex; gap: 30px; align-items: center; }
.nav-links a {
  font-size: 14.5px;
  color: var(--text);
  font-weight: 500;
  transition: color 0.2s;
}
.nav-links a:hover { color: var(--orange); }
.nav-cta { display: flex; gap: 10px; align-items: center; }

/* BUTTONS */
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 12px 22px;
  border-radius: 10px;
  font-weight: 600;
  font-size: 14.5px;
  border: none;
  transition: all 0.2s;
  white-space: nowrap;
  cursor: pointer;
}
.btn-primary { background: var(--orange); color: white; box-shadow: 0 6px 18px rgba(37,99,235,0.3); }
.btn-primary:hover { background: var(--orange-deep); transform: translateY(-1px); box-shadow: 0 10px 22px rgba(37,99,235,0.4); }
.btn-ghost { color: var(--navy); background: transparent; }
.btn-ghost:hover { color: var(--orange); }
.btn-outline {
  border: 1.5px solid var(--navy);
  color: var(--navy);
  background: transparent;
}
.btn-outline:hover { background: var(--navy); color: white; }
.btn-lg { padding: 16px 30px; font-size: 16px; }

/* HERO */
.hero {
  position: relative;
  padding: 70px 0 80px;
  background: linear-gradient(180deg, var(--bg) 0%, white 100%);
  overflow: hidden;
}
.hero::before {
  content: '';
  position: absolute; top: -120px; right: -120px;
  width: 480px; height: 480px;
  background: radial-gradient(circle, rgba(37,99,235,0.12), transparent 70%);
  border-radius: 50%;
  z-index: 0;
}
.hero::after {
  content: '';
  position: absolute; bottom: -200px; left: -150px;
  width: 400px; height: 400px;
  background: radial-gradient(circle, rgba(14,42,92,0.08), transparent 70%);
  border-radius: 50%;
  z-index: 0;
}
.hero-grid {
  display: grid;
  grid-template-columns: 1.05fr 1fr;
  gap: 60px;
  align-items: center;
  position: relative;
  z-index: 1;
}
.hero-eyebrow {
  display: inline-flex; align-items: center; gap: 8px;
  background: white;
  border: 1px solid var(--border);
  color: var(--navy);
  padding: 7px 14px;
  border-radius: 999px;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 22px;
  box-shadow: 0 2px 8px rgba(14,42,92,0.04);
}
.hero-eyebrow .dot {
  width: 7px; height: 7px;
  background: var(--green);
  border-radius: 50%;
  animation: pulse 2s infinite;
  box-shadow: 0 0 0 4px rgba(22,163,74,0.15);
}
@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}
.hero h1 {
  font-size: 58px;
  line-height: 1.05;
  font-weight: 800;
  color: var(--navy);
  letter-spacing: -2px;
  margin-bottom: 22px;
}
.hero h1 .accent {
  color: var(--orange);
  position: relative;
  white-space: nowrap;
}
.hero h1 .accent::after {
  content: '';
  position: absolute;
  bottom: 4px; left: 0; right: 0;
  height: 8px;
  background: rgba(37,99,235,0.15);
  z-index: -1;
}
.hero p.lead {
  font-size: 19px;
  color: var(--muted);
  margin-bottom: 34px;
  max-width: 540px;
  line-height: 1.55;
}
.hero-cta { display: flex; gap: 12px; margin-bottom: 32px; flex-wrap: wrap; }
.hero-trust {
  display: flex; align-items: center; gap: 22px;
  font-size: 13.5px;
  color: var(--muted);
  flex-wrap: wrap;
  font-weight: 500;
}
.hero-trust-item {
  display: flex; align-items: center; gap: 6px;
}
.hero-trust-item svg {
  width: 16px; height: 16px;
  color: var(--green);
  flex-shrink: 0;
}

/* HERO DASHBOARD MOCK */
.hero-visual { position: relative; }
.dashboard-card {
  background: white;
  border-radius: 18px;
  box-shadow: var(--shadow-lg);
  overflow: hidden;
  border: 1px solid var(--border);
}
.dashboard-header {
  background: linear-gradient(135deg, var(--navy), var(--navy-light));
  color: white;
  padding: 16px 20px;
  display: flex; align-items: center; justify-content: space-between;
}
.dashboard-header .title {
  font-weight: 700; font-size: 14px;
  display: flex; align-items: center; gap: 8px;
}
.dashboard-header .dots { display: flex; gap: 6px; }
.dashboard-header .dots span {
  width: 9px; height: 9px; border-radius: 50%;
  background: rgba(255,255,255,0.35);
}
.dashboard-body {
  padding: 18px;
  background: #F5F8FC;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
}
.dash-stat {
  background: white;
  padding: 13px 14px;
  border-radius: 9px;
  border-left: 3px solid var(--orange);
}
.dash-stat .label { font-size: 10px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.6px; font-weight: 600; }
.dash-stat .value { font-size: 22px; font-weight: 800; color: var(--navy); margin-top: 4px; line-height: 1; }
.dash-stat .delta { font-size: 11px; color: var(--green); font-weight: 600; margin-top: 4px; }
.dash-stat:nth-child(2) { border-left-color: var(--navy); }
.dash-stat:nth-child(3) { border-left-color: var(--red); }
.dash-stat:nth-child(4) { border-left-color: var(--green); }
.dash-stat:nth-child(5) { border-left-color: #8B5CF6; }
.dash-stat:nth-child(6) { border-left-color: var(--orange); }
.dash-chart {
  grid-column: span 3;
  background: white; padding: 14px 16px;
  border-radius: 9px;
}
.dash-chart .chart-title {
  font-size: 12px; font-weight: 600;
  color: var(--navy); margin-bottom: 14px;
  display: flex; justify-content: space-between; align-items: center;
}
.chart-title .legend { font-size: 10px; color: var(--muted); font-weight: 500; }
.bars {
  display: flex; align-items: flex-end;
  gap: 8px;
  height: 80px;
}
.bars .bar {
  flex: 1;
  background: linear-gradient(180deg, var(--navy), var(--navy-light));
  border-radius: 4px 4px 0 0;
  transition: opacity 0.2s;
}
.bars .bar:hover { opacity: 0.8; }
.bars .bar.alt { background: linear-gradient(180deg, var(--orange), #60A5FA); }
.floating-badge {
  position: absolute;
  background: white;
  padding: 12px 16px;
  border-radius: 12px;
  box-shadow: var(--shadow-lg);
  border: 1px solid var(--border);
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13px;
  font-weight: 600;
  color: var(--navy);
  z-index: 2;
}
.floating-badge .check {
  width: 28px; height: 28px;
  background: var(--green-soft);
  color: var(--green);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
}
.floating-1 {
  top: -20px; left: -20px;
  animation: float 3.5s ease-in-out infinite;
}
.floating-2 {
  bottom: 30px; right: -30px;
  animation: float 3.5s ease-in-out infinite 1.5s;
}
@keyframes float {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-8px); }
}

/* SECTIONS */
section { padding: 90px 0; }
.section-eyebrow {
  display: inline-block;
  font-size: 12.5px;
  font-weight: 700;
  color: var(--orange);
  text-transform: uppercase;
  letter-spacing: 1.8px;
  margin-bottom: 14px;
}
.section-title {
  font-size: 42px;
  font-weight: 800;
  color: var(--navy);
  letter-spacing: -1.2px;
  margin-bottom: 16px;
  max-width: 760px;
  line-height: 1.15;
}
.section-lead {
  font-size: 18px;
  color: var(--muted);
  max-width: 720px;
  margin-bottom: 56px;
  line-height: 1.55;
}
.section-center { text-align: center; }
.section-center .section-title,
.section-center .section-lead { margin-left: auto; margin-right: auto; }

/* TRUST STRIP */
.trust-strip {
  background: var(--sky);
  padding: 28px 0;
  border-top: none;
  border-bottom: none;
  position: relative;
}
.trust-strip::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 0px;
  background:
    linear-gradient(90deg,
      #1A1F36 0%,
      #1A1F36 38%,
      #E63946 50%,
      #1A1F36 62%,
      #1A1F36 100%);
  background-size: 220% 100%;
  background-position: 0% 50%;
  box-shadow: 0 1px 6px rgba(230, 57, 70, 0.18);
  animation: brandLine 7s linear infinite;
  pointer-events: none;
}
@media (prefers-reduced-motion: reduce) {
  .trust-strip::after {
    animation: none;
    background:
      linear-gradient(90deg, #1A1F36 0%, #1A1F36 45%, #E63946 50%, #1A1F36 55%, #1A1F36 100%);
    background-size: 100% 100%;
    background-position: 0 0;
  }
}
.trust-strip-inner {
  display: flex; align-items: center; justify-content: space-between; gap: 24px;
  flex-wrap: wrap;
}
.trust-strip .label {
  font-size: 12px;
  color: var(--navy);
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1.3px;
}
.trust-strip .partners {
  display: flex; gap: 12px; align-items: center; flex-wrap: wrap;
}
.partner-pill {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 8px 16px;
  background: white;
  border-radius: 999px;
  font-weight: 600;
  color: var(--navy);
  font-size: 13.5px;
  border: 1px solid var(--border);
  transition: transform 0.2s;
}
.partner-pill:hover { transform: translateY(-2px); border-color: var(--orange); }

/* PAIN POINTS */
.pain-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 24px;
}
.pain-card {
  padding: 32px 28px;
  background: white;
  border: 1px solid var(--border);
  border-radius: 16px;
  transition: all 0.25s;
  position: relative;
  overflow: hidden;
}
.pain-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 3px;
  background: var(--orange);
  transform: scaleX(0);
  transform-origin: left;
  transition: transform 0.3s;
}
.pain-card:hover::before { transform: scaleX(1); }
.pain-card:hover {
  box-shadow: var(--shadow);
  transform: translateY(-4px);
}
.pain-icon {
  width: 50px; height: 50px;
  background: var(--sky);
  border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 20px;
  color: var(--navy);
}
.pain-card h3 {
  font-size: 18.5px;
  font-weight: 700;
  color: var(--navy);
  margin-bottom: 10px;
  letter-spacing: -0.3px;
}
.pain-tag {
  display: inline-block;
  font-size: 11px;
  color: var(--red);
  font-weight: 700;
  background: rgba(230,57,70,0.08);
  padding: 4px 10px;
  border-radius: 999px;
  margin-bottom: 14px;
  text-transform: uppercase;
  letter-spacing: 0.8px;
}
.pain-card p { color: var(--muted); font-size: 14.5px; line-height: 1.6; }
.pain-arrow { margin-top: 18px; }
.pain-arrow strong { color: var(--green); font-weight: 700; }
.pain-arrow .ans {
  color: var(--text);
  font-size: 14px;
  font-weight: 500;
}

/* MODULES */
.modules-section { background: var(--bg); }
.modules-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 18px;
}
.module-card {
  padding: 26px 22px;
  background: white;
  border: 1px solid var(--border);
  border-radius: 14px;
  transition: all 0.25s;
}
.module-card:hover {
  border-color: var(--navy);
  transform: translateY(-3px);
  box-shadow: var(--shadow);
}
.module-icon {
  width: 44px; height: 44px;
  border-radius: 11px;
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 16px;
  color: white;
}
.mi-1 { background: linear-gradient(135deg, #1F3F7A, #0E2A5C); }
.mi-2 { background: linear-gradient(135deg, #2563EB, #1D4ED8); }
.mi-3 { background: linear-gradient(135deg, #16A34A, #128A3E); }
.mi-4 { background: linear-gradient(135deg, #8B5CF6, #6D3CD9); }
.mi-5 { background: linear-gradient(135deg, #E63946, #C72436); }
.mi-6 { background: linear-gradient(135deg, #0EA5E9, #0284C7); }
.mi-7 { background: linear-gradient(135deg, #D97706, #B45309); }
.mi-8 { background: linear-gradient(135deg, #DB2777, #BE185D); }
.module-card h3 {
  font-size: 16px;
  font-weight: 700;
  color: var(--navy);
  margin-bottom: 6px;
  letter-spacing: -0.2px;
}
.module-card p { font-size: 13.5px; color: var(--muted); line-height: 1.5; }
.module-card-link { color: inherit; }
.module-card-link:hover { border-color: var(--orange); }
.learn-more {
  display: inline-block;
  margin-top: 6px;
  color: var(--orange);
  font-weight: 700;
  font-size: 12.5px;
}

/* RWANDA SECTION */
.rwanda-section {
  background: linear-gradient(135deg, var(--navy-deep) 0%, var(--navy) 100%);
  color: white;
  position: relative;
  overflow: hidden;
}
.rwanda-section::before {
  content: '';
  position: absolute;
  top: 0; right: 0;
  width: 60%; height: 100%;
  background: radial-gradient(ellipse at right, rgba(37,99,235,0.18), transparent 60%);
}
.rwanda-section::after {
  content: '';
  position: absolute;
  bottom: -100px; left: -100px;
  width: 300px; height: 300px;
  background: radial-gradient(circle, rgba(14,165,233,0.12), transparent 70%);
  border-radius: 50%;
}
.rwanda-grid {
  display: grid;
  grid-template-columns: 1fr 1.1fr;
  gap: 60px;
  align-items: center;
  position: relative;
  z-index: 1;
}
.rwanda-section .section-title { color: white; }
.rwanda-section .section-lead { color: rgba(255,255,255,0.78); margin-bottom: 0; }
.rwanda-section .section-eyebrow { color: var(--orange); }
.rwanda-features {
  display: flex; flex-direction: column; gap: 14px;
}
.rwanda-feature {
  display: flex; gap: 16px;
  padding: 20px;
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 14px;
  transition: all 0.25s;
}
.rwanda-feature:hover {
  background: rgba(255,255,255,0.07);
  transform: translateX(4px);
}
.rwanda-feature-icon {
  flex-shrink: 0;
  width: 44px; height: 44px;
  background: var(--orange);
  border-radius: 11px;
  display: flex; align-items: center; justify-content: center;
  color: white;
}
.rwanda-feature h4 {
  font-size: 16.5px;
  font-weight: 700;
  margin-bottom: 5px;
  letter-spacing: -0.2px;
}
.rwanda-feature p {
  font-size: 14px;
  color: rgba(255,255,255,0.7);
  line-height: 1.55;
}

/* STATS */
.stats-band {
  background: white;
  border-top: 1px solid var(--border);
  border-bottom: 1px solid var(--border);
  padding: 56px 0;
}
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 32px;
}
.stat-item { text-align: center; }
.stat-value {
  font-size: 52px;
  font-weight: 800;
  color: var(--navy);
  letter-spacing: -2px;
  line-height: 1;
  font-family: 'Inter', sans-serif;
}
.stat-value .accent { color: var(--orange); }
.stat-value .small { font-size: 28px; vertical-align: super; font-weight: 700; }
.stat-label {
  margin-top: 10px;
  color: var(--muted);
  font-size: 13.5px;
  font-weight: 500;
  line-height: 1.4;
}

/* CBHI SPOTLIGHT */
.spotlight-grid {
  display: grid;
  grid-template-columns: 1fr 1.1fr;
  gap: 60px;
  align-items: center;
}
.spotlight-checks {
  display: flex; flex-direction: column; gap: 14px;
  margin: 28px 0 36px;
}
.check-item {
  display: flex; gap: 14px; align-items: flex-start;
  font-size: 15.5px;
  color: var(--text);
  line-height: 1.5;
}
.check-icon {
  flex-shrink: 0;
  width: 24px; height: 24px;
  background: var(--green-soft);
  color: var(--green);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  margin-top: 2px;
}
.check-icon svg { width: 14px; height: 14px; }
.check-item strong { color: var(--navy); font-weight: 700; }

/* CBHI MOCK */
.cbhi-mock {
  background: white;
  border-radius: 18px;
  box-shadow: var(--shadow-lg);
  padding: 24px;
  border: 1px solid var(--border);
}
.cbhi-mock-header {
  display: flex; justify-content: space-between; align-items: center;
  margin-bottom: 20px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--border);
}
.cbhi-mock-header h4 { color: var(--navy); font-size: 16px; font-weight: 700; }
.cbhi-mock-header .filter {
  font-size: 12px;
  color: var(--navy);
  background: var(--sky);
  padding: 5px 12px;
  border-radius: 999px;
  font-weight: 600;
}
.cbhi-cards {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
  margin-bottom: 20px;
}
.cbhi-card {
  padding: 16px;
  background: var(--bg);
  border-radius: 11px;
  border-left: 3px solid var(--orange);
}
.cbhi-card .l { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.6px; font-weight: 600; }
.cbhi-card .v { font-size: 24px; font-weight: 800; color: var(--navy); margin-top: 6px; line-height: 1; }
.cbhi-card .t { font-size: 11px; color: var(--green); margin-top: 6px; font-weight: 700; }
.cbhi-card.alt { border-left-color: var(--navy); }
.cbhi-card.warn { border-left-color: var(--orange); }
.cbhi-card.warn .t { color: #B45309; }
.cbhi-list {
  background: var(--bg);
  border-radius: 11px;
  padding: 16px;
}
.cbhi-list-title {
  font-size: 12px;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 0.6px;
  margin-bottom: 12px;
  font-weight: 700;
}
.cbhi-row {
  display: flex; justify-content: space-between; align-items: center;
  padding: 10px 0;
  font-size: 13px;
  border-bottom: 1px solid var(--border);
}
.cbhi-row:last-child { border-bottom: none; }
.cbhi-row .id { font-weight: 600; color: var(--navy); }
.cbhi-row .amt { color: var(--muted); font-size: 12.5px; }
.cbhi-row .status {
  font-size: 11px;
  padding: 3px 10px;
  border-radius: 999px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.4px;
}
.cbhi-row .status.ok { background: var(--green-soft); color: var(--green); }
.cbhi-row .status.pending { background: #FEF3C7; color: #B45309; }

/* SECURITY */
.security-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 18px;
}
.security-item {
  padding: 26px 22px;
  border-radius: 13px;
  background: var(--bg);
  border: 1px solid var(--border);
  transition: all 0.2s;
}
.security-item:hover { background: white; box-shadow: var(--shadow); }
.security-item .si-icon {
  width: 38px; height: 38px;
  background: var(--navy);
  color: white;
  border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  margin-bottom: 14px;
}
.security-item h4 { font-size: 15.5px; color: var(--navy); margin-bottom: 6px; font-weight: 700; }
.security-item p { font-size: 13px; color: var(--muted); line-height: 1.5; }

/* AI BANNER */
.ai-banner {
  background:
    url('images/nurse-tablet.png') no-repeat right bottom / auto 100%,
    linear-gradient(135deg, #1A0F4F 0%, var(--navy-deep) 100%);
  color: white;
  border-radius: 24px;
  padding: 56px;
  position: relative;
  overflow: hidden;
}
@media (max-width: 768px) {
  .ai-banner {
    background:
      linear-gradient(135deg, #1A0F4F 0%, var(--navy-deep) 100%);
  }
}
.ai-banner::before {
  content: '';
  position: absolute;
  top: -40%; right: -10%;
  width: 600px; height: 600px;
  background: radial-gradient(circle, rgba(37,99,235,0.22), transparent 60%);
  border-radius: 50%;
}
.ai-banner::after {
  content: '';
  position: absolute;
  bottom: -200px; left: -80px;
  width: 400px; height: 400px;
  background: radial-gradient(circle, rgba(139,92,246,0.18), transparent 60%);
  border-radius: 50%;
}
.ai-banner-grid {
  display: grid;
  grid-template-columns: 1.4fr 1fr;
  gap: 48px;
  align-items: center;
  position: relative;
  z-index: 1;
}
.ai-tag {
  display: inline-flex; align-items: center; gap: 8px;
  background: rgba(37,99,235,0.18);
  color: #93C5FD;
  padding: 7px 14px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1.2px;
  margin-bottom: 18px;
  border: 1px solid rgba(37,99,235,0.3);
}
.ai-banner h2 {
  font-size: 38px;
  font-weight: 800;
  letter-spacing: -1.2px;
  margin-bottom: 14px;
  line-height: 1.15;
}
.ai-banner p {
  color: rgba(255,255,255,0.8);
  font-size: 16.5px;
  margin-bottom: 28px;
  line-height: 1.6;
  max-width: 540px;
}
.ai-form {
  display: flex; gap: 8px;
  max-width: 480px;
}
.ai-form input {
  flex: 1;
  padding: 13px 16px;
  border-radius: 10px;
  border: 1px solid rgba(255,255,255,0.2);
  background: rgba(255,255,255,0.08);
  color: white;
  font-size: 14.5px;
  font-family: inherit;
}
.ai-form input::placeholder { color: rgba(255,255,255,0.5); }
.ai-form input:focus { outline: 2px solid var(--orange); outline-offset: 2px; }
.ai-mock {
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.12);
  border-radius: 16px;
  padding: 22px;
  backdrop-filter: blur(10px);
}
.ai-mock-header {
  display: flex; align-items: center; gap: 10px;
  margin-bottom: 16px;
  padding-bottom: 14px;
  border-bottom: 1px solid rgba(255,255,255,0.1);
}
.ai-mock-avatar {
  width: 32px; height: 32px;
  background: linear-gradient(135deg, var(--orange), #60A5FA);
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-weight: 800;
  font-size: 13px;
  color: white;
}
.ai-mock-title { font-size: 13px; font-weight: 600; }
.ai-mock-sub { font-size: 11px; color: rgba(255,255,255,0.6); margin-top: 2px; }
.ai-msg {
  background: rgba(255,255,255,0.06);
  padding: 14px 16px;
  border-radius: 12px;
  font-size: 13.5px;
  line-height: 1.55;
  color: rgba(255,255,255,0.9);
}
.ai-msg .you {
  color: var(--orange);
  font-weight: 700;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin-bottom: 6px;
  display: block;
}

/* CUSTOMER STORY */
.story-card {
  background: white;
  border: 1px solid var(--border);
  border-radius: 22px;
  padding: 56px;
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 40px;
  align-items: center;
  box-shadow: var(--shadow);
  position: relative;
  overflow: hidden;
}
.story-card::before {
  content: '';
  position: absolute;
  top: -100px; right: -100px;
  width: 250px; height: 250px;
  background: radial-gradient(circle, rgba(37,99,235,0.06), transparent 70%);
  border-radius: 50%;
}
.story-quote-icon {
  font-size: 110px;
  color: var(--orange);
  line-height: 0.8;
  font-family: Georgia, serif;
  font-weight: 700;
  opacity: 0.9;
  position: relative;
  align-self: flex-start;
}
.story-content { position: relative; }
.story-text {
  font-size: 23px;
  font-weight: 500;
  color: var(--navy);
  line-height: 1.45;
  margin-bottom: 24px;
  letter-spacing: -0.4px;
}
.story-attr {
  display: flex; align-items: center; gap: 14px;
}
.story-avatar {
  width: 100px; height: 100px;
  border-radius: 50%;
  flex-shrink: 0;
  object-fit: cover;
  object-position: center 25%;
  border: 3px solid white;
  box-shadow: 0 4px 14px rgba(14, 42, 92, 0.18), 0 0 0 1px var(--border);
  background: var(--sky);
}
.story-name { font-weight: 700; color: var(--navy); font-size: 15px; }
.story-role { font-size: 13.5px; color: var(--muted); }

/* CTA */
.cta-section {
  background: linear-gradient(135deg, var(--orange) 0%, var(--orange-deep) 100%);
  color: white;
  border-radius: 24px;
  padding: 80px 56px;
  text-align: center;
  margin: 0 24px;
  position: relative;
  overflow: hidden;
}
.cta-section::before, .cta-section::after {
  content: '';
  position: absolute;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(255,255,255,0.16), transparent 70%);
}
.cta-section::before { top: -120px; left: -100px; width: 360px; height: 360px; }
.cta-section::after { bottom: -120px; right: -50px; width: 280px; height: 280px; }
.cta-section h2 {
  font-size: 44px;
  font-weight: 800;
  letter-spacing: -1.2px;
  margin-bottom: 14px;
  position: relative;
  line-height: 1.15;
}
.cta-section p {
  font-size: 18.5px;
  margin-bottom: 36px;
  opacity: 0.95;
  position: relative;
  max-width: 580px;
  margin-left: auto;
  margin-right: auto;
}
.cta-buttons {
  display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;
  position: relative;
}
.cta-section .btn {
  background: white;
  color: var(--orange-deep);
  font-weight: 700;
  padding: 16px 32px;
  font-size: 15.5px;
}
.cta-section .btn:hover { background: var(--navy); color: white; transform: translateY(-2px); }
.cta-section .btn-secondary {
  background: transparent;
  color: white;
  border: 1.5px solid rgba(255,255,255,0.5);
}
.cta-section .btn-secondary:hover { background: rgba(255,255,255,0.12); color: white; transform: translateY(-2px); }

/* FOOTER */
footer {
  background: var(--navy-deep);
  color: rgba(255,255,255,0.7);
  padding: 64px 0 28px;
  margin-top: 90px;
}
.footer-grid {
  display: grid;
  grid-template-columns: 1.8fr 1fr 1fr 1fr;
  gap: 40px;
  margin-bottom: 44px;
}
.footer-brand { color: white; }
.footer-brand .brand-name { color: white; }
.footer-brand .brand-tag { color: rgba(255,255,255,0.55); }
.footer-brand p {
  font-size: 14px;
  color: rgba(255,255,255,0.65);
  margin: 18px 0 16px;
  max-width: 320px;
  line-height: 1.55;
}
.footer-socials { display: flex; gap: 10px; }
.footer-socials a {
  width: 36px; height: 36px;
  background: rgba(255,255,255,0.08);
  border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  color: white;
  transition: all 0.2s;
}
.footer-socials a:hover { background: var(--orange); transform: translateY(-2px); }
footer h5 {
  color: white;
  font-size: 13px;
  text-transform: uppercase;
  letter-spacing: 1.3px;
  margin-bottom: 18px;
  font-weight: 700;
}
footer ul { list-style: none; }
footer ul li { margin-bottom: 10px; }
footer ul li a { color: rgba(255,255,255,0.7); font-size: 14px; transition: color 0.2s; }
footer ul li a:hover { color: var(--orange); }
.footer-bottom {
  padding-top: 28px;
  border-top: 1px solid rgba(255,255,255,0.1);
  display: flex; justify-content: space-between; align-items: center;
  font-size: 13px;
  color: rgba(255,255,255,0.55);
  flex-wrap: wrap;
  gap: 12px;
}
.footer-bottom .right { display: flex; gap: 22px; }
.footer-bottom a:hover { color: var(--orange); }

/* Inline Dynasoft logo in copyright line */
.footer-copy {
  display: inline-flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 4px;
}
.footer-dynasoft-link {
  display: inline-flex;
  align-items: center;
  vertical-align: middle;
  transition: transform 0.2s, opacity 0.2s;
  margin: 0 2px;
}
.footer-dynasoft-link:hover {
  transform: translateY(-1px);
  opacity: 1;
}
.footer-dynasoft {
  height: 18px;
  width: auto;
  display: inline-block;
  filter: brightness(0) invert(1) opacity(0.9);
  transition: filter 0.2s;
}
.footer-dynasoft-link:hover .footer-dynasoft {
  filter: brightness(0) invert(1) opacity(1);
}

/* NEWS & UPDATES */
.news-section { padding: 90px 0; background: var(--bg); }
.news-header { margin-bottom: 36px; }
.news-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 22px;
}
.news-card {
  background: white;
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 26px 24px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s, border-color 0.25s;
  cursor: default;
  position: relative;
  overflow: hidden;
}
.news-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 16px 36px rgba(14, 42, 92, 0.10);
  border-color: var(--orange);
}
.news-card.has-link { cursor: pointer; }
.news-meta { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.news-tag {
  display: inline-block;
  padding: 4px 11px;
  border-radius: 999px;
  font-size: 10.5px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 1px;
}
.news-tag.tag-deployment { background: #DCFCE7; color: #16A34A; }
.news-tag.tag-partnership { background: #EDE9FE; color: #7C3AED; }
.news-tag.tag-integration { background: #DBEAFE; color: #1D4ED8; }
.news-tag.tag-news        { background: #FEF3C7; color: #B45309; }
.news-tag.tag-event       { background: #FCE7F3; color: #BE185D; }
.news-date { font-size: 12px; color: var(--muted); font-weight: 600; }
.news-card h3 {
  font-size: 17.5px;
  color: var(--navy);
  font-weight: 700;
  letter-spacing: -0.3px;
  line-height: 1.3;
  margin: 0;
}
.news-card p {
  font-size: 14px;
  color: var(--muted);
  line-height: 1.55;
  margin: 0;
  flex-grow: 1;
}
.news-link {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-top: 6px;
  color: var(--orange);
  font-weight: 700;
  font-size: 13px;
  text-decoration: none;
}
.news-link:hover { text-decoration: underline; }
.news-empty {
  text-align: center;
  padding: 40px;
  color: var(--muted);
  font-style: italic;
}

@media (max-width: 1024px) {
  .news-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 640px) {
  .news-grid { grid-template-columns: 1fr; }
  .news-section { padding: 64px 0; }
}

/* INSTAGRAM */
.instagram-section { padding: 60px 0 70px; background: white; }
.instagram-card {
  background: linear-gradient(135deg, #F58529 0%, #DD2A7B 35%, #8134AF 70%, #515BD4 100%);
  border-radius: 18px;
  padding: 28px 32px;
  color: white;
  position: relative;
  overflow: hidden;
  display: grid;
  grid-template-columns: auto 1fr auto;
  gap: 22px;
  align-items: center;
  box-shadow: 0 18px 40px rgba(221, 42, 123, 0.18);
  max-width: 760px;
  margin: 0 auto;
}
.instagram-card::before,
.instagram-card::after {
  content: '';
  position: absolute;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(255,255,255,0.18), transparent 70%);
  pointer-events: none;
}
.instagram-card::before { top: -80px; right: -60px; width: 220px; height: 220px; }
.instagram-card::after { bottom: -70px; left: -40px; width: 180px; height: 180px; }
.ig-icon-wrap {
  width: 56px;
  height: 56px;
  background: rgba(255,255,255,0.18);
  border: 1.5px solid rgba(255,255,255,0.3);
  border-radius: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  position: relative;
  z-index: 1;
  -webkit-backdrop-filter: blur(10px);
  backdrop-filter: blur(10px);
}
.ig-icon-wrap svg { width: 28px; height: 28px; color: white; }
.ig-text { position: relative; z-index: 1; min-width: 0; }
.ig-handle {
  display: inline-block;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1px;
  text-transform: uppercase;
  background: rgba(255,255,255,0.18);
  padding: 3px 9px;
  border-radius: 999px;
  margin-bottom: 6px;
  border: 1px solid rgba(255,255,255,0.25);
}
.ig-title {
  font-size: 18px;
  font-weight: 800;
  letter-spacing: -0.4px;
  line-height: 1.2;
  margin-bottom: 4px;
}
.ig-sub {
  font-size: 12.5px;
  line-height: 1.5;
  margin-bottom: 0;
  opacity: 0.9;
  max-width: 100%;
}
.btn-ig {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 9px 16px;
  background: white;
  color: #C13584;
  border-radius: 10px;
  font-weight: 700;
  font-size: 12.5px;
  text-decoration: none;
  white-space: nowrap;
  transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s;
  box-shadow: 0 6px 18px rgba(0,0,0,0.15);
  position: relative;
  z-index: 1;
}
.btn-ig svg { width: 14px; height: 14px; }
.btn-ig:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 22px rgba(0,0,0,0.22);
}

@media (max-width: 720px) {
  .instagram-card {
    grid-template-columns: 1fr;
    gap: 16px;
    padding: 28px 24px;
    text-align: center;
  }
  .ig-icon-wrap { margin: 0 auto; width: 52px; height: 52px; }
  .ig-icon-wrap svg { width: 26px; height: 26px; }
  .ig-handle { margin: 0 auto 8px; }
  .ig-sub { margin-left: auto; margin-right: auto; }
  .btn-ig { justify-self: center; }
  .instagram-section { padding: 48px 0 56px; }
}

/* TEAM */
.team-section { padding: 100px 0 90px; background: white; }
.team-grid {
  display: grid;
  grid-template-columns: 1.65fr 1fr;
  grid-template-rows: 1fr 1fr;
  grid-template-areas:
    "main side1"
    "main side2";
  gap: 22px;
  margin-top: 8px;
}
.team-photo-main { grid-area: main; }
.team-photo-side-1 { grid-area: side1; }
.team-photo-side-2 { grid-area: side2; }
.team-photo {
  margin: 0;
  position: relative;
  border-radius: 18px;
  overflow: hidden;
  background: var(--bg);
  box-shadow: var(--shadow);
  border: 1px solid var(--border);
  transition: transform 0.4s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.4s;
}
.team-photo:hover {
  transform: translateY(-6px);
  box-shadow: var(--shadow-lg);
}
.team-photo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
}
.team-photo:hover img { transform: scale(1.04); }
.team-photo-main img { aspect-ratio: 4 / 3; }
.team-photo-side-1 img,
.team-photo-side-2 img {
  height: 100%;
  width: 100%;
  object-fit: cover;
  object-position: center top;
}
.team-photo figcaption {
  position: absolute;
  bottom: 0; left: 0; right: 0;
  padding: 22px 22px 18px;
  background: linear-gradient(180deg, transparent 0%, rgba(8, 28, 64, 0.78) 55%, rgba(8, 28, 64, 0.92) 100%);
  color: white;
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.tp-pin {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1.2px;
  color: var(--orange);
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.tp-cap {
  font-size: 15px;
  font-weight: 600;
  letter-spacing: -0.2px;
}

@media (max-width: 1024px) {
  .team-grid {
    grid-template-columns: 1fr;
    grid-template-rows: auto;
    grid-template-areas:
      "main"
      "side1"
      "side2";
    gap: 18px;
  }
  .team-photo-side-1 img,
  .team-photo-side-2 img {
    aspect-ratio: 4 / 3;
    height: auto;
    object-position: center;
  }
  .team-section { padding: 72px 0 64px; }
}

/* ABOUT / CEO VIDEO */
.about-section { padding: 100px 0; }
.about-grid {
  display: grid;
  grid-template-columns: 1.15fr 1fr;
  gap: 60px;
  align-items: center;
}
.about-section .section-title { max-width: 540px; }
.video-shell {
  position: relative;
  background: #000;
  border-radius: 18px;
  overflow: hidden;
  box-shadow: var(--shadow-lg);
  border: 1px solid var(--border);
}
.ceo-video {
  width: 100%;
  height: auto;
  display: block;
  background: #000;
}
.video-badge {
  position: absolute;
  top: 14px;
  left: 14px;
  display: inline-flex;
  align-items: center;
  gap: 7px;
  background: rgba(8, 28, 64, 0.78);
  -webkit-backdrop-filter: blur(8px);
  backdrop-filter: blur(8px);
  color: white;
  font-size: 11.5px;
  font-weight: 700;
  padding: 7px 13px;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.12);
  letter-spacing: 0.6px;
  text-transform: uppercase;
  z-index: 2;
  pointer-events: none;
}
.video-badge svg { color: var(--orange); }
.video-caption {
  margin-top: 14px;
  font-size: 13.5px;
  color: var(--muted);
  line-height: 1.5;
  text-align: center;
  font-style: italic;
}
.about-lead {
  font-size: 17.5px;
  color: var(--muted);
  line-height: 1.6;
  margin-bottom: 28px;
}
.about-points {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.about-points li {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 15px;
  color: var(--text);
  font-weight: 500;
  line-height: 1.4;
}
.ap-check {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  background: var(--green-soft);
  color: var(--green);
  border-radius: 50%;
  flex-shrink: 0;
}
.founder-linkedin {
  margin-top: 28px;
  padding-top: 24px;
  border-top: 1px solid var(--border);
}
.fl-label {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 11.5px;
  text-transform: uppercase;
  letter-spacing: 1.3px;
  color: var(--muted);
  font-weight: 700;
  margin-bottom: 12px;
}
.fl-label svg { color: #0A66C2; }
.fl-fallback {
  display: inline-flex;
  flex-direction: column;
  gap: 4px;
  padding: 14px 20px;
  background: white;
  border: 1px solid var(--border);
  border-radius: 12px;
  text-decoration: none;
  transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
  box-shadow: 0 4px 14px rgba(14, 42, 92, 0.05);
}
.fl-fallback:hover {
  border-color: #0A66C2;
  transform: translateY(-2px);
  box-shadow: 0 12px 28px rgba(10, 102, 194, 0.15);
}
.fl-name { font-weight: 700; color: var(--navy); font-size: 14.5px; }
.fl-cta { font-size: 12.5px; color: #0A66C2; font-weight: 600; }

@media (max-width: 1024px) {
  .about-grid { grid-template-columns: 1fr; gap: 40px; }
  .about-section { padding: 72px 0; }
}

/* IN THE WARDS */
.wards-section { padding: 90px 0; background: var(--bg); }
.wards-photo-wrap {
  margin: 32px auto 0;
  max-width: 1080px;
  text-align: center;
}
.wards-photo-pair {
  display: grid;
  grid-template-columns: 1fr 1.55fr;
  gap: 18px;
  align-items: stretch;
}
.wards-photo-frame {
  position: relative;
  display: block;
  border-radius: 18px;
  overflow: hidden;
  box-shadow: var(--shadow-lg);
  background: white;
  border: 1px solid var(--border);
  transition: transform 0.4s cubic-bezier(0.22, 1, 0.36, 1);
}
.wards-photo-frame:hover { transform: translateY(-4px); }
.wards-photo-frame img {
  width: 100%;
  height: 100%;
  display: block;
  object-fit: cover;
}
.wards-badge {
  position: absolute;
  top: 14px;
  left: 14px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(8, 28, 64, 0.78);
  -webkit-backdrop-filter: blur(8px);
  backdrop-filter: blur(8px);
  color: white;
  font-size: 11px;
  font-weight: 700;
  padding: 6px 12px;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.12);
  letter-spacing: 0.6px;
  text-transform: uppercase;
  z-index: 2;
  pointer-events: none;
}
.wards-badge svg { color: var(--orange); }
.wards-photo-wrap figcaption {
  margin-top: 22px;
  max-width: 620px;
  margin-left: auto;
  margin-right: auto;
  font-size: 14.5px;
  color: var(--muted);
  line-height: 1.6;
  font-style: italic;
}

@media (max-width: 860px) {
  .wards-photo-pair { grid-template-columns: 1fr; }
  .wards-photo-frame img { height: auto; }
}
@media (max-width: 640px) {
  .wards-section { padding: 64px 0; }
}

/* MATERNAL HEALTH SPOTLIGHT */
.maternal-section { padding: 90px 0; background: var(--bg); }
.spotlight-grid-reverse {
  /* Image-left, text-right — flip column widths so the image gets the wider column */
  grid-template-columns: 1.1fr 1fr;
}
.maternal-visual {
  background: white;
  border-radius: 18px;
  overflow: hidden;
  box-shadow: var(--shadow-lg);
  border: 1px solid var(--border);
  transition: transform 0.4s cubic-bezier(0.22, 1, 0.36, 1);
}
.maternal-visual:hover { transform: translateY(-4px); }
.maternal-visual img {
  width: 100%;
  height: auto;
  display: block;
}

/* NCD SPOTLIGHT */
.ncd-section { padding: 90px 0; background: white; }
.ncd-conditions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin: 6px 0 28px;
}
.ncd-pill {
  display: inline-block;
  padding: 6px 14px;
  background: var(--sky);
  color: var(--navy);
  border-radius: 999px;
  font-size: 12.5px;
  font-weight: 700;
  letter-spacing: 0.2px;
  border: 1px solid rgba(14, 42, 92, 0.06);
  transition: transform 0.25s, background 0.25s;
}
.ncd-pill:hover {
  transform: translateY(-2px);
  background: white;
  border-color: var(--orange);
}
.ncd-visual {
  background: white;
  border-radius: 18px;
  overflow: hidden;
  box-shadow: var(--shadow-lg);
  border: 1px solid var(--border);
  transition: transform 0.4s cubic-bezier(0.22, 1, 0.36, 1);
}
.ncd-visual:hover { transform: translateY(-4px); }
.ncd-visual img {
  width: 100%;
  height: auto;
  display: block;
}

/* PARTNERS */
.partners-section { padding: 90px 0 70px; background: white; }
.partners-row {
  display: flex;
  flex-wrap: wrap;
  gap: 18px;
  justify-content: center;
  margin-top: 8px;
}
.partner-card {
  flex: 0 0 calc((100% - 54px) / 4);
  aspect-ratio: 1.5 / 1;
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 14px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  color: var(--muted);
  text-align: center;
  padding: 18px 16px;
  transition: all 0.35s cubic-bezier(0.22, 1, 0.36, 1);
  cursor: default;
  overflow: hidden;
}
.partner-card.partner-placeholder { border-style: dashed; }
.partner-card:hover {
  border-style: solid;
  border-color: var(--orange);
  background: white;
  transform: translateY(-4px);
  box-shadow: 0 14px 32px rgba(14, 42, 92, 0.08);
}
.partner-logo {
  max-width: 100%;
  max-height: 58px;
  width: auto;
  height: auto;
  object-fit: contain;
  filter: none;
  opacity: 1;
  transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
}
.partner-card:hover .partner-logo {
  transform: scale(1.06);
}
.partner-mark {
  width: 38px;
  height: 38px;
  opacity: 0.4;
  color: var(--navy);
  transition: opacity 0.35s, color 0.35s, transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
}
.partner-card:hover .partner-mark {
  opacity: 1;
  color: var(--orange);
  transform: scale(1.08);
}
.partner-label {
  font-size: 13px;
  font-weight: 700;
  letter-spacing: 0.2px;
  color: var(--navy);
  line-height: 1.2;
}
.partner-hint {
  font-size: 9.5px;
  text-transform: uppercase;
  letter-spacing: 1.2px;
  opacity: 0.55;
  font-weight: 600;
}

@media (max-width: 1024px) {
  .partner-card { flex: 0 0 calc((100% - 36px) / 3); }
  .partners-section { padding: 64px 0 48px; }
}
@media (max-width: 640px) {
  .partner-card { flex: 0 0 calc((100% - 18px) / 2); }
}

/* INTEGRATIONS GALLERY */
.integrations-section { padding: 100px 0 80px; }
.integrations-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 22px;
  margin-top: 8px;
}
.int-card {
  margin: 0;
  border-radius: 16px;
  overflow: hidden;
  background: white;
  border: 1px solid var(--border);
  box-shadow: 0 6px 22px rgba(14, 42, 92, 0.06);
  transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s, border-color 0.25s;
  cursor: default;
  display: flex;
  flex-direction: column;
}
.int-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 22px 50px rgba(14, 42, 92, 0.14);
  border-color: var(--orange);
}
.int-card img {
  width: 100%;
  height: auto;
  display: block;
  aspect-ratio: 1 / 1;
  object-fit: cover;
  background: var(--bg);
  transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
}
.int-card:hover img { transform: scale(1.04); }
.int-card figcaption {
  padding: 16px 18px;
  border-top: 1px solid var(--border);
  background: var(--bg);
  display: flex;
  flex-direction: column;
  gap: 4px;
  text-align: center;
}
.int-card .int-title {
  font-size: 14.5px;
  font-weight: 700;
  color: var(--navy);
  letter-spacing: -0.2px;
}
.int-card .int-sub {
  font-size: 11.5px;
  color: var(--muted);
  font-weight: 600;
  letter-spacing: 0.3px;
}

@media (max-width: 1024px) {
  .integrations-grid { grid-template-columns: repeat(2, 1fr); gap: 18px; }
  .integrations-section { padding: 72px 0 56px; }
}
@media (max-width: 560px) {
  .integrations-grid { grid-template-columns: 1fr; }
}

/* TECH PARTICLE CANVAS */
#techCanvas {
  position: fixed;
  inset: 0;
  width: 100vw;
  height: 100vh;
  pointer-events: none;
  z-index: 1;
  display: block;
}
@media (prefers-reduced-motion: reduce) {
  #techCanvas { display: none; }
}

/* COVERAGE / MAP */
.coverage-section { background: var(--bg); }
.coverage-grid {
  display: grid;
  grid-template-columns: 1fr 1.15fr;
  gap: 60px;
  align-items: center;
}
.coverage-stats {
  display: flex;
  align-items: center;
  gap: 24px;
  margin-top: 36px;
  padding-top: 28px;
  border-top: 1px solid var(--border);
}
.cs-item { flex: 0 0 auto; }
.cs-value {
  font-size: 38px;
  font-weight: 800;
  color: var(--navy);
  letter-spacing: -1.2px;
  line-height: 1;
}
.cs-plus { color: var(--orange); }
.cs-label {
  font-size: 11.5px;
  color: var(--muted);
  margin-top: 6px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1.2px;
}
.cs-divider {
  width: 1px;
  height: 40px;
  background: var(--border);
}
.map-wrap {
  position: relative;
  background: white;
  padding: 28px 28px 16px;
  border-radius: 20px;
  box-shadow: var(--shadow-lg);
  border: 1px solid var(--border);
}
/* Real Rwanda map image with overlay pins */
.rwanda-map-real {
  position: relative;
  width: 100%;
  border-radius: 12px;
  overflow: hidden;
  background: white;
}
.rwanda-map-real img {
  width: 100%;
  height: auto;
  display: block;
}
/* City pin: positioned dot with pulsing ring + hover tooltip */
.map-pin {
  position: absolute;
  width: 12px;
  height: 12px;
  background: var(--orange);
  border: 2px solid white;
  border-radius: 50%;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
  transform: translate(-50%, -50%);
  z-index: 2;
  cursor: pointer;
  transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}
.map-pin::before {
  content: '';
  position: absolute;
  inset: -2px;
  border-radius: 50%;
  background: var(--orange);
  opacity: 0.55;
  z-index: -1;
  animation: cityPulse 2.6s cubic-bezier(0.22, 1, 0.36, 1) infinite;
}
.map-pin:nth-child(1)::before { animation-delay: 0s; }
.map-pin:nth-child(2)::before { animation-delay: 0.4s; }
.map-pin:nth-child(3)::before { animation-delay: 0.8s; }
.map-pin:nth-child(4)::before { animation-delay: 1.2s; }
.map-pin:nth-child(5)::before { animation-delay: 1.6s; }
.map-pin:nth-child(6)::before { animation-delay: 2.0s; }
.map-pin:nth-child(7)::before { animation-delay: 2.4s; }
.map-pin:hover {
  transform: translate(-50%, -50%) scale(1.25);
}
.map-pin-capital {
  width: 16px;
  height: 16px;
  background: var(--navy);
  border: 3px solid var(--orange);
  z-index: 3;
}
.map-pin-capital::before { background: var(--navy); }
@keyframes cityPulse {
  0%   { transform: scale(0.6); opacity: 0.7; }
  80%  { transform: scale(2.8); opacity: 0; }
  100% { transform: scale(2.8); opacity: 0; }
}
/* Tooltip on hover */
.map-tip {
  position: absolute;
  bottom: calc(100% + 8px);
  left: 50%;
  transform: translateX(-50%);
  background: var(--navy);
  color: white;
  font-size: 11px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 6px;
  white-space: nowrap;
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.2s, transform 0.2s;
  z-index: 4;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}
.map-tip::after {
  content: '';
  position: absolute;
  top: 100%;
  left: 50%;
  transform: translateX(-50%);
  border: 4px solid transparent;
  border-top-color: var(--navy);
}
.map-pin:hover .map-tip {
  opacity: 1;
  transform: translateX(-50%) translateY(-2px);
}

.map-legend {
  display: flex;
  gap: 18px;
  justify-content: center;
  padding-top: 8px;
  font-size: 12px;
  color: var(--muted);
  font-weight: 600;
}
.legend-item { display: inline-flex; align-items: center; gap: 6px; }
.legend-item .dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
.legend-item .dot-capital { background: var(--navy); border: 2px solid var(--orange); }
.legend-item .dot-city { background: var(--orange); border: 2px solid white; box-shadow: 0 0 0 1px var(--border); }

/* === ANIMATIONS === */

/* Scroll-triggered reveal */
.reveal {
  opacity: 0;
  transform: translateY(28px);
  transition: opacity 0.8s cubic-bezier(0.22, 1, 0.36, 1), transform 0.8s cubic-bezier(0.22, 1, 0.36, 1);
  will-change: opacity, transform;
}
.reveal.in-view { opacity: 1; transform: translateY(0); }

/* Staggered grid children */
.stagger > * {
  opacity: 0;
  transform: translateY(22px);
  transition: opacity 0.7s cubic-bezier(0.22, 1, 0.36, 1), transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
  will-change: opacity, transform;
}
.stagger.in-view > * { opacity: 1; transform: translateY(0); }
.stagger.in-view > *:nth-child(1) { transition-delay: 0.05s; }
.stagger.in-view > *:nth-child(2) { transition-delay: 0.13s; }
.stagger.in-view > *:nth-child(3) { transition-delay: 0.21s; }
.stagger.in-view > *:nth-child(4) { transition-delay: 0.29s; }
.stagger.in-view > *:nth-child(5) { transition-delay: 0.37s; }
.stagger.in-view > *:nth-child(6) { transition-delay: 0.45s; }
.stagger.in-view > *:nth-child(7) { transition-delay: 0.53s; }
.stagger.in-view > *:nth-child(8) { transition-delay: 0.61s; }

/* Hero entrance on page load */
.hero-eyebrow { animation: enterUp 0.8s 0.1s cubic-bezier(0.22, 1, 0.36, 1) both; }
.hero h1 { animation: enterUp 0.85s 0.22s cubic-bezier(0.22, 1, 0.36, 1) both; }
.hero p.lead { animation: enterUp 0.85s 0.36s cubic-bezier(0.22, 1, 0.36, 1) both; }
.hero-cta { animation: enterUp 0.85s 0.5s cubic-bezier(0.22, 1, 0.36, 1) both; }
.hero-trust { animation: enterUp 0.85s 0.64s cubic-bezier(0.22, 1, 0.36, 1) both; }
.hero-visual { animation: enterScale 1s 0.45s cubic-bezier(0.22, 1, 0.36, 1) both; }
@keyframes enterUp {
  from { opacity: 0; transform: translateY(24px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes enterScale {
  from { opacity: 0; transform: translateY(40px) scale(0.96); }
  to { opacity: 1; transform: translateY(0) scale(1); }
}

/* H1 word slide-in (subtle) */
.hero h1 .accent { display: inline-block; }

/* Animated bar chart (rises in view) */
.bars .bar {
  transform: scaleY(0);
  transform-origin: bottom;
  transition: transform 1.1s cubic-bezier(0.22, 1, 0.36, 1);
}
.bars.animate-bars .bar { transform: scaleY(1); }
.bars.animate-bars .bar:nth-child(1) { transition-delay: 0.10s; }
.bars.animate-bars .bar:nth-child(2) { transition-delay: 0.20s; }
.bars.animate-bars .bar:nth-child(3) { transition-delay: 0.30s; }
.bars.animate-bars .bar:nth-child(4) { transition-delay: 0.40s; }
.bars.animate-bars .bar:nth-child(5) { transition-delay: 0.50s; }
.bars.animate-bars .bar:nth-child(6) { transition-delay: 0.60s; }
.bars.animate-bars .bar:nth-child(7) { transition-delay: 0.70s; }

/* Sticky header gets a soft shadow once user scrolls */
header { transition: box-shadow 0.3s ease, background 0.3s ease; }
header.scrolled { box-shadow: 0 6px 28px rgba(14, 42, 92, 0.08); }

/* Smoother card hover easing */
.module-card, .pain-card, .security-item, .partner-pill, .rwanda-feature, .cbhi-card, .btn, .floating-badge {
  transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1);
}

/* Button subtle press */
.btn { transform: translateZ(0); }
.btn:active { transform: translateY(1px) scale(0.98); transition-duration: 0.08s; }

/* Module icon gentle bob on card hover */
.module-card:hover .module-icon,
.pain-card:hover .pain-icon,
.security-item:hover .si-icon,
.rwanda-feature:hover .rwanda-feature-icon {
  transform: translateY(-3px) rotate(-3deg);
}
.module-icon, .pain-icon, .si-icon, .rwanda-feature-icon {
  transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1);
}

/* Link underline grow */
.nav-links a { position: relative; }
.nav-links a::after {
  content: '';
  position: absolute;
  left: 0; right: 0; bottom: -6px;
  height: 2px;
  background: var(--orange);
  transform: scaleX(0);
  transform-origin: center;
  transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1);
}
.nav-links a:hover::after { transform: scaleX(1); }

/* Reduced motion */
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
    scroll-behavior: auto !important;
  }
  .reveal, .stagger > * { opacity: 1 !important; transform: none !important; }
  .bars .bar { transform: scaleY(1) !important; }
}

/* RESPONSIVE */
@media (max-width: 1024px) {
  .hero-grid, .rwanda-grid, .spotlight-grid, .ai-banner-grid, .coverage-grid { grid-template-columns: 1fr; gap: 48px; }
  .modules-grid { grid-template-columns: repeat(2, 1fr); }
  .pain-grid, .security-grid { grid-template-columns: repeat(2, 1fr); }
  .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 32px 24px; }
  .footer-grid { grid-template-columns: 1fr 1fr; }
  .hero h1 { font-size: 44px; }
  .section-title { font-size: 32px; }
  .ai-banner h2 { font-size: 30px; }
  .story-card { grid-template-columns: 1fr; padding: 36px; gap: 24px; }
  .story-text { font-size: 19px; }
  .nav-links { display: none; }
  .floating-1, .floating-2 { display: none; }

  /* Hero composite: stack vertically on tablet & smaller */
  .hero-visual { min-height: 0; }
  .hero-nurse-card {
    position: relative;
    width: 100%;
    max-width: 480px;
    margin: 0 auto 24px;
  }
  .hero-visual .dashboard-card {
    position: relative;
    width: 100%;
    margin-top: 0;
  }
}
@media (max-width: 640px) {
  .modules-grid, .pain-grid, .security-grid, .stats-grid { grid-template-columns: 1fr; }
  .footer-grid { grid-template-columns: 1fr; gap: 30px; }
  .hero h1 { font-size: 34px; letter-spacing: -1px; }
  .section-title { font-size: 26px; }
  .cta-section h2 { font-size: 28px; }
  .cta-section { padding: 56px 24px; margin: 0 16px; border-radius: 18px; }
  .ai-banner { padding: 36px 24px; }
  .ai-banner h2 { font-size: 24px; }
  .topbar { font-size: 12px; padding: 8px 12px; }
  section { padding: 64px 0; }
  .hero { padding: 48px 0 60px; }
  .footer-bottom { flex-direction: column; text-align: center; }
  .footer-bottom .right { flex-direction: column; gap: 8px; }
  .nav-cta .btn-ghost { display: none; }
  .ai-form { flex-direction: column; }
  .stat-value { font-size: 42px; }
  .stat-value .small { font-size: 22px; }
}
</style>
</head>
<body>

<canvas id="techCanvas" aria-hidden="true"></canvas>

<div class="topbar">
  <span class="badge">SOON</span>
  Medisoft AI is in pilot — built for clinicians in Rwanda. <a href="#ai">Join the waitlist →</a>
</div>

<header>
  <div class="container nav">
    <a href="#" class="brand">
      <img class="brand-logo" src="images/medisoft%20logo.jfif" alt="Medisoft — Medical Information Software">
    </a>
    <nav class="nav-links">
      <a href="#modules">Features</a>
      <a href="#integrations">Integrations</a>
      <a href="#partners">Partners</a>
      <a href="#claims">CBHI Claims</a>
      <a href="#ncd">NCDs</a>
      <a href="#maternal">Maternal</a>
      <a href="#coverage">Coverage</a>
      <a href="#news">News</a>
      <a href="#about">About</a>
    </nav>
    <div class="nav-cta">
      
      <a href="https://medisoft.rw/login.php" class="btn btn-primary">Login</a>
    </div>
  </div>
</header>

<!-- HERO -->
<section class="hero">
  <div class="container hero-grid">
    <div>
      <div class="hero-eyebrow"><span class="dot"></span> Trusted by 100+ health facilities across Rwanda</div>
      <h2>The electronic Medical/health Records system (EMR/EHR)<span class="accent">built for Rwanda.</span></h2>
      <p class="lead">From CBHI claims to lab results to NCD tracking, Medisoft runs your healthcare services end to end. Offline-first, RSSB-aligned, RHIE-ready — and built right here in Kigali.</p>
      <div class="hero-cta">
        <a href="#demo" class="btn btn-primary btn-lg">Book a free demo</a>
        <a href="#modules" class="btn btn-outline btn-lg">See what's inside</a>
      </div>
      <div class="hero-trust">
        <div class="hero-trust-item">
          <svg fill="currentColor" viewBox="0 0 20 20"><path d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 011.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z"/></svg>
          Works offline
        </div>
        <div class="hero-trust-item">
          <svg fill="currentColor" viewBox="0 0 20 20"><path d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 011.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z"/></svg>
          MoH-aligned reporting
        </div>
        <div class="hero-trust-item">
          <svg fill="currentColor" viewBox="0 0 20 20"><path d="M16.7 5.3a1 1 0 010 1.4l-8 8a1 1 0 01-1.4 0l-4-4a1 1 0 011.4-1.4L8 12.6l7.3-7.3a1 1 0 011.4 0z"/></svg>
          24/7 Local-based support
        </div>
      </div>
    </div>
    <div class="hero-visual">
      <div class="floating-badge floating-1">
        <div class="check">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg>
        </div>
        Claim submitted
      </div>
      <div class="floating-badge floating-2">
        <div class="check" style="background:#FEF3C7;color:#D97706;">
          <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 20 20"><path d="M10 4v6l3 2"/><circle cx="10" cy="10" r="8" stroke-width="2"/></svg>
        </div>
        Synced from offline
      </div>

      <div class="dashboard-card">
        <div class="dashboard-header">
          <div class="title">Hospital Dashboard — Today</div>
          <div class="dots"><span></span><span></span><span></span></div>
        </div>
        <div class="dashboard-body">
          <div class="dash-stat"><div class="label">Patients today</div><div class="value">312</div><div class="delta">↑ 12% vs yest.</div></div>
          <div class="dash-stat"><div class="label">CBHI claims</div><div class="value">87</div><div class="delta">all submitted</div></div>
          <div class="dash-stat"><div class="label">Lab tests</div><div class="value">156</div><div class="delta">↑ 8%</div></div>
          <div class="dash-stat"><div class="label">Pharmacy Level</div><div class="value">1.4k</div><div class="delta">12 low stock</div></div>
          <div class="dash-stat"><div class="label">Beds in use</div><div class="value">68%</div><div class="delta">stable</div></div>
          <div class="dash-stat"><div class="label">Revenue (Frw)</div><div class="value">2.4M</div><div class="delta">↑ 15%</div></div>
          <div class="dash-chart">
            <div class="chart-title">
              Patients by insurance — last 7 days
              <span class="legend">● CBHI &nbsp; ● Private</span>
            </div>
            <div class="bars">
              <div class="bar" style="height: 40%"></div>
              <div class="bar alt" style="height: 65%"></div>
              <div class="bar" style="height: 50%"></div>
              <div class="bar alt" style="height: 80%"></div>
              <div class="bar" style="height: 70%"></div>
              <div class="bar alt" style="height: 90%"></div>
              <div class="bar" style="height: 60%"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- TRUST STRIP -->
<div class="trust-strip">
  <div class="container trust-strip-inner">
    <div class="label">Built to work with</div>
    <div class="partners">
      <span class="partner-pill">ICD-11</span>
      <span class="partner-pill">RSSB / CBHI</span>
      <span class="partner-pill">NHIC</span>
      <span class="partner-pill">RHIE</span>
      <span class="partner-pill">NIDA</span>
      <span class="partner-pill">IremboPay</span>
      <span class="partner-pill">FHIR </span>
      <span class="partner-pill">HMIS (DHIS2)</span>
      <span class="partner-pill">HEARTS360</span>
    </div>
  </div>
</div>

<!-- PARTNERS -->
<section id="partners" class="partners-section">
  <div class="container">
    <div class="section-center">
      <div class="section-eyebrow">Partners</div>
      <h2 class="section-title">Working alongside the people building Rwandan healthcare.</h2>
      <p class="section-lead">From government bodies to development partners and health-tech allies — Medisoft is built and grown in collaboration with the institutions shaping the future of health in Rwanda.</p>
    </div>
    <div class="partners-row stagger">
      <div class="partner-card">
        <img class="partner-logo" src="images/partner1.png" alt="Republic of Rwanda — Ministry of Health" loading="lazy">
        <span class="partner-label">Ministry of Health</span>
      </div>
      <div class="partner-card">
        <img class="partner-logo" src="images/partner2.png" alt="Resolve to Save Lives" loading="lazy">
        <span class="partner-label">Resolve to Save Lives</span>
      </div>
      <div class="partner-card">
        <img class="partner-logo" src="images/partner3.png" alt="IremboPay — PCI DSS Compliant" loading="lazy">
        <span class="partner-label">IremboPay</span>
      </div>
      <div class="partner-card">
        <img class="partner-logo" src="images/partner4.png" alt="HealthTech Hub Africa" loading="lazy">
        <span class="partner-label">HealthTech Hub</span>
      </div>
      <div class="partner-card">
        <img class="partner-logo" src="images/partner5.png" alt="ICT Chamber — Connect. Grow. Expand." loading="lazy">
        <span class="partner-label">ICT Chamber</span>
      </div>
      <div class="partner-card">
        <img class="partner-logo" src="images/partner6.png" alt="RHIA — Rwanda Health Informatics Alliance" loading="lazy">
        <span class="partner-label">Rwanda Health Informatics Alliance</span>
      </div>
      <div class="partner-card">
        <img class="partner-logo" src="images/partner7.jpg" alt="Rwanda TVET Board (RTB)" loading="lazy">
        <span class="partner-label">Rwanda TVET Board</span>
      </div>
    </div>
  </div>
</section>

<!-- INTEGRATIONS GALLERY -->
<section id="integrations" class="integrations-section">
  <div class="container">
    <div class="section-center">
      <div class="section-eyebrow">Integrations</div>
      <h2 class="section-title">Already integrated with the systems Rwanda runs on.</h2>
      <p class="section-lead">From insurance claims to drug supply to mobile payments — Medisoft plugs into the rails Rwandan healthcare actually uses, so your team doesn't end up doing the same work twice.</p>
    </div>
    <div class="integrations-grid stagger">
      <figure class="int-card">
        <img src="images/integration-rms.jpg" alt="Medisoft connected to Rwanda Medical Supply (RMS) — orders submission, delivery confirmation, consumption tracking" loading="lazy">
        <figcaption>
          <span class="int-title">Rwanda Medical Supply</span>
          <span class="int-sub">Orders · Delivery · Consumption</span>
        </figcaption>
      </figure>
      <figure class="int-card">
        <img src="images/integration-rssb.jpg" alt="Medisoft connected to RSSB — eligibility checking, claims submission, faster payments" loading="lazy">
        <figcaption>
          <span class="int-title">RSSB / CBHI</span>
          <span class="int-sub">Eligibility · Claims · Faster payments</span>
        </figcaption>
      </figure>
      <figure class="int-card">
        <img src="images/integration-sms.jpg" alt="Medisoft SMS integration — lab results notification, appointment reminders, flash reports" loading="lazy">
        <figcaption>
          <span class="int-title">SMS Notifications</span>
          <span class="int-sub">Results · Reminders · Flash reports</span>
        </figcaption>
      </figure>
      <figure class="int-card">
        <img src="images/integration-irembopay.jpg" alt="Medisoft connected to IremboPay — cashless payments, MTN MoMo, Airtel, fraud-free" loading="lazy">
        <figcaption>
          <span class="int-title">IremboPay</span>
          <span class="int-sub">MoMo · Airtel · Fraud-free</span>
        </figcaption>
      </figure>
    </div>
  </div>
</section>

<!-- PAIN POINTS -->
<section>
  <div class="container">
    <div class="section-eyebrow">The problem</div>
    <h2 class="section-title">Most health centers and hospitals in Rwanda are stuck between paper, spreadsheets, and software built for somewhere else.</h2>
    <p class="section-lead">We talked to dozens of health facilities public and private before building Medisoft. The same three problems came up everywhere.</p>
    <div class="pain-grid">
      <div class="pain-card">
        <div class="pain-icon">
          <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 14l2 2 4-4M3 10h18M5 6h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"/></svg>
        </div>
        <span class="pain-tag">Slow claims</span>
        <h3>CBHI submissions take days, not minutes</h3>
        <p>Manual claim files, missing voucher details, rejections. Cash flow stalls while admins re-key data into the right format.</p>
        <div class="pain-arrow"><span class="ans"><strong>→</strong> Medisoft generates compliant claim files automatically from the encounter.</span></div>
      </div>
      <div class="pain-card">
        <div class="pain-icon">
          <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l7-3 7 3z"/></svg>
        </div>
        <span class="pain-tag">Lost history</span>
        <h3>Patient records scattered across notebooks</h3>
        <p>Clinicians make decisions without yesterday's labs, last visit's notes, or the medication list. Care suffers, errors creep in.</p>
        <div class="pain-arrow"><span class="ans"><strong>→</strong> One unified record per patient, accessible at every point of care.</span></div>
      </div>
      <div class="pain-card">
        <div class="pain-icon">
          <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1118 0M12 3v3m0 12v3m9-9h-3M6 12H3m12.7-6.3l-2 2M8.3 15.3l-2 2m0-10.6l2 2m7.4 7.4l2 2"/></svg>
        </div>
        <span class="pain-tag">No internet, no work</span>
        <h3>Cloud-only systems fail when the network does</h3>
        <p>Most systems were built for stable connectivity. In rural Rwanda, that's a daily problem — not the exception.</p>
        <div class="pain-arrow"><span class="ans"><strong>→</strong> Medisoft runs locally first, syncs when the network is back.</span></div>
      </div>
    </div>
  </div>
</section>

<!-- MODULES -->
<section id="modules" class="modules-section">
  <div class="container">
    <div class="section-center">
      <div class="section-eyebrow">One platform</div>
      <h2 class="section-title">Every workflow your facility runs, in one place</h2>
      <p class="section-lead">Medisoft covers the full patient workflow — clinical, financial, and operational — so your team isn't juggling five different tools that don't talk to each other.</p>
    </div>
    <div class="modules-grid">
      <div class="module-card">
        <div class="module-icon mi-1">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        </div>
        <h3>Patient Records</h3>
        <p>One unified history per patient — visits, vitals, allergies, prescriptions.</p>
      </div>
      <div class="module-card">
        <div class="module-icon mi-2">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 9l4-4 4 4M12 5v14M19 13l-7 7-7-7"/></svg>
        </div>
        <h3>Clinical Workflow</h3>
        <p>Triage, consultation, prescriptions, admissions — structured for clinicians.</p>
      </div>
      <div class="module-card">
        <div class="module-icon mi-3">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 3h6v4H9zM7 7h10l1 14H6L7 7z"/></svg>
        </div>
        <h3>Laboratory</h3>
        <p>Test orders, results, reference ranges, and result delivery to clinicians.</p>
      </div>
      <div class="module-card">
        <div class="module-icon mi-4">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 3l-7 7a4 4 0 005.7 5.7l7-7a4 4 0 00-5.7-5.7zM6 14l4-4"/></svg>
        </div>
        <h3>Pharmacy &amp; Stock</h3>
        <p>Dispense, batch tracking, low-stock alerts, expiry monitoring.</p>
      </div>
      <div class="module-card">
        <div class="module-icon mi-5">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 8v8m-4-4h8M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <h3>Billing &amp; Invoicing</h3>
        <p>Invoices, payments, IremboPay integration, daily cashier reconciliation.</p>
      </div>
      <div class="module-card">
        <div class="module-icon mi-6">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4M5 6h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"/></svg>
        </div>
        <h3>CBHI Claims</h3>
        <p>Voucher capture, eligibility, claim file generation aligned to RSSB requirements.</p>
      </div>
      <div class="module-card">
        <div class="module-icon mi-7">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 3v18h18M7 14l4-4 4 4 5-5"/></svg>
        </div>
        <h3>Reports &amp; Dashboards</h3>
        <p>HMIS-ready exports, daily ops dashboards, financial summaries.</p>
      </div>
      <a href="#ncd" class="module-card module-card-link">
        <div class="module-icon mi-8">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 14c1.5-2 2-4 2-6a9 9 0 10-18 0c0 2 .5 4 2 6 1.5 2 7 8 7 8s5.5-6 7-8z"/><circle cx="12" cy="8" r="3"/></svg>
        </div>
        <h3>NCD &amp; ANC Trackers</h3>
        <p>Diabetes, hypertension, antenatal care — purpose-built longitudinal tracking. <span class="learn-more">Learn more →</span></p>
      </a>
    </div>
  </div>
</section>

<!-- BUILT FOR RWANDA -->
<section id="rwanda" class="rwanda-section">
  <div class="container rwanda-grid">
    <div>
      <div class="section-eyebrow">Built for Rwanda</div>
      <h2 class="section-title">A system that knows where it's running.</h2>
      <p class="section-lead">Medisoft was built in Kigali, by people who walked the wards. Every choice — from offline-first design to CBHI claim formats — comes from how Rwandan health facilities actually work, not from a template borrowed from somewhere else.</p>
    </div>
    <div class="rwanda-features">
      <div class="rwanda-feature">
        <div class="rwanda-feature-icon">
          <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M12 5v14"/></svg>
        </div>
        <div>
          <h4>Offline-first by design</h4>
          <p>Runs on a local server on your premises in sync with cloud. The internet going down doesn't stop a single consultation, claim, or prescription.</p>
        </div>
      </div>
      <div class="rwanda-feature">
        <div class="rwanda-feature-icon">
          <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4M5 6h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"/></svg>
        </div>
        <div>
          <h4>CBHI claims, the way RSSB expects them</h4>
          <p>Claim files structured for RSSB submission. Eligibility, vouchers, and amounts captured at the point of care — not re-keyed by an admin three days later.</p>
        </div>
      </div>
      <div class="rwanda-feature">
        <div class="rwanda-feature-icon">
          <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 12a9 9 0 11-18 0 9 9 0 0118 0zM3 12h18M12 3a9 9 0 010 18M12 3a9 9 0 000 18"/></svg>
        </div>
        <div>
          <h4>NHIC and RHIE-ready, NIDA-connected</h4>
          <p>Aligned with the Rwanda Health Information Exchange and built to verify identities through NIDA. Compliant with FHIR.</p>
        </div>
      </div>
      <div class="rwanda-feature">
        <div class="rwanda-feature-icon">
          <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 21l3-3M21 3l-9 9M14 3h7v7M7 14H3v-4M14 21l7-7"/></svg>
        </div>
        <div>
          <h4>HMIS reporting that matches MoH templates</h4>
          <p>Reports map to the formats the Ministry of Health and RBC actually use — no monthly Excel-wrangling on the 5th of the month.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- COVERAGE MAP -->
<section id="coverage" class="coverage-section">
  <div class="container coverage-grid">
    <div class="coverage-text">
      <div class="section-eyebrow">Coverage</div>
      <h2 class="section-title">From Kigali to Rusizi — Medisoft is in healthcare across the country.</h2>
      <p class="section-lead" style="margin-bottom: 0;">Whether you're a health post, health center or hospital in the capital or on the edge of Lake Kivu, Medisoft was built to run wherever your team works.</p>
      <div class="coverage-stats stagger">
        <div class="cs-item">
          <div class="cs-value">5</div>
          <div class="cs-label">Provinces</div>
        </div>
        <div class="cs-divider"></div>
        <div class="cs-item">
          <div class="cs-value">30</div>
          <div class="cs-label">Districts</div>
        </div>
        <div class="cs-divider"></div>
        <div class="cs-item">
          <div class="cs-value">100<span class="cs-plus">+</span></div>
          <div class="cs-label">Facilities</div>
        </div>
      </div>
    </div>
    <div class="map-wrap reveal">
      <div class="rwanda-map-real">
        <img src="images/rwanda-map.gif" alt="Map of Rwanda showing all 30 districts, with Medisoft hospital coverage marked" loading="lazy">
        <!-- Capital: Kigali -->
        <div class="map-pin map-pin-capital" style="left: 51%; top: 50%;">
          <span class="map-tip">Kigali</span>
        </div>
        <!-- Musanze (north) -->
        <div class="map-pin" style="left: 38%; top: 22%;">
          <span class="map-tip">Musanze</span>
        </div>
        <!-- Rubavu (west, on lake) -->
        <div class="map-pin" style="left: 17%; top: 33%;">
          <span class="map-tip">Rubavu</span>
        </div>
        <!-- Karongi (west, on lake) -->
        <div class="map-pin" style="left: 23%; top: 55%;">
          <span class="map-tip">Karongi</span>
        </div>
        <!-- Huye (south) -->
        <div class="map-pin" style="left: 36%; top: 78%;">
          <span class="map-tip">Huye</span>
        </div>
        <!-- Rwamagana (east) -->
        <div class="map-pin" style="left: 64%; top: 51%;">
          <span class="map-tip">Rwamagana</span>
        </div>
        <!-- Nyagatare (north-east) -->
        <div class="map-pin" style="left: 75%; top: 18%;">
          <span class="map-tip">Nyagatare</span>
        </div>
      </div>
      <div class="map-legend">
        <span class="legend-item"><span class="dot dot-capital"></span> Capital</span>
        <span class="legend-item"><span class="dot dot-city"></span> Major facilities</span>
      </div>
    </div>
  </div>
</section>

<!-- STATS -->
<div class="stats-band">
  <div class="container stats-grid">
    <div class="stat-item">
      <div class="stat-value"><span data-counter="100">0</span><span class="accent">+</span></div>
      <div class="stat-label">Hospitals &amp; clinics<br>using Medisoft in Rwanda</div>
    </div>
    <div class="stat-item">
      <div class="stat-value"><span data-counter="99.9" data-decimals="1">0</span><span class="small">%</span></div>
      <div class="stat-label">Uptime — even when<br>the internet isn't</div>
    </div>
    <div class="stat-item">
      <div class="stat-value">&lt;<span data-counter="24">0</span><span class="small">h</span></div>
      <div class="stat-label">From CBHI encounter to<br>submitted claim file</div>
    </div>
    <div class="stat-item">
      <div class="stat-value">24/7</div>
      <div class="stat-label">Local support, in Kinyarwanda,<br>French &amp; English</div>
    </div>
  </div>
</div>

<!-- CBHI SPOTLIGHT -->
<section id="claims">
  <div class="container spotlight-grid">
    <div>
      <div class="section-eyebrow">CBHI Claims</div>
      <h2 class="section-title">Get paid faster on every CBHI encounter.</h2>
      <p style="font-size:17px; color:var(--muted); line-height:1.6;">Most health facilities lose money to delayed and rejected claims. Medisoft's claims dashboard gives your billing team total visibility — every voucher, every status, every Frw — without leaving the system.</p>
      <div class="spotlight-checks">
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Capture vouchers at registration</strong> — eligibility checked instantly, no missing fields downstream.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Auto-build the claim file</strong> from the encounter — no double entry, no Excel exports.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Track every claim</strong> from submitted, to paid, to rejected — with reasons captured for follow-up.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Daily &amp; monthly reconciliation</strong> built in — know what's owed, what's paid, what's stuck.</div>
        </div>
      </div>
      <a href="#demo" class="btn btn-primary">See the claims dashboard</a>
    </div>
    <div class="cbhi-mock">
      <div class="cbhi-mock-header">
        <h4>CBHI Claims — April 2026</h4>
        <span class="filter">All facilities</span>
      </div>
      <div class="cbhi-cards">
        <div class="cbhi-card">
          <div class="l">Total submitted</div>
          <div class="v">1,247</div>
          <div class="t">↑ 18% vs March</div>
        </div>
        <div class="cbhi-card alt">
          <div class="l">Paid</div>
          <div class="v">982</div>
          <div class="t">79% paid rate</div>
        </div>
        <div class="cbhi-card warn">
          <div class="l">Pending review</div>
          <div class="v">214</div>
          <div class="t">avg 3.2 days</div>
        </div>
        <div class="cbhi-card alt">
          <div class="l">Total value (Frw)</div>
          <div class="v">42.6M</div>
          <div class="t">↑ 22%</div>
        </div>
      </div>
      <div class="cbhi-list">
        <div class="cbhi-list-title">Recent vouchers</div>
        <div class="cbhi-row">
          <div><div class="id">CBHI-87421</div><div class="amt">Mukamana J. · 18,500 Frw</div></div>
          <span class="status ok">Paid</span>
        </div>
        <div class="cbhi-row">
          <div><div class="id">CBHI-87422</div><div class="amt">Habimana E. · 24,200 Frw</div></div>
          <span class="status ok">Paid</span>
        </div>
        <div class="cbhi-row">
          <div><div class="id">CBHI-87423</div><div class="amt">Uwimana A. · 12,800 Frw</div></div>
          <span class="status pending">Pending</span>
        </div>
        <div class="cbhi-row">
          <div><div class="id">CBHI-87424</div><div class="amt">Niyonzima P. · 36,000 Frw</div></div>
          <span class="status ok">Paid</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- NCD SPOTLIGHT -->
<section id="ncd" class="ncd-section">
  <div class="container spotlight-grid">
    <div>
      <div class="section-eyebrow">Chronic care · NCDMedisoft's NCDs</div>
      <h2 class="section-title">Special follow-up for the chronic conditions Rwanda is fighting.</h2>
      <p style="font-size:17px; color:var(--muted); line-height:1.6;">Diabetes, hypertension, asthma, heart failure — Medisoft's NCDs module is purpose-built to track patients across years of care, surface danger signs early, and keep clinicians on protocol.</p>
      <div class="spotlight-checks">
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Personalized patient dashboard</strong> — every visit, vital, medication and trend on one screen.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Danger alerts</strong> — automatic flags when blood pressure, sugar, or other readings cross clinical thresholds.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Protocols assistance</strong> — step-by-step guidance aligned to national NCD protocols.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Smart appointment management</strong> — schedule, reschedule, and track adherence over months and years.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>SMS reminders</strong> — patients get a reminder before every visit, automatically.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Friendly data entry &amp; sharing</strong> — fast for nurses, structured for clinicians and reporting.</div>
        </div>
      </div>
      <div class="ncd-conditions">
        <span class="ncd-pill">Diabetes</span>
        <span class="ncd-pill">Hypertension</span>
        <span class="ncd-pill">Asthma</span>
        <span class="ncd-pill">Heart failure</span>
        <span class="ncd-pill">+ more</span>
      </div>
      
    </div>
    <div class="ncd-visual">
      <img src="images/ncd-module.jpg" alt="Medisoft NCD Special follow-up module — patient dashboards, danger alerts, protocols and SMS reminders for diabetes, hypertension, asthma and heart failure" loading="lazy">
    </div>
  </div>
</section>

<!-- MATERNAL HEALTH SPOTLIGHT -->
<section id="maternal" class="maternal-section">
  <div class="container spotlight-grid spotlight-grid-reverse">
    <div class="maternal-visual">
      <img src="images/maternal.png" alt="A nurse with a pregnant patient in a Rwandan consultation room — RBC and USAID 'Pregnancy and Birth' poster on the wall" loading="lazy">
    </div>
    <div>
      <div class="section-eyebrow">Maternal health · ANC</div>
      <h2 class="section-title">Care that follows mother and baby — from the first visit to delivery.</h2>
      <p style="font-size:17px; color:var(--muted); line-height:1.6;">Antenatal visits, danger-sign alerts, vaccination schedules, postnatal care — Medisoft's maternal module is built around what nurses and midwives actually do every day, aligned with the protocols RBC and the Ministry of Health publish.</p>
      <div class="spotlight-checks">
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>ANC visit schedule</strong> — every recommended visit tracked from booking through delivery, with SMS reminders to the mother.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Danger-sign alerts</strong> — automatic flags for high BP, anemia, gestational diabetes and other red flags as readings come in.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Pregnancy progression</strong> — gestational age, fundal height, fetal heart rate, all on one timeline.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>Postnatal &amp; newborn care</strong> — continues after delivery: postnatal visits, infant vaccinations, growth monitoring.</div>
        </div>
        <div class="check-item">
          <div class="check-icon"><svg fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></div>
          <div><strong>RBC-aligned reporting</strong> — the indicators MoH and RBC actually ask for, exported in the right format.</div>
        </div>
      </div>
      <div class="ncd-conditions">
        <span class="ncd-pill">ANC</span>
        <span class="ncd-pill">Postnatal</span>
        <span class="ncd-pill">Vaccinations</span>
        <span class="ncd-pill">Newborn care</span>
      </div>
      
    </div>
  </div>
</section>

<!-- IN THE WARDS -->
<section id="in-the-wards" class="wards-section">
  <div class="container">
    <div class="section-center">
      <div class="section-eyebrow">In the wards</div>
      <h2 class="section-title">Real Medisoft. Real Rwandan facilities.</h2>
      <p class="section-lead">This isn't a marketing shoot. It's what Medisoft looks like during an actual consultation — a nurse, a patient, a screen that just works.</p>
    </div>
    <figure class="wards-photo-wrap reveal">
      <div class="wards-photo-pair">
        <div class="wards-photo-frame">
          <img src="images/nurse.png" alt="A nurse using Medisoft during a patient consultation at a Rwandan health facility, with RBC and USAID posters on the wall" loading="lazy">
          <span class="wards-badge">
            <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
            In consultation
          </span>
        </div>
        <div class="wards-photo-frame">
          <img src="images/train-nurse.jpg" alt="Medisoft trainer in a branded vest doing hands-on training with healthcare staff at a Rwandan facility" loading="lazy">
          <span class="wards-badge">
            <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M2 3h20v14H2z"/><path d="M8 21h8M12 17v4"/></svg>
            On-site training
          </span>
        </div>
      </div>
      <figcaption>
        Our team training healthcare staff hands-on at a partner facility. We design every feature for the people who'll use it for twelve hours straight, and we show up in person to make sure they can.
      </figcaption>
    </figure>
  </div>
</section>

<!-- SECURITY -->
<section id="security" class="modules-section">
  <div class="container">
    <div class="section-center">
      <div class="section-eyebrow">Security &amp; access</div>
      <h2 class="section-title">Patient data is sacred. We treat it that way.</h2>
      <p class="section-lead">Medisoft is built around the security expectations of a modern facility — and the legal expectations of operating in Rwanda.</p>
    </div>
    <div class="security-grid">
      <div class="security-item">
        <div class="si-icon">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <h4>Encrypted at rest &amp; in transit</h4>
        <p>All patient data is encrypted on disk and over the network — every connection.</p>
      </div>
      <div class="security-item">
        <div class="si-icon">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>
        </div>
        <h4>Role-based access</h4>
        <p>Doctors, nurses, cashiers, admins — each role sees only what they need.</p>
      </div>
      <div class="security-item">
        <div class="si-icon">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 018 0v4"/></svg>
        </div>
        <h4>MFA on every login</h4>
        <p>Multi-factor authentication for sensitive accounts. No shared passwords.</p>
      </div>
      <div class="security-item">
        <div class="si-icon">
          <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12h6m-6 4h6m-7-8h8a2 2 0 012 2v10a2 2 0 01-2 2H8a2 2 0 01-2-2V10a2 2 0 012-2z"/></svg>
        </div>
        <h4>Full audit trail</h4>
        <p>Every record edit, view, and export is logged — accountable, traceable, exportable.</p>
      </div>
    </div>
  </div>
</section>

<!-- CUSTOMER STORY -->
<section>
  <div class="container">
    <div class="story-card">
      <div class="story-quote-icon">"</div>
      <div class="story-content">
        <p class="story-text">Before Medisoft, our CBHI claims were a constant catch-up game. Now claim files are ready the same day — and our reception staff can actually focus on patients instead of paperwork.</p>
        <div class="story-attr">
          <img class="story-avatar" src="images/doctor.png" alt="Dr. Mukamana, Director" loading="lazy">
          <div>
            <div class="story-name">Dr. Mukamana</div>
            <div class="story-role">Director, partner hospital · Rwanda</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- AI BANNER -->
<section id="ai" style="padding-top: 0;">
  <div class="container">
    <div class="ai-banner">
      <div class="ai-banner-grid">
        <div>
          <span class="ai-tag">● Pilot · Coming 2026</span>
          <h2>Medisoft AI — a clinical assistant that knows your hospital.</h2>
          <p>Summarize patient histories in seconds. Surface missing labs. Suggest protocol-based next steps. Built on your own data, in your own language, inside your hospital.</p>
          <form class="ai-form" onsubmit="event.preventDefault(); alert('Thanks! We’ll be in touch.');">
            <input type="email" placeholder="you@hospital.rw" required>
            <button type="submit" class="btn btn-primary">Join waitlist</button>
          </form>
        </div>
        <div class="ai-mock">
          <div class="ai-mock-header">
            <div class="ai-mock-avatar">M</div>
            <div>
              <div class="ai-mock-title">Medisoft AI</div>
              <div class="ai-mock-sub">Patient summary · Mukamana J.</div>
            </div>
          </div>
          <div class="ai-msg">
            <span class="you">Doctor's question</span>
            What should I know about this patient before the consultation?
          </div>
          <div style="height:10px;"></div>
          <div class="ai-msg" style="background: rgba(37,99,235,0.08); border: 1px solid rgba(37,99,235,0.2);">
            <span class="you" style="color: #93C5FD;">Medisoft AI</span>
            42F, hypertensive (since 2023), last BP 148/92 on 2026-04-12. Currently on Amlodipine 5mg. Last HbA1c was 6.8 — borderline. Two missed ANC visits in 2024. No known allergies. Suggest checking BP and reviewing adherence.
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- NEWS & UPDATES -->
<section id="news" class="news-section">
  <div class="container">
    <div class="news-header">
      <div>
        <div class="section-eyebrow">What's new</div>
        <h2 class="section-title">News from Medisoft.</h2>
        <p class="section-lead" style="margin-bottom: 0;">Deployments, partnerships, integrations, and moments worth sharing — straight from the team.</p>
      </div>
    </div>
    <div id="news-grid" class="news-grid stagger"><!-- rendered by JS from NEWS_DATA below --></div>
    <div id="news-empty" class="news-empty" hidden>Nothing to share just yet — check back soon.</div>
  </div>
</section>

<!-- ABOUT / CEO VIDEO -->
<section id="about" class="modules-section about-section">
  <div class="container about-grid">
    <div class="about-video reveal">
      <div class="video-shell">
        <span class="video-badge">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>
          Africa Health Tech Summit · 2025
        </span>
        <video class="ceo-video" controls preload="metadata" playsinline>
          <source src="images/ceo.mp4" type="video/mp4">
          Your browser does not support the video tag. <a href="images/ceo.mp4" style="color:white;text-decoration:underline;">Download the video</a>.
        </video>
      </div>
      <p class="video-caption">Our CEO on Medisoft's interoperability with Rwanda's national health systems — built with strong support from the Ministry of Health.</p>
    </div>
    <div class="about-text">
      <div class="section-eyebrow">Who we are</div>
      <h2 class="section-title">Built in Kigali by Dynasoft — with the Ministry of Health behind us.</h2>
      <p class="about-lead">Medisoft is the flagship EMR/EHR platform from Dynasoft, a Rwandan technology company building software for the local healthcare ecosystem. We work closely with the Ministry of Health, RBC, and partners across Rwanda's health-tech community to make sure Medisoft does what health facilities here actually need — and keeps doing it as the system evolves.</p>
      <ul class="about-points">
        <li><span class="ap-check"><svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></span> Interoperable with RSSB, NHIC, RHIE, NIDA, IremboPay, RMS</li>
        <li><span class="ap-check"><svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></span> Aligned with MoH and RBC reporting standards</li>
        <li><span class="ap-check"><svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 20 20"><path d="M5 10l3 3 7-7"/></svg></span> Built in Rwanda, supported in Rwanda — in Kinyarwanda, French &amp; English</li>
      </ul>

      <div class="founder-linkedin">
        <p class="fl-label">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M19 3a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h14zM8 18v-8H5v8h3zM6.5 8.7a1.7 1.7 0 100-3.4 1.7 1.7 0 000 3.4zM18 18v-4.5c0-2.4-1.3-3.5-3-3.5a2.6 2.6 0 00-2.4 1.3V10h-3v8h3v-4.4c0-1.2.2-2.3 1.7-2.3 1.4 0 1.4 1.3 1.4 2.4V18h2.3z"/></svg>
          Connect with our CEO on LinkedIn
        </p>
        <div class="badge-base LI-profile-badge" data-locale="en_US" data-size="medium" data-theme="light" data-type="HORIZONTAL" data-vanity="festus-m-hirwa-mba-4b8081b1" data-version="v1">
          <a class="badge-base__link LI-simple-link fl-fallback" href="https://www.linkedin.com/in/festus-m-hirwa-mba-4b8081b1/" target="_blank" rel="noopener">
            <span class="fl-name">Festus M. Hirwa, MBA</span>
            <span class="fl-cta">View profile on LinkedIn →</span>
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- TEAM -->
<section id="team" class="team-section">
  <div class="container">
    <div class="section-center">
      <div class="section-eyebrow">The team</div>
      <h3 class="section-title">A team of Rwandan software engineers, building for Rwandan HealthTech.</h3>
      <p class="section-lead">From our Kigali office to the HealthTech Hub Africa community — the people behind Medisoft are the same ones you'll see at every health-tech gathering in the country.</p>
    </div>
    <div class="team-grid stagger">
      <figure class="team-photo team-photo-main">
        <img src="images/team-group.jpg" alt="The Medisoft team at HealthTech Hub Africa, Kigali" loading="lazy">
        <figcaption>
          <span class="tp-pin">
            <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
            HealthTech Hub Africa, Kigali
          </span>
          <span class="tp-cap">The Medisoft team between sessions.</span>
        </figcaption>
      </figure>
      <figure class="team-photo team-photo-side-1">
        <img src="images/team-developer1.jpg" alt="Esther, Senior Software Developer at Medisoft, at her laptop" loading="lazy">
        <figcaption>
          <span class="tp-pin">
            <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
            Senior Software Developer
          </span>
          <span class="tp-cap">Esther.</span>
        </figcaption>
      </figure>
      <figure class="team-photo team-photo-side-2">
        <img src="images/team-developer.jpg" alt="A Medisoft engineer at work" loading="lazy">
        <figcaption>
          <span class="tp-pin">
            <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
            Engineering
          </span>
          <span class="tp-cap">On the Medisoft team.</span>
        </figcaption>
      </figure>
    </div>
  </div>
</section>

<!-- INSTAGRAM -->
<section id="instagram" class="instagram-section">
  <div class="container">
    <div class="instagram-card reveal">
      <div class="ig-icon-wrap">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.2c3.2 0 3.6 0 4.8.1 3.2.1 4.7 1.7 4.8 4.8.1 1.2.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 3.2-1.7 4.7-4.8 4.8-1.2.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-3.2-.1-4.7-1.7-4.8-4.8C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8c.1-3.2 1.7-4.7 4.8-4.8C8.4 2.2 8.8 2.2 12 2.2zm0 3.4a6.4 6.4 0 100 12.8 6.4 6.4 0 000-12.8zm0 10.6a4.2 4.2 0 110-8.4 4.2 4.2 0 010 8.4zm6.6-10.9a1.5 1.5 0 100 3 1.5 1.5 0 000-3z"/></svg>
      </div>
      <div class="ig-text">
        <span class="ig-handle">@dynasoft__</span>
        <h3 class="ig-title">Follow our journey on Instagram.</h3>
        <p class="ig-sub">Behind the scenes, training visits, team moments, product updates, and the people we work with across Rwanda — straight from the Dynasoft and Medisoft team.</p>
        <a href="https://www.instagram.com/dynasoft__/" target="_blank" rel="noopener" class="btn-ig">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.2c3.2 0 3.6 0 4.8.1 3.2.1 4.7 1.7 4.8 4.8.1 1.2.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 3.2-1.7 4.7-4.8 4.8-1.2.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-3.2-.1-4.7-1.7-4.8-4.8C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8c.1-3.2 1.7-4.7 4.8-4.8C8.4 2.2 8.8 2.2 12 2.2zm0 3.4a6.4 6.4 0 100 12.8 6.4 6.4 0 000-12.8zm0 10.6a4.2 4.2 0 110-8.4 4.2 4.2 0 010 8.4zm6.6-10.9a1.5 1.5 0 100 3 1.5 1.5 0 000-3z"/></svg>
          Follow @dynasoft__
        </a>
      </div>
    </div>
  </div>
</section>

<!-- FINAL CTA -->
<section id="demo" style="padding-top: 0;">
  <div class="cta-section">
    <h2>See Medisoft running in your health facility</h2>
    <p>A 30-minute demo, walked through by someone who knows Rwandan healthcare. No pressure, no slides — just the actual product on real workflows.</p>
    <div class="cta-buttons">
      <a href="mailto:info@dynasoft.com?subject=Medisoft%20Demo%20Request" class="btn">Book a demo</a>
      <a href="tel:+250788210800" class="btn btn-secondary">Call +250 788 210 800</a>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer id="contact">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <div class="brand">
          <img class="brand-logo brand-logo-footer" src="images/medisoft%20logo.jfif" alt="Medisoft — Medical Information Software">
        </div>
        <p>The EMR/EHR system built for Rwanda. By Dynasoft, in Kigali.</p>
        <div class="footer-socials">
          <a href="#" aria-label="Facebook"><svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M22 12a10 10 0 10-11.6 9.9v-7H8v-2.9h2.4V9.8c0-2.4 1.4-3.7 3.6-3.7 1 0 2.1.2 2.1.2v2.3h-1.2c-1.2 0-1.5.7-1.5 1.5v1.8h2.6l-.4 2.9h-2.2v7A10 10 0 0022 12z"/></svg></a>
          <a href="#" aria-label="X"><svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M18.9 3h3.4l-7.4 8.5L24 21h-7l-5.4-7.1L5.5 21H2.1l8-9.1L1.7 3h7.2l4.9 6.5L18.9 3zm-1.2 16h1.9L7.5 5H5.5l12.2 14z"/></svg></a>
          <a href="https://www.instagram.com/dynasoft__/" target="_blank" rel="noopener" aria-label="Instagram"><svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.2c3.2 0 3.6 0 4.8.1 3.2.1 4.7 1.7 4.8 4.8.1 1.2.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 3.2-1.7 4.7-4.8 4.8-1.2.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-3.2-.1-4.7-1.7-4.8-4.8C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8c.1-3.2 1.7-4.7 4.8-4.8C8.4 2.2 8.8 2.2 12 2.2zm0 3.4a6.4 6.4 0 100 12.8 6.4 6.4 0 000-12.8zm0 10.6a4.2 4.2 0 110-8.4 4.2 4.2 0 010 8.4zm6.6-10.9a1.5 1.5 0 100 3 1.5 1.5 0 000-3z"/></svg></a>
          <a href="https://www.linkedin.com/in/festus-m-hirwa-mba-4b8081b1/" target="_blank" rel="noopener" aria-label="LinkedIn"><svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M19 3a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h14zM8 18v-8H5v8h3zM6.5 8.7a1.7 1.7 0 100-3.4 1.7 1.7 0 000 3.4zM18 18v-4.5c0-2.4-1.3-3.5-3-3.5a2.6 2.6 0 00-2.4 1.3V10h-3v8h3v-4.4c0-1.2.2-2.3 1.7-2.3 1.4 0 1.4 1.3 1.4 2.4V18h2.3z"/></svg></a>
        </div>
      </div>
      <div>
        <h5>Product</h5>
        <ul>
          <li><a href="#modules">Key features</a></li>
          <li><a href="#claims">CBHI Claims</a></li>
          <li><a href="#security">Security</a></li>
          <li><a href="#ai">Medisoft AI</a></li>
        </ul>
      </div>
      <div>
        <h5>Company</h5>
        <ul>
          <li><a href="#about">About Dynasoft</a></li>
          <li><a href="#rwanda">Built for Rwanda</a></li>
          <li><a href="#demo">Book a demo</a></li>
          <li><a href="mailto:info@dynasoft.rw">Contact</a></li>
        </ul>
      </div>
      <div>
        <h5>Get in touch</h5>
        <ul>
          <li><a href="mailto:info@dynasoft.rw">info@dynasoft.rw</a></li>
          <li><a href="tel:+250788210800">+250 788 210 800 /+250 783 610 006</a></li>
          <li>Kigali, Rwanda</li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <div class="footer-copy">© 2026 Medisoft, by <a href="https://dynasoft.rw/" target="_blank" rel="noopener" class="footer-dynasoft-link" aria-label="Dynasoft">Dynasoft Ltd</a>. All rights reserved.</div>
      <div class="right">
        <a href="#">Privacy</a>
        <a href="#">Terms</a>
        <a href="#">Status</a>
      </div>
    </div>
  </div>
</footer>

<!--
  ============================================================
  NEWS DATA — edit this array to publish updates.
  Allowed categories: deployment, partnership, integration, news, event
  Date format: YYYY-MM-DD (used for sorting; displayed as "Mon YYYY")
  Optional fields: link (external URL)
  Most recent items appear first automatically.
  ============================================================
-->
<script>
const NEWS_DATA = [
  {
    category: "event",
    date: "2025-10-14",
    title: "Medisoft on stage at the Africa Health Tech Summit 2025",
    excerpt: "Our CEO joined HealthTech leaders across the continent to talk about Medisoft's interoperability with Rwanda's national health systems.",
    link: ""
  },
  {
    category: "deployment",
    date: "2026-04-22",
    title: "Medisoft now live at a new partner facility",
    excerpt: "Another Rwandan hospital joins the Medisoft network — patient records, claims and lab workflows all online from day one.",
    link: ""
  },
  {
    category: "integration",
    date: "2026-03-08",
    title: "IremboPay cashless payments now live in Medisoft",
    excerpt: "Patients can now pay through MTN MoMo, Airtel Money and other IremboPay rails — directly from the consultation screen.",
    link: ""
  },
  {
    category: "partnership",
    date: "2026-02-12",
    title: "Strengthening collaboration with the Ministry of Health",
    excerpt: "Continued joint work with MoH and RBC to align Medisoft's reporting and interoperability with national health priorities.",
    link: ""
  }
];

(function renderNews () {
  const grid = document.getElementById('news-grid');
  const empty = document.getElementById('news-empty');
  if (!grid) return;
  if (!NEWS_DATA || !NEWS_DATA.length) {
    if (empty) empty.hidden = false;
    return;
  }
  const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const fmtDate = (iso) => {
    const d = new Date(iso);
    if (isNaN(d)) return iso;
    return months[d.getMonth()] + ' ' + d.getFullYear();
  };
  const escape = (s) => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  const sorted = [...NEWS_DATA].sort((a, b) => (b.date || '').localeCompare(a.date || ''));
  grid.innerHTML = sorted.map(item => {
    const tagClass = 'tag-' + (item.category || 'news').toLowerCase();
    const link = item.link ? `<a class="news-link" href="${escape(item.link)}" target="_blank" rel="noopener">Read more →</a>` : '';
    const cardClass = 'news-card' + (item.link ? ' has-link' : '');
    return `
      <article class="${cardClass}">
        <div class="news-meta">
          <span class="news-tag ${tagClass}">${escape(item.category || 'news')}</span>
          <time class="news-date">${escape(fmtDate(item.date))}</time>
        </div>
        <h3>${escape(item.title)}</h3>
        <p>${escape(item.excerpt)}</p>
        ${link}
      </article>`;
  }).join('');
})();
</script>

<script>
(function () {
  // Respect user's motion preference — bail out cleanly
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---- 1. Apply reveal/stagger classes to relevant elements ----
  // Stagger groups (parents whose direct children animate in sequence)
  const staggerSelectors = [
    '.modules-grid', '.pain-grid', '.security-grid', '.stats-grid',
    '.rwanda-features', '.partners', '.spotlight-checks', '.cbhi-cards',
    '.footer-grid'
  ];
  staggerSelectors.forEach(sel => {
    document.querySelectorAll(sel).forEach(el => el.classList.add('stagger'));
  });

  // Single-element reveals (titles, leads, big standalone elements)
  const revealSelectors = [
    'section .section-eyebrow',
    'section .section-title',
    'section .section-lead',
    '.cbhi-mock', '.story-card', '.ai-banner', '.cta-section',
    '.trust-strip', '.dash-chart'
  ];
  revealSelectors.forEach(sel => {
    document.querySelectorAll(sel).forEach(el => {
      // skip if element is already inside a stagger parent
      if (!el.closest('.stagger')) el.classList.add('reveal');
    });
  });

  if (reduceMotion) return; // CSS handles the rest

  // ---- 2. IntersectionObserver for scroll-triggered reveals ----
  const io = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('in-view');
        io.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -60px 0px' });
  document.querySelectorAll('.reveal, .stagger').forEach(el => io.observe(el));

  // ---- 3. Animated number counters ----
  const animateCounter = (el) => {
    const target = parseFloat(el.dataset.counter);
    const decimals = parseInt(el.dataset.decimals || '0', 10);
    const duration = 1600;
    const start = performance.now();
    const tick = (now) => {
      const t = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - t, 3); // ease-out cubic
      const value = target * eased;
      el.textContent = decimals > 0 ? value.toFixed(decimals) : Math.floor(value);
      if (t < 1) requestAnimationFrame(tick);
      else el.textContent = decimals > 0 ? target.toFixed(decimals) : target;
    };
    requestAnimationFrame(tick);
  };
  const counterIO = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        animateCounter(entry.target);
        counterIO.unobserve(entry.target);
      }
    });
  }, { threshold: 0.55 });
  document.querySelectorAll('[data-counter]').forEach(el => counterIO.observe(el));

  // ---- 4. Bar chart rises into view ----
  document.querySelectorAll('.bars').forEach(bars => {
    const barIO = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          bars.classList.add('animate-bars');
          barIO.unobserve(bars);
        }
      });
    }, { threshold: 0.4 });
    barIO.observe(bars);
  });

  // ---- 5. Sticky header gets shadow once user scrolls ----
  const header = document.querySelector('header');
  const onScroll = () => {
    if (window.scrollY > 12) header.classList.add('scrolled');
    else header.classList.remove('scrolled');
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
})();
</script>

<script>
/* TECH PARTICLE NETWORK — small dots drifting across viewport, connected by faint lines when near each other */
(function () {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const canvas = document.getElementById('techCanvas');
  if (!canvas || !canvas.getContext) return;
  const ctx = canvas.getContext('2d');

  let w = 0, h = 0, dpr = 1, particles = [];
  const COLOR = '37, 99, 235';        // brand blue (RGB)
  const LINK_DIST = 130;              // px — connect dots within this distance
  const SPEED = 0.15;                 // base drift speed

  function resize() {
    dpr = window.devicePixelRatio || 1;
    w = window.innerWidth;
    h = window.innerHeight;
    canvas.style.width = w + 'px';
    canvas.style.height = h + 'px';
    canvas.width = Math.floor(w * dpr);
    canvas.height = Math.floor(h * dpr);
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    ctx.scale(dpr, dpr);
  }

  function init() {
    resize();
    // Density: ~1 particle per 16k px². Caps for low/high ends.
    const target = Math.max(28, Math.min(95, Math.floor((w * h) / 16000)));
    particles = [];
    for (let i = 0; i < target; i++) {
      particles.push({
        x: Math.random() * w,
        y: Math.random() * h,
        vx: (Math.random() - 0.1) * SPEED,
        vy: (Math.random() - 0.1) * SPEED,
        r: 1.2 + Math.random() * 1.6
      });
    }
  }

  function step() {
    ctx.clearRect(0, 0, w, h);

    // Connection lines (drawn first, so dots sit on top)
    for (let i = 0; i < particles.length; i++) {
      for (let j = i + 1; j < particles.length; j++) {
        const a = particles[i], b = particles[j];
        const dx = a.x - b.x, dy = a.y - b.y;
        const d2 = dx * dx + dy * dy;
        if (d2 < LINK_DIST * LINK_DIST) {
          const d = Math.sqrt(d2);
          const alpha = (1 - d / LINK_DIST) * 0.18;
          ctx.strokeStyle = 'rgba(' + COLOR + ',' + alpha + ')';
          ctx.lineWidth = 1;
          ctx.beginPath();
          ctx.moveTo(a.x, a.y);
          ctx.lineTo(b.x, b.y);
          ctx.stroke();
        }
      }
    }

    // Dots
    ctx.fillStyle = 'rgba(' + COLOR + ',0.55)';
    for (const p of particles) {
      p.x += p.vx;
      p.y += p.vy;
      // Wrap edges
      if (p.x < -10) p.x = w + 10;
      else if (p.x > w + 10) p.x = -10;
      if (p.y < -10) p.y = h + 10;
      else if (p.y > h + 10) p.y = -10;

      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fill();
    }

    requestAnimationFrame(step);
  }

  init();
  let resizeTimer;
  window.addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(init, 200);
  });
  // Pause when tab hidden (saves battery)
  let running = true;
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) { running = false; }
    else if (!running) { running = true; requestAnimationFrame(step); }
  });
  requestAnimationFrame(step);
})();
</script>

<!-- Official LinkedIn Profile Badge — replaces the .badge-base fallback link with the styled badge once loaded -->
<script src="https://platform.linkedin.com/badges/js/profile.js" async defer type="text/javascript"></script>
</body>
</html>
