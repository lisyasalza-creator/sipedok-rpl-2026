<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'public_summary') {
        $row = db()->query(
            "SELECT COUNT(*) AS total,
                    SUM(status NOT IN ('Selesai', 'Ditolak')) AS aktif,
                    SUM(status = 'Selesai') AS selesai
             FROM permohonan"
        )->fetch();
        json_response(['ok' => true, 'summary' => [
            'total' => (int) $row['total'],
            'aktif' => (int) $row['aktif'],
            'selesai' => (int) $row['selesai'],
        ]]);
    }

    if ($action === 'summary') {
        require_user();
        $rows = db()->query("SELECT status, COUNT(*) AS jumlah FROM permohonan GROUP BY status")->fetchAll();
        $counts = array_fill_keys(['Diajukan', 'Diperiksa', 'Perlu Revisi', 'Disetujui', 'Ditolak', 'Selesai'], 0);
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['jumlah'];
        }
        json_response(['ok' => true, 'counts' => $counts]);
    }

    if ($action === 'list') {
        require_user();
        $status = trim((string) ($_GET['status'] ?? ''));
        $ticket = trim((string) ($_GET['ticket'] ?? ''));
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'status = ?';
            $params[] = $status;
        }
        if ($ticket !== '') {
            $where[] = 'nomor_tiket LIKE ?';
            $params[] = '%' . $ticket . '%';
        }
        $sql = 'SELECT * FROM permohonan' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY dibuat_pada DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        json_response(['ok' => true, 'requests' => $stmt->fetchAll()]);
    }

    if ($action === 'track') {
        $ticket = trim((string) ($_GET['ticket'] ?? ''));
        if ($ticket === '') {
            json_response(['ok' => false, 'message' => 'Nomor tiket wajib diisi.'], 422);
        }
        $stmt = db()->prepare('SELECT * FROM permohonan WHERE nomor_tiket = ?');
        $stmt->execute([$ticket]);
        $request = $stmt->fetch();
        if (!$request) {
            json_response(['ok' => false, 'message' => 'Permohonan dengan nomor tiket tersebut tidak ditemukan.'], 404);
        }
        $history = db()->prepare('SELECT status_baru, keterangan, oleh, waktu FROM riwayat_status WHERE id_permohonan = ? ORDER BY waktu, id_riwayat');
        $history->execute([$request['id_permohonan']]);
        json_response([
            'ok' => true,
            'request' => public_request($request),
            'history' => $history->fetchAll(),
        ]);
    }
    json_response(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 404);
}

