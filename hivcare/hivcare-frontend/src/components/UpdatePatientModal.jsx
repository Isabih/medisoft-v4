import React, { useEffect } from 'react';
import { createPortal } from 'react-dom';
import { User, X } from 'lucide-react';
import RegisterClient from '../pages/RegisterClient.jsx';

/*
 * 12 Dec 2026: Update patient - the one popup used to update a patient's details, everywhere in HIV Care:
 *   - Client Registration > Existing > "Update HIV" / "Edit"
 *   - Client profile > Edit demographics (Client directory popup and the profile page)
 * The Medisoft record popup (ms-recmodal, see style.css), in front of any other popup (--top). Inside: the same
 * patient form (RegisterClient with editClientId), already filled in, with Cancel / Update patient at the bottom.
 * Esc / ✕ / Cancel / a click outside close only this popup.
 * Looks exactly like the Client profile popup (Client directory > Profile): same size, white bar with the person
 * icon, "Name · #code", "Esc to close" and the round close button.
 */
export default function UpdatePatientModal({ clientId, client = null, clients = [], onClose, onSaved }) {
  useEffect(() => {
    /* capture + stop: Esc closes this popup only, not the one behind it */
    const onKey = (e) => { if (e.key === 'Escape') { e.stopImmediatePropagation(); onClose?.(); } };
    document.addEventListener('keydown', onKey, true);
    const prevOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    return () => { document.removeEventListener('keydown', onKey, true); document.body.style.overflow = prevOverflow; };
  }, [onClose]);

  const id = clientId ?? client?.id;
  const c = client || clients.find((x) => String(x.id) === String(id)) || {};
  const name = c.fullName || c.clientName || c.name || '';
  const code = c.patientId || c.code || id;

  return createPortal(
    <div className="ms-recmodal-overlay ms-recmodal-overlay--top" role="dialog" aria-modal="true"
         aria-labelledby="msUpdatePatientTitle" onClick={() => onClose?.()}>
      <div className="ms-recmodal" onClick={(e) => e.stopPropagation()}>
        <div className="ms-recmodal-bar">
          <User size={16} className="ms-recmodal-icon" aria-hidden="true" />
          <b id="msUpdatePatientTitle">{name ? `${name} · #${code}` : `#${code}`}</b>
          <span className="ms-recmodal-hint">Esc to close</span>
          <button type="button" className="ms-recmodal-close" onClick={() => onClose?.()} aria-label="Close">
            <X size={16} />
          </button>
        </div>
        <div className="ms-recmodal-body ms-recmodal-body--demo">
          <RegisterClient clients={clients} editClientId={id} onCancel={() => onClose?.()} onSaved={onSaved} />
        </div>
      </div>
    </div>,
    document.body
  );
}
