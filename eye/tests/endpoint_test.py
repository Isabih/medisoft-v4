#!/usr/bin/env python3
"""Eye-care endpoint test: drives eye/api/*.php over HTTP against the SCRATCH database.
Usage: python3 endpoint_test.py http://127.0.0.1:8100   (server started with tests/README.md instructions)"""
import json, sys, urllib.request, urllib.error, datetime
BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8100') + '/eye/api/'
TODAY = datetime.date.today().isoformat()
ok = bad = 0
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

print('endpoint tests: %d passed, %d failed' % (ok, bad)); sys.exit(1 if bad else 0)
