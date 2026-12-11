import { API } from './api.js';
import { Domain } from './domain.js';

const trackingForm = document.getElementById('tracking-form');
const trackingMessage = document.getElementById('tracking-message');
const trackingResult = document.getElementById('tracking-result');

function renderTracking(data) {
  const request = data.request;
  const history = data.history || [];
  const status = Domain.escapeHtml(request.status);
  trackingResult.innerHTML = `
    <div class="tracking-card-heading"><div><p class="eyebrow">HASIL PELACAKAN</p><h2>${Domain.escapeHtml(request.nomor_tiket)}</h2></div><span class="status-badge ${Domain.statusClass(status)}">${status}</span></div>
    <div class="request-details">
      <div><span>Nama pemohon</span><strong>${Domain.escapeHtml(request.nama_pemohon)}</strong></div>
      <div><span>Jenis dokumen</span><strong>${Domain.escapeHtml(request.jenis_dokumen)}</strong></div>
      <div><span>Tanggal pengajuan</span><strong>${Domain.formatDate(request.dibuat_pada)}</strong></div>
      <div><span>Berkas terakhir</span><strong>${Domain.escapeHtml(request.nama_file_asli)}</strong></div>
    </div>
    ${request.catatan_petugas ? `<div class="staff-note"><b>Catatan petugas</b><p>${Domain.escapeHtml(request.catatan_petugas)}</p></div>` : ''}
    <div class="timeline-heading"><p class="eyebrow">JEJAK PERMOHONAN</p><h3>Riwayat status</h3></div>
    <ol class="timeline">${history.map((item) => `<li><span class="timeline-dot"></span><div><strong>${Domain.escapeHtml(item.status_baru)}</strong><time>${Domain.formatDate(item.waktu)}</time><p>${Domain.escapeHtml(item.keterangan || 'Status diperbarui.')}</p></div></li>`).join('')}</ol>
    ${request.status === 'Perlu Revisi' ? `
      <div class="revision-box"><div><p class="eyebrow">TINDAKAN DIPERLUKAN</p><h3>Unggah berkas revisi</h3><p>Pastikan berkas sesuai catatan petugas. Format PDF/JPG/PNG, maksimal 2 MB.</p></div>
      <form id="revision-form"><input type="hidden" name="nomor_tiket" value="${Domain.escapeHtml(request.nomor_tiket)}"><label for="revision-file">Berkas revisi</label><input id="revision-file" type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png" required><p class="form-message hidden" id="revision-message" role="alert"></p><button class="button button-primary" type="submit">Kirim revisi <span>→</span></button></form></div>` : ''}
  `;
  trackingResult.classList.remove('hidden');
  const revisionForm = document.getElementById('revision-form');
  if (revisionForm) {
    const revisionFile = document.getElementById('revision-file');
    revisionFile.addEventListener('change', () => revisionFile.setCustomValidity(Domain.validateFile(revisionFile.files[0])));
    revisionForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      const notice = document.getElementById('revision-message');
      const validation = Domain.validateFile(revisionFile.files[0]);
      if (validation) {
        notice.textContent = validation;
        notice.classList.remove('hidden');
        return;
      }
      const button = revisionForm.querySelector('button');
      button.disabled = true;
      try {
        await API.revision(new FormData(revisionForm));
        await loadTicket(request.nomor_tiket);
      } catch (error) {
        notice.textContent = error.message;
        notice.classList.remove('hidden');
      } finally {
        button.disabled = false;
      }
    });
  }
}

async function loadTicket(ticket) {
  trackingMessage.classList.add('hidden');
  trackingResult.classList.add('hidden');
  try {
    renderTracking(await API.track(ticket));
  } catch (error) {
    trackingMessage.textContent = error.message;
    trackingMessage.classList.remove('hidden');
  }
}

trackingForm.addEventListener('submit', (event) => {
  event.preventDefault();
  loadTicket(document.getElementById('ticket-number').value.trim());
});

const initialTicket = new URLSearchParams(window.location.search).get('ticket');
if (initialTicket) {
  document.getElementById('ticket-number').value = initialTicket;
  loadTicket(initialTicket);
}
