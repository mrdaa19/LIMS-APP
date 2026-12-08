<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', '3600');
    $isHttps = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();

    $sessionTimeout = 60 * 60;
    if (!empty($_SESSION['user'])) {
        $lastActivity = (int)($_SESSION['last_activity'] ?? 0);
        if ($lastActivity === 0) {
            $_SESSION['last_activity'] = time();
        } elseif (time() - $lastActivity >= $sessionTimeout) {
            $_SESSION = [];
            session_regenerate_id(true);
        } else {
            $_SESSION['last_activity'] = time();
        }
    }
}
header('Content-Type: application/json; charset=utf-8');

$env = static function (string $key, string $default = ''): string {
    $val = $_SERVER[$key] ?? $_ENV[$key] ?? getenv($key);
    return ($val !== false && $val !== null && $val !== '') ? (string)$val : $default;
};

$dbUrl = $env('DATABASE_URL');
$urlParts = $dbUrl !== '' ? parse_url($dbUrl) : false;
$urlDriver = null;
if ($dbUrl !== '') {
    $scheme = strtolower((string)($urlParts['scheme'] ?? ''));
    $urlDriver = in_array($scheme, ['postgres', 'postgresql', 'pgsql'], true) ? 'pgsql' : ($scheme === 'mysql' ? 'mysql' : null);
    if ($urlParts === false || $urlDriver === null) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'DATABASE_URL tidak valid atau driver database tidak didukung']);
        exit;
    }
}

$dbDriver = strtolower($env('DB_CONNECTION', $urlDriver ?? 'pgsql'));
if (!in_array($dbDriver, ['pgsql', 'mysql'], true)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB_CONNECTION harus bernilai pgsql atau mysql']);
    exit;
}

if ($urlParts !== false) {
    $host = $urlParts['host'] ?? '127.0.0.1';
    $port = (string)($urlParts['port'] ?? ($dbDriver === 'mysql' ? '3306' : '5432'));
    $db   = rawurldecode(ltrim($urlParts['path'] ?? '', '/'));
    $user = rawurldecode($urlParts['user'] ?? ($dbDriver === 'mysql' ? 'root' : 'postgres'));
    $pass = rawurldecode($urlParts['pass'] ?? '');
} else {
    $host = $env('DB_HOST', $env('PGHOST', '127.0.0.1'));
    $port = $env('DB_PORT', $env('PGPORT', $dbDriver === 'mysql' ? '3306' : '5432'));
    $db   = $env('DB_DATABASE', $env('PGDATABASE', 'testdb'));
    $user = $env('DB_USERNAME', $env('PGUSER', $dbDriver === 'mysql' ? 'root' : 'postgres'));
    $pass = $env('DB_PASSWORD', $env('PGPASSWORD', ''));
}

$pdoDriver = $dbDriver === 'mysql' ? 'pdo_mysql' : 'pdo_pgsql';
if (!in_array($dbDriver, PDO::getAvailableDrivers(), true)) {
    error_log('Required PDO driver is not installed: ' . $pdoDriver);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Driver database ' . $pdoDriver . ' tidak tersedia di server.']);
    exit;
}

try {
    $dsn = $dbDriver === 'mysql'
        ? "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4"
        : "pgsql:host=$host;port=$port;dbname=$db";
    $pdo = new PDO(
        $dsn,
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    if ($dbDriver === 'mysql') {
        $pdo->exec("SET SESSION sql_mode = CONCAT_WS(',', NULLIF(@@SESSION.sql_mode, ''), 'ANSI_QUOTES')");
    }
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Koneksi database gagal. Periksa konfigurasi dan driver database.']);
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

