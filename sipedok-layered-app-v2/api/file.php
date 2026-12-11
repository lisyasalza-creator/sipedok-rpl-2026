<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_user();

$ticket = trim((string) ($_GET['ticket'] ?? ''));
$stmt = db()->prepare('SELECT nama_file_asli, path_file FROM permohonan WHERE nomor_tiket = ?');
$stmt->execute([$ticket]);
$request = $stmt->fetch();
if (!$request || $request['path_file'] === '') {
    json_response(['ok' => false, 'message' => 'Berkas tidak ditemukan.'], 404);
}

$storedName = basename((string) $request['path_file']);
$extension = strtolower(pathinfo($storedName, PATHINFO_EXTENSION));
$mimeTypes = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
$path = SIPEDOK_UPLOAD_DIR . DIRECTORY_SEPARATOR . $storedName;
if (!isset($mimeTypes[$extension]) || !is_file($path)) {
    json_response(['ok' => false, 'message' => 'Berkas tidak ditemukan.'], 404);
}

header('Content-Type: ' . $mimeTypes[$extension]);
$downloadName = preg_replace('/[\r\n"\\\\]/', '_', basename((string) $request['nama_file_asli']));
header('Content-Disposition: inline; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Length: ' . filesize($path));
readfile($path);
