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

  const selectedClient = useMemo(
    () => clients.find((c) => normalizeIdentifier(c.id) === normalizeIdentifier(value))
      || clients.find((c) => [c.id, c.patientId, c.patientCode, c.patient_code, c.code]
      .some((identifier) => normalizeIdentifier(identifier) === normalizeIdentifier(value))),
    [clients, value]
  );

  useEffect(() => {
    if (selectedClient && !clientListOpen) {
      setClientQuery(clientLabel(selectedClient));
    }
  }, [selectedClient, clientListOpen]);

  const filteredClients = useMemo(() => {
    const query = searchable(clientQuery.trim());
    return clients
      .filter((client) => {
        if (!query) return true;
        return [
          client.fullName,
          client.patientId,
          client.code,
          client.id,
          client.nationalId,
          client.nida,
          client.phone,
          client.tracnet,
          client.upid
        ].some((val) => searchable(val).includes(query));
      })
      .slice(0, 12);
  }, [clients, clientQuery]);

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
          {filteredClients.length === 0 && <div className="client-option muted">No client found</div>}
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
              <span>{client.patientId || client.code || client.id}</span>
              <small>{client.sex || 'Unknown sex'} / {client.age ?? 'N/A'} years / {client.phone || 'No phone'}</small>
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
