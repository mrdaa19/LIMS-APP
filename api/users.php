<?php
require_once __DIR__ . '/config/database.php';
if (file_exists(__DIR__ . '/middleware/auth.php')) {
    require_once __DIR__ . '/middleware/auth.php';
}

$method = $_SERVER['REQUEST_METHOD'];
$type = $_GET['type'] ?? 'users';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

if ($method === 'GET' && $type === 'petugas') {
    requireAuth();
    $stmt = $pdo->query('SELECT "userId", "userName", "userNip", "userJabatan" FROM "user" WHERE "userStatus" = 1 ORDER BY "userName" ASC');
    jsonResponse(true, $stmt->fetchAll());
}

$authUser = requireAuth();
requireModul('manajemen-user');

if ($method === 'GET') {
    if ($type === 'meta') {
        $levels = $pdo->query('SELECT * FROM "user_level" ORDER BY "userLevelId" ASC')->fetchAll();
        $modules = $pdo->query('SELECT * FROM "modul" WHERE "modStatus" = 1 ORDER BY "modId" ASC')->fetchAll();
        jsonResponse(true, ['levels' => $levels, 'modules' => $modules]);
    }

    $users = $pdo->query('
        SELECT u."userId", u."userName", u."userNip", u."userJabatan", u."userUsername", u."userLevId", u."userStatus", ul."userLevelTitle"
        FROM "user" u
        LEFT JOIN "user_level" ul ON u."userLevId" = ul."userLevelId"
        ORDER BY u."userId" ASC
    ')->fetchAll();

    $modRows = $pdo->query('SELECT "usmoUserId", "usmoModId" FROM "user_modul"')->fetchAll();
    $modMap = [];
    foreach ($modRows as $r) $modMap[$r['usmoUserId']][] = (int)$r['usmoModId'];
    foreach ($users as &$u) $u['modIds'] = $modMap[$u['userId']] ?? [];
    jsonResponse(true, $users);
}

try {
    if ($method === 'POST') {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('
            INSERT INTO "user" ("userName", "userNip", "userJabatan", "userUsername", "userPassword", "userLevId", "userStatus", "userSavedUserId")
            VALUES (?, ?, ?, ?, ?, ?, ?, ?) RETURNING "userId"
        ');
        $stmt->execute([
            trim($input['userName']), $input['userNip'] ?? null, $input['userJabatan'] ?? null,
            trim($input['userUsername']), password_hash($input['userPassword'], PASSWORD_DEFAULT),
            (int)($input['userLevId'] ?? 1), (int)($input['userStatus'] ?? 1), (int)$authUser['userId']
        ]);
        $newUserId = (int)$stmt->fetchColumn();

        if (!empty($input['modIds']) && is_array($input['modIds'])) {
            $insMod = $pdo->prepare('INSERT INTO "user_modul" ("usmoUserId", "usmoModId") VALUES (?, ?)');
            foreach (array_unique($input['modIds']) as $modId) $insMod->execute([$newUserId, (int)$modId]);
        }
        $pdo->commit();
        jsonResponse(true, ['userId' => $newUserId], 'User berhasil dibuat', 201);
    }

    if ($method === 'PUT' && $id > 0) {
        $pdo->beginTransaction();
        if (!empty($input['userPassword'])) {
            $stmt = $pdo->prepare('UPDATE "user" SET "userName"=?, "userNip"=?, "userJabatan"=?, "userUsername"=?, "userPassword"=?, "userLevId"=?, "userStatus"=? WHERE "userId"=?');
            $stmt->execute([trim($input['userName']), $input['userNip'], $input['userJabatan'], trim($input['userUsername']), password_hash($input['userPassword'], PASSWORD_DEFAULT), (int)$input['userLevId'], (int)$input['userStatus'], $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE "user" SET "userName"=?, "userNip"=?, "userJabatan"=?, "userUsername"=?, "userLevId"=?, "userStatus"=? WHERE "userId"=?');
            $stmt->execute([trim($input['userName']), $input['userNip'], $input['userJabatan'], trim($input['userUsername']), (int)$input['userLevId'], (int)$input['userStatus'], $id]);
        }

        if (isset($input['modIds']) && is_array($input['modIds'])) {
            $pdo->prepare('DELETE FROM "user_modul" WHERE "usmoUserId" = ?')->execute([$id]);
            $insMod = $pdo->prepare('INSERT INTO "user_modul" ("usmoUserId", "usmoModId") VALUES (?, ?)');
            foreach (array_unique($input['modIds']) as $modId) $insMod->execute([$id, (int)$modId]);
        }
        $pdo->commit();
        jsonResponse(true, null, 'Data user diperbarui');
    }

    if ($method === 'DELETE' && $id > 0) {
        if ($id === (int)$authUser['userId']) jsonResponse(false, null, 'Tidak dapat menghapus akun sendiri', 400);
        $pdo->prepare('DELETE FROM "user" WHERE "userId" = ?')->execute([$id]);
        jsonResponse(true, null, 'User dihapus');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if (str_starts_with((string)$e->getCode(), '23')) jsonResponse(false, null, 'Username sudah terdaftar', 409);
    jsonResponse(false, null, 'Gagal menyimpan data user', 500);
}

jsonResponse(false, null, 'Permintaan tidak valid', 400);
