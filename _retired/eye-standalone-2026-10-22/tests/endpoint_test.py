#!/usr/bin/env python3
"""Eye-care endpoint test: drives eye/api/*.php over HTTP against the SCRATCH database.
Usage: python3 endpoint_test.py http://127.0.0.1:8100   (server started with tests/README.md instructions)"""
import json, sys, urllib.parse, urllib.request, urllib.error, datetime, subprocess, os
BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8100') + '/eye/api/'
TODAY = datetime.date.today().isoformat()
ok = bad = 0
HERE = os.path.dirname(os.path.abspath(__file__))
def sql(q):
    return subprocess.run(['mysql', '--socket=/tmp/mdb.sock', '-uroot', 'kibungo_eyetest', '-N', '-e', q], capture_output=True, text=True, check=True).stdout.strip()
# every run starts from the same data: host tables from harness/seed.sql, then the module's migrations
subprocess.run(['bash', os.path.join(HERE, 'harness', 'reset.sh')] + ([os.environ['EYE_SITE']] if os.environ.get('EYE_SITE') else []), check=True)
def call(path, body=None, post='nurse'):
    h = {'Cookie': 'post=' + post}
    data = None
    if body is not None:
        data = json.dumps(body).encode(); h['Content-Type'] = 'application/json'
    req = urllib.request.Request(BASE + path, data=data, headers=h)
    try:
        r = urllib.request.urlopen(req); code = r.status; txt = r.read().decode()
    except urllib.error.HTTPError as e:
        code = e.code; txt = e.read().decode()
    try: j = json.loads(txt)
    except Exception: j = {'ok': False, 'error': 'NOT JSON: ' + txt[:200]}
    return code, j
def check(name, cond, extra=''):
    global ok, bad
    if cond: ok += 1
    else: bad += 1; print('FAIL', name, extra)
def rec(pid=19, date=TODAY, **kw):
    return call('visit.php?patient_id=%d&date=%s' % (pid, date), **kw)

# ---- reads
c, j = call('worklist.php?date=' + TODAY)
check('worklist 200', c == 200 and j['ok'], j)
rows = j['data']['rows']
check('worklist: 4 eye queue rows (dentistry excluded)', len(rows) == 4, [r['patientId'] for r in rows])
check('worklist none/draft/completed counts', j['data']['counts']['none'] == 4 and j['data']['counts']['all'] == 4, j['data']['counts'])
c, j = call('client.php?patient_id=19&date=' + TODAY)
d = j['data']
check('client header', c == 200 and d['client']['patientId'] == 19 and d['client']['queued'] is True, j)
check('client: insurance shown', 'MUTUELLE' in json.dumps(d), d)
check('client: Medisoft diagnosis', 'Conjunctivitis' in json.dumps(d), d)
check('client: triage vitals', d['triage']['temp'] == 36.8 and d['triage']['pulse'] == 72, d['triage'])
c, j = call('client.php?patient_id=99999&date=' + TODAY); check('client unknown 404', c == 404, c)
c, j = call('catalogue.php'); check('catalogue', j['ok'] and len(j['data']['symptom_groups']) >= 8, c)

# ---- record: empty
c, j = rec(); r = j['data']
check('record empty', c == 200 and r['visit'] is None or r['visit'].get('status') in (None, 'draft'), r)
check('record has canWrite', r.get('canWrite') is True, r)

# ---- field saves
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'field', 'field': 'context', 'value': 1})
check('context=Campaign saved', c == 200 and j['data']['visit']['context'] == 1, j)
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'field', 'field': 'context', 'value': 7})
check('context 7 refused', c == 400, (c, j))
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'field', 'field': 'treatment_type', 'value': 3})
check('treatment Both saved', c == 200 and j['data']['visit']['treatmentType'] == 3, j)
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'field', 'field': 'treatment_action', 'value': 'Prescribed glasses and eye drops'})
check('action text saved', c == 200 and j['data']['visit']['treatmentAction'].startswith('Prescribed'), j)
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'field', 'field': 'education', 'value': 'Wash hands before touching eyes'})
check('education saved', c == 200, j)
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'field', 'field': 'status', 'value': 'completed'})
check('status cannot be forced through a field', c == 400, (c, j))
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'field', 'field': 'nonsense', 'value': 1}); check('unknown field 400', c == 400, c)

# ---- not in queue / bad date
c, j = call('visit.php', {'patient_id': 23, 'date': TODAY, 'action': 'field', 'field': 'context', 'value': 1})
check('client only in dentistry queue refused', c in (400, 409, 404), (c, j))

