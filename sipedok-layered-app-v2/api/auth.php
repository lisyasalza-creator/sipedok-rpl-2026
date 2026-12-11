<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
start_session();

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($action === 'me' && $method === 'GET') {
    json_response(['ok' => true, 'user' => $_SESSION['user'] ?? null]);
}

if ($action === 'logout' && $method === 'POST') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], '', $params['secure'], $params['httponly']);
    }
    session_destroy();
    json_response(['ok' => true]);
}

if ($action === 'login' && $method === 'POST') {
    $data = request_json();
    $username = trim((string) ($data['username'] ?? ''));
    $password = (string) ($data['password'] ?? '');
    if ($username === '' || $password === '') {
        json_response(['ok' => false, 'message' => 'Nama pengguna dan kata sandi wajib diisi.'], 422);
    }

    $stmt = db()->prepare('SELECT id_user, username, nama_lengkap, password_hash, peran FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        json_response(['ok' => false, 'message' => 'Nama pengguna atau kata sandi salah.'], 401);
    }

    session_regenerate_id(true);
    unset($user['password_hash']);
    $_SESSION['user'] = $user;
    json_response(['ok' => true, 'user' => $user]);
}

json_response(['ok' => false, 'message' => 'Aksi atau metode tidak dikenali.'], 404);
