import { API } from './api.js';

API.publicSummary().then(({ summary }) => {
  document.getElementById('public-total').textContent = summary.total;
  document.getElementById('public-active').textContent = summary.aktif;
  document.getElementById('public-complete').textContent = summary.selesai;
}).catch(() => {
  ['public-total', 'public-active', 'public-complete'].forEach((id) => {
    document.getElementById(id).textContent = '—';
  });
  const message = document.getElementById('public-stats-message');
  message.textContent = 'Statistik belum dapat dimuat.';
  message.classList.remove('hidden');
});
