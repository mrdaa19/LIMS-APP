<?php
require_once __DIR__ . '/config/database.php';
if (file_exists(__DIR__ . '/middleware/auth.php')) {
    require_once __DIR__ . '/middleware/auth.php';
}

$authUser = requireAuth();
$method = $_SERVER['REQUEST_METHOD'];
$type = $_GET['type'] ?? 'permintaan';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

// Daftar pasien & petugas hanya butuh login (dipakai lintas modul).
if ($method === 'GET' && $type === 'pasien') {
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM "klinik_pasien" WHERE "pasienId" = ?');
        $stmt->execute([$id]);
        $pasien = $stmt->fetch();
        if (!$pasien) jsonResponse(false, null, 'Pasien tidak ditemukan', 404);
        jsonResponse(true, $pasien);
    }
    $search = trim((string)($_GET['q'] ?? ''));
    if ($search !== '') {
        $stmt = $pdo->prepare('SELECT * FROM "klinik_pasien" WHERE "pasienStatus" = 1 AND ("pasienNama" LIKE ? OR "pasienNoRm" LIKE ?) ORDER BY "pasienNama" ASC LIMIT 50');
        $stmt->execute(["%$search%", "%$search%"]);
    } else {
        $stmt = $pdo->query('SELECT * FROM "klinik_pasien" WHERE "pasienStatus" = 1 ORDER BY "pasienId" DESC LIMIT 50');
    }
    jsonResponse(true, $stmt->fetchAll());
}

