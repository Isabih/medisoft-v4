import React, { useEffect } from 'react';
import { createPortal } from 'react-dom';
import { UserPlus, X } from 'lucide-react';
import RegisterClient from '../pages/RegisterClient.jsx';

/*
 * 12 Dec 2026: "Client Registration" (Add New Client / Existing) in the Medisoft record popup, over the page
 * the user is on, like Client directory > Profile (ms-recmodal, see style.css). The page itself is unchanged:
 * same tabs, form, summary card and Clear form / Save & send to queue bar. After a save the popup stays open
 * (the success message shows, Clear form starts the next client); ✕ / Esc / a click outside close it.
 */
export default function RegisterClientModal({ clients = [], onClose, onSaved, waitingQueue = [] }) {
  useEffect(() => {
    const onKey = (e) => { if (e.key === 'Escape') onClose?.(); };
    document.addEventListener('keydown', onKey);
    const prevOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    return () => { document.removeEventListener('keydown', onKey); document.body.style.overflow = prevOverflow; };
  }, [onClose]);

  return createPortal(
    <div className="ms-recmodal-overlay" role="dialog" aria-modal="true" aria-labelledby="msRegisterTitle" onClick={() => onClose?.()}>
      <div className="ms-recmodal ms-recmodal--demo" onClick={(e) => e.stopPropagation()}>
        <div className="ms-recmodal-bar">
          <UserPlus size={16} className="ms-recmodal-icon" aria-hidden="true" />
          <b id="msRegisterTitle">Client Registration</b>
          <span className="ms-recmodal-hint">Esc to close</span>
          <button type="button" className="ms-recmodal-close" onClick={() => onClose?.()} aria-label="Close">
            <X size={16} />
          </button>
        </div>
        <div className="ms-recmodal-body ms-recmodal-body--demo">
          <RegisterClient clients={clients} onSaved={onSaved} waitingQueue={waitingQueue} />
        </div>
      </div>
    </div>,
    document.body
  );
}