# ---- complaints
c, j = call('complaints.php', {'patient_id': 19, 'date': TODAY, 'complaints': [{'symptom_code': 1, 'affected_eye': 3}, {'symptom_code': 5, 'affected_eye': None}], 'other_symptoms': ''})
check('complaints saved', c == 200 and len(j['data']['complaints']) == 2, j)
check('check blocks eye-less symptom', any('eye' in b.lower() for b in j['data']['check']['blocking']), j['data']['check'])
c, j = call('complaints.php', {'patient_id': 19, 'date': TODAY, 'complaints': [{'symptom_code': 99, 'affected_eye': 1}], 'other_symptoms': ''})
check('unknown symptom refused', c == 400, (c, j))
c, j = call('complaints.php', {'patient_id': 19, 'date': TODAY, 'complaints': [{'symptom_code': 1, 'affected_eye': 9}], 'other_symptoms': ''})
check('unknown eye refused', c == 400, (c, j))
c, j = call('complaints.php', {'patient_id': 19, 'date': TODAY, 'complaints': [{'symptom_code': 1, 'affected_eye': 3}, {'symptom_code': 5, 'affected_eye': 1}, {'symptom_code': 24, 'affected_eye': 2}], 'other_symptoms': ''})
check('Other ticked without text refused (400)', c == 400 and 'Other' in j.get('error', ''), (c, j))
c, j = call('complaints.php', {'patient_id': 19, 'date': TODAY, 'complaints': [{'symptom_code': 1, 'affected_eye': 3}, {'symptom_code': 5, 'affected_eye': 1}, {'symptom_code': 24, 'affected_eye': 2}], 'other_symptoms': 'Seeing halos'})
check('Other with text ok', c == 200 and j['data']['otherSymptoms'] == 'Seeing halos' and not j['data']['check']['blocking'], j['data']['check'])
c, j = call('complaints.php', {'patient_id': 19, 'date': TODAY, 'complaints': [{'symptom_code': 1, 'affected_eye': 3}], 'other_symptoms': 'Leftover text'})
check('unticking Other drops its text', j['data']['otherSymptoms'] in (None, ''), j['data'])

# ---- assessment: asymmetric
c, j = call('assessment.php', {'patient_id': 19, 'date': TODAY, 'items': [{'item_no': 8, 'right': 3, 'left': 1}, {'item_no': 9, 'right': None, 'left': 2}, {'item_no': 1, 'right': 1, 'left': 2}]})
a = j['data']['assessment']
check('assessment saved asymmetric', c == 200 and a['8'] == {'right': 3, 'left': 1} if '8' in a else False, j)
check('assessment item 9 left only', a['9']['right'] is None and a['9']['left'] == 2, a)
c, j = call('assessment.php', {'patient_id': 19, 'date': TODAY, 'items': [{'item_no': 3, 'right': 1, 'left': 2}]})
check('items 3/4 differing refused', c == 400, (c, j))
c, j = call('assessment.php', {'patient_id': 19, 'date': TODAY, 'items': [{'item_no': 3, 'both': 1}, {'item_no': 4, 'both': 2}]})
check('items 3/4 same ok', c == 200 and j['data']['assessment']['3'] == {'right': 1, 'left': 1}, j)
c, j = call('assessment.php', {'patient_id': 19, 'date': TODAY, 'items': [{'item_no': 8, 'right': 9, 'left': 1}]}); check('bad code refused', c == 400, (c, j))
c, j = call('assessment.php', {'patient_id': 19, 'date': TODAY, 'items': [{'item_no': 12, 'right': 1, 'left': 1}]}); check('bad item refused', c == 400, (c, j))
c, j = call('assessment.php', {'patient_id': 19, 'date': TODAY, 'items': [{'item_no': 9, 'right': None, 'left': None}]})
check('clearing both eyes removes the row', '9' not in j['data']['assessment'], j['data']['assessment'])

# ---- worklist reflects the draft
c, j = call('worklist.php?date=' + TODAY); r19 = [r for r in j['data']['rows'] if r['patientId'] == 19][0]
check('worklist draft + vision of worse eye', r19['record'] == 'draft' and r19['vision'] and '6/60' in r19['vision']['label'], r19)
check('worklist counts draft', j['data']['counts']['draft'] == 1, j['data']['counts'])

# ---- complete / reopen
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'complete'})
check('complete succeeds', c == 200 and j['data']['visit']['status'] == 'completed', (c, j))
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'field', 'field': 'education', 'value': 'edit after complete'})
check('completed record is read-only (409)', c == 409, (c, j))
c, j = call('complaints.php', {'patient_id': 19, 'date': TODAY, 'complaints': [], 'other_symptoms': ''}); check('complaints locked after complete', c == 409, c)
c, j = call('assessment.php', {'patient_id': 19, 'date': TODAY, 'items': [{'item_no': 1, 'right': 1, 'left': 1}]}); check('assessment locked after complete', c == 409, c)
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'reopen'})
check('reopen succeeds', c == 200 and j['data']['visit']['status'] == 'draft', (c, j))
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'field', 'field': 'education', 'value': 'edited again'}); check('editable after reopen', c == 200, (c, j))

# complete blocked
c, j = call('complaints.php', {'patient_id': 19, 'date': TODAY, 'complaints': [{'symptom_code': 2, 'affected_eye': None}], 'other_symptoms': ''})
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'complete'}); check('complete refused with a symptom missing its eye', c == 409 or c == 400, (c, j))
c, j = call('complaints.php', {'patient_id': 19, 'date': TODAY, 'complaints': [{'symptom_code': 2, 'affected_eye': 1}], 'other_symptoms': ''})
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'complete'}); check('complete ok again', c == 200, (c, j))

