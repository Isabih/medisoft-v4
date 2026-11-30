export function readStoredUser() {
  try {
    return JSON.parse(localStorage.getItem('medisoft.user') || '{}');
  } catch {
    return {};
  }
}

export function isAdminUser(user = readStoredUser()) {
  return user?.role === 'admin' || user?.isAdmin === true || user?.isAdmin === 'true';
}
