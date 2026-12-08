<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

$env = static function (string $key, string $default = ''): string {
    $val = $_SERVER[$key] ?? $_ENV[$key] ?? getenv($key);
    return ($val !== false && $val !== null && $val !== '') ? (string)$val : $default;
};

$mysqlUrl = $env('MYSQL_URL');
if ($mysqlUrl !== '' && ($parts = parse_url($mysqlUrl)) !== false) {
    $host = $parts['host'] ?? 'mysql.railway.internal';
    $port = (string)($parts['port'] ?? '3306');
    $db   = ltrim($parts['path'] ?? '/railway', '/');
    $user = $parts['user'] ?? 'root';
    $pass = $parts['pass'] ?? 'OeUqLofktRjWjfGQhpUDDZeIobdnijmA';
} else {
    $host = $env('MYSQLHOST', '127.0.0.1');
    $port = $env('MYSQLPORT', '3306');
    $db   = $env('MYSQLDATABASE', $env('MYSQL_DATABASE', 'testdb'));
    $user = $env('MYSQLUSER', 'root');
    $pass = $env('MYSQLPASSWORD', $env('MYSQL_ROOT_PASSWORD', ''));
}

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",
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
    echo json_encode(['success' => false, 'message' => 'Koneksi database gagal']);
    exit;
}

function jsonResponse(bool $success, mixed $data = null, string $message = '', int $code = 200): void {
    http_response_code($code);
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}
