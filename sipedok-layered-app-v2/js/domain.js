// Domain layer: validation rules and workflow constants.
export const Domain = (() => {
  const STATUSES = ['Diajukan', 'Diperiksa', 'Perlu Revisi', 'Disetujui', 'Ditolak', 'Selesai'];
  const MAX_FILE_SIZE = 2 * 1024 * 1024;
  const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];

  function validateFile(file) {
    if (!file) return 'Pilih berkas persyaratan terlebih dahulu.';
    const extension = file.name.split('.').pop().toLowerCase();
    if (!ALLOWED_EXTENSIONS.includes(extension)) return 'Format berkas harus PDF, JPG, atau PNG.';
    if (file.size < 1 || file.size > MAX_FILE_SIZE) return 'Ukuran berkas harus lebih dari 0 dan maksimal 2 MB.';
    return '';
  }

  function escapeHtml(value = '') {
    return String(value).replace(/[&<>"']/g, (char) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[char]);
  }

  function statusClass(status) {
    return `status-${String(status).toLowerCase().replace(/\s+/g, '-')}`;
  }

  function formatDate(value) {
    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
  }

  return { STATUSES, validateFile, escapeHtml, statusClass, formatDate };
})();
