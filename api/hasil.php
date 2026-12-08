<?php
require_once __DIR__ . '/config/database.php';
if (file_exists(__DIR__ . '/middleware/auth.php')) {
    require_once __DIR__ . '/middleware/auth.php';
}

$authUser = requireAuth();
$method = $_SERVER['REQUEST_METHOD'];
$permintaanId = isset($_GET['permintaanId']) ? (int)$_GET['permintaanId'] : 0;
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

if ($method === 'GET') {
    if ($permintaanId > 0) {
        $stmt = $pdo->prepare('
            SELECT d."detailId", d."sampelId", d."detailSatuan", d."detailBakuMutu",
                   ps."sampelNomor", ps."sampelLokasi", ps."sampelJenis",
                   pu."paramNama", pu."paramMetode" AS "defaultMetode", kp."katParamNama",
                   h."hasilId", h."hasilNilai", COALESCE(h."hasilMetode", pu."paramMetode") AS "hasilMetode",
                   h."hasilWaktu", h."hasilPemeriksa", COALESCE(h."hasilStatus", 0) AS "hasilStatus"
            FROM "permintaan_detail" d
            JOIN "permintaan_sampel" ps ON d."sampelId" = ps."sampelId"
            JOIN "parameter_uji" pu ON d."paramId" = pu."paramId"
            JOIN "kategori_parameter" kp ON pu."paramKatParamId" = kp."katParamId"
            LEFT JOIN "hasil_pemeriksaan" h ON d."detailId" = h."permintaanDetailId"
            WHERE d."permintaanId" = ?
            ORDER BY ps."sampelUrutan" ASC, kp."katParamUrutan" ASC, pu."paramUrutan" ASC
        ');
        $stmt->execute([$permintaanId]);
        jsonResponse(true, $stmt->fetchAll());
    }

    $rows = $pdo->query('
        SELECT p."permintaanId", p."permintaanNomor", p."permintaanTgl", p."permintaanNamaPelanggan",
               p."permintaanStatus", p."permintaanPaymentStatus",
               COUNT(d."detailId") AS "totalParam",
               SUM(CASE WHEN h."hasilNilai" IS NOT NULL AND h."hasilNilai" <> \'\' THEN 1 ELSE 0 END) AS "terisiParam",
               SUM(CASE WHEN h."hasilStatus" = 1 THEN 1 ELSE 0 END) AS "finalParam"
        FROM "permintaan" p
        JOIN "permintaan_detail" d ON p."permintaanId" = d."permintaanId"
        LEFT JOIN "hasil_pemeriksaan" h ON d."detailId" = h."permintaanDetailId"
        WHERE p."permintaanStatus" IN (1, 2, 3)
        GROUP BY p."permintaanId"
        ORDER BY p."permintaanStatus" ASC, p."permintaanId" DESC
    ')->fetchAll();
    jsonResponse(true, $rows);
}

if ($method === 'POST') {
    requireModul('antrean-pengujian');
    $reqId = (int)($input['permintaanId'] ?? 0);
    $results = $input['results'] ?? [];
    $finalizeOrder = !empty($input['finalizeOrder']);

    if ($reqId <= 0 || empty($results) || !is_array($results)) {
        jsonResponse(false, null, 'Data hasil pemeriksaan tidak valid', 400);
    }

    try {
        $pdo->beginTransaction();
        $upsertSql = $dbDriver === 'mysql'
            ? '
                INSERT INTO "hasil_pemeriksaan" ("permintaanDetailId", "hasilNilai", "hasilMetode", "hasilWaktu", "hasilPemeriksa", "hasilStatus")
                VALUES (?, ?, ?, NOW(), ?, ?)
                ON DUPLICATE KEY UPDATE
                    "hasilNilai" = VALUES("hasilNilai"),
                    "hasilMetode" = VALUES("hasilMetode"),
                    "hasilWaktu" = NOW(),
                    "hasilPemeriksa" = VALUES("hasilPemeriksa"),
                    "hasilStatus" = VALUES("hasilStatus")
            '
            : '
                INSERT INTO "hasil_pemeriksaan" ("permintaanDetailId", "hasilNilai", "hasilMetode", "hasilWaktu", "hasilPemeriksa", "hasilStatus")
                VALUES (?, ?, ?, NOW(), ?, ?)
                ON CONFLICT ("permintaanDetailId") DO UPDATE SET
                    "hasilNilai" = EXCLUDED."hasilNilai",
                    "hasilMetode" = EXCLUDED."hasilMetode",
                    "hasilWaktu" = NOW(),
                    "hasilPemeriksa" = EXCLUDED."hasilPemeriksa",
                    "hasilStatus" = EXCLUDED."hasilStatus"
            ';
        $upsert = $pdo->prepare($upsertSql);

        foreach ($results as $r) {
            $detailId = (int)($r['permintaanDetailId'] ?? 0);
            if ($detailId <= 0) continue;
            $statusItem = $finalizeOrder ? 1 : (int)($r['hasilStatus'] ?? 0);
            $upsert->execute([
                $detailId,
                trim((string)($r['hasilNilai'] ?? '')),
                $r['hasilMetode'] ?? null,
                $authUser['userName'],
                $statusItem
            ]);
        }

        $pdo->prepare('
            UPDATE "permintaan" SET
                "permintaanStatus" = CASE WHEN "permintaanStatus" = 1 THEN 2 ELSE "permintaanStatus" END,
                "permintaanTglDiterima" = COALESCE("permintaanTglDiterima", NOW()),
                "permintaanPetugasPengujianId" = COALESCE("permintaanPetugasPengujianId", ?)
            WHERE "permintaanId" = ?
        ')->execute([(int)$authUser['userId'], $reqId]);

        if ($finalizeOrder) {
            $chk = $pdo->prepare('
                SELECT COUNT(*) FROM "permintaan_detail" d
                LEFT JOIN "hasil_pemeriksaan" h ON d."detailId" = h."permintaanDetailId"
                WHERE d."permintaanId" = ? AND (h."hasilId" IS NULL OR h."hasilStatus" <> 1 OR h."hasilNilai" = \'\')
            ');
            $chk->execute([$reqId]);
            if ((int)$chk->fetchColumn() > 0) {
                $pdo->rollBack();
                jsonResponse(false, null, 'Semua nilai parameter wajib diisi sebelum finalisasi LHU', 400);
            }

            $pdo->prepare('UPDATE "permintaan" SET "permintaanStatus" = 3, "permintaanTglDiperiksa" = NOW() WHERE "permintaanId" = ?')->execute([$reqId]);
        }

        $pdo->commit();
        jsonResponse(true, null, $finalizeOrder ? 'Hasil difinalisasi & LHU siap cetak' : 'Draft hasil pemeriksaan tersimpan');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        jsonResponse(false, null, 'Gagal menyimpan hasil pemeriksaan', 500);
    }
}

jsonResponse(false, null, 'Endpoint tidak valid', 400);