# ---- register
c, j = call('register.php?from=%s&to=%s' % ((datetime.date.today() - datetime.timedelta(days=6)).isoformat(), TODAY))
d = j['data']; byp = {(r['patientId'], r['date']): r for r in d['rows']}
check('register 5 eye visits (4 today + 1 two days ago)', len(d['rows']) == 5, len(d['rows']))
r = byp[(19, TODAY)]
check('register completed row with values', r['record'] == 'completed' and r['context'] == 'Campaign' and r['distance']['right']['code'] == 3, r)
check('register Medisoft diagnosis', r['diagnoses'] == ['Conjunctivitis'], r['diagnoses'])
r = byp[(20, TODAY)]
check('register no-record row = nulls, never zero', r['record'] == 'none' and r['distance'] is None and r['complaints'] is None and r['assessed'] is None, r)
c, j = call('register.php?from=2020-01-01&to=2026-01-01'); check('register >92 days refused', c == 400, c)
c, j = call('register.php?from=2026-10-10&to=2026-10-01'); check('register from>to refused', c == 400, c)

# ---- roles & methods
c, j = call('worklist.php?date=' + TODAY, post='manager'); check('manager cannot read worklist (403 role)', c == 403 and j.get('code') == 'role', (c, j))
c, j = call('register.php?from=%s&to=%s' % (TODAY, TODAY), post='manager'); check('manager can read register', c == 200, (c, j))
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'reopen'}, post='manager'); check('manager cannot write', c == 403, c)
c, j = call('worklist.php?date=' + TODAY, post='cashier'); check('cashier no access', c == 403, c)
c, j = call('worklist.php?date=' + TODAY, post='anon'); check('anonymous 401 code auth', c == 401 and j.get('code') == 'auth', (c, j))
c, j = call('worklist.php?date=notadate'); check('bad date 400', c == 400, c)
req = urllib.request.Request(BASE + 'visit.php', data=b'a=1', headers={'Cookie': 'post=nurse', 'Content-Type': 'application/x-www-form-urlencoded'})
try: urllib.request.urlopen(req); code = 200
except urllib.error.HTTPError as e: code = e.code
check('form-encoded write refused (415)', code == 415, code)
c, j = call('session.php', post='anon'); check('session answers anonymous', c == 200 and j['data']['userId'] is None, (c, j))

# =====================================================================================================
# New in this round: client search, register, add-to-queue, Eye-care list, appointments, dashboard
# =====================================================================================================
D = lambda n: (datetime.date.today() + datetime.timedelta(days=n)).isoformat()

# ---- patients search (whole Medisoft register, read only)
c, j = call('patients.php?q=h'); check('search: 1 character returns nothing', c == 200 and j['data']['rows'] == [], j)
c, j = call('patients.php?q=habim'); rws = j['data']['rows']
check('search by name part', len(rws) == 1 and rws[0]['patientId'] == 20 and rws[0]['queuedToday'] is True and rws[0]['token'] == 2, rws)
c, j = call('patients.php?q=claire%20muka'); check('search: every word must match', [r['patientId'] for r in j['data']['rows']] == [24], j)
check('search: client not in today\'s queue shows last Eye-care visit', j['data']['rows'][0]['queuedToday'] is False and j['data']['rows'][0]['lastVisit'] == D(-20), j['data']['rows'][0])
c, j = call('patients.php?q=0788000024'); check('search by phone', [r['patientId'] for r in j['data']['rows']] == [24], j)
c, j = call('patients.php?q=UPID-0025'); check('search by UPID', [r['patientId'] for r in j['data']['rows']] == [25], j)
c, j = call('patients.php?q=1199080012'); check('search by national id prefix', [r['patientId'] for r in j['data']['rows']] == [24], j)
c, j = call('patients.php?q=23'); check('search by patient id finds a client queued only in another service', 23 in [r['patientId'] for r in j['data']['rows']], j)
c, j = call('patients.php?q=%25%25'); check('search: a literal % matches nothing (no wildcard injection)', j['data']['rows'] == [], j)
c, j = call("patients.php?q=" + urllib.parse.quote("x' OR '1'='1")); check('search: quote is data, not SQL', c == 200 and j['data']['rows'] == [], (c, j))
c, j = call('patients.php?q=ab', post='manager'); check('search: manager has no access (403)', c == 403, c)

# ---- registry lookup + validation
c, j = call('registry.php?lookup=1197012345678901')
check('lookup finds the client by national id', c == 200 and j['data']['medisoft']['patientId'] == 20 and j['data']['medisoft']['inEye'] is True, j)
c, j = call('registry.php?lookup=0000000000000000'); check('lookup unknown = null', c == 200 and j['data']['medisoft'] is None, j)
c, j = call('registry.php?lookup='); check('lookup empty 422', c == 422, c)
BASEREG = {'insurance': 'PRIVE', 'percentage': 0, 'insurance_number': 'CARD-001', 'given_name': 'jean   de dieu', 'family_name': 'MUGISHA',
           'sex': 'Male', 'date_of_birth': '1995-01-02', 'phone': '0788123456', 'doc_type': 'nid', 'national_id': '1199512345678901',
           'upid': 'UPID-9001', 'district_id': 11, 'sector_id': 111, 'cell_id': 1111, 'village_id': 11111}
def reg(**kw):
    b = dict(BASEREG); b.update(kw)
    for k in [k for k, v in kw.items() if v is KeyError]: b.pop(k)
    return call('registry.php', b)
