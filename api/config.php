<?php
declare(strict_types=1);

const SIPEDOK_UPLOAD_DIR = __DIR__ . '/../uploads';
const SIPEDOK_MAX_FILE_BYTES = 2 * 1024 * 1024;
const SIPEDOK_ALLOWED_MIMES = [
    'pdf' => ['application/pdf'],
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
];

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('SIPEDOK_DB_HOST') ?: '127.0.0.1';
    $name = getenv('SIPEDOK_DB_NAME') ?: 'sipedok_db';
    $user = getenv('SIPEDOK_DB_USER') ?: 'root';
    $password = getenv('SIPEDOK_DB_PASSWORD') ?: '';
    $pdo = new PDO(
        "mysql:host={$host};dbname={$name};charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $pdo;
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('SIPEDOKSESSID');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

set_exception_handler(static function (Throwable $error): void {
    error_log((string) $error);
    json_response(['ok' => false, 'message' => 'Terjadi kesalahan pada server. Silakan coba kembali.'], 500);
});

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function request_json(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}

function require_user(?string $role = null): array
{
    start_session();
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user)) {
        json_response(['ok' => false, 'message' => 'Sesi login tidak ditemukan.'], 401);
    }
    if ($role !== null && ($user['peran'] ?? '') !== $role) {
        json_response(['ok' => false, 'message' => 'Anda tidak memiliki izin untuk tindakan ini.'], 403);
    }
    return $user;
}

function validate_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Berkas wajib dipilih dan harus berhasil diunggah.');
    }
    if (!isset($file['size']) || $file['size'] < 1 || $file['size'] > SIPEDOK_MAX_FILE_BYTES) {
        throw new RuntimeException('Ukuran berkas harus lebih dari 0 dan maksimal 2 MB.');
    }

    $originalName = basename((string) ($file['name'] ?? ''));
    if ($originalName === '' || strlen($originalName) > 255) {
        throw new RuntimeException('Nama berkas tidak valid atau terlalu panjang.');
    }
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!array_key_exists($extension, SIPEDOK_ALLOWED_MIMES)) {
        throw new RuntimeException('Format berkas hanya boleh PDF, JPG, atau PNG.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
    if (!in_array($mime, SIPEDOK_ALLOWED_MIMES[$extension], true)) {
        throw new RuntimeException('Isi berkas tidak sesuai dengan ekstensi yang dipilih.');
    }
    return [$originalName, $extension, (int) $file['size']];
}

function store_upload(array $file): array
{
    [$originalName, $extension, $size] = validate_upload($file);
    if (!is_dir(SIPEDOK_UPLOAD_DIR) && !mkdir(SIPEDOK_UPLOAD_DIR, 0750, true) && !is_dir(SIPEDOK_UPLOAD_DIR)) {
        throw new RuntimeException('Folder penyimpanan berkas tidak dapat dibuat.');
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = SIPEDOK_UPLOAD_DIR . DIRECTORY_SEPARATOR . $storedName;
    if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
        throw new RuntimeException('Berkas gagal disimpan. Periksa izin folder uploads.');
    }
    return [
        'original' => $originalName,
        'path' => 'uploads/' . $storedName,
        'size' => $size,
    ];
}

function public_request(array $row): array
{
    unset($row['id_permohonan'], $row['nomor_identitas'], $row['email_pemohon'], $row['no_hp'], $row['path_file']);
    return $row;
}
