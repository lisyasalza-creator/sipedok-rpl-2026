CREATE DATABASE IF NOT EXISTS sipedok_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE sipedok_db;

CREATE TABLE IF NOT EXISTS users (
  id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  nama_lengkap VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  peran ENUM('Petugas', 'Administrator') NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permohonan (
  id_permohonan BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nomor_tiket VARCHAR(20) NOT NULL UNIQUE,
  nama_pemohon VARCHAR(120) NOT NULL,
  nomor_identitas VARCHAR(40) NOT NULL,
  email_pemohon VARCHAR(190) NOT NULL,
  no_hp VARCHAR(30) NOT NULL,
  jenis_dokumen VARCHAR(150) NOT NULL,
  nama_file_asli VARCHAR(255) NOT NULL,
  path_file VARCHAR(255) NOT NULL,
  ukuran_kb DECIMAL(8,2) NOT NULL,
  status ENUM('Diajukan', 'Diperiksa', 'Perlu Revisi', 'Disetujui', 'Ditolak', 'Selesai')
    NOT NULL DEFAULT 'Diajukan',
  catatan_petugas TEXT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_permohonan_status (status),
  INDEX idx_permohonan_nama (nama_pemohon)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS riwayat_status (
  id_riwayat BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_permohonan BIGINT UNSIGNED NOT NULL,
  status_baru ENUM('Diajukan', 'Diperiksa', 'Perlu Revisi', 'Disetujui', 'Ditolak', 'Selesai')
    NOT NULL,
  keterangan TEXT NULL,
  oleh VARCHAR(120) NOT NULL,
  waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_riwayat_permohonan (id_permohonan, waktu),
  CONSTRAINT fk_riwayat_permohonan
    FOREIGN KEY (id_permohonan) REFERENCES permohonan (id_permohonan)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- Hash default ini adalah hash bcrypt untuk kata sandi 123456.
INSERT INTO users (username, nama_lengkap, password_hash, peran)
VALUES
  ('petugas', 'Petugas Administrasi', '$2y$12$jiUdGJnElX6MXPlLECgr5.un9PCaXHg4wGsN4xRv7SG751geW11zq', 'Petugas'),
  ('admin', 'Administrator SIPEDOK', '$2y$12$jiUdGJnElX6MXPlLECgr5.un9PCaXHg4wGsN4xRv7SG751geW11zq', 'Administrator')
ON DUPLICATE KEY UPDATE username = VALUES(username);

INSERT INTO permohonan
  (nomor_tiket, nama_pemohon, nomor_identitas, email_pemohon, no_hp, jenis_dokumen,
   nama_file_asli, path_file, ukuran_kb, status, catatan_petugas)
VALUES
  ('TIK-2026-0001', 'Nadia Putri', '202601001', 'nadia@example.test', '081234567801',
   'Surat Keterangan Aktif Kuliah', 'contoh-nadia.pdf', '', 0, 'Diajukan', NULL),
  ('TIK-2026-0002', 'Raka Pratama', '202601002', 'raka@example.test', '081234567802',
   'Surat Pengantar Penelitian / KP', 'contoh-raka.pdf', '', 0, 'Diperiksa', 'Berkas sedang diverifikasi.'),
  ('TIK-2026-0003', 'Siti Maharani', '202601003', 'siti@example.test', '081234567803',
   'Surat Keterangan Bebas Laboratorium', 'contoh-siti.pdf', '', 0, 'Perlu Revisi', 'Mohon unggah dokumen yang terbaca jelas.')
ON DUPLICATE KEY UPDATE nomor_tiket = VALUES(nomor_tiket);

INSERT INTO riwayat_status (id_permohonan, status_baru, keterangan, oleh)
SELECT seed.id_permohonan, seed.status_baru, seed.keterangan, 'Data contoh'
FROM (
  SELECT p.id_permohonan, p.nomor_tiket, 'Diajukan' AS status_baru,
         'Permohonan diterima.' AS keterangan, 1 AS urutan
  FROM permohonan p WHERE p.nomor_tiket IN ('TIK-2026-0001', 'TIK-2026-0002', 'TIK-2026-0003')
  UNION ALL
  SELECT p.id_permohonan, p.nomor_tiket, 'Diperiksa',
         'Berkas sedang diverifikasi.', 2
  FROM permohonan p WHERE p.nomor_tiket IN ('TIK-2026-0002', 'TIK-2026-0003')
  UNION ALL
  SELECT p.id_permohonan, p.nomor_tiket, p.status, p.catatan_petugas, 3
  FROM permohonan p WHERE p.nomor_tiket IN ('TIK-2026-0002', 'TIK-2026-0003')
) AS seed
WHERE NOT EXISTS (
  SELECT 1 FROM riwayat_status r
  WHERE r.id_permohonan = seed.id_permohonan
    AND r.status_baru = seed.status_baru
    AND r.oleh = 'Data contoh'
)
ORDER BY seed.id_permohonan, seed.urutan;