n0 = int(sql('SELECT COUNT(*) FROM patients'))
for name, kw, code in [
    ('no insurance', {'insurance': ''}, 422), ('unknown insurance', {'insurance': 'NOSUCH'}, 422),
    ('percentage not allowed', {'percentage': 33}, 422), ('MUSA without chef', {'insurance': 'MUSA', 'percentage': 1, 'identifier': 'H1'}, 422),
    ('no card number', {'insurance_number': ''}, 422), ('no given name', {'given_name': ''}, 422), ('bad sex', {'sex': 'X'}, 422),
    ('future birth date', {'date_of_birth': D(5)}, 422), ('no phone', {'phone': ''}, 422), ('NID 15 digits', {'national_id': '119951234567890'}, 422),
    ('passport without number', {'doc_type': 'passport', 'passport_no': ''}, 422), ('no UPID', {'upid': ''}, 422),
    ('district not picked', {'district_id': 0}, 422), ('cell not picked', {'cell_id': None}, 422)]:
    c, j = reg(**kw); check('register refuses: ' + name, c == code and j['ok'] is False, (c, j))
check('refused registrations wrote nothing', int(sql('SELECT COUNT(*) FROM patients')) == n0)
c, j = call('registry.php', BASEREG, post='manager'); check('register: manager 403', c == 403, c)
c, j = call('registry.php', BASEREG, post='anon'); check('register: anonymous 401', c == 401, c)
req = urllib.request.Request(BASE + 'registry.php', data=b'a=1', headers={'Cookie': 'post=nurse', 'Content-Type': 'application/x-www-form-urlencoded'})
try: urllib.request.urlopen(req); code = 200
except urllib.error.HTTPError as e: code = e.code
check('register: form-encoded refused (415)', code == 415, code)

# ---- register a client: patients + upid_patients + clientts, in one go
tok0 = int(sql("SELECT MAX(token) FROM clientts WHERE service_id=3 AND `date`=CURDATE()"))
c, j = reg(); d = j.get('data') or {}
check('register ok (201)', c == 201 and d.get('patientId', 0) > 0, (c, j))
NEWPID = d['patientId']
check('register: queued today with the next token', d['queue']['queued'] is True and d['queue']['token'] == tok0 + 1, d.get('queue'))
check('register: client payload names are title-cased', d['client']['name'] == 'Jean De Dieu Mugisha' and d['client']['sex'] == 'M' and d['client']['age'] >= 30, d.get('client'))
row = sql("SELECT district,section,sector,cellule,village,nida,insurance_id,insurance_code,department_aff,given_name,family_name,beneficiary,sex,tel,age FROM patients WHERE patient_id=%d" % NEWPID).split('\t')
check('register: patients row as reception writes it', row[:9] == ['11', '1234', '111', '1111', '11111', '1199512345678901', '6', 'CARD-001', 'Z'] and row[9:12] == ['Jean De Dieu', 'Mugisha', 'Jean De Dieu Mugisha'] and row[12:] == ['1', '0788123456', '1995-01-02'], row)
check('register: upid_patients NID row', sql("SELECT CONCAT(upid,'|',document_type,'|',document_number) FROM upid_patients WHERE patient_id=%d" % NEWPID) == 'UPID-9001|NID|1199512345678901')
check('register: one Eye-care queue row', sql("SELECT COUNT(*) FROM clientts WHERE client_id=%d AND service_id=3 AND `date`=CURDATE()" % NEWPID) == '1')
c, j = call('worklist.php?date=' + TODAY); check('worklist shows the registered client', NEWPID in [r['patientId'] for r in j['data']['rows']] and len(j['data']['rows']) == 5, [r['patientId'] for r in j['data']['rows']])
c, j = reg(); check('register again: 409 medisoft_exists with the existing client', c == 409 and j.get('code') == 'medisoft_exists' and j['existing']['patientId'] == NEWPID and j['existing']['inEye'] is True, (c, j))
c, j = reg(national_id='1197012345678901'); check('register: existing national id of another client is a duplicate', c == 409 and j['existing']['patientId'] == 20, (c, j))
c, j = reg(national_id='1199512345678999', upid='UPID-0019'); check('register: a real UPID already on file is a duplicate', c == 409 and j['existing']['patientId'] == 19, (c, j))
# passport + temporary UPID: stored as TEMPID, nida = the temporary UPID; a temporary UPID is never a duplicate reason
c, j = reg(doc_type='passport', passport_no='PP-777', national_id='', upid='TEMP-0001', upid_temporary=True, given_name='Amina', family_name='Kato', sex='Female')
check('register passport + temporary UPID ok', c == 201, (c, j))
P2 = j['data']['patientId']
check('register: TEMPID mapping, nida = temporary UPID', sql("SELECT CONCAT(document_type,'|',document_number) FROM upid_patients WHERE patient_id=%d" % P2) == 'TEMPID|TEMP-0001' and sql("SELECT nida FROM patients WHERE patient_id=%d" % P2) == 'TEMP-0001')
c, j = reg(doc_type='other', other_id='RES-55', national_id='', upid='UPID-9100', given_name='Zed', family_name='Zola')
P3 = j['data']['patientId'] if c == 201 else 0
check('register other document + real UPID ok (UPI)', c == 201 and sql("SELECT document_type FROM upid_patients WHERE patient_id=%d" % j['data']['patientId']) == 'UPI', (c, j))
c, j = reg(insurance='MUSA', percentage=2, identifier='HH-1', chef='ndayisaba pierre', zone='HZ', cbhi_nida='1 199 0000 000 000', national_id='1199512345670000', upid='UPID-9200', given_name='Mu', family_name='Sa')
P4 = j['data']['patientId'] if c == 201 else 0
check('register MUSA: category 2, chef and zone stored', c == 201 and sql("SELECT CONCAT(insurance_id,'|',chef,'|',department_aff,'|',famille) FROM patients WHERE patient_id=%d" % j['data']['patientId']) == '4|Ndayisaba Pierre|HZ|11990000000000', (c, j))
# all-or-nothing: an UPID too long for upid_patients fails the second insert and rolls the first back
n1 = int(sql('SELECT COUNT(*) FROM patients')); q1 = int(sql('SELECT COUNT(*) FROM clientts'))
c, j = reg(national_id='1199512345671111', upid='U' * 38, given_name='Roll', family_name='Back')
check('register: a failing step answers 500 and writes nothing', c == 500 and int(sql('SELECT COUNT(*) FROM patients')) == n1 and int(sql('SELECT COUNT(*) FROM clientts')) == q1, (c, j))

