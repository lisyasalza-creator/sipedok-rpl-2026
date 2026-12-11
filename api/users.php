<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
$user = require_user('Administrator');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $users = db()->query('SELECT id_user, username, nama_lengkap, peran, dibuat_pada FROM users ORDER BY nama_lengkap')->fetchAll();
    json_response(['ok' => true, 'users' => $users]);
}

if ($method === 'POST') {
    $data = request_json();
    $username = trim((string) ($data['username'] ?? ''));
    $name = trim((string) ($data['nama_lengkap'] ?? ''));
    $password = (string) ($data['password'] ?? '');
    $role = (string) ($data['peran'] ?? '');
    if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username) || $name === '' || strlen($password) < 8 ||
        !in_array($role, ['Petugas', 'Administrator'], true)) {
        json_response(['ok' => false, 'message' => 'Isi data dengan benar. Username 3-50 karakter dan kata sandi minimal 8 karakter.'], 422);
    }
    try {
        $stmt = db()->prepare('INSERT INTO users (username, nama_lengkap, password_hash, peran) VALUES (?, ?, ?, ?)');
        $stmt->execute([$username, $name, password_hash($password, PASSWORD_DEFAULT), $role]);
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') {
            json_response(['ok' => false, 'message' => 'Username tersebut sudah digunakan.'], 409);
        }
        throw $error;
    }
    json_response(['ok' => true, 'message' => 'Akun berhasil ditambahkan.'], 201);
}

json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
