import { useState, useEffect, useMemo } from 'react';
import axiosClient, { apiRoute } from '../api/axiosClient.js';
import { 
  TableProperties, 
  Search, 
  Download, 
  Calendar, 
  FileSpreadsheet,
  Activity,
  HeartPulse,
  Scissors,
  ShieldCheck,
  Pill,
  Users,
  FlaskConical,
  ClipboardList
} from 'lucide-react';

const serviceRegisters = [
  { key: 'client-registration', label: 'Client Registration (HIV Clinic)', icon: Users, subtitle: 'Registre d&apos;enregistrement des clients au programme VIH / Client clinic intake and enrollment register.' },
  { key: 'hiv-testing', label: 'HIV Testing Services', icon: FlaskConical, subtitle: 'Registre national de dépistage et conseil VIH (HTS) / Voluntary counseling, rapid test, and confirmatory testing register.' },
  { key: 'hiv-enrollment', label: 'HIV Enrollment', icon: Users, subtitle: 'Registre d&apos;enrôlement initial des patients sous TAR / Active patient baseline clinical staging and intake register.' },
  { key: 'art-initiation', label: 'ART Initiation', icon: ClipboardList, subtitle: 'Registre d&apos;initiation du traitement ARV avec bilan rénal / Anti-retroviral therapy initiation and Creatinine Clearance register.' },
  { key: 'hiv-followup', label: 'HIV Follow-up', icon: ClipboardList, subtitle: 'Registre des consultations de suivi clinique et thérapeutique / Monthly clinical follow-up, vitals, and adherence tracking.' },
  { key: 'pmtct', label: 'PMTCT HEI Registry', icon: HeartPulse, subtitle: 'Registre de prévention de la transmission mère-enfant (PTME) / HIV-Exposed Infants (HEI) monitoring and EID registry.' },
  { key: 'family-planning', label: 'Family Planning', icon: Users, subtitle: 'Registre des services de planification familiale (PF) / Contraceptive distribution and counsel register.' },
  { key: 'tb-screening', label: 'TB Screening', icon: Activity, subtitle: 'Registre de dépistage de la TB et traitement préventif (TPT) / Tuberculosis symptom screening and isoniazid prophylaxis.' },
  { key: 'prep-management', label: 'PrEP Management', icon: ShieldCheck, subtitle: 'Registre de prophylaxie pré-exposition (PrEP) / Pre-Exposure preventative therapy refills and lab monitoring.' },
  { key: 'pep-management', label: 'PEP Management', icon: Pill, subtitle: 'Registre de prophylaxie post-exposition (PPE) / Emergency 28-day post-exposure prophylaxis tracking.' },
  { key: 'discordant-couples', label: 'Discordant Couples', icon: Users, subtitle: 'Registre de gestion des couples sérodiscordants / Joint counsel and negative partner protection registry.' },
  { key: 'kpop-management', label: 'KPOP Management', icon: Users, subtitle: 'Registre de prévention pour les populations clés (KP) / Key populations behavioral intervention package register.' },
  { key: 'hiv-cbs', label: 'Case-Based Surveillance', icon: Activity, subtitle: 'Registre de surveillance épidémiologique axée sur les cas / Case-Based Surveillance index cases and notification logs.' }
];

