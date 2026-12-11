import { API } from './api.js';

const form = document.getElementById('login-form');
const message = document.getElementById('login-message');

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  message.classList.add('hidden');
  const button = form.querySelector('button[type="submit"]');
  button.disabled = true;
  try {
    const { user } = await API.login(
      document.getElementById('username').value.trim(),
      document.getElementById('password').value
    );
    if (!['Petugas', 'Administrator'].includes(user.peran)) {
      throw new Error('Akun ini tidak memiliki akses petugas.');
    }
    window.location.assign('admin.html');
  } catch (error) {
    message.textContent = error.message;
    message.classList.remove('hidden');
  } finally {
    button.disabled = false;
  }
});