if ($method === 'POST' && $action === 'update_status') {
    $user = require_user();
    $data = request_json();
    $ticket = trim((string) ($data['nomor_tiket'] ?? ''));
    $status = trim((string) ($data['status'] ?? ''));
    $note = trim((string) ($data['catatan'] ?? ''));
    $validStatuses = ['Diajukan', 'Diperiksa', 'Perlu Revisi', 'Disetujui', 'Ditolak', 'Selesai'];
    if ($ticket === '' || !in_array($status, $validStatuses, true)) {
        json_response(['ok' => false, 'message' => 'Nomor tiket atau status tidak valid.'], 422);
    }
    if (in_array($status, ['Perlu Revisi', 'Ditolak'], true) && $note === '') {
        json_response(['ok' => false, 'message' => 'Catatan wajib diisi untuk status Perlu Revisi atau Ditolak.'], 422);
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare('SELECT id_permohonan FROM permohonan WHERE nomor_tiket = ? FOR UPDATE');
        $find->execute([$ticket]);
        $request = $find->fetch();
        if (!$request) {
            $pdo->rollBack();
            json_response(['ok' => false, 'message' => 'Permohonan tidak ditemukan.'], 404);
        }
        $update = $pdo->prepare('UPDATE permohonan SET status = ?, catatan_petugas = ? WHERE id_permohonan = ?');
        $update->execute([$status, $note !== '' ? $note : null, $request['id_permohonan']]);
        $history = $pdo->prepare('INSERT INTO riwayat_status (id_permohonan, status_baru, keterangan, oleh) VALUES (?, ?, ?, ?)');
        $history->execute([$request['id_permohonan'], $status, $note !== '' ? $note : null, $user['nama_lengkap']]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
    json_response(['ok' => true, 'message' => 'Status permohonan berhasil diperbarui.']);
}

if ($method === 'POST') {
    $file = $_FILES['berkas'] ?? [];
    try {
        $stored = store_upload($file);
        if ($action === 'revision') {
            $ticket = trim((string) ($_POST['nomor_tiket'] ?? ''));
            if ($ticket === '') {
                @unlink(SIPEDOK_UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($stored['path']));
                json_response(['ok' => false, 'message' => 'Nomor tiket wajib diisi.'], 422);
            }
            $pdo = db();
            $pdo->beginTransaction();
            $find = $pdo->prepare("SELECT id_permohonan, path_file FROM permohonan WHERE nomor_tiket = ? AND status = 'Perlu Revisi' FOR UPDATE");
            $find->execute([$ticket]);
            $request = $find->fetch();
            if (!$request) {
                $pdo->rollBack();
                @unlink(SIPEDOK_UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($stored['path']));
                json_response(['ok' => false, 'message' => 'Tiket tidak ditemukan atau tidak sedang menunggu revisi.'], 409);
            }
            $update = $pdo->prepare("UPDATE permohonan SET nama_file_asli = ?, path_file = ?, ukuran_kb = ?, status = 'Diajukan', catatan_petugas = NULL WHERE id_permohonan = ?");
            $update->execute([$stored['original'], $stored['path'], round($stored['size'] / 1024, 2), $request['id_permohonan']]);
            $history = $pdo->prepare("INSERT INTO riwayat_status (id_permohonan, status_baru, keterangan, oleh) VALUES (?, 'Diajukan', 'Berkas revisi dikirim oleh pemohon.', 'Pemohon')");
            $history->execute([$request['id_permohonan']]);
            $pdo->commit();
            if ($request['path_file'] !== '') {
                @unlink(SIPEDOK_UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($request['path_file']));
            }
            json_response(['ok' => true, 'message' => 'Berkas revisi berhasil dikirim. Status kembali menjadi Diajukan.']);
        }

        if ($action !== '') {
            @unlink(SIPEDOK_UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($stored['path']));
            json_response(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 404);
        }
        $name = trim((string) ($_POST['nama_pemohon'] ?? ''));
        $identity = trim((string) ($_POST['nomor_identitas'] ?? ''));
        $email = trim((string) ($_POST['email_pemohon'] ?? ''));
        $phone = trim((string) ($_POST['no_hp'] ?? ''));
        $document = trim((string) ($_POST['jenis_dokumen'] ?? ''));
        $allowedDocuments = [
            'Surat Keterangan Aktif Kuliah',
            'Surat Pengantar Penelitian / KP',
            'Surat Keterangan Bebas Laboratorium',
            'Legalisir Transkrip / Dokumen Akademik',
        ];
        if ($name === '' || mb_strlen($name) > 120 || $identity === '' || mb_strlen($identity) > 40 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190 ||
            !preg_match('/^[0-9+().\-\s]{6,30}$/', $phone) ||
            !in_array($document, $allowedDocuments, true)) {
            @unlink(SIPEDOK_UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($stored['path']));
            json_response(['ok' => false, 'message' => 'Lengkapi semua data pemohon dengan format yang benar.'], 422);
        }
        $pdo = db();
        $pdo->beginTransaction();
        $placeholderTicket = 'P-' . bin2hex(random_bytes(6));
        $insert = $pdo->prepare(
            "INSERT INTO permohonan (nomor_tiket, nama_pemohon, nomor_identitas, email_pemohon, no_hp, jenis_dokumen, nama_file_asli, path_file, ukuran_kb, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Diajukan')"
        );
        $insert->execute([$placeholderTicket, $name, $identity, $email, $phone, $document, $stored['original'], $stored['path'], round($stored['size'] / 1024, 2)]);
        $id = (int) $pdo->lastInsertId();
        $ticket = 'TIK-2026-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE permohonan SET nomor_tiket = ? WHERE id_permohonan = ?')->execute([$ticket, $id]);
        $pdo->prepare("INSERT INTO riwayat_status (id_permohonan, status_baru, keterangan, oleh) VALUES (?, 'Diajukan', 'Permohonan diterima.', ?)")->execute([$id, $name]);
        $pdo->commit();
        json_response(['ok' => true, 'message' => 'Permohonan berhasil diajukan.', 'nomor_tiket' => $ticket], 201);
    } catch (RuntimeException $error) {
        json_response(['ok' => false, 'message' => $error->getMessage()], 422);
    } catch (Throwable $error) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (isset($stored['path'])) {
            @unlink(SIPEDOK_UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($stored['path']));
        }
        throw $error;
    }
}

json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
