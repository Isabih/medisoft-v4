export function isInsideMedisoft() {
  return window.location.pathname.includes('/medisoft/');
}

export function medisoftLoginUrl() {
  return isInsideMedisoft() ? '../login.php' : 'login.php';
}

export function medisoftHomeUrl() {
  return isInsideMedisoft() ? '../applications1x.php' : '../medisoft/applications1x.php';
}

export function hivBrandLogoSrc() {
  return isInsideMedisoft() ? '../img/icon.jpg' : '../medisoft/img/icon.jpg';
}

export function resolveDeepLinkClient(clients = []) {
  const params = new URLSearchParams(window.location.search);
  const raw = (params.get('client_id') || params.get('patient_id') || '').trim();
  if (!raw) return null;

  const numeric = parseInt(raw, 10);
  const paddedHivId = Number.isFinite(numeric) && numeric > 0
    ? `HIV-${String(numeric).padStart(4, '0')}`
    : '';
  const plainHivId = Number.isFinite(numeric) && numeric > 0 ? `HIV-${numeric}` : '';

  return clients.find((client) => {
    const values = [
      client.id,
      client.patientId,
      client.patient_id,
      client.code,
      client.client_id,
      client.medisoftId
    ].map((value) => String(value ?? ''));
    return values.includes(raw) || (paddedHivId && values.includes(paddedHivId)) || (plainHivId && values.includes(plainHivId));
  }) || (paddedHivId ? { id: paddedHivId } : null);
}
