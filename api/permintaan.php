<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/middleware/auth.php';

$authUser = requireAuth();$method = $_SERVER['REQUEST_METHOD'];$action = $_GET['action'] ?? '';$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

if ($method === 'GET') {
    if ($action === 'stats') {
        $byStatus =$pdo->query("SELECT permintaanStatus, COUNT(*) total FROM permintaan GROUP BY permintaanStatus")->fetchAll();
        $unpaid =$pdo->query("SELECT COUNT(*) FROM permintaan WHERE permintaanPaymentStatus = 0")->fetchColumn();
        $revenue =$pdo->query("
            SELECT COALESCE(SUM(d.detailHarga), 0) 
            FROM permintaan_detail d 
            JOIN permintaan p ON d.permintaanId = p.permintaanId 
            WHERE p.permintaanPaymentStatus = 1
        ")->fetchColumn();
        jsonResponse(true, ['byStatus' => $byStatus, 'unpaidCount' => (int)$unpaid, 'totalPaidRevenue' => (float)$revenue]);
    }

    if ($id > 0) {
        $stmt =$pdo->prepare("
            SELECT p.*, u1.userName AS namaPetugasSampling, u2.userName AS namaPetugasPengujian, u2.userNip AS nipPetugasPengujian
            FROM permintaan p
            LEFT JOIN user u1 ON p.permintaanPetugasSamplingId = u1.userId
            LEFT JOIN user u2 ON p.permintaanPetugasPengujianId = u2.userId
            WHERE p.permintaanId = ?
        ");
        $stmt->execute([$id]);
        $order =$stmt->fetch();
        if (!$order) jsonResponse(false, null, 'Data permintaan tidak ditemukan', 404);

        $smpStmt =$pdo->prepare("
            SELECT ps.*, u.userName AS namaPetugasSampling
            FROM permintaan_sampel ps
            LEFT JOIN user u ON ps.sampelPetugasSamplingId = u.userId
            WHERE ps.permintaanId = ?
            ORDER BY ps.sampelUrutan ASC, ps.sampelId ASC
        ");
        $smpStmt->execute([$id]);
        $samples =$smpStmt->fetchAll();

        $detStmt =$pdo->prepare("
            SELECT d.*, pu.paramNama, pu.paramMetode, kp.katParamNama, pkt.paketNama,
                   h.hasilId, h.hasilNilai, h.hasilMetode, h.hasilWaktu, h.hasilPemeriksa, COALESCE(h.hasilStatus, 0) AS hasilStatus
            FROM permintaan_detail d
            JOIN parameter_uji pu ON d.paramId = pu.paramId
            JOIN kategori_parameter kp ON pu.paramKatParamId = kp.katParamId
            JOIN paket pkt ON kp.katParamPaketId = pkt.paketId
            LEFT JOIN hasil_pemeriksaan h ON d.detailId = h.permintaanDetailId
            WHERE d.permintaanId = ?
            ORDER BY d.sampelId ASC, kp.katParamUrutan ASC, pu.paramUrutan ASC
        ");
        $detStmt->execute([$id]);
        $details =$detStmt->fetchAll();

        $detBySample = [];$totalBiaya = 0;
        foreach ($details as $d) {$totalBiaya += (float)$d['detailHarga'];$detBySample[$d['sampelId']][] =$d;
        }
        foreach ($samples as &$s) {$s['details'] = $detBySample[$s['sampelId']] ?? [];
        }

        $order['totalBiaya'] =$totalBiaya;
        $order['samples'] =$samples;
        jsonResponse(true, $order);
    }

    $status =$_GET['status'] ?? '';
    $where =$status !== '' ? "WHERE p.permintaanStatus = ?" : "";
    $stmt =$pdo->prepare("
        SELECT p.*,
               COUNT(DISTINCT ps.sampelId) AS jumlahSampel,
               COUNT(DISTINCT d.detailId) AS jumlahParameter,
               COALESCE(SUM(d.detailHarga), 0) AS totalBiaya
        FROM permintaan p
        LEFT JOIN permintaan_sampel ps ON p.permintaanId = ps.permintaanId
        LEFT JOIN permintaan_detail d ON p.permintaanId = d.permintaanId
        $where
        GROUP BY p.permintaanId
        ORDER BY p.permintaanId DESC
    ");
    $stmt->execute($status !== '' ? [(int)$status] : []);
    jsonResponse(true, $stmt->fetchAll());
}

if ($method === 'POST') {
    requireModul('permintaan-baru');
    $samples =$input['samples'] ?? [];
    if (empty($input['permintaanNamaPelanggan']) || empty($samples) \vert{}\vert{} !is_array($samples)) {
        jsonResponse(false, null, 'Nama pelanggan dan minimal 1 sampel wajib diisi', 400);
    }

    $allParamIds = [];
    foreach ($samples as$s) {
        foreach (($s['paramIds'] ?? []) as$pid) {
            $allParamIds[] = (int)$pid;
        }
    }
    $allParamIds = array_values(array_unique(array_filter($allParamIds)));
    if (empty($allParamIds)) {
        jsonResponse(false, null, 'Minimal pilih 1 parameter uji', 400);
    }

    $placeholders = implode(',', array_fill(0, count($allParamIds), '?'));
    $mStmt =$pdo->prepare("SELECT paramId, paramHarga, paramSatuan, paramBakuMutu FROM parameter_uji WHERE paramId IN ($placeholders)");
    $mStmt->execute($allParamIds);$paramMap = [];
    foreach ($mStmt->fetchAll() as $row) {$paramMap[$row['paramId']] =$row;
    }

    try {
        $pdo->beginTransaction();
        $stmt =$pdo->prepare("
            INSERT INTO permintaan (
                permintaanTgl, permintaanNamaPelanggan, permintaanAlamat, permintaanNoRm, permintaanNoHp,
                permintaanStatus, permintaanPaymentStatus, permintaanPaymentMethod, permintaanBakuMutu
            ) VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            trim($input['permintaanNamaPelanggan']),$input['permintaanAlamat'] ?? null,
            $input['permintaanNoRm'] ?? null,
            $input['permintaanNoHp'] ?? null,
            (int)($input['permintaanStatus'] ?? 1),
            (int)($input['permintaanPaymentStatus'] ?? 0),$input['permintaanPaymentMethod'] ?? null,