# ---- add an existing client to today's queue
c, j = call('queue.php', {'patient_id': 24}); d = j['data']
check('queue: existing client added with the next token', c == 200 and d['queue']['queued'] is True and d['queue']['already'] is False and d['client']['name'] == 'Claire Mukamana', j)
T24 = d['queue']['token']
c, j = call('queue.php', {'patient_id': 24}); check('queue again: already in, same token, no second row', j['data']['queue']['already'] is True and j['data']['queue']['token'] == T24 and sql("SELECT COUNT(*) FROM clientts WHERE client_id=24 AND service_id=3 AND `date`=CURDATE()") == '1', j)
sql("UPDATE clientts SET deleted=1 WHERE client_id=24 AND service_id=3 AND `date`=CURDATE()")
c, j = call('queue.php', {'patient_id': 24}); check('queue: a removed row of the day is brought back (same token)', j['data']['queue']['queued'] is True and j['data']['queue']['token'] == T24 and sql("SELECT COUNT(*) FROM clientts WHERE client_id=24 AND service_id=3 AND `date`=CURDATE()") == '1', j)
c, j = call('queue.php', {'patient_id': 99999}); check('queue: unknown patient 404', c == 404, c)
c, j = call('queue.php', {}); check('queue: patient_id required 400', c == 400, c)
c, j = call('queue.php', {'patient_id': 25}, post='manager'); check('queue: manager 403', c == 403, c)
c, j = call('patients.php?q=claire'); check('search now says in today\'s queue', j['data']['rows'][0]['queuedToday'] is True and j['data']['rows'][0]['token'] == T24, j)
check('queue wrote only the queue row', sql("SELECT COUNT(*) FROM clientts WHERE client_id=24 AND service_id=3") == '3')

# ---- the appointment book
def book(pid=19, date=None, **kw):
    b = {'action': 'book', 'patient_id': pid, 'date': date or D(14)}; b.update(kw); return call('appointments.php', b)
c, j = book(visit_date=TODAY, type='Eyewear review', note='Collect glasses'); a = (j.get('data') or {}).get('appointment') or {}
check('book from a visit', c == 200 and a['status'] == 'scheduled' and a['apptDate'] == D(14) and a['apptType'] == 'Eyewear review' and a['sourceDate'] == TODAY, (c, j))
A19 = a['id']
c, j = book(visit_date=TODAY, date=D(21)); check('booking again from the same visit changes it (no second row)', j['data']['appointment']['id'] == A19 and j['data']['appointment']['apptDate'] == D(21) and sql("SELECT COUNT(*) FROM eye_appointment WHERE patient_id=19") == '1', j)
check('default type when none is given', j['data']['appointment']['apptType'] == 'Follow-up' and j['data']['appointment']['note'] is None, j)
for name, kw, code in [('past date', {'date': D(-1)}, 400), ('not after the visit', {'date': TODAY, 'visit_date': TODAY}, 400), ('bad date', {'date': '2026-13-45'}, 400),
                       ('unknown type', {'type': 'Surgery'}, 400), ('note too long', {'note': 'x' * 256}, 400), ('bad visit date', {'visit_date': 'soon'}, 400)]:
    c, j = book(**kw); check('book refuses: ' + name, c == code, (c, j))