export default function Registers({ clients = [] }) {
  const [selectedRegister, setSelectedRegister] = useState('client-registration');
  const [periodType, setPeriodType] = useState('month');
  const [selectedPeriod, setSelectedPeriod] = useState('');
  const [fromDate, setFromDate] = useState('');
  const [toDate, setToDate] = useState('');
  const [searchQuery, setSearchQuery] = useState('');
  const [records, setRecords] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  // 1. Automatically calculate date ranges when period changes
  useEffect(() => {
    const today = new Date();
    let start = new Date(today);
    let end = new Date(today);

    if (periodType === 'month') {
      start.setDate(1);
      end.setMonth(today.getMonth() + 1, 0);
    } else if (periodType === 'quarter') {
      const qStartMonth = Math.floor(today.getMonth() / 3) * 3;
      start.setMonth(qStartMonth, 1);
      end.setMonth(qStartMonth + 3, 0);
    } else if (periodType === 'year') {
      start.setMonth(0, 1);
      end.setMonth(11, 31);
    }

    setFromDate(start.toISOString().split('T')[0]);
    setToDate(end.toISOString().split('T')[0]);
  }, [periodType]);

  // 2. Fetch records from API based on selected register
  useEffect(() => {
    let active = true;
    async function fetchRecords() {
      setLoading(true);
      setError('');
      try {
        let fetched = [];
        if (selectedRegister === 'client-registration') {
          // Fetch clients list
          const response = await axiosClient.get('', apiRoute('clients'));
          fetched = response.clients || response || [];
        } else if (selectedRegister === 'art-initiation') {
          // Fetch from enrollments
          const response = await axiosClient.get('', apiRoute('enrollments'));
          fetched = response || [];
        } else if (selectedRegister === 'tb-screening') {
          // Concurrently fetch enrollments, adult follow-up, pediatric follow-up, exposed infant HEI and PMTCT data
          const [resEnroll, resAdult, resPed, resHei, resPmtct] = await Promise.all([
            axiosClient.get('', apiRoute('enrollments')).catch(() => []),
            axiosClient.get('', apiRoute('workflows', { type: 'adult-hiv-followup' })).catch(() => ({ records: [] })),
            axiosClient.get('', apiRoute('workflows', { type: 'pediatric-hiv-followup' })).catch(() => ({ records: [] })),
            axiosClient.get('', apiRoute('workflows', { type: 'exposed-infant-enrollment' })).catch(() => ({ records: [] })),
            axiosClient.get('', apiRoute('pmtct')).catch(() => ({ records: [] }))
          ]);

          const enrollments = resEnroll || [];
          const adultFollowups = resAdult.records || resAdult || [];
          const pedFollowups = resPed.records || resPed || [];
          const heiFollowups = resHei.records || resHei || [];
          const pmtctRecords = resPmtct.records || resPmtct || [];

          const synthesized = [];

          // 1. Process ART Initiation (Enrollments)
          enrollments.forEach(r => {
            if (r.tbStatus) {
              const isSuspect = r.tbStatus === 'TB Suspect' || r.tbStatus === 'Screen positive';
              synthesized.push({
                ...r,
                date: r.artStartDate || r.created_at || '',
                source: 'ART Initiation',
                data: {
                  cough: isSuspect ? 'Yes' : 'No',
                  fever: isSuspect ? 'Yes' : 'No',
                  weightLoss: isSuspect ? 'Yes' : 'No',
                  nightSweats: isSuspect ? 'Yes' : 'No',
                  screeningOutcome: r.tbStatus,
                  tptRegimen: r.tbStatus === 'Initiated on TPT' ? 'TPT Started' : '-'
                }
              });
            }
          });

          // Helper to check for symptoms in tbScreening array
          const checkSymptom = (list, kw) => {
            if (!Array.isArray(list)) return 'No';
            const found = list.find(s => s.symptom && s.symptom.toLowerCase().includes(kw.toLowerCase()));
            if (!found) return 'No';
            const present = String(found.present || '').toLowerCase();
            return (present.includes('yes') || present.includes('oui') || present === 'y') ? '⚠️ Yes' : 'No';
          };

          // 2. Process Adult HIV Follow-up
          adultFollowups.forEach(r => {
            const hasCough = checkSymptom(r.data?.tbScreening, 'cough') === '⚠️ Yes' || checkSymptom(r.data?.tbScreening, 'toux') === '⚠️ Yes';
            const hasFever = checkSymptom(r.data?.tbScreening, 'fever') === '⚠️ Yes' || checkSymptom(r.data?.tbScreening, 'fièvre') === '⚠️ Yes';
            const hasWeight = checkSymptom(r.data?.tbScreening, 'weight') === '⚠️ Yes' || checkSymptom(r.data?.tbScreening, 'poids') === '⚠️ Yes';
            const hasSweats = checkSymptom(r.data?.tbScreening, 'sweat') === '⚠️ Yes' || checkSymptom(r.data?.tbScreening, 'sueur') === '⚠️ Yes';

            const anySymptom = hasCough || hasFever || hasWeight || hasSweats;
            const outcome = r.data?.tbScreenResult || (anySymptom ? 'TB Suspect' : 'TB Ruled Out');

            synthesized.push({
              ...r,
              date: r.recordDate || '',
              source: 'HIV Follow-up (Adult)',
              data: {
                cough: hasCough ? '⚠️ Yes' : 'No',
                fever: hasFever ? '⚠️ Yes' : 'No',
                weightLoss: hasWeight ? '⚠️ Yes' : 'No',
                nightSweats: hasSweats ? '⚠️ Yes' : 'No',
                screeningOutcome: outcome,
                tptRegimen: r.data?.tptRegimen || '-'
              }
            });
          });

          // 3. Process Pediatric HIV Follow-up
          pedFollowups.forEach(r => {
            const hasCough = checkSymptom(r.data?.tbScreening, 'cough') === '⚠️ Yes' || checkSymptom(r.data?.tbScreening, 'toux') === '⚠️ Yes';
            const hasFever = checkSymptom(r.data?.tbScreening, 'fever') === '⚠️ Yes' || checkSymptom(r.data?.tbScreening, 'fièvre') === '⚠️ Yes';
            const hasWeight = checkSymptom(r.data?.tbScreening, 'weight') === '⚠️ Yes' || checkSymptom(r.data?.tbScreening, 'poids') === '⚠️ Yes';
            const hasSweats = checkSymptom(r.data?.tbScreening, 'sweat') === '⚠️ Yes' || checkSymptom(r.data?.tbScreening, 'sueur') === '⚠️ Yes';

            const anySymptom = hasCough || hasFever || hasWeight || hasSweats;
            const outcome = r.data?.tbScreenResult || (anySymptom ? 'TB Suspect' : 'TB Ruled Out');

            synthesized.push({
              ...r,
              date: r.recordDate || '',
              source: 'HIV Follow-up (Pediatric)',
              data: {
                cough: hasCough ? '⚠️ Yes' : 'No',
                fever: hasFever ? '⚠️ Yes' : 'No',
                weightLoss: hasWeight ? '⚠️ Yes' : 'No',
                nightSweats: hasSweats ? '⚠️ Yes' : 'No',
                screeningOutcome: outcome,
                tptRegimen: r.data?.tptRegimen || '-'
              }
            });
          });

          // 4. Process Exposed Infant HEI Follow-up (PMTCT Baby)
          heiFollowups.forEach(r => {
            const screenings = r.data?.medicalHistoryTbScreening || [];
            screenings.forEach(row => {
              if (row.visitDate) {
                const hasCough = row.cough && (row.cough.toLowerCase().includes('yes') || row.cough.toLowerCase().includes('oui'));
                synthesized.push({
                  ...r,
                  date: row.visitDate,
                  fullName: r.clientName || r.patientName || r.data?.infantName || '',
                  patientId: r.clientCode || r.patientId || r.data?.infantCode || '',
                  source: 'PMTCT (Exposed Infant)',
                  data: {
                    cough: hasCough ? '⚠️ Yes' : 'No',
                    fever: 'No',
                    weightLoss: 'No',
                    nightSweats: 'No',
                    screeningOutcome: hasCough ? 'TB Suspect' : 'TB Ruled Out',
                    tptRegimen: '-'
                  }
                });
              }
            });
          });

          // 5. Process Maternal PMTCT TB/TPT records (PMTCT Mother)
          pmtctRecords.forEach(r => {
            if (r.type === 'tb-tpt') {
              const symList = Array.isArray(r.tbSymptoms) ? r.tbSymptoms : (typeof r.tbSymptoms === 'string' ? r.tbSymptoms.split(',') : []);
              const hasCough = symList.some(s => s.toLowerCase().includes('cough') || s.toLowerCase().includes('toux'));
              const hasFever = symList.some(s => s.toLowerCase().includes('fever') || s.toLowerCase().includes('fièvre'));
              const hasWeight = symList.some(s => s.toLowerCase().includes('weight') || s.toLowerCase().includes('poids'));
              const hasSweats = symList.some(s => s.toLowerCase().includes('sweat') || s.toLowerCase().includes('sueur'));

              synthesized.push({
                ...r,
                date: r.recordDate || '',
                fullName: r.clientName || '',
                patientId: r.patientId || '',
                source: 'PMTCT (Mother)',
                data: {
                  cough: hasCough ? '⚠️ Yes' : 'No',
                  fever: hasFever ? '⚠️ Yes' : 'No',
                  weightLoss: hasWeight ? '⚠️ Yes' : 'No',
                  nightSweats: hasSweats ? '⚠️ Yes' : 'No',
                  screeningOutcome: r.tbScreeningResult || 'TB Ruled Out',
                  tptRegimen: r.tptStarted === 'Yes' || r.tptEligibility ? (r.tptEligibility || 'TPT Prescribed') : '-'
                }
              });
            }
          });

          fetched = synthesized;
        } else {
          // Fetch from generic workflows
          let typeParam = selectedRegister;
          if (selectedRegister === 'hiv-enrollment') {
            // Grouped adult/pediatric enrollment
            const resAdult = await axiosClient.get('', apiRoute('workflows', { type: 'adult-hiv-enrollment' }));
            const resPed = await axiosClient.get('', apiRoute('workflows', { type: 'pediatric-hiv-enrollment' }));
            fetched = [...(resAdult.records || resAdult || []), ...(resPed.records || resPed || [])];
          } else if (selectedRegister === 'hiv-followup') {
            // Grouped adult/pediatric follow-up
            const resAdult = await axiosClient.get('', apiRoute('workflows', { type: 'adult-hiv-followup' }));
            const resPed = await axiosClient.get('', apiRoute('workflows', { type: 'pediatric-hiv-followup' }));
            fetched = [...(resAdult.records || resAdult || []), ...(resPed.records || resPed || [])];
          } else if (selectedRegister === 'pmtct') {
            // Exposed Infant HEI follow-up
            const response = await axiosClient.get('', apiRoute('workflows', { type: 'exposed-infant-enrollment' }));
            fetched = response.records || response || [];
          } else {
            const response = await axiosClient.get('', apiRoute('workflows', { type: typeParam }));
            fetched = response.records || response || [];
          }
        }

        if (active) {
          // Normalize records structure
          const normalized = fetched.map(r => {
            const dateStr = r.recordDate || r.registrationDate || r.artStartDate || r.date || r.created_at || '';
            const cleanDate = dateStr.split(' ')[0] || '';
            return { ...r, parsedDate: cleanDate };
          });
          setRecords(normalized);
        }
      } catch (err) {
        if (active) setError('Erreur de chargement / Error loading register records.');
        console.error(err);
      } finally {
        if (active) setLoading(false);
      }
    }
    fetchRecords();
    return () => { active = false; };
  }, [selectedRegister]);

  // 3. Filter records locally by date range and search query
  const filteredRecords = useMemo(() => {
    return records.filter(r => {
      // Date Range Filter
      if (fromDate && r.parsedDate && r.parsedDate < fromDate) return false;
      if (toDate && r.parsedDate && r.parsedDate > toDate) return false;

      // Search Filter
      if (searchQuery) {
        const query = searchQuery.toLowerCase();
        const searchString = `${r.fullName || r.clientName || r.patientName || ''} ${r.patientId || r.code || r.clientId || r.id || ''} ${r.tracnet || ''} ${r.nationalId || r.nida || ''} ${r.upid || ''}`.toLowerCase();
        return searchString.includes(query);
      }

      return true;
    });
  }, [records, fromDate, toDate, searchQuery]);

  // 4. Export register table to CSV
  function exportCSV() {
    if (filteredRecords.length === 0) {
      alert('Aucune donnée à exporter / No records to export.');
      return;
    }

    const activeReg = serviceRegisters.find(r => r.key === selectedRegister);
    const headers = ['No.', ...getColumns(selectedRegister).map(c => c.label)];
    
    const rows = filteredRecords.map((r, idx) => {
      const rowCells = [
        idx + 1,
        ...getColumns(selectedRegister).map(c => {
          let val = '';
          if (c.key === 'client') {
            val = r.fullName || r.clientName || r.patientName || 'N/A';
          } else if (c.key === 'code') {
            val = r.patientId || r.code || r.clientId || r.id || '';
          } else if (c.key === 'date') {
            val = r.parsedDate || '';
          } else if (typeof c.extractor === 'function') {
            val = c.extractor(r);
          } else {
            val = r.data?.[c.key] || r[c.key] || '';
          }
          return val;
        })
      ];
      return rowCells.map(val => `"${String(val).replace(/"/g, '""')}"`);
    });

    const csvContent = "data:text/csv;charset=utf-8," 
      + [headers.join(','), ...rows.map(row => row.join(','))].join('\n');
    
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", `HIV_${activeReg.key}_Register_${fromDate}_to_${toDate}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  // 5. Define Custom Columns for all 14 registers based on guidelines reference
  function getColumns(key) {
    switch (key) {
      case 'client-registration':
        return [
          { key: 'date', label: 'Reg. Date / Date d&apos;enreg.' },
          { key: 'code', label: 'Patient ID / Code' },
          { key: 'client', label: 'Full Name / Nom Complet' },
          { key: 'nationalId', label: 'National ID / C.N.I.' },
          { key: 'sex', label: 'Gender / Sexe' },
          { key: 'age', label: 'Age (Yrs)' },
          { key: 'phone', label: 'Phone / Téléphone' },
          { key: 'district', label: 'District / District', extractor: (r) => r.district || r.residenceDistrict || 'Kinyinya' },
          { key: 'status', label: 'Status / Statut', extractor: (r) => r.status || 'Active' }
        ];
      case 'hiv-testing':
        return [
          { key: 'date', label: 'Test Date / Date Test' },
          { key: 'code', label: 'Patient ID / Code' },
          { key: 'client', label: 'Client Name / Patient' },
          { key: 'sex', label: 'Gender / Sexe', extractor: (r) => r.clientSex || r.sex || r.data?.sex || '-' },
          { key: 'age', label: 'Age (Yrs)', extractor: (r) => r.clientAge ?? r.age ?? r.data?.age ?? '-' },
          { key: 'entryPoint', label: 'Entry Point / Point d&apos;Entrée', extractor: (r) => r.data?.entryPoint || r.entryPoint || 'OPD' },
          { key: 'testReason', label: 'Test Reason / Motif', extractor: (r) => r.data?.testReason || '-' },
          { key: 'rapidTest1', label: 'Test 1 / T1', extractor: (r) => r.data?.t1Result || r.data?.determineResult || r.data?.rapidTest1 || '-' },
          { key: 'rapidTest2', label: 'Test 2 / T2', extractor: (r) => r.data?.t2Result || r.data?.firstResponseResult || r.data?.rapidTest2 || '-' },
          { key: 'confirmatory', label: 'Test 3 / T3', extractor: (r) => r.data?.t3Result || r.data?.sdBiolineResult || r.data?.confirmatory || '-' },
          { key: 'finalResult', label: 'Final Outcome / Résultat', extractor: (r) => r.data?.finalResult || '-' },
          { key: 'resultDate', label: 'Result Date / Date Résultat', extractor: (r) => r.data?.resultDate || '-' },
          { key: 'labTests', label: 'Lab Exams / Examens', extractor: (r) => {
            const tests = Array.isArray(r.data?.labTests) ? r.data.labTests : [];
            return tests.map((test) => [test.labTestName || test.labTest, test.clinicalInformation].filter(Boolean).join(': ')).filter(Boolean).join(' | ') || '-';
          } },
          { key: 'counsellor', label: 'Counsellor / Conseiller', extractor: (r) => r.data?.counsellor || '-' },
          { key: 'notes', label: 'Notes / Observations', extractor: (r) => r.data?.notes || '-' }
        ];
      case 'hiv-enrollment':
        return [
          { key: 'date', label: 'Enroll. Date / Date d&apos;Enr.' },
          { key: 'code', label: 'Patient ID / Code' },
          { key: 'client', label: 'Client Name / Patient' },
          { key: 'admissionMode', label: 'Admission Mode / Mode', extractor: (r) => r.data?.admissionMode || '-' },
          { key: 'dsdmGroup', label: 'DSDM Group / Modèle', extractor: (r) => r.data?.dsdmGroup || r.dsdmGroup || '-' },
          { key: 'whoStage', label: 'WHO Stage / Stade OMS', extractor: (r) => r.data?.whoStage || r.whoStage || '-' },
          { key: 'psychosocial', label: 'Psychosocial / Conseil', extractor: (r) => r.data?.psychosocialScreen || 'Completed / Effectué' },
          { key: 'priorArt', label: 'Prior ART History / TAR antérieur', extractor: (r) => r.data?.priorArt || 'No / Non' }
        ];
      case 'art-initiation':
        return [
          { key: 'date', label: 'Initiation Date / Date Init.' },
          { key: 'code', label: 'Patient ID / Code' },
          { key: 'client', label: 'Client Name / Patient' },
          { key: 'regimen', label: 'ARV Regimen / Schéma', extractor: (r) => r.regimen || '-' },
          { key: 'regimenLine', label: 'Regimen Line / Ligne', extractor: (r) => r.regimenLine || 'First line' },
          { key: 'whoStage', label: 'WHO Stage / Stade OMS', extractor: (r) => r.whoStage || '-' },
          { key: 'serumCreatinine', label: 'Serum Creatinine / Créat.', extractor: (r) => r.serumCreatinine ? `${r.serumCreatinine} ${r.creatinineUnit || 'mg/dL'}` : '-' },
          { key: 'calculatedCrCl', label: 'Est. CrCl / ClCr mL/min', extractor: (r) => r.calculatedCrCl ? `${r.calculatedCrCl} mL/min` : '-' },
          { key: 'renalStaging', label: 'Renal Staging / Stade Rénal', extractor: (r) => r.renalInterpretation || 'Normal' }
        ];
      case 'hiv-followup':
        return [
          { key: 'date', label: 'Visit Date / Date de visite' },
          { key: 'code', label: 'Patient ID / Code' },
          { key: 'client', label: 'Client Name / Patient' },
          { key: 'vitals', label: 'Weight / BMI', extractor: (r) => r.data?.weight ? `${r.data.weight} kg (BMI: ${r.data.bmi || 'N/A'})` : '-' },
          { key: 'adherence', label: 'Adherence / Observance', extractor: (r) => r.data?.adherence || '-' },
          { key: 'whoStage', label: 'WHO Stage / Stade OMS', extractor: (r) => r.whoStage || r.data?.whoStage || '-' },
          { key: 'sideEffects', label: 'Side Effects / Effets sec.', extractor: (r) => r.data?.sideEffects || 'None / Aucun' },
          { key: 'tbScreen', label: 'TB Screen / Tuberculose', extractor: (r) => r.data?.tbScreenResult || 'No symptoms' },
          { key: 'nextAppointment', label: 'Next Appt / Rendez-vous', extractor: (r) => r.data?.nextAppointmentDate || '-' }
        ];
      case 'pmtct':
        return [
          { key: 'date', label: 'Reg. Date / Date Enreg.' },
          { key: 'code', label: 'Infant ID / Code Enfant' },
          { key: 'client', label: 'Infant Name / Nom Enfant' },
          { key: 'maternalId', label: 'Mother ID / Code Mère', extractor: (r) => r.data?.motherId || r.data?.maternalArtNumber || '-' },
          { key: 'feeding', label: 'Feeding Method / Allaitement', extractor: (r) => r.data?.feedingMethod || '-' },
          { key: 'pcr6w', label: 'PCR 6-Weeks / PCR 6s', extractor: (r) => r.data?.pcr6wResult || r.data?.pcr1 || '-' },
          { key: 'pcr9m', label: 'PCR 9-Months / PCR 9m', extractor: (r) => r.data?.pcr9mResult || r.data?.pcr2 || '-' },
          { key: 'prophylaxis', label: 'ARV Prophy / Prophylaxie', extractor: (r) => r.data?.arvProphylaxis || '-' },
          { key: 'status', label: 'Status / Outcome', extractor: (r) => r.data?.infantOutcome || 'Active follow-up' }
        ];
      case 'family-planning':
        return [
          { key: 'date', label: 'Visit Date / Date de visite' },
          { key: 'code', label: 'Patient ID / Code' },
          { key: 'client', label: 'Client Name / Patient' },
          { key: 'fpStatus', label: 'FP Status / Statut PF', extractor: (r) => r.data?.fpStatus || 'Active User' },
          { key: 'method', label: 'Method / Contraceptif', extractor: (r) => r.data?.method || '-' },
          { key: 'quantity', label: 'Quantity / Quantité', extractor: (r) => r.data?.quantityDispensed || '-' },
          { key: 'counsel', label: 'Counselling / Conseil', extractor: (r) => r.data?.counsellingDone || 'Yes / Oui' },
          { key: 'nextRefill', label: 'Next Refill / Prochain R.V.', extractor: (r) => r.data?.nextAppointmentDate || '-' }
        ];
      case 'tb-screening':
        return [
          { key: 'date', label: 'Screen Date / Date Dépist.' },
          { key: 'code', label: 'Patient ID / Code' },
          { key: 'client', label: 'Client Name / Patient' },
          { key: 'source', label: 'Screening Source / Source', extractor: (r) => r.source || 'Follow-up' },
          { key: 'cough', label: 'Cough / Toux', extractor: (r) => r.data?.cough === 'Yes' || r.data?.cough === '⚠️ Yes' ? '⚠️ Yes' : 'No' },
          { key: 'fever', label: 'Fever / Fièvre', extractor: (r) => r.data?.fever === 'Yes' || r.data?.fever === '⚠️ Yes' ? '⚠️ Yes' : 'No' },
          { key: 'weightLoss', label: 'Weight Loss / Perte Poids', extractor: (r) => r.data?.weightLoss === 'Yes' || r.data?.weightLoss === '⚠️ Yes' ? '⚠️ Yes' : 'No' },
          { key: 'nightSweats', label: 'Night Sweats / Sueurs N.', extractor: (r) => r.data?.nightSweats === 'Yes' || r.data?.nightSweats === '⚠️ Yes' ? '⚠️ Yes' : 'No' },
          { key: 'outcome', label: 'Screening Outcome / Diagnostic', extractor: (r) => r.data?.screeningOutcome || 'TB Ruled Out' },
          { key: 'tpt', label: 'TPT Regimen / Prophylaxie TB', extractor: (r) => r.data?.tptRegimen || '-' }
        ];

      case 'prep-management':
        return [
          { key: 'date', label: 'Refill Date / Date visite' },
          { key: 'code', label: 'Patient ID / Code' },
          { key: 'client', label: 'Client Name / Patient' },
          { key: 'riskGroup', label: 'Risk Group / Groupe', extractor: (r) => r.data?.riskGroup || '-' },
          { key: 'hivStatus', label: 'HIV Test / Dépistage VIH', extractor: (r) => r.data?.hivTestResult || 'Negative / Négatif' },
          { key: 'creatinine', label: 'Creatinine / Créatininémie', extractor: (r) => r.data?.serumCreatinine ? `${r.data.serumCreatinine} mg/dL` : '-' },
          { key: 'crcl', label: 'Est. CrCl / Clairance', extractor: (r) => r.data?.calculatedCrCl ? `${r.data.calculatedCrCl} mL/min` : '-' },
          { key: 'refill', label: 'ARV Dispensed / Quantité', extractor: (r) => r.data?.refillDispensed || '-' }
        ];
      case 'pep-management':
        return [
          { key: 'date', label: 'Exposure Date / Date Expo.' },
          { key: 'code', label: 'Patient ID / Code' },
          { key: 'client', label: 'Client Name / Patient' },
          { key: 'exposureType', label: 'Exposure Type / Nature', extractor: (r) => r.data?.exposureType || '-' },
          { key: 'baselineTest', label: 'Baseline HIV / Test Initial', extractor: (r) => r.data?.baselineHivTest || '-' },
          { key: 'regimen', label: 'PEP Regimen / Schéma ARV', extractor: (r) => r.data?.pepRegimen || '-' },
          { key: 'followup', label: 'Follow-up Status / Suivi', extractor: (r) => r.data?.followupTest6w || 'Active follow-up' }
        ];
      case 'discordant-couples':
        return [
          { key: 'date', label: 'Reg. Date / Date Enreg.' },
          { key: 'code', label: 'Couple Code / Code Couple' },
          { key: 'positivePartner', label: 'HIV+ Partner ID / Code Index', extractor: (r) => r.data?.positivePartnerId || r.data?.indexCaseCode || '-' },
          { key: 'negativePartner', label: 'HIV- Partner ID / Code Partenaire', extractor: (r) => r.data?.negativePartnerId || r.data?.contactCode || '-' },
          { key: 'prepLinked', label: 'Linked to PrEP / Sous PrEP', extractor: (r) => r.data?.prepLinked || 'Yes / Oui' },
          { key: 'condoms', label: 'Condom Adherence / Préservatifs', extractor: (r) => r.data?.condomAdherence || '-' },
          { key: 'counsel', label: 'Joint Counsel / Conseil Conjoint', extractor: (r) => r.data?.jointCounsellingDate || '-' }
        ];
      case 'kpop-management':
        return [
          { key: 'date', label: 'Contact Date / Date Contact' },
          { key: 'code', label: 'Patient ID / Code' },
          { key: 'client', label: 'Client Name / Patient' },
          { key: 'kpopGroup', label: 'KP Group / Population Clé', extractor: (r) => r.data?.kpCategory || r.data?.cohortType || '-' },
          { key: 'riskScore', label: 'Risk Score / Score Risque', extractor: (r) => r.data?.riskScore || '-' },
          { key: 'preventionPackage', label: 'Prevention Package / Services', extractor: (r) => r.data?.preventionPackageReceived || 'Standard package' },
          { key: 'condoms', label: 'Condoms Distributed / Préservatifs', extractor: (r) => r.data?.condomsDistributed || '-' },
          { key: 'testingLink', label: 'Linked to Testing / Dépisté', extractor: (r) => r.data?.testingLink || 'Yes / Oui' }
        ];
      case 'hiv-cbs':
        return [
          { key: 'date', label: 'Diagnosis Date / Date Diag.' },
          { key: 'code', label: 'Patient ID / Code' },
          { key: 'client', label: 'Patient Name / Patient' },
          { key: 'caseType', label: 'Case Type / Catégorie Cas', extractor: (r) => r.data?.caseType || '-' },
          { key: 'cd4', label: 'CD4 Count / Taux CD4', extractor: (r) => r.data?.cd4Count || '-' },
          { key: 'vl', label: 'Viral Load / Charge Virale', extractor: (r) => r.data?.viralLoad || '-' },
          { key: 'linkage', label: 'Linked to Care / Lié aux soins', extractor: (r) => r.data?.linkedToCare || 'Yes / Oui' },
          { key: 'status', label: 'Status / Statut SCS', extractor: (r) => r.data?.reportingStatus || 'Active Surveillance' }
        ];
      default:
        return [];
    }
  }

  const activeReg = serviceRegisters.find(r => r.key === selectedRegister);

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: '16px', fontFamily: 'Inter, system-ui, -apple-system, sans-serif' }}>
      
      {/* 1. Clinical Banners styled premium and dynamic */}
      <div style={{
        background: 'linear-gradient(135deg, rgba(15, 23, 42, 0.05), rgba(15, 23, 42, 0.02))',
        border: '1.5px solid rgba(15, 23, 42, 0.15)',
        borderLeft: '6px solid #0f172a',
        borderRadius: '12px',
        padding: '16px 20px',
        boxShadow: '0 4px 12px rgba(0,0,0,0.01)'
      }}>
        <div style={{ display: 'flex', gap: '12px', alignItems: 'center' }}>
          <div style={{
            background: 'rgba(15, 23, 42, 0.08)',
            color: '#0f172a',
            width: '36px',
            height: '36px',
            borderRadius: '6px',
            display: 'grid',
            placeItems: 'center',
            flexShrink: 0
          }}>
            <TableProperties size={18} />
          </div>
          <div>
            <h3 style={{ margin: 0, fontSize: '14px', fontWeight: '900', color: '#0f172a', textTransform: 'uppercase', letterSpacing: '0.5px' }}>
              HIV Clinical Registers (Guidelines Reference)
            </h3>
            <p style={{ margin: '3px 0 0', fontSize: '12px', color: '#6B7280', lineHeight: '1.4' }}>
              Consultez et exportez les registres cliniques du programme de lutte contre le VIH en temps réel (Référence: Directives MoH/RBC).
            </p>
          </div>
        </div>
      </div>

      {/* 2. Controls and Filters Panel */}
      <section className="panel" style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '12px' }}>
          <label style={{ display: 'flex', flexDirection: 'column', gap: '5px', fontWeight: '700', fontSize: '12px', color: '#334155' }}>
            HIV Clinical Register / Registre Clinique
            <select 
              value={selectedRegister} 
              onChange={(e) => setSelectedRegister(e.target.value)}
              style={{ padding: '8px 10px', fontSize: '13px', borderRadius: '6px', border: '1px solid #cbd5e1' }}
            >
              {serviceRegisters.map(r => (
                <option key={r.key} value={r.key}>{r.label}</option>
              ))}
            </select>
          </label>

          <label style={{ display: 'flex', flexDirection: 'column', gap: '5px', fontWeight: '700', fontSize: '12px', color: '#334155' }}>
            Period Type / Type Période
            <select 
              value={periodType} 
              onChange={(e) => setPeriodType(e.target.value)}
              style={{ padding: '8px 10px', fontSize: '13px', borderRadius: '6px', border: '1px solid #cbd5e1' }}
            >
              <option value="month">Month / Mensuel</option>
              <option value="quarter">Quarter / Trimestriel</option>
              <option value="year">Year / Annuel</option>
            </select>
          </label>

          <label style={{ display: 'flex', flexDirection: 'column', gap: '5px', fontWeight: '700', fontSize: '12px', color: '#334155' }}>
            From Date / Date Début
            <input 
              type="date" 
              value={fromDate} 
              onChange={(e) => setFromDate(e.target.value)}
              style={{ padding: '7px 10px', fontSize: '13px', borderRadius: '6px', border: '1px solid #cbd5e1' }}
            />
          </label>

          <label style={{ display: 'flex', flexDirection: 'column', gap: '5px', fontWeight: '700', fontSize: '12px', color: '#334155' }}>
            To Date / Date Fin
            <input 
              type="date" 
              value={toDate} 
              onChange={(e) => setToDate(e.target.value)}
              style={{ padding: '7px 10px', fontSize: '13px', borderRadius: '6px', border: '1px solid #cbd5e1' }}
            />
          </label>
        </div>

        {/* Search Bar & Export actions */}
        <div style={{ 
          display: 'flex', 
          justifyContent: 'space-between', 
          alignItems: 'center', 
          borderTop: '1px solid #f1f5f9', 
          paddingTop: '12px', 
          marginTop: '4px',
          flexWrap: 'wrap',
          gap: '12px'
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px', flex: 1, maxWidth: '400px', position: 'relative' }}>
            <Search size={16} style={{ position: 'absolute', left: '10px', color: '#94a3b8' }} />
            <input 
              type="text" 
              placeholder="Search by Name, Patient ID, National ID... / Rechercher..." 
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              style={{ 
                width: '100%', 
                padding: '8px 10px 8px 32px', 
                fontSize: '12.5px', 
                borderRadius: '6px', 
                border: '1px solid #cbd5e1' 
              }}
            />
          </div>
          <div style={{ display: 'flex', gap: '8px' }}>
            <button 
              type="button" 
              className="secondary-btn" 
              onClick={exportCSV}
              style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', fontSize: '12px', fontWeight: '700' }}
            >
              <Download size={14} />
              Export CSV / Exporter
            </button>
            <button 
              type="button" 
              className="primary-btn" 
              onClick={() => window.print()}
              style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', fontSize: '12px', fontWeight: '700', background: '#0284c7', color: 'white', border: 0, borderRadius: '6px', padding: '8px 12px', cursor: 'pointer' }}
            >
              <FileSpreadsheet size={14} />
              Print Register / Imprimer
            </button>
          </div>
        </div>
      </section>

      {/* 3. Register Data Grid Panel */}
      <section className="panel">
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px', flexWrap: 'wrap', gap: '8px' }}>
          <div>
            <h3 style={{ margin: 0, fontSize: '15px', fontWeight: '800', color: '#1e293b' }}>
              {activeReg?.label}
            </h3>
            <span style={{ fontSize: '11.5px', color: '#64748b', fontWeight: 'normal' }}>
              {activeReg?.subtitle}
            </span>
          </div>
          <span className="vl-pill info" style={{ fontSize: '11px', padding: '3px 8px' }}>
            {filteredRecords.length} Record(s) found
          </span>
        </div>

        {loading ? (
          <div style={{ padding: '60px 0', textAlign: 'center', color: '#64748b' }}>
            Chargement du registre en cours... / Loading register...
          </div>
        ) : error ? (
          <div className="alert">{error}</div>
        ) : filteredRecords.length === 0 ? (
          <div style={{ padding: '50px 0', textAlign: 'center', color: '#94a3b8', fontSize: '13px' }}>
            Aucun enregistrement trouvé pour les filtres sélectionnés. / No records found for current filters.
          </div>
        ) : (
          <div className="table-scroll" style={{ border: '1px solid #e2e8f0', borderRadius: '8px', background: 'white' }}>
            <table style={{ margin: 0, width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr style={{ background: '#f8fafc', borderBottom: '1px solid #e2e8f0' }}>
                  <th style={{ fontSize: '11px', padding: '10px 14px', color: '#6B7280', textAlign: 'left', fontWeight: '800', borderBottom: '1px solid #e2e8f0', width: '60px' }}>
                    No.
                  </th>
                  {getColumns(selectedRegister).map((c, idx) => (
                    <th key={idx} style={{ fontSize: '11px', padding: '10px 14px', color: '#6B7280', textAlign: 'left', fontWeight: '800', borderBottom: '1px solid #e2e8f0' }}>
                      {c.label}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {filteredRecords.map((r, idx) => (
                  <tr key={idx} style={{ borderBottom: '1px solid #f1f5f9', background: idx % 2 === 1 ? '#f8fafc' : 'white' }}>
                    <td style={{ padding: '10px 14px', fontSize: '12px', color: '#64748b', fontWeight: '700', borderBottom: '1px solid #f1f5f9' }}>
                      {idx + 1}
                    </td>
                    {getColumns(selectedRegister).map((c, colIdx) => {
                      let displayVal = '';
                      if (c.key === 'client') {
                        displayVal = r.fullName || r.clientName || r.patientName || 'N/A';
                      } else if (c.key === 'code') {
                        displayVal = r.patientId || r.code || r.clientId || r.id || 'N/A';
                      } else if (c.key === 'date') {
                        displayVal = r.parsedDate || 'N/A';
                      } else if (typeof c.extractor === 'function') {
                        displayVal = c.extractor(r);
                      } else {
                        displayVal = r.data?.[c.key] || r[c.key] || '-';
                      }

                      return (
                        <td key={colIdx} style={{ padding: '10px 14px', fontSize: '12px', color: '#334155', borderBottom: '1px solid #f1f5f9' }}>
                          {c.key === 'client' ? <strong>{displayVal}</strong> : displayVal}
                        </td>
                      );
                    })}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>

    </div>
  );
}

