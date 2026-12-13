<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/middleware/auth.php';

requireModul('master-parameter');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'Gunakan metode POST untuk menjalankan migrasi', 405);
}

$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
$migrationFile = match ($driver) {
    'pgsql' => __DIR__ . '/../database/migrations/20261212_create_parameter_katalog.pgsql.sql',
    'mysql' => __DIR__ . '/../database/migrations/20261212_create_parameter_katalog.mysql.sql',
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
    jsonResponse(true, null, 'Migrasi katalog parameter berhasil dijalankan');
} catch (PDOException $e) {
    error_log('Parameter catalog migration failed: ' . $e->getMessage());
    jsonResponse(false, null, 'Migrasi katalog parameter gagal dijalankan', 500);
}
