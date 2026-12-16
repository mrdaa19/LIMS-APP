<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/middleware/auth.php';

requireModul('master-parameter');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'Gunakan metode POST untuk menjalankan migrasi', 405);
}

$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
$migrationFile = match ($driver) {
    'pgsql' => __DIR__ . '/../database/migrations/20261215_create_klinik.pgsql.sql',
    'mysql' => __DIR__ . '/../database/migrations/20261215_create_klinik.mysql.sql',
    default => null
};

if ($migrationFile === null || !is_readable($migrationFile)) {
    jsonResponse(false, null, 'File migrasi untuk database ini tidak tersedia', 500);
}

$migrationSql = file_get_contents($migrationFile);
if ($migrationSql === false) {
    jsonResponse(false, null, 'File migrasi tidak dapat dibaca', 500);
}

try {
    $pdo->exec($migrationSql);

    $requiredTables = ['klinik_pasien', 'klinik_permintaan', 'klinik_permintaan_detail', 'klinik_dokter', 'klinik_tindakan', 'klinik_lokasi_sampel', 'klinik_sampel'];
    $missing = [];
    foreach ($requiredTables as $table) {
        $exists = $driver === 'pgsql'
            ? (bool)$pdo->query("SELECT to_regclass('public.$table')")->fetchColumn()
            : (bool)$pdo->query("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '$table'")->fetchColumn();
        if (!$exists) $missing[] = $table;
    }
    if ($missing) {
        jsonResponse(false, ['missing' => $missing], 'Migrasi dieksekusi tetapi beberapa tabel belum terdeteksi', 500);
    }

    $moduleUrl = 'klinik';
    $moduleTitle = 'Klinik';
    $moduleRegistered = false;
    $grantedToCurrentUser = false;
    try {
        $check = $pdo->prepare('SELECT "modId" FROM "modul" WHERE "modUrl" = ? LIMIT 1');
        $check->execute([$moduleUrl]);
        $modId = (int)$check->fetchColumn();
        if (!$modId) {
            $ins = $pdo->prepare('INSERT INTO "modul" ("modTitle", "modUrl", "modStatus") VALUES (?, ?, 1)');
            $ins->execute([$moduleTitle, $moduleUrl]);
            $modId = (int)$pdo->lastInsertId();
        }
        $moduleRegistered = $modId > 0;

        // Beri akses modul Klinik ke user yang menjalankan migrasi (bila belum ada).
        $currentUserId = (int)($_SESSION['user']['userId'] ?? 0);
        if ($modId > 0 && $currentUserId > 0) {
            $hasAccess = $pdo->prepare('SELECT 1 FROM "user_modul" WHERE "usmoUserId" = ? AND "usmoModId" = ?');
            $hasAccess->execute([$currentUserId, $modId]);
            if (!$hasAccess->fetchColumn()) {
                $pdo->prepare('INSERT INTO "user_modul" ("usmoUserId", "usmoModId") VALUES (?, ?)')->execute([$currentUserId, $modId]);
            }
            $grantedToCurrentUser = true;
        }
    } catch (PDOException $e) {
        error_log('Klinik module registration skipped: ' . $e->getMessage());
    }

    jsonResponse(true, [
        'driver' => $driver,
        'tables' => $requiredTables,
        'module' => $moduleUrl,
        'moduleRegistered' => $moduleRegistered,
        'grantedToCurrentUser' => $grantedToCurrentUser,
    ], 'Migrasi modul Klinik berhasil dijalankan');
} catch (PDOException $e) {
    error_log('Klinik migration failed: ' . $e->getMessage());
    jsonResponse(false, null, 'Migrasi modul Klinik gagal dijalankan', 500);
}
