/* =============================================================================
   data.js — Fallback placeholders only (no sample patient data)
   -----------------------------------------------------------------------------
   Runtime should use backend endpoints via assets/js/api.js.
   These globals exist only so pages can load safely if backend is unavailable.
   ============================================================================= */

const COHORTS = {
  today: { summary: 'Showing 0 patients', rows: [] },
  new: { summary: 'Showing 0 patients', rows: [] },
  raised: { summary: 'Showing 0 patients', rows: [] },
  raisedBs: { summary: 'Showing 0 patients', rows: [] },
  controlled: { summary: 'Showing 0 patients', rows: [] },
  uncontrolled: { summary: 'Showing 0 patients', rows: [] },
  missed: { summary: 'Showing 0 patients', rows: [] },
  lost: { summary: 'Showing 0 patients', rows: [] },
  transferred: { summary: 'Showing 0 patients', rows: [] },
  deceased: { summary: 'Showing 0 patients', rows: [] }
};

const months = ['Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar', 'Apr', 'May'];
const sysData = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
const diaData = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
const bsData = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
const wtData = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];

const emptyStats = {
  active: 0,
  inactive: 0,
  controlled: 0,
  uncontrolled: 0,
  lost: 0,
  transferred: 0,
  deceased: 0
};

const PATIENTS = {
  all: { title: 'All patients', stats: emptyStats, summary: 'Showing 0 patients', rows: [] },
  htn: { title: 'Hypertension', stats: emptyStats, summary: 'Showing 0 patients', rows: [] },
  dm: { title: 'Diabetes (T2DM)', stats: emptyStats, summary: 'Showing 0 patients', rows: [] },
  asthma: { title: 'Asthma / COPD', stats: emptyStats, summary: 'Showing 0 patients', rows: [] },
  hf: { title: 'Heart Failure', stats: emptyStats, summary: 'Showing 0 patients', rows: [] },
  stroke: { title: 'Stroke (post-event)', stats: emptyStats, summary: 'Showing 0 patients', rows: [] },
  ckd: { title: 'Chronic Kidney Disease', stats: emptyStats, summary: 'Showing 0 patients', rows: [] },
  multi: { title: 'Multi-condition (>= 2 NCDs)', stats: emptyStats, summary: 'Showing 0 patients', rows: [] }
};

const calData = {};
const dayAppointments = {};
const enrollByMonth = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
const controlPctByMonth = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