c, j = book(pid=99999); check('book: unknown patient 404', c == 404, c)
c, j = call('appointments.php', {'action': 'book', 'date': D(5)}); check('book: patient_id required', c == 400, c)
c, j = call('appointments.php', {'action': 'nonsense'}); check('unknown action 400', c == 400, c)
c, j = book(post='manager') if False else call('appointments.php', {'action': 'book', 'patient_id': 19, 'date': D(9)}, post='manager'); check('book: manager 403', c == 403, c)
c, j = call('appointments.php?patient_id=19&date=' + TODAY); d = j['data']
check('one client: booking of this visit + open list + types', d['forVisit']['id'] == A19 and len(d['open']) == 1 and 'Follow-up' in d['types'], d)
c, j = call('appointments.php?patient_id=19&date=' + D(-5)); check('one client: no booking from another visit', j['data']['forVisit'] is None, j)
c, j = call('appointments.php?month=' + D(21)[:7]); d = j['data']; r = [x for x in d['rows'] if x['id'] == A19]
check('month view lists the booking with days-to-event', c == 200 and r and r[0]['dte'] == 21 and r[0]['name'] == 'Aline Uwase' and r[0]['upid'] == 'UPID-0019', d)
check('counts: total 1, week 0, overdue 0', d['counts']['total'] == 1 and d['counts']['week'] == 0 and d['counts']['overdue'] == 0, d['counts'])
c, j = call('appointments.php?month=2026-13'); check('bad month 400', c == 400, c)
c, j = book(pid=20, date=D(3)); A20 = j['data']['appointment']['id']
c, j = book(pid=22, date=D(3)); A22 = j['data']['appointment']['id']
c, j = call('appointments.php?month=' + D(3)[:7]); d = j['data']
check('counts: week 2 and busiest day', d['counts']['week'] == 2 and d['busiest'] is not None and d['busiest']['n'] == 2 and d['busiest']['date'] == D(3), (d['counts'], d['busiest']))
c, j = call('appointments.php', {'id': A22, 'date': D(5)}); check('reschedule', c == 200 and j['data']['appointment']['apptDate'] == D(5) and j['data']['appointment']['status'] == 'scheduled', j)
c, j = call('appointments.php', {'id': A22, 'date': D(-2)}); check('reschedule into the past refused', c == 400, c)
c, j = call('appointments.php', {'id': 99999, 'date': D(5)}); check('reschedule unknown id 404', c == 404, c)
c, j = call('appointments.php', {'id': A22, 'status': 'cancelled'}); check('status cancelled', c == 200 and j['data']['appointment']['status'] == 'cancelled', j)
c, j = call('appointments.php', {'id': A22, 'status': 'done'}); check('bad status 400', c == 400, c)
c, j = call('appointments.php?month=' + D(5)[:7]); check('a cancelled booking leaves the book', A22 not in [x['id'] for x in j['data']['rows']], j)
c, j = call('appointments.php', {'id': A22, 'status': 'attended'}); check('status attended records the date', j['data']['appointment']['status'] == 'attended' and sql("SELECT attended_date FROM eye_appointment WHERE id=%d" % A22) == TODAY, j)
c, j = call('appointments.php', {'id': A22, 'date': D(6)}); check('moving an attended booking makes it live again', j['data']['appointment']['status'] == 'scheduled' and sql("SELECT attended_date IS NULL FROM eye_appointment WHERE id=%d" % A22) == '1', j)
# rollover: a scheduled booking whose date passed becomes missed, in every read
sql("INSERT INTO eye_appointment (patient_id,appt_date,appt_type,status) VALUES (21,DATE_SUB(CURDATE(),INTERVAL 3 DAY),'Follow-up','scheduled')")
A21 = int(sql("SELECT MAX(id) FROM eye_appointment"))
c, j = call('appointments.php?month=' + TODAY[:7]); d = j['data']; r = [x for x in d['rows'] if x['id'] == A21]
check('rollover: past scheduled becomes missed', r and r[0]['status'] == 'missed' and r[0]['dte'] == -3 and d['counts']['overdue'] == 1 and d['worstOverdue'] == 3, (d['counts'], r))
check('rollover is stored', sql("SELECT status FROM eye_appointment WHERE id=%d" % A21) == 'missed' and sql("SELECT missed_marked_at IS NOT NULL FROM eye_appointment WHERE id=%d" % A21) == '1')
c, j = call('list.php?filter=overdue'); check('list: overdue filter', [r['patientId'] for r in j['data']['rows']] == [21] and j['data']['rows'][0]['overdueSince'] == D(-3) and j['data']['cards']['overdue'] == 1, j['data'])
c, j = call('dashboard.php'); pr = {p['key']: p['count'] for p in j['data']['priorities']}
check('dashboard priorities: overdue 1, week 2 (patients 20 and 22)', pr.get('appt_overdue') == 1 and pr.get('appt_week') == 2, pr)

