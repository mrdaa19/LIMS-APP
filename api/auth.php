<?php
require_once __DIR__ . '/config/database.php';

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';

    $stmt = $pdo->prepare('
        SELECT u.*, ul."userLevelTitle"
        FROM "user" u
        LEFT JOIN "user_level" ul ON u."userLevId" = ul."userLevelId"
        WHERE u."userUsername" = ? AND u."userStatus" = 1 LIMIT 1
    ');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['userPassword'])) {
        jsonResponse(false, null, 'Username atau password salah', 401);
    }

    $modStmt = $pdo->prepare('
        SELECT m."modId", m."modTitle", m."modUrl"
        FROM "user_modul" um
        JOIN "modul" m ON um."usmoModId" = m."modId"
        WHERE um."usmoUserId" = ? AND m."modStatus" = 1
        ORDER BY m."modId" ASC
    ');
    $modStmt->execute([$user['userId']]);
    $modules = $modStmt->fetchAll();

    unset($user['userPassword']);
    session_regenerate_id(true);
    $_SESSION['user'] = $user;
    $_SESSION['modules'] = $modules;
    $_SESSION['last_activity'] = time();

    jsonResponse(true, ['user' => $user, 'modules' => $modules], 'Login berhasil');
}

if ($action === 'me' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (empty($_SESSION['user'])) {
        jsonResponse(false, null, 'Belum login', 401);
    }
    jsonResponse(true, ['user' => $_SESSION['user'], 'modules' => $_SESSION['modules']]);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'] ?? 'Lax'
        ]);
    }
    session_destroy();
    jsonResponse(true, null, 'Logout berhasil');
}

jsonResponse(false, null, 'Endpoint tidak valid', 400);