// Cari pelanggan dari modul Permintaan Uji umum (untuk tarik data ke pasien klinik).
if ($method === 'GET' && $type === 'pelanggan') {
    $search = trim((string)($_GET['q'] ?? ''));
    $sql = 'SELECT DISTINCT "permintaanNamaPelanggan" AS "nama", "permintaanNoRm" AS "noRm", "permintaanNoHp" AS "noHp", "permintaanAlamat" AS "alamat"
            FROM "permintaan"
            WHERE "permintaanNamaPelanggan" IS NOT NULL AND "permintaanNamaPelanggan" <> \'\'';
    $params = [];
    if ($search !== '') {
        $sql .= ' AND ("permintaanNamaPelanggan" LIKE ? OR "permintaanNoRm" LIKE ?)';
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    $sql .= ' ORDER BY "nama" ASC LIMIT 50';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse(true, $stmt->fetchAll());
}

// Riwayat permohonan/pemeriksaan seorang pasien (rekam medis klinik).
if ($method === 'GET' && $type === 'riwayat') {    if ($id <= 0) jsonResponse(false, null, 'Pasien tidak valid', 400);
    $stmt = $pdo->prepare('SELECT * FROM "klinik_pasien" WHERE "pasienId" = ?');
    $stmt->execute([$id]);
    $pasien = $stmt->fetch();
    if (!$pasien) jsonResponse(false, null, 'Pasien tidak ditemukan', 404);

    $reqStmt = $pdo->prepare('
        SELECT p."permintaanId", p."permintaanNoRegister", p."permintaanTgl", p."permintaanStatus",
               p."permintaanPaymentStatus", p."permintaanDokterNama",
               COUNT(d."detailId") AS "jumlahPemeriksaan",
               COALESCE(SUM(d."detailHarga"), 0) AS "totalBiaya"
        FROM "klinik_permintaan" p
        LEFT JOIN "klinik_permintaan_detail" d ON d."detailPermintaanId" = p."permintaanId"
        WHERE p."permintaanPasienId" = ?
        GROUP BY p."permintaanId"
        ORDER BY p."permintaanId" DESC
    ');
    $reqStmt->execute([$id]);
    $permintaans = $reqStmt->fetchAll();

    if ($permintaans) {
        $ids = array_column($permintaans, 'permintaanId');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $detStmt = $pdo->prepare("SELECT * FROM \"klinik_permintaan_detail\" WHERE \"detailPermintaanId\" IN ($placeholders) ORDER BY \"detailId\" ASC");
        $detStmt->execute($ids);
        $detByReq = [];
        foreach ($detStmt->fetchAll() as $d) $detByReq[$d['detailPermintaanId']][] = $d;
        foreach ($permintaans as &$req) $req['details'] = $detByReq[$req['permintaanId']] ?? [];
    }

    jsonResponse(true, ['pasien' => $pasien, 'permintaan' => $permintaans]);
}

// Sampel klinik per permohonan (manajemen sampel lanjutan).
if ($method === 'GET' && $type === 'sampel') {
    if ($id <= 0) jsonResponse(false, null, 'Permohonan tidak valid', 400);
    $stmt = $pdo->prepare('SELECT * FROM "klinik_sampel" WHERE "sampelPermintaanId" = ? ORDER BY "sampelId" ASC');
    $stmt->execute([$id]);
    jsonResponse(true, $stmt->fetchAll());
}

// Master klinik (dokter, tindakan, lokasi) untuk form.
if ($method === 'GET' && $type === 'master') {
    jsonResponse(true, [
        'dokter' => $pdo->query('SELECT * FROM "klinik_dokter" WHERE "dokterStatus" = 1 ORDER BY "dokterNama" ASC')->fetchAll(),
        'tindakan' => $pdo->query('SELECT * FROM "klinik_tindakan" WHERE "tindakanStatus" = 1 ORDER BY "tindakanNama" ASC')->fetchAll(),
        'lokasi' => $pdo->query('SELECT * FROM "klinik_lokasi_sampel" WHERE "lokasiStatus" = 1 ORDER BY "lokasiNama" ASC')->fetchAll(),
        'petugas' => $pdo->query('SELECT "userId", "userName", "userNip", "userJabatan" FROM "user" WHERE "userStatus" = 1 ORDER BY "userName" ASC')->fetchAll(),
    ]);
}

if ($method === 'GET' && $type === 'stats') {
    $totalPermintaan = (int)$pdo->query('SELECT COUNT(*) FROM "klinik_permintaan"')->fetchColumn();
    $totalPasien = (int)$pdo->query('SELECT COUNT(*) FROM "klinik_pasien" WHERE "pasienStatus" = 1')->fetchColumn();
    $byStatus = $pdo->query('SELECT "permintaanStatus", COUNT(*) AS total FROM "klinik_permintaan" GROUP BY "permintaanStatus"')->fetchAll();
    $unpaid = (int)$pdo->query('SELECT COUNT(*) FROM "klinik_permintaan" WHERE "permintaanPaymentStatus" = 0')->fetchColumn();
    $revenue = (float)$pdo->query('
        SELECT COALESCE(SUM(d."detailHarga"), 0)
        FROM "klinik_permintaan_detail" d
        JOIN "klinik_permintaan" p ON d."detailPermintaanId" = p."permintaanId"
        WHERE p."permintaanPaymentStatus" = 1
    ')->fetchColumn();
    jsonResponse(true, [
        'totalPermintaan' => $totalPermintaan,
        'totalPasien' => $totalPasien,
        'byStatus' => $byStatus,
        'unpaidCount' => $unpaid,
        'totalPaidRevenue' => $revenue,
    ]);
}

// Operasi tulis untuk data klinik membutuhkan hak akses modul klinik.
requireModul('klinik');

try {
    // ---------------- PASIEN ----------------
    if ($type === 'pasien') {
        if ($method === 'POST') {
            $nama = trim((string)($input['pasienNama'] ?? ''));
            if ($nama === '') jsonResponse(false, null, 'Nama pasien wajib diisi', 400);
            $manualNoRm = trim((string)($input['pasienNoRm'] ?? ''));
            $stmt = $pdo->prepare('
                INSERT INTO "klinik_pasien"
                    ("pasienNoRm", "pasienNama", "pasienTglLahir", "pasienUmurTahun", "pasienUmurBulan", "pasienUmurHari",
                     "pasienJenisKelamin", "pasienAlamat", "pasienNoHp", "pasienWaliNama", "pasienWaliHubungan", "pasienWaliNoHp", "pasienStatus")
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ');
            $stmt->execute([
                $manualNoRm ?: null,
                $nama,
                trim((string)($input['pasienTglLahir'] ?? '')) ?: null,
                (int)($input['pasienUmurTahun'] ?? 0),
                (int)($input['pasienUmurBulan'] ?? 0),
                (int)($input['pasienUmurHari'] ?? 0),
                trim((string)($input['pasienJenisKelamin'] ?? '')) ?: null,
                trim((string)($input['pasienAlamat'] ?? '')) ?: null,
                trim((string)($input['pasienNoHp'] ?? '')) ?: null,
                trim((string)($input['pasienWaliNama'] ?? '')) ?: null,
                trim((string)($input['pasienWaliHubungan'] ?? '')) ?: null,
                trim((string)($input['pasienWaliNoHp'] ?? '')) ?: null,
            ]);
            $pasienId = (int)$pdo->lastInsertId();
            // Auto-generate No. RM bila petugas tidak mengisi manual: RM-YYYYMM-####
            $noRm = $manualNoRm;
            if ($noRm === '') {
                $noRm = 'RM-' . date('Ym') . '-' . str_pad((string)$pasienId, 4, '0', STR_PAD_LEFT);
                $pdo->prepare('UPDATE "klinik_pasien" SET "pasienNoRm" = ? WHERE "pasienId" = ?')->execute([$noRm, $pasienId]);
            }
            jsonResponse(true, ['pasienId' => $pasienId, 'pasienNoRm' => $noRm], 'Pasien berhasil ditambahkan', 201);
        }
        if ($method === 'PUT' && $id > 0) {
            $stmt = $pdo->prepare('
                UPDATE "klinik_pasien" SET
                    "pasienNoRm" = ?, "pasienNama" = ?, "pasienTglLahir" = ?, "pasienUmurTahun" = ?, "pasienUmurBulan" = ?,
                    "pasienUmurHari" = ?, "pasienJenisKelamin" = ?, "pasienAlamat" = ?, "pasienNoHp" = ?,
                    "pasienWaliNama" = ?, "pasienWaliHubungan" = ?, "pasienWaliNoHp" = ?
                WHERE "pasienId" = ?
            ');
            $stmt->execute([
                trim((string)($input['pasienNoRm'] ?? '')) ?: null,
                trim((string)($input['pasienNama'] ?? '')),
                trim((string)($input['pasienTglLahir'] ?? '')) ?: null,
                (int)($input['pasienUmurTahun'] ?? 0),
                (int)($input['pasienUmurBulan'] ?? 0),
                (int)($input['pasienUmurHari'] ?? 0),
                trim((string)($input['pasienJenisKelamin'] ?? '')) ?: null,
                trim((string)($input['pasienAlamat'] ?? '')) ?: null,
                trim((string)($input['pasienNoHp'] ?? '')) ?: null,
                trim((string)($input['pasienWaliNama'] ?? '')) ?: null,
                trim((string)($input['pasienWaliHubungan'] ?? '')) ?: null,
                trim((string)($input['pasienWaliNoHp'] ?? '')) ?: null,
                $id,
            ]);
            jsonResponse(true, null, 'Data pasien diperbarui');
        }
        if ($method === 'DELETE' && $id > 0) {
            $pdo->prepare('UPDATE "klinik_pasien" SET "pasienStatus" = 0 WHERE "pasienId" = ?')->execute([$id]);
            jsonResponse(true, null, 'Pasien dinonaktifkan');
        }
    }

    // ---------------- SAMPEL (manajemen sampel lanjutan) ----------------
    if ($type === 'sampel') {
        if ($method === 'POST') {
            $permintaanId = (int)($input['sampelPermintaanId'] ?? 0);
            if ($permintaanId <= 0) jsonResponse(false, null, 'Permohonan tidak valid', 400);
            $ins = $pdo->prepare('
                INSERT INTO "klinik_sampel"
                    ("sampelPermintaanId", "sampelJenis", "sampelWadah", "sampelVolume", "sampelTglAmbil", "sampelStatus", "sampelCatatan")
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');
            $ins->execute([
                $permintaanId,
                trim((string)($input['sampelJenis'] ?? '')) ?: null,
                trim((string)($input['sampelWadah'] ?? '')) ?: null,
                trim((string)($input['sampelVolume'] ?? '')) ?: null,
                trim((string)($input['sampelTglAmbil'] ?? '')) ?: null,
                (int)($input['sampelStatus'] ?? 0),
                trim((string)($input['sampelCatatan'] ?? '')) ?: null,
            ]);
            $sampelId = (int)$pdo->lastInsertId();
            $nomor = 'SPK-' . date('Ym') . '-' . str_pad((string)$sampelId, 4, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE "klinik_sampel" SET "sampelNomor" = ? WHERE "sampelId" = ?')->execute([$nomor, $sampelId]);
            jsonResponse(true, ['sampelId' => $sampelId, 'sampelNomor' => $nomor], 'Sampel ditambahkan', 201);
        }
        if ($method === 'PUT' && $id > 0) {
            $pdo->prepare('
                UPDATE "klinik_sampel" SET
                    "sampelJenis" = ?, "sampelWadah" = ?, "sampelVolume" = ?, "sampelTglAmbil" = ?, "sampelStatus" = ?, "sampelCatatan" = ?
                WHERE "sampelId" = ?
            ')->execute([
                trim((string)($input['sampelJenis'] ?? '')) ?: null,
                trim((string)($input['sampelWadah'] ?? '')) ?: null,
                trim((string)($input['sampelVolume'] ?? '')) ?: null,
                trim((string)($input['sampelTglAmbil'] ?? '')) ?: null,
                (int)($input['sampelStatus'] ?? 0),
                trim((string)($input['sampelCatatan'] ?? '')) ?: null,
                $id,
            ]);
            jsonResponse(true, null, 'Sampel diperbarui');
        }
        if ($method === 'DELETE' && $id > 0) {
            $pdo->prepare('DELETE FROM "klinik_sampel" WHERE "sampelId" = ?')->execute([$id]);
            jsonResponse(true, null, 'Sampel dihapus');
        }
    }

    // ---------------- MASTER (dokter/tindakan/lokasi) ----------------
    if ($type === 'master') {
        $entities = [
            'dokter' => ['table' => 'klinik_dokter', 'pk' => 'dokterId', 'status' => 'dokterStatus', 'name' => 'dokterNama', 'fields' => ['dokterNama', 'dokterSpesialisasi', 'dokterNoHp']],
            'tindakan' => ['table' => 'klinik_tindakan', 'pk' => 'tindakanId', 'status' => 'tindakanStatus', 'name' => 'tindakanNama', 'fields' => ['tindakanNama', 'tindakanKeterangan']],
            'lokasi' => ['table' => 'klinik_lokasi_sampel', 'pk' => 'lokasiId', 'status' => 'lokasiStatus', 'name' => 'lokasiNama', 'fields' => ['lokasiNama', 'lokasiKeterangan']],
        ];
        $entity = $_GET['entity'] ?? '';
        if (!isset($entities[$entity])) jsonResponse(false, null, 'Jenis master data tidak valid', 400);
        $cfg = $entities[$entity];

        if ($method === 'POST') {
            $name = trim((string)($input[$cfg['name']] ?? ''));
            if ($name === '') jsonResponse(false, null, 'Nama wajib diisi', 400);
            $columns = array_map(static fn($f) => "\"$f\"", $cfg['fields']);
            $placeholders = implode(', ', array_fill(0, count($cfg['fields']), '?'));
            $values = array_map(static fn($f) => trim((string)($input[$f] ?? '')) ?: null, $cfg['fields']);
            $values[0] = $name;
            $stmt = $pdo->prepare('INSERT INTO "' . $cfg['table'] . '" (' . implode(', ', $columns) . ') VALUES (' . $placeholders . ')');
            $stmt->execute($values);
            jsonResponse(true, [$cfg['pk'] => (int)$pdo->lastInsertId()], 'Data berhasil ditambahkan', 201);
        }
        if ($method === 'PUT' && $id > 0) {
            $sets = implode(', ', array_map(static fn($f) => "\"$f\" = ?", $cfg['fields']));
            $values = array_map(static fn($f) => trim((string)($input[$f] ?? '')) ?: null, $cfg['fields']);
            $values[0] = trim((string)($input[$cfg['name']] ?? ''));
            $values[] = $id;
            $stmt = $pdo->prepare('UPDATE "' . $cfg['table'] . '" SET ' . $sets . ' WHERE "' . $cfg['pk'] . '" = ?');
            $stmt->execute($values);
            jsonResponse(true, null, 'Data diperbarui');
        }
        if ($method === 'DELETE' && $id > 0) {
            $pdo->prepare('UPDATE "' . $cfg['table'] . '" SET "' . $cfg['status'] . '" = 0 WHERE "' . $cfg['pk'] . '" = ?')->execute([$id]);
            jsonResponse(true, null, 'Data dinonaktifkan');
        }
    }

    // ---------------- PERMINTAAN UJI KLINIK ----------------
    if ($type === 'permintaan') {
        if ($method === 'POST') {
            $pasienId = (int)($input['permintaanPasienId'] ?? 0);
            if ($pasienId <= 0) jsonResponse(false, null, 'Pasien wajib dipilih', 400);
            $dokterId = (int)($input['permintaanDokterId'] ?? 0) ?: null;
            $lokasiId = (int)($input['permintaanLokasiId'] ?? 0) ?: null;
            $tindakanId = (int)($input['permintaanTindakanId'] ?? 0) ?: null;

            $pdo->beginTransaction();
            $stmt = $pdo->prepare('
                INSERT INTO "klinik_permintaan"
                    ("permintaanPasienId", "permintaanTgl", "permintaanTglSampling", "permintaanDokterId", "permintaanDokterNama",
                     "permintaanNoHpPasien", "permintaanLokasiId", "permintaanLokasiNama", "permintaanTindakanId",
                     "permintaanJenisSpesimen", "permintaanVolumeSpesimen", "permintaanDiagnosa",
                     "permintaanPetugasRegistrasiId", "permintaanPetugasPenerimaId", "permintaanStatus", "permintaanCreatedBy")
                VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $pasienId,
                trim((string)($input['permintaanTglSampling'] ?? '')) ?: null,
                $dokterId,
                trim((string)($input['permintaanDokterNama'] ?? '')) ?: null,
                trim((string)($input['permintaanNoHpPasien'] ?? '')) ?: null,
                $lokasiId,
                trim((string)($input['permintaanLokasiNama'] ?? '')) ?: null,
                $tindakanId,
                trim((string)($input['permintaanJenisSpesimen'] ?? '')) ?: null,
                trim((string)($input['permintaanVolumeSpesimen'] ?? '')) ?: null,
                trim((string)($input['permintaanDiagnosa'] ?? '')) ?: null,
                (int)($input['permintaanPetugasRegistrasiId'] ?? 0) ?: null,
                (int)($input['permintaanPetugasPenerimaId'] ?? 0) ?: null,
                (int)($input['permintaanStatus'] ?? 1),
                (int)$authUser['userId'],
            ]);
            $permintaanId = (int)$pdo->lastInsertId();
            $noRegister = 'KLN-' . date('Ym') . '-' . str_pad((string)$permintaanId, 4, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE "klinik_permintaan" SET "permintaanNoRegister" = ? WHERE "permintaanId" = ?')->execute([$noRegister, $permintaanId]);

            $items = $input['items'] ?? [];
            if (is_array($items) && $items) {
                $insDetail = $pdo->prepare('
                    INSERT INTO "klinik_permintaan_detail"
                        ("detailPermintaanId", "detailParamId", "detailNamaPemeriksaan", "detailSatuan", "detailBakuMutu", "detailMetode", "detailHarga")
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ');
                $seen = [];
                foreach ($items as $item) {
                    $namaPemeriksaan = trim((string)($item['detailNamaPemeriksaan'] ?? ''));
                    if ($namaPemeriksaan === '') continue;
                    $paramId = (int)($item['detailParamId'] ?? 0) ?: null;
                    $key = ($paramId ?? 'x') . ':' . strtolower($namaPemeriksaan);
                    if (isset($seen[$key])) continue;
                    $seen[$key] = true;
                    $insDetail->execute([
                        $permintaanId,
                        $paramId,
                        $namaPemeriksaan,
                        trim((string)($item['detailSatuan'] ?? '')) ?: null,
                        trim((string)($item['detailBakuMutu'] ?? '')) ?: null,
                        trim((string)($item['detailMetode'] ?? '')) ?: null,
                        (float)($item['detailHarga'] ?? 0),
                    ]);
                }
            }
            $pdo->commit();
            jsonResponse(true, ['permintaanId' => $permintaanId, 'permintaanNoRegister' => $noRegister], 'Permohonan uji klinik berhasil dibuat', 201);
        }

        if ($method === 'PUT' && $id > 0) {
            $action = $_GET['action'] ?? '';
            if ($action === 'edit') {
                $pasienId = (int)($input['permintaanPasienId'] ?? 0);
                if ($pasienId <= 0) jsonResponse(false, null, 'Pasien wajib dipilih', 400);
                $exists = $pdo->prepare('SELECT 1 FROM "klinik_permintaan" WHERE "permintaanId" = ?');
                $exists->execute([$id]);
                if (!$exists->fetchColumn()) jsonResponse(false, null, 'Permohonan tidak ditemukan', 404);

                $pdo->beginTransaction();
                $stmt = $pdo->prepare('
                    UPDATE "klinik_permintaan" SET
                        "permintaanPasienId" = ?, "permintaanTglSampling" = ?, "permintaanDokterId" = ?, "permintaanDokterNama" = ?,
                        "permintaanNoHpPasien" = ?, "permintaanLokasiId" = ?, "permintaanLokasiNama" = ?, "permintaanTindakanId" = ?,
                        "permintaanJenisSpesimen" = ?, "permintaanVolumeSpesimen" = ?, "permintaanDiagnosa" = ?,
                        "permintaanPetugasRegistrasiId" = ?, "permintaanPetugasPenerimaId" = ?
                    WHERE "permintaanId" = ?
                ');
                $stmt->execute([
                    $pasienId,
                    trim((string)($input['permintaanTglSampling'] ?? '')) ?: null,
                    (int)($input['permintaanDokterId'] ?? 0) ?: null,
                    trim((string)($input['permintaanDokterNama'] ?? '')) ?: null,
                    trim((string)($input['permintaanNoHpPasien'] ?? '')) ?: null,
                    (int)($input['permintaanLokasiId'] ?? 0) ?: null,
                    trim((string)($input['permintaanLokasiNama'] ?? '')) ?: null,
                    (int)($input['permintaanTindakanId'] ?? 0) ?: null,
                    trim((string)($input['permintaanJenisSpesimen'] ?? '')) ?: null,
                    trim((string)($input['permintaanVolumeSpesimen'] ?? '')) ?: null,
                    trim((string)($input['permintaanDiagnosa'] ?? '')) ?: null,
                    (int)($input['permintaanPetugasRegistrasiId'] ?? 0) ?: null,
                    (int)($input['permintaanPetugasPenerimaId'] ?? 0) ?: null,
                    $id,
                ]);

                // Ganti daftar pemeriksaan bila dikirim (pertahankan hasil yang sudah final).
                if (isset($input['items']) && is_array($input['items'])) {
                    $finalStmt = $pdo->prepare('SELECT "detailId" FROM "klinik_permintaan_detail" WHERE "detailPermintaanId" = ? AND "detailHasilStatus" = 1');
                    $finalStmt->execute([$id]);
                    $keepIds = array_map('intval', $finalStmt->fetchAll(PDO::FETCH_COLUMN));

                    $delSql = 'DELETE FROM "klinik_permintaan_detail" WHERE "detailPermintaanId" = ?';
                    if ($keepIds) {
                        $delSql .= ' AND "detailId" NOT IN (' . implode(',', array_fill(0, count($keepIds), '?')) . ')';
                    }
                    $del = $pdo->prepare($delSql);
                    $del->execute(array_merge([$id], $keepIds));

                    $insDetail = $pdo->prepare('
                        INSERT INTO "klinik_permintaan_detail"
                            ("detailPermintaanId", "detailParamId", "detailNamaPemeriksaan", "detailSatuan", "detailBakuMutu", "detailMetode", "detailHarga")
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ');
                    $seen = [];
                    foreach ($input['items'] as $item) {
                        $namaPemeriksaan = trim((string)($item['detailNamaPemeriksaan'] ?? ''));
                        if ($namaPemeriksaan === '') continue;
                        $paramId = (int)($item['detailParamId'] ?? 0) ?: null;
                        $key = ($paramId ?? 'x') . ':' . strtolower($namaPemeriksaan);
                        if (isset($seen[$key])) continue;
                        $seen[$key] = true;
                        $insDetail->execute([
                            $id,
                            $paramId,
                            $namaPemeriksaan,
                            trim((string)($item['detailSatuan'] ?? '')) ?: null,
                            trim((string)($item['detailBakuMutu'] ?? '')) ?: null,
                            trim((string)($item['detailMetode'] ?? '')) ?: null,
                            (float)($item['detailHarga'] ?? 0),
                        ]);
                    }
                }
                $pdo->commit();
                jsonResponse(true, null, 'Permohonan klinik diperbarui');
            }
            if ($action === 'status') {
                $newStatus = (int)($input['permintaanStatus'] ?? 0);
                $pdo->prepare('UPDATE "klinik_permintaan" SET "permintaanStatus" = ? WHERE "permintaanId" = ?')->execute([$newStatus, $id]);
                jsonResponse(true, null, 'Status permohonan diperbarui');
            }
            if ($action === 'schedule') {
                $tglSampling = trim((string)($input['permintaanTglSampling'] ?? ''));
                $pdo->prepare('UPDATE "klinik_permintaan" SET "permintaanTglSampling" = ? WHERE "permintaanId" = ?')
                    ->execute([$tglSampling !== '' ? $tglSampling : null, $id]);
                jsonResponse(true, null, 'Jadwal sampling diperbarui');
            }
            if ($action === 'payment') {
                $pdo->prepare('UPDATE "klinik_permintaan" SET "permintaanPaymentStatus" = ?, "permintaanPaymentMethod" = ? WHERE "permintaanId" = ?')
                    ->execute([(int)($input['permintaanPaymentStatus'] ?? 1), $input['permintaanPaymentMethod'] ?? 'Tunai', $id]);
                jsonResponse(true, null, 'Status pembayaran diperbarui');
            }
            if ($action === 'hasil') {
                $results = $input['results'] ?? [];
                if (!is_array($results) || !$results) jsonResponse(false, null, 'Data hasil tidak valid', 400);
                $finalize = !empty($input['finalizeOrder']);
                $upd = $pdo->prepare('UPDATE "klinik_permintaan_detail" SET "detailHasil" = ?, "detailMetodeHasil" = ?, "detailWaktuHasil" = NOW(), "detailPemeriksa" = ?, "detailHasilStatus" = ? WHERE "detailId" = ? AND "detailPermintaanId" = ?');
                $pdo->beginTransaction();
                foreach ($results as $r) {
                    $upd->execute([
                        trim((string)($r['detailHasil'] ?? '')) ?: null,
                        trim((string)($r['detailMetodeHasil'] ?? '')) ?: null,
                        trim((string)($r['detailPemeriksa'] ?? '')) ?: ($authUser['userName'] ?? null),
                        $finalize ? 1 : 0,
                        (int)($r['detailId'] ?? 0),
                        $id,
                    ]);
                }
                if ($finalize) {
                    $pdo->prepare('UPDATE "klinik_permintaan" SET "permintaanStatus" = 3 WHERE "permintaanId" = ?')->execute([$id]);
                }
                $pdo->commit();
                jsonResponse(true, null, $finalize ? 'Hasil difinalisasi' : 'Draft hasil disimpan');
            }
        }

        if ($method === 'DELETE' && $id > 0) {
            $pdo->prepare('DELETE FROM "klinik_permintaan" WHERE "permintaanId" = ? AND "permintaanStatus" IN (0, 1)')->execute([$id]);
            jsonResponse(true, null, 'Permohonan dihapus');
        }

        if ($method === 'GET' && $id > 0) {
            $stmt = $pdo->prepare('
                SELECT p.*, pas."pasienNama", pas."pasienNoRm", pas."pasienJenisKelamin", pas."pasienTglLahir",
                       pas."pasienUmurTahun", pas."pasienUmurBulan", pas."pasienUmurHari",
                       pas."pasienWaliNama", pas."pasienWaliHubungan",
                       u1."userName" AS "namaPetugasRegistrasi", u2."userName" AS "namaPetugasPenerima"
                FROM "klinik_permintaan" p
                JOIN "klinik_pasien" pas ON p."permintaanPasienId" = pas."pasienId"
                LEFT JOIN "user" u1 ON p."permintaanPetugasRegistrasiId" = u1."userId"
                LEFT JOIN "user" u2 ON p."permintaanPetugasPenerimaId" = u2."userId"
                WHERE p."permintaanId" = ?
            ');
            $stmt->execute([$id]);
            $permintaan = $stmt->fetch();
            if (!$permintaan) jsonResponse(false, null, 'Permohonan tidak ditemukan', 404);

            $detStmt = $pdo->prepare('SELECT * FROM "klinik_permintaan_detail" WHERE "detailPermintaanId" = ? ORDER BY "detailId" ASC');
            $detStmt->execute([$id]);
            $details = $detStmt->fetchAll();
            $total = 0;
            foreach ($details as $d) $total += (float)$d['detailHarga'];
            $permintaan['totalBiaya'] = $total;
            $permintaan['details'] = $details;
            jsonResponse(true, $permintaan);
        }
    }

    if ($method === 'GET') {
        if ($type === 'permintaan') {
            $status = $_GET['status'] ?? '';
            // Hindari GROUP BY lintas tabel (tidak kompatibel PostgreSQL);
            // gunakan subquery agregat agar hasil konsisten di MySQL & PostgreSQL.
            $sql = '
                SELECT p.*, pas."pasienNama", pas."pasienNoRm",
                       (SELECT COUNT(*) FROM "klinik_permintaan_detail" d WHERE d."detailPermintaanId" = p."permintaanId") AS "jumlahPemeriksaan",
                       COALESCE((SELECT SUM(d."detailHarga") FROM "klinik_permintaan_detail" d WHERE d."detailPermintaanId" = p."permintaanId"), 0) AS "totalBiaya",
                       COALESCE((SELECT SUM(CASE WHEN d."detailHasilStatus" = 1 THEN 1 ELSE 0 END) FROM "klinik_permintaan_detail" d WHERE d."detailPermintaanId" = p."permintaanId"), 0) AS "finalPemeriksaan"
                FROM "klinik_permintaan" p
                JOIN "klinik_pasien" pas ON p."permintaanPasienId" = pas."pasienId"
            ';
            $params = [];
            if ($status !== '') {
                $sql .= ' WHERE p."permintaanStatus" = ?';
                $params[] = (int)$status;
            }
            $sql .= ' ORDER BY p."permintaanId" DESC';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            jsonResponse(true, $stmt->fetchAll());
        }
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if (str_starts_with((string)$e->getCode(), '23')) {
        jsonResponse(false, null, 'Data tidak dapat disimpan karena terikat data lain atau duplikat', 409);
    }
    error_log('Klinik API error: ' . $e->getMessage());
    jsonResponse(false, null, 'Kesalahan server database', 500);
}

jsonResponse(false, null, 'Permintaan tidak valid', 400);
