<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

$env = static function (string $key, string $default = ''): string {
    $val = $_SERVER[$key] ?? $_ENV[$key] ?? getenv($key);
    return ($val !== false && $val !== null && $val !== '') ? (string)$val : $default;
};

$dbUrl = $env('DATABASE_URL');
if ($dbUrl !== '' && ($parts = parse_url($dbUrl)) !== false) {
    $host = $parts['host'] ?? 'postgres.railway.internal';
    $port = (string)($parts['port'] ?? '5432');
    $db   = ltrim($parts['path'] ?? '/railway', '/');
    $user = $parts['user'] ?? 'postgres';
    $pass = $parts['pass'] ?? 'xysdulovhSeIpldKTQlyaQTQINPYjoFH';
} else {
    $host = $env('PGHOST', '127.0.0.1');
    $port = $env('PGPORT', '5432');
    $db   = $env('PGDATABASE', 'testdb');
    $user = $env('PGUSER', 'postgres');
    $pass = $env('PGPASSWORD', '');
}

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$db",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Koneksi Postgres gagal: ' . $e->getMessage()]);
    exit;
}

function jsonResponse(bool $success, mixed $data = null, string $message = '', int $code = 200): void {
    http_response_code($code);
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}
if (!function_exists('requireAuth')) {
    function requireAuth(): array {
        if (empty($_SESSION['user'])) {
            jsonResponse(false, null, 'Sesi berakhir, silakan login ulang', 401);
        }
        return $_SESSION['user'];
    }
}

if (!function_exists('requireModul')) {
    function requireModul(string $modUrl): void {
        requireAuth();
        $allowed = array_column($_SESSION['modules'] ?? [], 'modUrl');
        if (!in_array($modUrl, $allowed, true)) {
            jsonResponse(false, null, 'Akses modul ditolak', 403);
        }
    }
}

