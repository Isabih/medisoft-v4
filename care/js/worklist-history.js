
(function () {
    'use strict';

    let dialog = null;
    let previousFocus = null;
    let historyRequest = null;
    let historySequence = 0;

    function buildDialog() {

        const element = document.createElement('dialog');

        element.id = 'hzWorklistHistory';

        element.setAttribute(
            'aria-labelledby',
            'hzHistoryTitle'
        );

        element.innerHTML = `
            <header class="hz-history-header">
                <div>
                    <h2 id="hzHistoryTitle">Patient History</h2>
                    <p id="hzHistoryPatient"></p>
                </div>
                <button type="button"
                        class="hz-history-close"
                        aria-label="Close patient history"
                        data-history-close
                        autofocus>&times;</button>
            </header>

            <div class="hz-history-content">

                <div class="hz-history-summary">

                    <div class="hz-history-card">
                        <small>Patient code</small>
                        <strong id="hzHistoryCode"></strong>
                    </div>

                    <div class="hz-history-card">
                        <small>Insurance</small>
                        <strong id="hzHistoryInsurance"></strong>
                    </div>

                    <div class="hz-history-card">
                        <small>Selected visit date</small>
                        <strong id="hzHistoryDate"></strong>
                    </div>

                    <div class="hz-history-card">
                        <small>Visit status</small>
                        <strong id="hzHistoryStatus"></strong>
                    </div>

                </div>

                <section class="hz-history-panel">
                    <h3>Selected worklist visit</h3>
                    <p id="hzHistoryService"></p>

                    <h3>Medical history</h3>
                    <div id="hzHistoryRecords"
             aria-live="polite"></div>
                </section>

            </div>

            <footer class="hz-history-footer">
                <button type="button"
                        class="hz-history-btn"
                        data-history-close>Close</button>
            </footer>
        `;

        element.addEventListener('click', function (event) {
            if (event.target.closest('[data-history-close]')) {
                element.close();
            }
        });

        element.addEventListener('close', function () {

            if (element.open) return;

            historySequence++;

            if (historyRequest) {
                historyRequest.abort();
                historyRequest = null;
            }

            document.getElementById(
                'hzHistoryRecords'
            ).replaceChildren();

            [
                'hzHistoryPatient',
                'hzHistoryCode',
                'hzHistoryInsurance',
                'hzHistoryDate',
                'hzHistoryStatus',
                'hzHistoryService'
            ].forEach(function (id) {
                document.getElementById(id).textContent = '';
            });

            if (previousFocus && previousFocus.isConnected) {
                previousFocus.focus();
            }

            previousFocus = null;
        });

        document.body.appendChild(element);

        return element;
    }

    function setText(id, value) {
        document.getElementById(id).textContent =
            value == null || value === ''
                ? 'Not available'
                : String(value);
    }


    /* MEDISOFT_HISTORY_CONNECTED */

    function makeElement(tag, text, className) {
        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (text !== undefined && text !== null) {
            element.textContent = String(text);
        }

        return element;
    }

    function present(value) {
        return value !== null &&
            value !== undefined &&
            value !== '';
    }

    const vitalFields = [
        ['weight', 'Weight', 'kg'],
        ['height', 'Height', 'cm'],
        ['bmi', 'BMI', 'kg/m²'],
        ['muac', 'MUAC', 'cm'],
        ['temp', 'Temperature', '°C'],
        ['spo2', 'SpO₂', '%'],
        ['systolic', 'Systolic BP', 'mmHg'],
        ['diastolic', 'Diastolic BP', 'mmHg'],
        ['hr', 'Pulse', 'bpm'],
        ['resp', 'Respiratory rate', '/min'],
        ['pain', 'Pain score', '/10']
    ];

    function appendSection(parent, title, items) {

        const section = makeElement(
            'section', null, 'hz-history-record-section'
        );

        section.appendChild(makeElement('h4', title));

        if (!items.length) {
            section.appendChild(
                makeElement('p', 'No records returned.')
            );
        } else {

            const list = makeElement('ul');

            items.forEach(function (item) {
                list.appendChild(
                    makeElement('li', item)
                );
            });

            section.appendChild(list);
        }

        parent.appendChild(section);
    }

    function renderHistory(result, selectedDate) {

        const root = document.getElementById(
            'hzHistoryRecords'
        );

        root.replaceChildren();

        const visits = new Map();
        const vitals = new Map();

        result.history.forEach(function (visit) {
            if (visit && visit.date) {
                visits.set(visit.date, visit);
            }
        });

        result.data.forEach(function (record) {
            if (!record || !record.date) return;

            if (vitalFields.some(function (field) {
                return present(record[field[0]]);
            })) {
                vitals.set(record.date, record);
            }
        });

        const allDates = Array.from(new Set([
            ...visits.keys(),
            ...vitals.keys()
        ])).sort().reverse();

        if (!allDates.length) {
            root.appendChild(makeElement(
                'p',
                'No medical history records were returned.'
            ));
            return;
        }

        let dates = allDates.slice(0, 40);

        if (allDates.includes(selectedDate) &&
            !dates.includes(selectedDate)) {
            dates[dates.length - 1] = selectedDate;
        }

        root.appendChild(makeElement(
            'p',
            'Showing ' + dates.length +
            ' recorded dates. Records are grouped by date across services.'
        ));

        dates.forEach(function (date, index) {

            const visit = visits.get(date) || {};
            const vital = vitals.get(date) || {};

            const card = makeElement(
                'details', null, 'hz-history-visit'
            );

            card.open = date === selectedDate ||
                (index === 0 && !dates.includes(selectedDate));

            const summary = makeElement(
                'summary', null, 'hz-history-visit-title'
            );

            const title = makeElement('strong', date);
            summary.appendChild(title);

            if (date === selectedDate) {
                summary.appendChild(makeElement(
                    'span', 'Selected date',
                    'hz-history-current'
                ));
            }

            summary.appendChild(makeElement(
                'span',
                visit.service ||
                    (visits.has(date)
                        ? 'Service unavailable'
                        : 'Vitals record'),
                'hz-history-visit-service'
            ));

            card.appendChild(summary);

            const content = makeElement(
                'div', null, 'hz-history-visit-content'
            );

            const vitalGrid = makeElement(
                'div', null, 'hz-history-vital-grid'
            );

            vitalFields.forEach(function (field) {

                const [key, label, unit] = field;

                const box = makeElement(
                    'div', null, 'hz-history-reading'
                );

                box.appendChild(
                    makeElement('small', label)
                );

                box.appendChild(makeElement(
                    'strong',
                    present(vital[key])
                        ? vital[key] + ' ' + unit
                        : '—'
                ));

                vitalGrid.appendChild(box);
            });

            content.appendChild(
                makeElement('h4', 'Vital signs')
            );

            content.appendChild(vitalGrid);

            appendSection(
                content,
                'Diagnoses',
                Array.isArray(visit.diagnoses)
                    ? visit.diagnoses.filter(present)
                    : []
            );

            appendSection(
                content,
                'Medication orders',
                Array.isArray(visit.medicines)
                    ? visit.medicines.filter(present)
                    : []
            );

            const labs = Array.isArray(visit.labs)
                ? visit.labs.filter(Boolean).map(function (lab) {
                    return String(lab.name || 'Examination') +
                        ' — ' +
                        (present(lab.result)
                            ? lab.result
                            : 'No result returned');
                })
                : [];

            appendSection(
                content,
                'Laboratory examinations',
                labs
            );

            card.appendChild(content);
            root.appendChild(card);
        });
    }

    async function loadPatientHistory(patient) {

        if (historyRequest) historyRequest.abort();

        const current = ++historySequence;
        historyRequest = new AbortController();

        const root = document.getElementById(
            'hzHistoryRecords'
        );

        root.textContent = 'Loading medical history...';

        const url = new URL(
            'api/growth.php',
            window.location.href
        );

        url.searchParams.set('history', '1');
        url.searchParams.set(
            'patient_id',
            String(patient.client_id)
        );

        // Do not pass the date parameter:
        // the existing API would exclude that date.

        try {

            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                signal: historyRequest.signal,
                headers: {
                    Accept: 'application/json'
                }
            });

            if (response.status === 401 ||
                response.status === 403) {
                throw new Error('auth');
            }

            if (!response.ok) {
                throw new Error('http');
            }

            const result = await response.json();

            if (current !== historySequence ||
                !dialog.open) return;

            if (!result ||
                result.status !== 'success' ||
                !Array.isArray(result.data) ||
                !Array.isArray(result.history)) {

                throw new Error('response');
            }

            renderHistory(result, patient.date);

        } catch (error) {

            if (error.name === 'AbortError' ||
                current !== historySequence ||
                !dialog.open) return;

            root.replaceChildren();

            root.appendChild(makeElement(
                'p',
                error.message === 'auth'
                    ? 'Access denied or session expired.'
                    : 'Unable to load medical history. Please retry.'
            ));

            const retry = makeElement(
                'button', 'Retry', 'hz-history-btn'
            );

            retry.type = 'button';

            retry.addEventListener('click', function () {
                loadPatientHistory(patient);
            });

            root.appendChild(retry);
        }
    }


    function open(patient, trigger) {

        if (!patient || !/^[1-9]\d*$/.test(
            String(patient.client_id)
        )) {
            return;
        }

        if (!dialog) {
            dialog = buildDialog();
        }

        if (dialog.open) {
            return;
        }

        previousFocus = trigger || document.activeElement;

        setText('hzHistoryPatient', patient.name);
        setText('hzHistoryCode', patient.client_id);
        setText('hzHistoryInsurance', patient.insurance);
        setText('hzHistoryDate', patient.date);
        setText('hzHistoryService', patient.service);

        setText(
            'hzHistoryStatus',
            patient.completed
                ? 'Completed'
                : patient.triaged
                    ? 'Open'
                    : 'Awaiting triage'
        );

        dialog.showModal();
        loadPatientHistory(patient);
    }

    window.HzWorklistHistory = {
        open: open
    };

})();
