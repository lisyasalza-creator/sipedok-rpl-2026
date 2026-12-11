import { API } from './api.js';
import { Domain } from './domain.js';

const form = document.getElementById('application-form');
const fileInput = document.getElementById('berkas');
const message = document.getElementById('application-message');
const result = document.getElementById('ticket-result');

fileInput.addEventListener('change', () => {
  const error = Domain.validateFile(fileInput.files[0]);
  fileInput.setCustomValidity(error);
});

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  message.classList.add('hidden');
  result.classList.add('hidden');
  const validation = Domain.validateFile(fileInput.files[0]);
  if (validation) {
    message.textContent = validation;
    message.classList.remove('hidden');
    return;
  }

  const button = document.getElementById('submit-application');
  button.disabled = true;
  try {
    const response = await API.submitRequest(new FormData(form));
    document.getElementById('ticket-code').textContent = response.nomor_tiket;
    document.getElementById('track-ticket-link').href = `lacak.html?ticket=${encodeURIComponent(response.nomor_tiket)}`;
    result.classList.remove('hidden');
    form.reset();
    fileInput.setCustomValidity('');
    result.scrollIntoView({ behavior: 'smooth', block: 'center' });
  } catch (error) {
    message.textContent = error.message;
    message.classList.remove('hidden');
  } finally {
    button.disabled = false;
  }
});

document.getElementById('copy-ticket').addEventListener('click', async (event) => {
  const ticket = document.getElementById('ticket-code').textContent;
  try {
    await navigator.clipboard.writeText(ticket);
    event.currentTarget.textContent = 'Tersalin ✓';
  } catch {
    const range = document.createRange();
    range.selectNodeContents(document.getElementById('ticket-code'));
    const selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(range);
    event.currentTarget.textContent = 'Pilih tiket';
  }
});
