import axiosClient, { apiRoute } from '../api/axiosClient.js';

const tests = ['CD4', 'Viral load', 'Creatinine', 'ALT/AST', 'Hemoglobin', 'TB tests'];

export default function LabRequest({ clients = [], onSaved }) {
  async function submit(event) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const payload = Object.fromEntries(form.entries());
    payload.labTests = form.getAll('labTests');
    await axiosClient.post('', payload, apiRoute('labs'));
    onSaved?.();
  }

  return (
    <form className="panel form-grid" onSubmit={submit}>
      <h2>Lab Requests</h2>
      <label>Client<select name="clientId">{clients.map((c) => <option key={c.id} value={c.id}>{c.fullName}</option>)}</select></label>
      <label>Request date<input name="date" type="date" /></label>
      {tests.map((test) => <label key={test}><input type="checkbox" name="labTests" value={test} /> {test}</label>)}
      <label>Other tests<input name="otherTests" /></label>
      <button>Save lab request</button>
    </form>
  );
}
