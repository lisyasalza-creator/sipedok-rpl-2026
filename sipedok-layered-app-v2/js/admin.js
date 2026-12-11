import { API } from './api.js';
import { Domain } from './domain.js';

const byId = (id) => document.getElementById(id);
let statusDialog;

function showMessage(element, text, success = false) {
  element.textContent = text;
  element.classList.toggle('success', success);
  element.classList.remove('hidden');
}

function renderSummary(counts) {
  byId('summary-grid').innerHTML = Domain.STATUSES.map((status, index) => `
    <article class="summary-card summary-${index + 1}"><span class="summary-label">${Domain.escapeHtml(status)}</span>
      <strong>${Number(counts[status] || 0)}</strong><span class="summary-caption">permohonan</span></article>
  `).join('');
}

function renderRequests(requests) {
  const body = byId('requests-body');
  byId('empty-requests').classList.toggle('hidden', requests.length !== 0);
  body.innerHTML = requests.map((request) => {
    const ticket = Domain.escapeHtml(request.nomor_tiket);
    const name = Domain.escapeHtml(request.nama_pemohon);
    const file = request.path_file
      ? `<a class="file-link" href="api/file.php?ticket=${encodeURIComponent(request.nomor_tiket)}" target="_blank" rel="noopener">${Domain.escapeHtml(request.nama_file_asli)} ↗</a>`
      : '<span class="muted">Tidak tersedia</span>';
    return `<tr><td><strong class="ticket-cell">${ticket}</strong><span class="cell-sub">${name}</span></td>
      <td>${Domain.escapeHtml(request.jenis_dokumen)}</td><td>${file}<span class="cell-sub">${Number(request.ukuran_kb).toFixed(0)} KB</span></td>
      <td><span class="status-badge ${Domain.statusClass(request.status)}">${Domain.escapeHtml(request.status)}</span></td>
      <td>${Domain.formatDate(request.diperbarui_pada)}</td>
      <td><button class="small-action" type="button" data-ticket="${ticket}" data-status="${Domain.escapeHtml(request.status)}">Ubah status ↗</button>${request.catatan_petugas ? `<span class="cell-sub">${Domain.escapeHtml(request.catatan_petugas)}</span>` : ''}</td></tr>`;
  }).join('');
  body.querySelectorAll('[data-ticket]').forEach((button) => {
    button.addEventListener('click', () => openStatusDialog(button.dataset.ticket, button.dataset.status));
  });
}

async function refreshDashboard() {
  const message = byId('dashboard-message');
  message.classList.add('hidden');
  try {
    const [summary, list] = await Promise.all([
      API.summary(),
      API.requests(byId('status-filter').value, byId('ticket-search').value.trim())
    ]);
    renderSummary(summary.counts);
    renderRequests(list.requests);
  } catch (error) {
    showMessage(message, error.message);
    if (error.message.includes('Sesi login')) window.location.replace('login.html');
  }
}

function openStatusDialog(ticket, status) {
  byId('dialog-ticket').textContent = ticket;
  byId('dialog-ticket-value').value = ticket;
  byId('new-status').value = status;
  byId('status-note').value = '';
  byId('status-message').classList.add('hidden');
  statusDialog.showModal();
}

async function loadUsers() {
  const response = await API.users();
  byId('users-body').innerHTML = response.users.map((user) => `
    <tr><td>${Domain.escapeHtml(user.nama_lengkap)}</td><td><code>${Domain.escapeHtml(user.username)}</code></td>
    <td><span class="role-badge">${Domain.escapeHtml(user.peran)}</span></td><td>${Domain.formatDate(user.dibuat_pada)}</td></tr>
  `).join('');
}

async function initialize() {
  statusDialog = byId('status-dialog');
  byId('today-label').textContent = new Intl.DateTimeFormat('id-ID', { dateStyle: 'full' }).format(new Date());
  Domain.STATUSES.forEach((status) => {
    const filterOption = new Option(status, status);
    const actionOption = new Option(status, status);
    byId('status-filter').append(filterOption);
    byId('new-status').append(actionOption);
  });

  try {
    const { user } = await API.me();
    if (!user || !['Petugas', 'Administrator'].includes(user.peran)) {
      window.location.replace('login.html');
      return;
    }
    byId('user-name').textContent = `${user.nama_lengkap} · ${user.peran}`;
    document.body.classList.remove('auth-pending');
    if (user.peran === 'Administrator') {
      byId('users-tab').classList.remove('hidden');
    }
  } catch {
    window.location.replace('login.html');
    return;
  }

  await refreshDashboard();
  byId('status-filter').addEventListener('change', refreshDashboard);
  byId('ticket-search').addEventListener('input', refreshDashboard);
  byId('logout-button').addEventListener('click', async () => {
    try {
      await API.logout();
      window.location.replace('login.html');
    } catch (error) {
      showMessage(byId('dashboard-message'), error.message);
    }
  });
  document.querySelectorAll('.tab-button').forEach((button) => {
    button.addEventListener('click', async () => {
      document.querySelectorAll('.tab-button').forEach((tab) => tab.classList.toggle('active', tab === button));
      document.querySelectorAll('.dashboard-panel').forEach((panel) => panel.classList.toggle('hidden', panel.id !== button.dataset.tab));
      if (button.dataset.tab === 'users-panel') {
        try {
          await loadUsers();
        } catch (error) {
          showMessage(byId('user-message'), error.message);
        }
      }
    });
  });
  byId('close-dialog').addEventListener('click', () => statusDialog.close());
  byId('cancel-dialog').addEventListener('click', () => statusDialog.close());
  byId('status-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const status = byId('new-status').value;
    const note = byId('status-note').value.trim();
    if (['Perlu Revisi', 'Ditolak'].includes(status) && !note) {
      showMessage(byId('status-message'), 'Catatan wajib diisi untuk status Perlu Revisi atau Ditolak.');
      return;
    }
    try {
      await API.updateStatus({ nomor_tiket: byId('dialog-ticket-value').value, status, catatan: note });
      statusDialog.close();
      await refreshDashboard();
    } catch (error) {
      showMessage(byId('status-message'), error.message);
    }
  });
  byId('user-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const message = byId('user-message');
    message.classList.add('hidden');
    try {
      await API.addUser({
        nama_lengkap: byId('new-name').value.trim(),
        username: byId('new-username').value.trim(),
        password: byId('new-password').value,
        peran: byId('new-role').value
      });
      event.currentTarget.reset();
      await loadUsers();
      showMessage(message, 'Akun berhasil ditambahkan.', true);
    } catch (error) {
      showMessage(message, error.message);
    }
  });
}

initialize();