# ---- completing a record marks the due bookings attended; reopening undoes it
c, j = call('visit.php', {'patient_id': 21, 'date': TODAY, 'action': 'field', 'field': 'context', 'value': 2}); check('patient 21 record started', c == 200, j)
c, j = call('visit.php', {'patient_id': 21, 'date': TODAY, 'action': 'complete'}); check('patient 21 record completed', c == 200 and j['data']['visit']['status'] == 'completed', j)
check('complete: the overdue booking is attended on the visit date', sql("SELECT CONCAT(status,'|',attended_date) FROM eye_appointment WHERE id=%d" % A21) == 'attended|' + TODAY)
c, j = call('visit.php', {'patient_id': 21, 'date': TODAY, 'action': 'reopen'}); check('patient 21 reopened', c == 200, j)
check('reopen: the booking is missed again (its date is past)', sql("SELECT CONCAT(status,'|',COALESCE(attended_date,'null')) FROM eye_appointment WHERE id=%d" % A21) == 'missed|null')
call('visit.php', {'patient_id': 21, 'date': TODAY, 'action': 'complete'})
c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'reopen'}); c, j = call('visit.php', {'patient_id': 19, 'date': TODAY, 'action': 'complete'})
check('complete: a booking made FROM this visit for a later date stays scheduled', c == 200 and sql("SELECT status FROM eye_appointment WHERE id=%d" % A19) == 'scheduled')
c, j = call('visit.php', {'patient_id': 20, 'date': TODAY, 'action': 'field', 'field': 'context', 'value': 2})
c, j = call('visit.php', {'patient_id': 20, 'date': TODAY, 'action': 'complete'})
check('complete: a booking dated after the visit stays scheduled (nurse decides)', sql("SELECT status FROM eye_appointment WHERE id=%d" % A20) == 'scheduled')
c, j = book(pid=20, date=TODAY); A20b = j['data']['appointment']['id']
c, j = call('visit.php', {'patient_id': 20, 'date': TODAY, 'action': 'reopen'}); c, j = call('visit.php', {'patient_id': 20, 'date': TODAY, 'action': 'complete'})
check('complete: a booking dated today is attended', sql("SELECT status FROM eye_appointment WHERE id=%d" % A20b) == 'attended')
c, j = call('visit.php', {'patient_id': 20, 'date': TODAY, 'action': 'reopen'}); check('reopen: and is scheduled again (date is today, not past)', sql("SELECT status FROM eye_appointment WHERE id=%d" % A20b) == 'scheduled')
# clearing the booking made from a visit
c, j = call('appointments.php', {'action': 'clear', 'patient_id': 19, 'visit_date': TODAY}); check('clear: the visit\'s booking is cancelled, not deleted', c == 200 and j['data']['appointment']['status'] == 'cancelled' and sql("SELECT COUNT(*) FROM eye_appointment WHERE id=%d" % A19) == '1', j)
c, j = call('appointments.php?patient_id=19&date=' + TODAY); check('clear: the visit has no booking now', j['data']['forVisit'] is None, j)
c, j = call('appointments.php', {'action': 'clear', 'patient_id': 19, 'visit_date': TODAY}); check('clear again: nothing to clear (null, 200)', c == 200 and j['data']['appointment'] is None, j)

# ---- the Eye-care list
c, j = call('list.php'); d = j['data']
ids = [r['patientId'] for r in d['rows']]
check('list: every client with an Eye-care queue row, once', c == 200 and sorted(ids) == sorted([19, 20, 21, 22, 24, 25, NEWPID, P2, P3, P4]), ids)
exp_total = int(sql("SELECT COUNT(DISTINCT client_id) FROM clientts WHERE service_id=3 AND (deleted IS NULL OR deleted=0)"))
check('list: total = distinct clients with a live service-3 row', d['total'] == exp_total == d['cards']['total'] and len(ids) == min(10, exp_total), (d['total'], exp_total, len(ids)))
check('list: the dentistry-only client and the consultation-only client are not in it', 23 not in ids and 26 not in ids and 23 not in [r['patientId'] for r in call('list.php?size=50')[1]['data']['rows']], ids)
c, j = call('list.php?size=50&sort=name&dir=asc'); names = [r['name'] for r in j['data']['rows']]
check('list: sort by name', names == sorted(names, key=lambda n: n.split(' ')[0].lower()) or names == sorted(names), names)
c, j = call('list.php?q=claire'); check('list: search', [r['patientId'] for r in j['data']['rows']] == [24] and j['data']['rows'][0]['visits'] == 3 and j['data']['rows'][0]['firstVisit'] == D(-45) and j['data']['rows'][0]['lastVisit'] == TODAY, j['data']['rows'])
check('list: cards ignore the search', j['data']['cards']['total'] == exp_total, j['data']['cards'])
c, j = call('list.php?filter=new'); fn = [r['patientId'] for r in j['data']['rows']]
check('list: new this month = first Eye-care visit in this month', all(sql("SELECT MIN(`date`) FROM clientts WHERE client_id=%d AND service_id=3" % p)[:7] == TODAY[:7] for p in fn) and 24 not in fn and 20 in fn, fn)
c, j = call('list.php?filter=booked'); check('list: booked filter has the clients with a scheduled booking', sorted(r['patientId'] for r in j['data']['rows']) == [20, 22] and j['data']['cards']['booked'] == 2, j['data'])
check('list: next appointment shown', {r['patientId']: r['nextAppt'] for r in j['data']['rows']} == {20: TODAY, 22: D(6)}, j['data']['rows'])
c, j = call('list.php?filter=campaign'); check('list: campaign filter (19 was a campaign visit)', [r['patientId'] for r in j['data']['rows']] == [19] and j['data']['rows'][0]['lastContext'] == 1 and j['data']['rows'][0]['lastRecord'] == 'completed', j['data'])
sql("INSERT INTO clientts (client_id,service_id,token,`date`,visits,user_id) VALUES (23,3,1,DATE_SUB(CURDATE(),INTERVAL 5 DAY),'V-X1',7),(26,3,1,DATE_SUB(CURDATE(),INTERVAL 6 DAY),'V-X2',7),(27,3,1,DATE_SUB(CURDATE(),INTERVAL 7 DAY),'V-X3',7)")
c, j = call('list.php?size=10&page=2&sort=name&dir=asc'); check('list: page 2 of 10 holds the 3 rest (13 clients)', j['data']['total'] == 13 and j['data']['page'] == 2 and len(j['data']['rows']) == 3 and j['data']['pages'] == 2, j['data'])
c, j1 = call('list.php?size=10&page=1&sort=name&dir=asc'); check('list: pages do not overlap', not ({r['patientId'] for r in j1['data']['rows']} & {r['patientId'] for r in j['data']['rows']}), (j1, j))
c, j = call('list.php?size=25'); check('list: 25 per page shows all 13', len(j['data']['rows']) == 13 and j['data']['pages'] == 1, j['data']['pages'])
c, j = call('list.php?size=7'); check('list: an unknown page size falls back to 10', j['data']['size'] == 10, j['data']['size'])
c, j = call('list.php?page=99'); check('list: a page past the end clamps', j['data']['page'] == j['data']['pages'], j['data'])
c, j = call('list.php?sort=age'); check('list: unknown sort 400', c == 400, c)
c, j = call('list.php?filter=weird'); check('list: unknown filter 400', c == 400, c)
c, j = call('list.php', post='manager'); check('list: manager 403', c == 403, c)

