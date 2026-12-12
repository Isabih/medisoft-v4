import React, { useMemo, useState, useEffect } from 'react';

function clientLabel(client) {
  if (!client) return '';
  return `${client.fullName || 'Unnamed client'} - ${client.patientId || client.code || client.id}`;
}

function searchable(value) {
  return String(value || '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase();
}

function normalizeIdentifier(value) {
  return String(value || '').toLowerCase().replace(/[^a-z0-9]/g, '');
}

export default function ClientSearchInput({ clients = [], value, onChange, placeholder = "Search by name, ID, phone..." }) {
  const [clientQuery, setClientQuery] = useState('');
  const [clientListOpen, setClientListOpen] = useState(false);

  /* 12 Dec 2026: an empty box selects nobody. normalizeIdentifier(undefined) is '' too, so an empty value
     "matched" the first client that lacks one of the id fields and every new form showed that patient. */
  const selectedClient = useMemo(
    () => !normalizeIdentifier(value) ? undefined : clients.find((c) => normalizeIdentifier(c.id) === normalizeIdentifier(value))
      || clients.find((c) => [c.id, c.patientId, c.patientCode, c.patient_code, c.code]
      .some((identifier) => normalizeIdentifier(identifier) !== '' && normalizeIdentifier(identifier) === normalizeIdentifier(value))),
    [clients, value]
  );

  useEffect(() => {
    if (selectedClient && !clientListOpen) {
      setClientQuery(clientLabel(selectedClient));
    }
    /* 12 Dec 2026: no client chosen (new form, Reset, another page) -> the box is empty too. It kept the last
       "Name - code" text, so a form looked filled with a client that was not selected. */
    if (!value && !clientListOpen) {
      setClientQuery('');
    }
  }, [selectedClient, clientListOpen, value]);

  const filteredClients = useMemo(() => {
    const raw = clientQuery.trim();
    if (!raw) return [];
    /* 12 Dec 2026: the box shows the chosen client as "Name - code"; clicking it searched that whole text and
       answered "No client found". The chosen client is now listed, and a text with several words
       ("basesa 0023", "Name - code") matches when every word is found in the name or an ID. */
    if (selectedClient && raw === clientLabel(selectedClient)) return [selectedClient];
    const words = searchable(raw).split(/[\s\-·,]+/).filter((w) => w.length > 0);
    const q = searchable(raw);
    const qid = normalizeIdentifier(raw);
    const idFields = (c) => [c.id, c.patientId, c.patientCode, c.patient_code, c.code, c.nationalId, c.nida, c.tracnet, c.upid];
    const textFields = (c) => [
      c.fullName, c.phone, c.secondaryPhone, c.relativeName, c.relativePhone,
      c.district, c.sector, c.cell, c.province, c.entryPoint, c.statusLabel
    ];
    const scored = [];
    for (const client of clients) {
      let score = -1;
      if (qid && idFields(client).some((v) => normalizeIdentifier(v) === qid)) {
        score = 100;
      } else {
        const name = searchable(client.fullName);
        const tokens = name.split(/\s+/).filter(Boolean);
        if (name === q) score = 90;
        else if (name.startsWith(q) || tokens.some((t) => t.startsWith(q))) score = 75;
        else if (idFields(client).some((v) => searchable(v).includes(q))) score = 60;
        else if (searchable(client.fullName).includes(q)) score = 50;
        else if (textFields(client).some((v) => searchable(v).includes(q))) score = 40;
      }
      if (score < 0 && words.length > 1) {
        const hay = [client.fullName, ...idFields(client), client.phone].map(searchable).join(' ');
        const hayId = idFields(client).map(normalizeIdentifier).join(' ');
        if (words.every((w) => hay.includes(w) || hayId.includes(normalizeIdentifier(w)))) score = 30;
      }
      if (score >= 0) scored.push({ client, score });
    }
    return scored.sort((a, b) => b.score - a.score).slice(0, 15).map((x) => x.client);
  }, [clients, clientQuery, selectedClient]);

  return (
    <div style={{ position: 'relative' }}>
      <input
        type="search"
        value={clientQuery}
        placeholder={placeholder}
        onFocus={(event) => {
          if (!selectedClient) setClientQuery('');
          setClientListOpen(true);
          event.currentTarget.select();
        }}
        onBlur={() => setTimeout(() => setClientListOpen(false), 200)}
        onChange={(event) => {
          setClientQuery(event.target.value);
          setClientListOpen(true);
          if (selectedClient) {
            onChange('');
          }
        }}
      />
      {clientListOpen && (
        <div className="client-listbox" role="listbox">
          {!clientQuery.trim() && <div className="client-option muted">Type a name, ID, phone or UPID to search…</div>}
          {clientQuery.trim() && filteredClients.length === 0 && <div className="client-option muted">No client found</div>}
          {filteredClients.map((client) => (
            <button
              key={client.id}
              type="button"
              className={value === client.id ? 'client-option selected' : 'client-option'}
              onMouseDown={(event) => event.preventDefault()}
              onClick={() => {
                onChange(client.id);
                setClientQuery(clientLabel(client));
                setClientListOpen(false);
              }}
            >
              <strong>{client.fullName}</strong>
              <span>{client.patientId || client.code || client.id}{client.upid ? ` · UPID ${client.upid}` : ''}</span>
              <small>{client.sex || 'Unknown sex'} / {client.age ?? 'N/A'} years / {client.phone || 'No phone'}</small>
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
