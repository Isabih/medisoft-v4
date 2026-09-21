/* =============================================================================
   ANC Worklists — data.js
   Mock registry: demo data standing in for /api/anc-worklist.php responses.
   Dates are generated RELATIVE TO TODAY so the prototype never goes stale.
   Includes deliberately dirty records to exercise the Data Quality audit.
   ========================================================================== */

const ANCData = (() => {
  const iso = ANCLogic.fmtISO;
  const D = (n) => iso(new Date(Date.now() - n * 86400000)); // n days ago
  const F = (n) => iso(new Date(Date.now() + n * 86400000)); // n days ahead
  const W = (w, d = 0) => D(w * 7 + d);                      // w weeks ago

  /* Single-facility deployment: this module serves one health centre.
     REMERA / KACYIRU are kept as aliases so historical records stay valid. */
  const KINYINYA = 'Kinyinya Health Center', REMERA = KINYINYA, KACYIRU = KINYINYA;
  const P_UWERA  = { name: 'Uwera Immaculée', cadre: 'Midwife' };
  const P_HABIMANA = { name: 'Habimana Jean-Claude', cadre: 'Nurse A1' };
  const P_MUKUNZI = { name: 'Mukunzi Aline', cadre: 'Midwife' };
  const P_KAYITESI = { name: 'Kayitesi Bella', cadre: 'Nurse A0' };

  const loc = (sector, cell, village, extra = {}) => ({
    province: 'Kigali City', district: 'Gasabo',
    sector, cell, village,
    raw: extra.raw || `${village}, ${cell}, ${sector}`,
    cleaned: extra.cleaned !== undefined ? extra.cleaned : true,
  });

  // Shorthand visit builder
  const vis = (o) => Object.assign({
    proteinuria: false, dangerSigns: [], provider: P_UWERA, facility: KINYINYA,
  }, o);

  const patients = [
    /* ============ TODAY'S QUEUE ============ */
    {
      id: 'ANC-2026-0142', name: 'Mukamana Claudine', dob: '1994-03-12', phone: '0788 431 220',
      nid: '1199470012345021', insurance: 'Mutuelle (CBHI)', facility: KINYINYA,
      location: loc('Kinyinya', 'Murama', 'Gasharu'),
      pregnancy: { gravida: 2, para: 1, lmp: W(32), edd: null, registrationDate: W(26) },
      visits: [
        vis({ date: W(20), contactNo: 2, status: 'completed', weightKg: 61, muacCm: 25.0, sbp: 128, dbp: 84, hb: { value: 11.9, unit: 'g/dL' }, nextVisit: W(12) }),
        vis({ date: W(12), contactNo: 3, status: 'completed', weightKg: 64, muacCm: 25.2, sbp: 142, dbp: 92, nextVisit: W(4) }),
        vis({ date: D(0), contactNo: 5, status: 'arrived', weightKg: 67, muacCm: 25.4, sbp: 165, dbp: 112, hb: { value: 11.4, unit: 'g/dL' }, nextVisit: F(14) }),
      ],
    },
    {
      id: 'ANC-2026-0186', name: 'Uwase Diane', dob: '1999-11-02', phone: '0722 918 004',
      nid: '1199970098711014', insurance: 'RSSB', facility: KINYINYA,
      location: loc('Kinyinya', 'Kagugu', 'Nyagatovu'),
      pregnancy: { gravida: 1, para: 0, lmp: W(30), edd: null, registrationDate: W(22) },
      visits: [
        vis({ date: W(10), contactNo: 2, status: 'completed', weightKg: 58, muacCm: 24.1, sbp: 132, dbp: 86, hb: { value: 11.2, unit: 'g/dL' }, nextVisit: W(4), provider: P_MUKUNZI }),
        vis({ date: D(0), contactNo: 4, status: 'in_lab', weightKg: 62, muacCm: 24.0, sbp: 148, dbp: 96, proteinuria: true, nextVisit: F(7), provider: P_MUKUNZI }),
      ],
    },
    {
      id: 'ANC-2026-0201', name: 'Ingabire Josiane', dob: '1991-07-25', phone: '0788 550 913',
      nid: '1199170045002233', insurance: 'Mutuelle (CBHI)', facility: KINYINYA,
      location: loc('Kinyinya', 'Gacuriro', 'Umucyo'),
      pregnancy: { gravida: 3, para: 2, lmp: W(24), edd: null, registrationDate: W(15) },
      visits: [
        vis({ date: W(8), contactNo: 2, status: 'completed', weightKg: 55, muacCm: 22.9, sbp: 118, dbp: 76, hb: { value: 9.4, unit: 'g/dL' }, nextVisit: W(2), provider: P_HABIMANA }),
        vis({ date: D(0), contactNo: 3, status: 'results', weightKg: 55.5, muacCm: 22.7, sbp: 121, dbp: 78, hb: { value: 6.5, unit: 'g/dL' }, dangerSigns: ['Pallor', 'Fatigue'], nextVisit: F(7), provider: P_HABIMANA }),
      ],
    },
    {
      id: 'ANC-2026-0215', name: 'Umutoni Grace', dob: '1996-01-30', phone: '0733 402 178',
      nid: '1199670033120078', insurance: 'Mutuelle (CBHI)', facility: REMERA,
      location: loc('Remera', 'Nyabisindu', 'Amahoro'),
      pregnancy: { gravida: 2, para: 0, lmp: W(26), edd: null, registrationDate: W(18) },
      visits: [
        vis({ date: D(0), contactNo: 3, status: 'arrived', weightKg: 66, muacCm: 26.1, sbp: 117, dbp: 74, hb: { value: 108, unit: 'g/L' }, nextVisit: F(28), facility: REMERA, provider: P_KAYITESI }),
      ],
    },
    {
      id: 'ANC-2026-0231', name: 'Mukandayisenga Beatha', dob: '1989-05-17', phone: '0788 209 445',
      nid: '1198970012098871', insurance: 'Private', facility: KINYINYA,
      location: loc('Kinyinya', 'Murama', 'Kabuye'),
      pregnancy: { gravida: 4, para: 3, lmp: W(12), edd: null, registrationDate: D(2) },
      visits: [
        vis({ date: D(0), contactNo: 1, status: 'booked', weightKg: 70, muacCm: 27.3, sbp: 124, dbp: 80, glucose: { value: 5.8, unit: 'mmol/L', type: 'fasting' }, nextVisit: F(28) }),
      ],
    },
    {
      id: 'ANC-2026-0119', name: 'Niyonsaba Chantal', dob: '1997-09-08', phone: '0722 664 380',
      nid: '1199770056430092', insurance: 'Mutuelle (CBHI)', facility: KINYINYA,
      location: loc('Kinyinya', 'Kagugu', 'Urumuri'),
      pregnancy: { gravida: 2, para: 1, lmp: W(38), edd: null, registrationDate: W(30) },
      visits: [
        vis({ date: W(6), contactNo: 5, status: 'completed', weightKg: 57, muacCm: 21.2, sbp: 119, dbp: 77, hb: { value: 10.4, unit: 'g/dL' }, nextVisit: D(0), provider: P_MUKUNZI }),
        vis({ date: D(0), contactNo: 6, status: 'booked', weightKg: 57.6, muacCm: 20.5, sbp: 122, dbp: 80, nextVisit: F(7), provider: P_MUKUNZI }),
      ],
    },
    {
      id: 'ANC-2026-0240', name: 'Mukeshimana Alice', dob: '2002-12-19', phone: '0788 771 350',
      nid: '1200270091200455', insurance: 'Mutuelle (CBHI)', facility: KINYINYA,
      location: loc('Kinyinya', 'Gacuriro', 'Ubumwe'),
      pregnancy: { gravida: 1, para: 0, lmp: W(9), edd: null, registrationDate: D(1) },
      visits: [
        vis({ date: D(0), contactNo: 1, status: 'completed', weightKg: 54, muacCm: 24.8, sbp: 108, dbp: 70, hb: { value: 12.6, unit: 'g/dL' }, glucose: { value: 84, unit: 'mg/dL', type: 'fasting' }, nextVisit: F(28) }),
      ],
    },
    {
      id: 'ANC-2026-0177', name: 'Uwimana Solange', dob: '1992-04-04', phone: '0733 118 926',
      nid: '1199270071010102', insurance: 'RSSB', facility: REMERA,
      location: loc('Remera', 'Rukiri I', 'Ruturusu'),
      pregnancy: { gravida: 3, para: 1, lmp: W(20), edd: null, registrationDate: W(13) },
      visits: [
        vis({ date: W(7), contactNo: 2, status: 'completed', weightKg: 72, muacCm: 27.9, sbp: 126, dbp: 82, glucose: { value: 96, unit: 'mg/dL', type: 'fasting' }, nextVisit: D(0), facility: REMERA, provider: P_KAYITESI }),
        vis({ date: D(0), contactNo: 3, status: 'arrived', weightKg: 74, muacCm: 28.0, sbp: 130, dbp: 84, glucose: { value: 132, unit: 'mg/dL', type: 'fasting' }, nextVisit: F(14), facility: REMERA, provider: P_KAYITESI }),
      ],
    },
    {
      id: 'ANC-2026-0098', name: 'Nyirahabimana Espérance', dob: '1987-08-21', phone: '0788 335 062',
      nid: '1198770023340987', insurance: 'Mutuelle (CBHI)', facility: KINYINYA,
      location: loc('Kinyinya', 'Murama', 'Gasharu'),
      pregnancy: { gravida: 5, para: 4, lmp: W(33), edd: null, registrationDate: W(25) },
      visits: [
        vis({ date: D(0), contactNo: 5, status: 'booked', weightKg: 59, muacCm: 22.4, sbp: 125, dbp: 81, hb: { value: 10.8, unit: 'g/dL' }, nextVisit: F(14), provider: P_HABIMANA }),
      ],
    },
    {
      id: 'ANC-2026-0255', name: 'Mukarugwiza Devota', dob: '1995-06-11', phone: '0722 447 291',
      nid: '1199570034550340', insurance: 'Mutuelle (CBHI)', facility: KACYIRU,
      location: loc('Kacyiru', 'Kamatamu', 'Kangondo'),
      pregnancy: { gravida: 2, para: 1, lmp: W(16), edd: null, registrationDate: W(8) },
      visits: [
        vis({ date: D(0), contactNo: 2, status: 'in_lab', weightKg: 63, muacCm: 25.6, sbp: 114, dbp: 72, facility: KACYIRU, provider: P_MUKUNZI, nextVisit: F(28) }),
      ],
    },

    /* ============ IN CARE, NOT TODAY (HMIS months + dedup demo) ============ */
    {
      id: 'ANC-2026-0161', name: 'Ikirezi Sandrine', dob: '1998-02-14', phone: '0788 902 210',
      nid: '1199870065008812', insurance: 'RSSB', facility: KINYINYA,
      location: loc('Kinyinya', 'Kagugu', 'Nyagatovu'),
      pregnancy: { gravida: 1, para: 0, lmp: W(22), edd: null, registrationDate: W(14) },
      visits: [ // two visits in the SAME month → dedup demo (counts once)
        vis({ date: D(9), contactNo: 3, status: 'completed', weightKg: 60, muacCm: 24.9, sbp: 110, dbp: 70, hb: { value: 11.6, unit: 'g/dL' }, nextVisit: F(20) }),
        vis({ date: D(3), contactNo: 4, status: 'completed', weightKg: 60.4, muacCm: 24.9, sbp: 112, dbp: 71, nextVisit: F(25) }),
      ],
    },
    {
      id: 'ANC-2026-0133', name: 'Uwera Peace', dob: '1993-10-29', phone: '0733 587 114',
      nid: '1199370044120963', insurance: 'Mutuelle (CBHI)', facility: REMERA,
      location: loc('Remera', 'Nyarutarama', 'Kibiraro'),
      pregnancy: { gravida: 2, para: 1, lmp: W(28), edd: null, registrationDate: W(20) },
      visits: [
        vis({ date: D(41), contactNo: 2, status: 'completed', weightKg: 65, muacCm: 26.0, sbp: 121, dbp: 78, hb: { value: 10.2, unit: 'g/dL' }, nextVisit: D(11), facility: REMERA, provider: P_KAYITESI }),
        vis({ date: D(11), contactNo: 3, status: 'completed', weightKg: 66, muacCm: 26.2, sbp: 124, dbp: 80, nextVisit: F(17), facility: REMERA, provider: P_KAYITESI }),
      ],
    },
    {
      id: 'ANC-2026-0104', name: 'Mutesi Angélique', dob: '2000-03-03', phone: '0788 226 733',
      nid: '1200070012230046', insurance: 'Mutuelle (CBHI)', facility: KINYINYA,
      location: loc('Kinyinya', 'Gacuriro', 'Umucyo'),
      pregnancy: { gravida: 1, para: 0, lmp: W(11, 3), edd: null, registrationDate: D(38) },
      visits: [
        vis({ date: D(38), contactNo: 1, status: 'completed', weightKg: 52, muacCm: 23.4, sbp: 106, dbp: 68, hb: { value: 11.8, unit: 'g/dL' }, glucose: { value: 88, unit: 'mg/dL', type: 'fasting' }, nextVisit: F(4) }),
      ],
    },
    {
      id: 'ANC-2026-0088', name: 'Kamikazi Joyeuse', dob: '1990-12-01', phone: '0722 309 858',
      nid: '1199070089001127', insurance: 'RSSB', facility: KACYIRU,
      location: loc('Kacyiru', 'Kibaza', 'Juru'),
      pregnancy: { gravida: 3, para: 2, lmp: W(19), edd: null, registrationDate: D(72) },
      visits: [
        vis({ date: D(72), contactNo: 1, status: 'completed', weightKg: 68, muacCm: 26.7, sbp: 137, dbp: 88, hb: { value: 12.1, unit: 'g/dL' }, nextVisit: D(37), facility: KACYIRU, provider: P_MUKUNZI }),
        vis({ date: D(37), contactNo: 2, status: 'completed', weightKg: 69, muacCm: 26.8, sbp: 143, dbp: 91, nextVisit: D(6), facility: KACYIRU, provider: P_MUKUNZI }),
        vis({ date: D(6), contactNo: 3, status: 'completed', weightKg: 70, muacCm: 26.8, sbp: 146, dbp: 94, nextVisit: F(22), facility: KACYIRU, provider: P_MUKUNZI }),
      ],
    },
    {
      id: 'ANC-2026-0079', name: 'Ishimwe Clarisse', dob: '1999-07-07', phone: '0788 664 209',
      nid: '1199970023410058', insurance: 'Mutuelle (CBHI)', facility: KINYINYA,
      location: loc('Kinyinya', 'Murama', 'Kabuye'),
      pregnancy: { gravida: 2, para: 1, lmp: W(35), edd: null, registrationDate: D(80) },
      visits: [
        vis({ date: D(80), contactNo: 3, status: 'completed', weightKg: 61, muacCm: 24.2, sbp: 115, dbp: 74, hb: { value: 9.1, unit: 'g/dL' }, nextVisit: D(45) }),
        vis({ date: D(45), contactNo: 4, status: 'completed', weightKg: 62, muacCm: 24.3, sbp: 118, dbp: 76, hb: { value: 9.8, unit: 'g/dL' }, nextVisit: D(13) }),
        vis({ date: D(13), contactNo: 5, status: 'completed', weightKg: 63, muacCm: 24.3, sbp: 120, dbp: 78, hb: { value: 10.6, unit: 'g/dL' }, nextVisit: F(15) }),
      ],
    },
    {
      id: 'ANC-2026-0250', name: 'Abatoni Laetitia', dob: '2003-05-25', phone: '0733 921 480',
      nid: '1200370078120031', insurance: 'Mutuelle (CBHI)', facility: REMERA,
      location: loc('Remera', 'Rukiri II', 'Isangano'),
      pregnancy: { gravida: 1, para: 0, lmp: W(7, 2), edd: null, registrationDate: D(5) },
      visits: [
        vis({ date: D(5), contactNo: 1, status: 'completed', weightKg: 50, muacCm: 23.1, sbp: 102, dbp: 66, hb: { value: 12.9, unit: 'g/dL' }, glucose: { value: 4.6, unit: 'mmol/L', type: 'fasting' }, nextVisit: F(23), facility: REMERA, provider: P_KAYITESI }),
      ],
    },
    {
      id: 'ANC-2026-0071', name: 'Dusabe Marie-Louise', dob: '1988-11-16', phone: '0788 470 553',
      nid: '1198870034890064', insurance: 'Mutuelle (CBHI)', facility: KINYINYA,
      location: loc('Kinyinya', 'Kagugu', 'Urumuri'),
      pregnancy: { gravida: 4, para: 2, lmp: W(29), edd: null, registrationDate: D(75) },
      visits: [
        vis({ date: D(75), contactNo: 2, status: 'completed', weightKg: 71, muacCm: 27.0, sbp: 128, dbp: 85, hb: { value: 11.0, unit: 'g/dL' }, nextVisit: D(40), provider: P_HABIMANA }),
        vis({ date: D(40), contactNo: 3, status: 'completed', weightKg: 73, muacCm: 27.1, sbp: 152, dbp: 98, nextVisit: D(8), provider: P_HABIMANA }),
        vis({ date: D(8), contactNo: 4, status: 'completed', weightKg: 74, muacCm: 27.1, sbp: 157, dbp: 102, proteinuria: true, nextVisit: F(6), provider: P_HABIMANA }),
      ],
    },
    {
      id: 'ANC-2026-0222', name: 'Giramata Ornella', dob: '2001-01-09', phone: '0722 785 001',
      nid: '1200170011290075', insurance: 'RSSB', facility: KACYIRU,
      location: loc('Kacyiru', 'Kamatamu', 'Gasabo'),
      pregnancy: { gravida: 1, para: 0, lmp: W(13, 1), edd: null, registrationDate: D(34) },
      visits: [
        vis({ date: D(34), contactNo: 1, status: 'completed', weightKg: 56, muacCm: 24.4, sbp: 111, dbp: 73, hb: { value: 12.2, unit: 'g/dL' }, nextVisit: F(9), facility: KACYIRU, provider: P_MUKUNZI }),
      ],
    },

    /* ============ DIRTY RECORDS (Data Quality demo) ============ */
    { // DQ-01: no LMP, no EDD
      id: 'ANC-2026-0260', name: 'Mukanoheri Jeannette', dob: '1994-09-13', phone: '0788 132 674',
      nid: '1199470056011209', insurance: 'Mutuelle (CBHI)', facility: KINYINYA,
      location: loc('Kinyinya', 'Gacuriro', 'Ubumwe'),
      pregnancy: { gravida: 2, para: 1, lmp: null, edd: null, registrationDate: D(15) },
      visits: [
        vis({ date: D(15), contactNo: 1, status: 'completed', weightKg: 62, muacCm: 25.1, sbp: 116, dbp: 75, hb: { value: 11.5, unit: 'g/dL' }, nextVisit: F(13) }),
      ],
    },
    { // DQ-02: future LMP
      id: 'ANC-2026-0263', name: 'Akaliza Ruth', dob: '1997-02-23', phone: '0733 660 918',
      nid: '1199770090230017', insurance: 'Private', facility: REMERA,
      location: loc('Remera', 'Nyabisindu', 'Amahoro'),
      pregnancy: { gravida: 1, para: 0, lmp: F(10), edd: null, registrationDate: D(4) },
      visits: [
        vis({ date: D(4), contactNo: 1, status: 'completed', weightKg: 57, muacCm: 24.6, sbp: 109, dbp: 71, facility: REMERA, provider: P_KAYITESI, nextVisit: F(24) }),
      ],
    },
    { // DQ-03: GA > 43w (stale record) + DQ-07: impossible BP typo
      id: 'ANC-2026-0012', name: 'Nyiramana Godelive', dob: '1986-06-06', phone: '0788 512 300',
      nid: '1198670012098823', insurance: 'Mutuelle (CBHI)', facility: KINYINYA,
      location: loc('Kinyinya', 'Murama', 'Gasharu'),
      pregnancy: { gravida: 6, para: 5, lmp: W(46), edd: null, registrationDate: W(38) },
      visits: [
        vis({ date: D(64), contactNo: 6, status: 'completed', weightKg: 66, muacCm: 25.9, sbp: 300, dbp: 85, hb: { value: 11.1, unit: 'g/dL' }, nextVisit: D(30), provider: P_HABIMANA }),
      ],
    },
    { // DQ-04: EDD inconsistent with LMP
      id: 'ANC-2026-0267', name: 'Uwamahoro Joséphine', dob: '1992-08-30', phone: '0722 941 552',
      nid: '1199270067340091', insurance: 'Mutuelle (CBHI)', facility: KACYIRU,
      location: loc('Kacyiru', 'Kibaza', 'Juru'),
      pregnancy: { gravida: 3, para: 2, lmp: W(18), edd: F(200), registrationDate: D(20) },
      visits: [
        vis({ date: D(20), contactNo: 1, status: 'completed', weightKg: 64, muacCm: 25.3, sbp: 119, dbp: 77, facility: KACYIRU, provider: P_MUKUNZI, nextVisit: F(8) }),
      ],
    },
    { // DQ-05: implausible Hb + DQ-08: implausible MUAC + DQ-11: no provider
      id: 'ANC-2026-0271', name: 'Mukashema Florence', dob: '1995-04-18', phone: '0788 083 419',
      nid: '1199570023890036', insurance: 'Mutuelle (CBHI)', facility: REMERA,
      location: loc('Remera', 'Rukiri I', 'Ruturusu'),
      pregnancy: { gravida: 2, para: 1, lmp: W(21), edd: null, registrationDate: D(30) },
      visits: [
        vis({ date: D(30), contactNo: 1, status: 'completed', weightKg: 60, muacCm: 52, sbp: 120, dbp: 78, hb: { value: 2.1, unit: 'g/dL' }, provider: null, facility: REMERA, nextVisit: F(1) }),
      ],
    },
    { // DQ-09: visit before registration · DQ-10: raw/uncleaned location
      id: 'ANC-2026-0274', name: 'Nikuze Vestine', dob: '1998-10-05', phone: '0733 274 860',
      nid: '1199870045670023', insurance: 'Mutuelle (CBHI)', facility: KINYINYA,
      location: { province: 'Kigali City', district: 'Gasabo', sector: 'Kinyinya', cell: null, village: null, raw: 'kwa nyirabukara hafi ya market', cleaned: false },
      pregnancy: { gravida: 1, para: 0, lmp: W(15), edd: null, registrationDate: D(10) },
      visits: [
        vis({ date: D(18), contactNo: 1, status: 'completed', weightKg: 58, muacCm: 24.0, sbp: 113, dbp: 74, hb: { value: 12.0, unit: 'g/dL' }, nextVisit: F(10) }),
      ],
    },
    { // DQ-12: duplicate of ANC-2026-0201 (same name + DOB, different ID)
      id: 'ANC-2026-0299', name: 'Ingabire Josiane', dob: '1991-07-25', phone: '0788 550 913',
      nid: '1199170045002233', insurance: 'Mutuelle (CBHI)', facility: REMERA,
      location: loc('Remera', 'Nyarutarama', 'Kibiraro'),
      pregnancy: { gravida: 3, para: 2, lmp: W(24, 2), edd: null, registrationDate: D(12) },
      visits: [
        vis({ date: D(12), contactNo: 1, status: 'completed', weightKg: 55, muacCm: 22.8, sbp: 119, dbp: 76, facility: REMERA, provider: P_KAYITESI, nextVisit: F(16) }),
      ],
    },
  ];

  /* ---- Synthetic delivery cohort ----
     Guarantees a realistic 1-3 expected deliveries per day over the next 90
     days (busy urban HC network). Seeded PRNG keeps values stable per load. */
  const rnd = (() => { let s = 20260713; return () => (s = (s * 1664525 + 1013904223) % 4294967296) / 4294967296; })();
  const FIRSTS = ['Uwineza', 'Mukamana', 'Ingabire', 'Uwase', 'Mukandori', 'Nyiraneza', 'Umuhoza', 'Mukagatare', 'Uwera', 'Niyigena', 'Mukashyaka', 'Uwamariya', 'Nyirahabineza', 'Mukantwari', 'Ishimwe', 'Umutesi', 'Uwizeye', 'Mukarurangwa', 'Niyonagira', 'Uwitonze', 'Mukamugema', 'Nyiransabimana', 'Umulisa', 'Mukarutesi', 'Uwamahirwe', 'Nikuzwe', 'Mukarukundo', 'Uwihanganye', 'Nyirabagenzi', 'Mutuyimana'];
  const SECONDS = ['Claudette', 'Dorcas', 'Josée', 'Gaudence', 'Berthilde', 'Christine', 'Anitha', 'Seraphine', 'Delphine', 'Sarah', 'Pascasie', 'Ange', 'Joy', 'Callixte', 'Liliane', 'Odette', 'Vanessa', 'Faustine', 'Rebecca', 'Jacqueline', 'Innocente', 'Adeline', 'Belyse', 'Esther', 'Olive', 'Divine', 'Sifa', 'Gloria', 'Honorine', 'Providence'];
  const FACS = [KINYINYA];
  const PROVS = [P_UWERA, P_HABIMANA, P_MUKUNZI, P_KAYITESI];
  const LOCPOOL = [
    ['Kinyinya', 'Murama', 'Gasharu'], ['Kinyinya', 'Kagugu', 'Nyagatovu'], ['Kinyinya', 'Gacuriro', 'Umucyo'],
    ['Remera', 'Nyabisindu', 'Amahoro'], ['Remera', 'Rukiri I', 'Ruturusu'], ['Remera', 'Nyarutarama', 'Kibiraro'],
    ['Kacyiru', 'Kamatamu', 'Kangondo'], ['Kacyiru', 'Kibaza', 'Juru'],
  ];
  let seq = 300;
  for (let k = 0; k <= 90; k++) {          // k = days until EDD
    const nDel = 1 + Math.floor(rnd() * 3); // 1-3 expected deliveries that day
    for (let j = 0; j < nDel; j++) {
      const i = seq - 300;
      const name = FIRSTS[i % FIRSTS.length] + ' ' + SECONDS[Math.floor(i / FIRSTS.length + k) % SECONDS.length];
      const lmpDaysAgo = 280 - k;           // EDD = LMP + 280d = today + k
      const fac = FACS[Math.floor(rnd() * FACS.length)];
      const prov = PROVS[Math.floor(rnd() * PROVS.length)];
      const lp = LOCPOOL[Math.floor(rnd() * LOCPOOL.length)];
      const yob = 1988 + Math.floor(rnd() * 16);
      const dob = `${yob}-${String(1 + Math.floor(rnd() * 12)).padStart(2, '0')}-${String(1 + Math.floor(rnd() * 28)).padStart(2, '0')}`;
      // risk mix: ~78% normal · ~14% moderate · ~8% high
      const roll = rnd();
      let sbp = 100 + Math.floor(rnd() * 30), dbp = 62 + Math.floor(rnd() * 20);
      let hbVal = 10.6 + rnd() * 3, muac = 23.2 + rnd() * 5, prot = false;
      if (roll > 0.92) {
        const pick = rnd();
        if (pick < 0.34) { sbp = 160 + Math.floor(rnd() * 18); dbp = 105 + Math.floor(rnd() * 12); }
        else if (pick < 0.6) { hbVal = 5.8 + rnd() * 1.1; }
        else if (pick < 0.8) { sbp = 142 + Math.floor(rnd() * 12); dbp = 92 + Math.floor(rnd() * 8); prot = true; }
        else { muac = 19.4 + rnd() * 1.4; }
      } else if (roll > 0.78) {
        const pick = rnd();
        if (pick < 0.4) { hbVal = 7.4 + rnd() * 2.4; }
        else if (pick < 0.7) { sbp = 141 + Math.floor(rnd() * 12); dbp = 90 + Math.floor(rnd() * 8); }
        else { muac = 21.2 + rnd() * 1.6; }
      }
      const vDaysAgo = 2 + Math.floor(rnd() * 24);
      const contact = 4 + Math.floor(rnd() * 4);
      const visits = [vis({
        date: D(vDaysAgo), contactNo: contact, status: 'completed',
        weightKg: Math.round((54 + rnd() * 22) * 10) / 10, muacCm: Math.round(muac * 10) / 10,
        sbp, dbp, hb: { value: Math.round(hbVal * 10) / 10, unit: 'g/dL' },
        glucose: rnd() < 0.35 ? { value: 78 + Math.floor(rnd() * 12), unit: 'mg/dL', type: 'fasting' } : undefined,
        proteinuria: prot, nextVisit: F(3 + Math.floor(rnd() * 12)), facility: fac, provider: prov,
      })];
      if (rnd() < 0.5) visits.unshift(vis({
        date: D(vDaysAgo + 28 + Math.floor(rnd() * 10)), contactNo: contact - 1, status: 'completed',
        weightKg: null, muacCm: Math.round((muac - 0.2) * 10) / 10, sbp: sbp - 4, dbp: dbp - 3,
        nextVisit: D(vDaysAgo), facility: fac, provider: prov,
      }));
      const g = 1 + Math.floor(rnd() * 5);
      patients.push({
        id: 'ANC-2026-' + String(seq).padStart(4, '0'), name, dob,
        phone: '07' + (rnd() < 0.5 ? '88' : '22') + ' ' + (100 + Math.floor(rnd() * 900)) + ' ' + (100 + Math.floor(rnd() * 900)),
        nid: '1' + yob + '70' + (10000000 + Math.floor(rnd() * 89999999)),
        insurance: rnd() < 0.8 ? 'Mutuelle (CBHI)' : 'RSSB', facility: fac,
        location: loc(lp[0], lp[1], lp[2]),
        pregnancy: {
          gravida: g, para: Math.floor(rnd() * g), lmp: D(lmpDaysAgo), edd: null,
          registrationDate: D(lmpDaysAgo - 63),
          screen: rnd() < 0.85 ? ['hiv', 'syphilis'] : (rnd() < 0.5 ? ['hiv'] : []),
        },
        visits,
      });
      seq++;
    }
  }

  /* ANC-profile screening done at 1st contact (HIV, syphilis/RPR).
     Missing entries are deliberate - they feed the lab-completion dashboard. */
  const screen = {
    'ANC-2026-0142': ['hiv', 'syphilis'], 'ANC-2026-0186': ['hiv', 'syphilis'],
    'ANC-2026-0201': ['hiv', 'syphilis'], 'ANC-2026-0215': ['hiv', 'syphilis'],
    'ANC-2026-0231': ['hiv'],             'ANC-2026-0119': ['hiv', 'syphilis'],
    'ANC-2026-0240': ['hiv', 'syphilis'], 'ANC-2026-0177': ['hiv', 'syphilis'],
    'ANC-2026-0098': ['hiv', 'syphilis'], 'ANC-2026-0255': ['hiv'],
    'ANC-2026-0161': ['hiv', 'syphilis'], 'ANC-2026-0133': ['hiv', 'syphilis'],
    'ANC-2026-0104': ['hiv', 'syphilis'], 'ANC-2026-0088': ['hiv', 'syphilis'],
    'ANC-2026-0079': ['hiv', 'syphilis'], 'ANC-2026-0250': ['hiv', 'syphilis'],
    'ANC-2026-0071': ['hiv', 'syphilis'], 'ANC-2026-0222': ['hiv', 'syphilis'],
    'ANC-2026-0260': [],                  'ANC-2026-0263': ['hiv'],
    'ANC-2026-0012': ['hiv', 'syphilis'], 'ANC-2026-0267': ['hiv'],
    'ANC-2026-0271': [],                  'ANC-2026-0274': ['hiv'],
    'ANC-2026-0299': [],
  };
  patients.forEach((p) => { p.pregnancy.screen = screen[p.id] || p.pregnancy.screen || []; });

  /* Partner / emergency contact — deterministic assignment; ~10% not recorded */
  const PFIRST = ['Jean', 'Emmanuel', 'Eric', 'Claude', 'Patrick', 'Innocent', 'Theoneste', 'Fidele', 'Jean-Bosco', 'Olivier', 'Didier', 'Celestin', 'Emile', 'Vincent', 'Pascal', 'Gilbert', 'Thierry', 'Samuel', 'Aimable', 'Faustin'];
  const PLAST = ['Niyonzima', 'Habimana', 'Nsengimana', 'Uwimana', 'Mugisha', 'Ndayisaba', 'Bizimana', 'Hakizimana', 'Nkurunziza', 'Munyaneza', 'Rukundo', 'Twagirayezu', 'Nshimiyimana', 'Karangwa', 'Mutabazi'];
  const prnd = (() => { let s = 987654321; return () => (s = (s * 1664525 + 1013904223) % 4294967296) / 4294967296; })();
  patients.forEach((p) => {
    if (prnd() < 0.1) { p.partner = null; return; }
    p.partner = {
      name: PFIRST[Math.floor(prnd() * PFIRST.length)] + ' ' + PLAST[Math.floor(prnd() * PLAST.length)],
      phone: '07' + (prnd() < 0.5 ? '88' : '22') + ' ' + (100 + Math.floor(prnd() * 900)) + ' ' + (100 + Math.floor(prnd() * 900)),
    };
  });


  /* ===========================================================================
     ANC service-delivery records — the fields the HMIS monthly report needs.
     Every element of HMIS section XII is derived from these dated records, so
     the report is computed end-to-end from the register (no manual entry).
     Deterministic PRNG → the same numbers on every load.
     Backend note: each block below maps to one table (anc_tt_doses,
     anc_supplements, anc_screening, anc_hbv, anc_deliveries, anc_visit_partner).
     ======================================================================== */
  const srnd = (() => { let s = 20260812; return () => (s = (s * 1664525 + 1013904223) % 4294967296) / 4294967296; })();
  const pick = (a) => a[Math.floor(srnd() * a.length)];
  const shift = (isoStr, days) => iso(new Date(new Date(isoStr + 'T00:00:00').getTime() + days * 86400000));

  patients.forEach((p) => {
    const preg = p.pregnancy;
    const vs = [...p.visits].sort((a, b) => a.date.localeCompare(b.date));
    const first = vs.find((v) => v.contactNo === 1) || vs[0];
    const last = vs[vs.length - 1];
    const gaNow = ANCLogic.gestationalAge(preg, iso(new Date()));
    const gaWeeks = gaNow && !gaNow.invalid ? gaNow.weeks : null;

    /* --- obstetric history --- */
    preg.previousScar = preg.para > 0 && srnd() < 0.14;
    // referred to hospital at the last ANC contact when scarred and in the 3rd trimester
    preg.scarReferral = (preg.previousScar && gaWeeks != null && gaWeeks >= 28 && srnd() < 0.75)
      ? last.date : null;
    p.disability = srnd() < 0.035;

    /* --- tetanus toxoid (TT / VAT) --- */
    preg.ttDoses = [];
    if (srnd() < 0.88) {
      preg.ttDoses.push({ no: 1, date: first.date });
      const v2 = vs.find((v) => v.date > first.date);
      if (v2 && srnd() < 0.72) {
        preg.ttDoses.push({ no: 2, date: v2.date });
        const v3 = vs.find((v) => v.date > v2.date);
        if (v3 && srnd() < 0.35) preg.ttDoses.push({ no: 3, date: v3.date });
      }
    }
    // "fully vaccinated" = 2+ doses this pregnancy; dated at the last dose given
    preg.ttComplete = preg.ttDoses.length >= 2 ? preg.ttDoses[preg.ttDoses.length - 1].date : null;

    /* --- supplements & commodities --- */
    // 90 iron/folic-acid tablets are completed ~3 contacts after the first
    const ifaVisit = vs[Math.min(2, vs.length - 1)];
    preg.ifaFullCourse = (srnd() < 0.62 && ifaVisit) ? ifaVisit.date : null;
    preg.mmsGiven = srnd() < 0.34 ? first.date : null;
    preg.itnGiven = srnd() < 0.71 ? first.date : null;

    /* --- screening & imaging (dated results) --- */
    const scr = preg.screen || [];
    preg.hivTest = scr.includes('hiv') ? { date: first.date, positive: srnd() < 0.021 } : null;
    preg.syphilisTest = scr.includes('syphilis') ? { date: first.date, positive: srnd() < 0.026 } : null;
    preg.ultrasound = srnd() < 0.46 ? (vs[Math.min(1, vs.length - 1)] || first).date : null;

    /* --- hepatitis B cascade --- */
    if (srnd() < 0.74) {
      const hb = { screenDate: first.date, positive: srnd() < 0.04 };
      if (hb.positive) {
        if (srnd() < 0.8) {
          hb.vlTestDate = shift(first.date, 7);
          hb.vlDetectable = srnd() < 0.55;
          if (hb.vlDetectable) {
            hb.eligible = srnd() < 0.7;
            if (hb.eligible && srnd() < 0.75) hb.treatStartDate = shift(first.date, 14);
          }
        }
      }
      preg.hbv = hb;
    } else {
      preg.hbv = null;
    }

    /* --- delivery outcome (recorded once the EDD has passed) --- */
    preg.delivery = null;
    if (gaWeeks != null && gaWeeks >= 40 && srnd() < 0.8) {
      const dDate = shift(iso(new Date()), -Math.floor(srnd() * 21));
      preg.delivery = {
        date: dDate,
        place: pick(['Facility', 'Facility', 'Facility', 'Hospital', 'Home']),
        infant: {
          hbvExposed: !!(preg.hbv && preg.hbv.positive),
          hbvVaccinated24h: !!(preg.hbv && preg.hbv.positive) ? srnd() < 0.82 : null,
        },
      };
    }

    /* --- partner attendance, recorded per contact --- */
    vs.forEach((v) => { v.partnerPresent = !!p.partner && srnd() < (v.contactNo === 1 ? 0.42 : 0.24); });
  });

  return { patients, facility: KINYINYA, facilities: [KINYINYA] };
})();