# ---- the dashboard
c, j = call('dashboard.php'); d = j['data']
check('dashboard: clients seen, visits, new clients equal the queue data', c == 200 and d['clientsSeen'] == int(sql("SELECT COUNT(DISTINCT client_id) FROM clientts WHERE service_id=3 AND (deleted IS NULL OR deleted=0) AND DATE_FORMAT(`date`,'%Y-%m')='" + TODAY[:7] + "'"))
      and d['visits'] == int(sql("SELECT COUNT(*) FROM (SELECT DISTINCT client_id,`date` FROM clientts WHERE service_id=3 AND (deleted IS NULL OR deleted=0) AND DATE_FORMAT(`date`,'%Y-%m')='" + TODAY[:7] + "') x")), d)
check('dashboard: records of the month agree with eye_visit', d['records']['total'] == int(sql("SELECT COUNT(*) FROM eye_visit WHERE DATE_FORMAT(visit_date,'%Y-%m')='" + TODAY[:7] + "'"))
      and d['records']['completed'] == int(sql("SELECT COUNT(*) FROM eye_visit WHERE status='completed' AND DATE_FORMAT(visit_date,'%Y-%m')='" + TODAY[:7] + "'"))
      and d['records']['campaign'] + d['records']['regular'] <= d['records']['total'], d['records'])
check('dashboard: distance vision counts add up to the assessed records', sum(i['count'] for i in d['distance']['items']) == d['distance']['assessed'] and d['distance']['assessed'] >= 1, d['distance'])
check('dashboard: top complaints come from the ticked symptoms', d['complaints']['top'] and d['complaints']['top'][0]['count'] >= 1 and all('label' in t for t in d['complaints']['top']), d['complaints'])
check('dashboard: prescribed-to counts', d['prescribed']['chosen'] == sum(i['count'] for i in d['prescribed']['items']) and d['prescribed']['chosen'] >= 1, d['prescribed'])
check('dashboard: six months of trends, last = this month', len(d['monthLabels']) == 6 and len(d['trendNew']) == 6 and d['trendVisits'][5] == d['visits'] and d['trendNew'][5] == d['newClients'], d)
check('dashboard: appointment book of the month', d['appointments']['scheduled'] + d['appointments']['attended'] + d['appointments']['missed'] + d['appointments']['cancelled'] == int(sql("SELECT COUNT(*) FROM eye_appointment WHERE DATE_FORMAT(appt_date,'%Y-%m')='" + TODAY[:7] + "'")), d['appointments'])
check('dashboard: nothing about stock, counselling or referral is invented', not any(k in d for k in ('stock', 'counseling', 'referrals', 'methodMix')), list(d.keys()))
c, j = call('dashboard.php?month=2020-01'); d2 = j['data']
check('dashboard: an empty month is zeros for counts and no records', c == 200 and d2['clientsSeen'] == 0 and d2['visits'] == 0 and d2['records']['total'] == 0 and d2['distance']['assessed'] == 0, d2)
c, j = call('dashboard.php?month=garbage'); check('dashboard: bad month 400', c == 400, c)
c, j = call('dashboard.php', post='manager'); check('dashboard: manager may read it', c == 200, c)
c, j = call('dashboard.php', post='cashier'); check('dashboard: cashier 403', c == 403, c)
c, j = call('appointments.php', post='manager'); check('appointments: manager 403', c == 403, c)

# ---- a centre that has not applied migration 003 keeps working (appointments say so, everything else carries on)
sql('RENAME TABLE eye_appointment TO eye_appointment_off')
c, j = call('appointments.php'); check('no migration 003: appointments 503 not_installed', c == 503 and j.get('code') == 'not_installed', (c, j))
c, j = call('list.php'); check('no migration 003: list still works, appointments:false', c == 200 and j['data']['appointments'] is False and j['data']['cards']['booked'] == 0, j['data'])
c, j = call('dashboard.php'); check('no migration 003: dashboard works, appointments null', c == 200 and j['data']['appointments'] is None and j['data']['appointmentsInstalled'] is False, j['data'])
c, j = call('visit.php', {'patient_id': 20, 'date': TODAY, 'action': 'complete'}); check('no migration 003: completing a record still works', c == 200, (c, j))
c, j = call('visit.php', {'patient_id': 20, 'date': TODAY, 'action': 'reopen'}); check('no migration 003: reopening still works', c == 200, (c, j))
sql('RENAME TABLE eye_appointment_off TO eye_appointment')

print('endpoint tests: %d passed, %d failed' % (ok, bad)); sys.exit(1 if bad else 0)
