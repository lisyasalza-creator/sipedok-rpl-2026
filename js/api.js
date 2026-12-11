// Data access layer: all browser/server communication passes through this module.
export const API = (() => {
  async function request(url, options = {}) {
    const response = await fetch(url, { credentials: 'same-origin', ...options });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || data.ok === false) {
      throw new Error(data.message || `Permintaan gagal (${response.status}).`);
    }
    return data;
  }

  const json = (body) => ({
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body)
  });

  return {
    me: () => request('api/auth.php?action=me'),
    login: (username, password) => request('api/auth.php?action=login', json({ username, password })),
    logout: () => request('api/auth.php?action=logout', { method: 'POST' }),
    submitRequest: (formData) => request('api/permohonan.php', { method: 'POST', body: formData }),
    track: (ticket) => request(`api/permohonan.php?action=track&ticket=${encodeURIComponent(ticket)}`),
    revision: (formData) => request('api/permohonan.php?action=revision', { method: 'POST', body: formData }),
    publicSummary: () => request('api/permohonan.php?action=public_summary'),
    requests: (status = '', ticket = '') => request(`api/permohonan.php?action=list&status=${encodeURIComponent(status)}&ticket=${encodeURIComponent(ticket)}`),
    summary: () => request('api/permohonan.php?action=summary'),
    updateStatus: (payload) => request('api/permohonan.php?action=update_status', json(payload)),
    users: () => request('api/users.php'),
    addUser: (payload) => request('api/users.php', json(payload))
  };
})();
