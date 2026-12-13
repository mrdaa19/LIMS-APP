<?php
require_once __DIR__ . '/config/database.php';
if (file_exists(__DIR__ . '/middleware/auth.php')) {
    require_once __DIR__ . '/middleware/auth.php';
}

$method = $_SERVER['REQUEST_METHOD'];
$type = $_GET['type'] ?? 'tree';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

if ($method === 'GET') {
    requireAuth();

    if ($type === 'tree') {
        $pakets = $pdo->query('SELECT * FROM "paket" WHERE "paketStatus" = 1 ORDER BY "paketId" ASC')->fetchAll();
        $kats = $pdo->query('SELECT * FROM "kategori_parameter" WHERE "katParamStatus" = 1 ORDER BY "katParamUrutan" ASC, "katParamId" ASC')->fetchAll();
        $params = $pdo->query('SELECT * FROM "parameter_uji" WHERE "paramStatus" = 1 ORDER BY "paramUrutan" ASC, "paramId" ASC')->fetchAll();

        $paramByKat = [];
        foreach ($params as $p) $paramByKat[$p['paramKatParamId']][] = $p;
        $katByPaket = [];
        foreach ($kats as $k) {
            $k['parameters'] = $paramByKat[$k['katParamId']] ?? [];
            $katByPaket[$k['katParamPaketId']][] = $k;
        }
        foreach ($pakets as &$pkt) $pkt['categories'] = $katByPaket[$pkt['paketId']] ?? [];
        jsonResponse(true, $pakets);
    }

    if ($type === 'paket') jsonResponse(true, $pdo->query('SELECT * FROM "paket" ORDER BY "paketId" ASC')->fetchAll());
    if ($type === 'kategori') {
        $paketId = (int)($_GET['paketId'] ?? 0);
        $sql = 'SELECT * FROM "kategori_parameter"' . ($paketId ? ' WHERE "katParamPaketId" = ?' : '') . ' ORDER BY "katParamUrutan" ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($paketId ? [$paketId] : []);
        jsonResponse(true, $stmt->fetchAll());
    }
    if ($type === 'parameter') {
        $katId = (int)($_GET['katParamId'] ?? 0);
        $sql = 'SELECT * FROM "parameter_uji"' . ($katId ? ' WHERE "paramKatParamId" = ?' : '') . ' ORDER BY "paramUrutan" ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($katId ? [$katId] : []);
        jsonResponse(true, $stmt->fetchAll());
    }
    if ($type === 'parameter-katalog') {
        $packageParams = $pdo->query('
            SELECT pu."paramId" AS "paramSourceId", pu."paramNama", pu."paramSatuan", pu."paramBakuMutu",
                   pu."paramMetode", pu."paramHarga", pkt."paketNama" AS "paket"
            FROM "parameter_uji" pu
            JOIN "kategori_parameter" kp ON pu."paramKatParamId" = kp."katParamId"
            JOIN "paket" pkt ON kp."katParamPaketId" = pkt."paketId"
            WHERE pu."paramStatus" = 1
        ')->fetchAll();
        $standaloneParams = $pdo->query('
            SELECT "paramKatalogId" AS "paramSourceId", "paramNama", "paramSatuan", "paramBakuMutu", "paramMetode", "paramHarga",
                   NULL AS "paket"
            FROM "parameter_katalog"
            WHERE "paramStatus" = 1
        ')->fetchAll();

        $catalog = [];
        foreach ($packageParams as $parameter) {
            $parameter['paramSourceType'] = 'paket';
            $parameter['paramSourceId'] = (int)$parameter['paramSourceId'];
            $catalog[] = $parameter;
        }
        foreach ($standaloneParams as $parameter) {
            $parameter['paramSourceType'] = 'mandiri';
            $parameter['paramSourceId'] = (int)$parameter['paramSourceId'];
            $catalog[] = $parameter;
        }
        usort($catalog, static fn(array $a, array $b): int => strcasecmp($a['paramNama'], $b['paramNama']));
        jsonResponse(true, $catalog);
    }
}

requireModul('master-parameter');

try {
    if ($type === 'paket') {
        if ($method === 'POST') {
            $stmt = $pdo->prepare('INSERT INTO "paket" ("paketNama", "paketIcon", "paketWarna", "paketStatus") VALUES (?, ?, ?, ?)');
            $stmt->execute([trim($input['paketNama']), $input['paketIcon'] ?? 'ti ti-flask', $input['paketWarna'] ?? 'primary', (int)($input['paketStatus'] ?? 1)]);
            jsonResponse(true, ['paketId' => (int)$pdo->lastInsertId()], 'Paket ditambahkan', 201);
        }
        if ($method === 'PUT' && $id > 0) {
            $stmt = $pdo->prepare('UPDATE "paket" SET "paketNama"=?, "paketIcon"=?, "paketWarna"=?, "paketStatus"=? WHERE "paketId"=?');
            $stmt->execute([trim($input['paketNama']), $input['paketIcon'], $input['paketWarna'], (int)$input['paketStatus'], $id]);
            jsonResponse(true, null, 'Paket diperbarui');
        }
        if ($method === 'DELETE' && $id > 0) {
            $pdo->prepare('DELETE FROM "paket" WHERE "paketId"=?')->execute([$id]);
            jsonResponse(true, null, 'Paket dihapus');
        }
    }

    if ($type === 'kategori') {
        if ($method === 'POST') {
            $stmt = $pdo->prepare('INSERT INTO "kategori_parameter" ("katParamPaketId", "katParamNama", "katParamUrutan", "katParamStatus") VALUES (?, ?, ?, ?)');
            $stmt->execute([(int)$input['katParamPaketId'], trim($input['katParamNama']), (int)($input['katParamUrutan'] ?? 0), (int)($input['katParamStatus'] ?? 1)]);
            jsonResponse(true, ['katParamId' => (int)$pdo->lastInsertId()], 'Kategori ditambahkan', 201);
        }
        if ($method === 'PUT' && $id > 0) {
            $stmt = $pdo->prepare('UPDATE "kategori_parameter" SET "katParamPaketId"=?, "katParamNama"=?, "katParamUrutan"=?, "katParamStatus"=? WHERE "katParamId"=?');
            $stmt->execute([(int)$input['katParamPaketId'], trim($input['katParamNama']), (int)$input['katParamUrutan'], (int)$input['katParamStatus'], $id]);
            jsonResponse(true, null, 'Kategori diperbarui');
        }
        if ($method === 'DELETE' && $id > 0) {
            $pdo->prepare('DELETE FROM "kategori_parameter" WHERE "katParamId"=?')->execute([$id]);
            jsonResponse(true, null, 'Kategori dihapus');
        }
    }

    if ($type === 'parameter') {
        if ($method === 'POST') {
            $categoryId = (int)($input['paramKatParamId'] ?? 0);
            if ($categoryId <= 0) {
                $name = trim((string)($input['paramNama'] ?? ''));
                if ($name === '') jsonResponse(false, null, 'Nama parameter wajib diisi', 400);
                $stmt = $pdo->prepare('
                    INSERT INTO "parameter_katalog" ("paramNama", "paramSatuan", "paramBakuMutu", "paramMetode", "paramHarga", "paramStatus")
                    VALUES (?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $name, $input['paramSatuan'] ?? null, $input['paramBakuMutu'] ?? null,
                    $input['paramMetode'] ?? null, (float)($input['paramHarga'] ?? 0), 1
                ]);
                jsonResponse(true, ['paramKatalogId' => (int)$pdo->lastInsertId()], 'Parameter di luar paket ditambahkan', 201);
            }

            $categoryStmt = $pdo->prepare('SELECT 1 FROM "kategori_parameter" WHERE "katParamId" = ? AND "katParamStatus" = 1');
            $categoryStmt->execute([$categoryId]);
            if (!$categoryStmt->fetchColumn()) jsonResponse(false, null, 'Kategori tidak ditemukan', 404);

            $sources = $input['paramSources'] ?? [];
            if (!is_array($sources)) {
                jsonResponse(false, null, 'Pilihan parameter tidak valid', 400);
            }
            if (!$sources && isset($input['paramSourceId'], $input['paramSourceType'])) {
                $sources = [['paramSourceId' => $input['paramSourceId'], 'paramSourceType' => $input['paramSourceType']]];
            }
            if (!$sources) {
                jsonResponse(false, null, 'Pilih minimal satu parameter dari data yang tersedia', 400);
            }

            $sourceStmtByType = [
                'paket' => $pdo->prepare('SELECT "paramNama", "paramSatuan", "paramBakuMutu", "paramMetode", "paramHarga" FROM "parameter_uji" WHERE "paramId" = ? AND "paramStatus" = 1'),
                'mandiri' => $pdo->prepare('SELECT "paramNama", "paramSatuan", "paramBakuMutu", "paramMetode", "paramHarga" FROM "parameter_katalog" WHERE "paramKatalogId" = ? AND "paramStatus" = 1')
            ];
            $parametersToCopy = [];
            $seenSources = [];
            foreach ($sources as $source) {
                if (!is_array($source)) {
                    jsonResponse(false, null, 'Pilihan parameter tidak valid', 400);
                }
                $sourceId = (int)($source['paramSourceId'] ?? 0);
                $sourceType = $source['paramSourceType'] ?? '';
                if ($sourceId <= 0 || !is_string($sourceType) || !in_array($sourceType, ['paket', 'mandiri'], true)) {
                    jsonResponse(false, null, 'Pilihan parameter tidak valid', 400);
                }

                $sourceKey = $sourceType . ':' . $sourceId;
                if (isset($seenSources[$sourceKey])) continue;
                $seenSources[$sourceKey] = true;
                $sourceStmtByType[$sourceType]->execute([$sourceId]);
                $parameter = $sourceStmtByType[$sourceType]->fetch();
                if (!$parameter) jsonResponse(false, null, 'Salah satu parameter yang dipilih tidak ditemukan', 404);
                $parametersToCopy[] = $parameter;
            }

            $stmt = $pdo->prepare('INSERT INTO "parameter_uji" ("paramKatParamId", "paramNama", "paramSatuan", "paramBakuMutu", "paramMetode", "paramHarga", "paramUrutan", "paramStatus") VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $newParamIds = [];
            try {
                $pdo->beginTransaction();
                foreach ($parametersToCopy as $index => $parameter) {
                    $stmt->execute([
                        $categoryId, $parameter['paramNama'], $parameter['paramSatuan'],
                        $parameter['paramBakuMutu'], $parameter['paramMetode'], (float)$parameter['paramHarga'],
                        (int)($input['paramUrutan'] ?? 0) + $index, (int)($input['paramStatus'] ?? 1)
                    ]);
                    $newParamIds[] = (int)$pdo->lastInsertId();
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }
            jsonResponse(true, ['paramIds' => $newParamIds], count($newParamIds) . ' parameter ditambahkan ke paket', 201);
        }
        if ($method === 'PUT' && $id > 0) {
            $stmt = $pdo->prepare('UPDATE "parameter_uji" SET "paramKatParamId"=?, "paramNama"=?, "paramSatuan"=?, "paramBakuMutu"=?, "paramMetode"=?, "paramHarga"=?, "paramUrutan"=?, "paramStatus"=? WHERE "paramId"=?');
            $stmt->execute([
                (int)$input['paramKatParamId'], trim($input['paramNama']), $input['paramSatuan'],
                $input['paramBakuMutu'], $input['paramMetode'], (float)$input['paramHarga'],
                (int)$input['paramUrutan'], (int)$input['paramStatus'], $id
            ]);
            jsonResponse(true, null, 'Parameter diperbarui');
        }
        if ($method === 'DELETE' && $id > 0) {
            $pdo->prepare('DELETE FROM "parameter_uji" WHERE "paramId"=?')->execute([$id]);
            jsonResponse(true, null, 'Parameter dihapus');
        }
    }

    if ($type === 'parameter-katalog' && in_array($method, ['PUT', 'DELETE'], true)) {
        $sourceType = $_GET['sourceType'] ?? '';
        if (!in_array($sourceType, ['paket', 'mandiri'], true) || $id <= 0) {
            jsonResponse(false, null, 'Parameter tidak valid', 400);
        }

        $sourceTable = $sourceType === 'paket' ? 'parameter_uji' : 'parameter_katalog';
        $sourceKey = $sourceType === 'paket' ? 'paramId' : 'paramKatalogId';
        $exists = $pdo->prepare("SELECT 1 FROM \"$sourceTable\" WHERE \"$sourceKey\" = ? AND \"paramStatus\" = 1");
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) jsonResponse(false, null, 'Parameter tidak ditemukan', 404);

        if ($method === 'PUT') {
            $name = trim((string)($input['paramNama'] ?? ''));
            $price = $input['paramHarga'] ?? null;
            if ($name === '' || !is_numeric($price) || (float)$price < 0) {
                jsonResponse(false, null, 'Nama parameter dan tarif yang valid wajib diisi', 400);
            }

            $stmt = $pdo->prepare("UPDATE \"$sourceTable\" SET \"paramNama\" = ?, \"paramSatuan\" = ?, \"paramBakuMutu\" = ?, \"paramMetode\" = ?, \"paramHarga\" = ? WHERE \"$sourceKey\" = ?");
            $stmt->execute([
                $name,
                trim((string)($input['paramSatuan'] ?? '')) ?: null,
                trim((string)($input['paramBakuMutu'] ?? '')) ?: null,
                trim((string)($input['paramMetode'] ?? '')) ?: null,
                (float)$price,
                $id
            ]);
            jsonResponse(true, null, 'Parameter diperbarui');
        }

        $stmt = $pdo->prepare("UPDATE \"$sourceTable\" SET \"paramStatus\" = 0 WHERE \"$sourceKey\" = ?");
        $stmt->execute([$id]);
        jsonResponse(true, null, 'Parameter dihapus dari katalog');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if (str_starts_with((string)$e->getCode(), '23')) {
        jsonResponse(false, null, 'Data tidak dapat dihapus/disimpan karena terikat transaksi atau duplikat', 409);
    }
    jsonResponse(false, null, 'Kesalahan server database', 500);
}

jsonResponse(false, null, 'Permintaan tidak valid', 400);
