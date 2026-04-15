<?php
// ============================================
// SAVE_AJAX.PHP - Endpoint Auto-Save Real-time
// ============================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

// Matikan error reporting agar tidak merusak output JSON jika ada warning
error_reporting(0);
header('Content-Type: application/json');

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user = get_user();

// Baca data dari request (JSON)
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

$areaName = $input['area_name'] ?? '';
$tahun = (int)($input['tahun'] ?? 0);
$itemName = $input['item_name'] ?? '';
$bulan = $input['bulan'] ?? ''; // Nama bulan (Jan, Feb, ...)
$status = isset($input['status']) ? (bool)$input['status'] : null;
$keterangan = $input['keterangan'] ?? null;

if (!$areaName || !$tahun || !$itemName) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$now = date('Y-m-d H:i:s');
$pemeriksa = $conn->real_escape_string($user['name']);
$areaNameEsc = $conn->real_escape_string($areaName);
$itemNameEsc = $conn->real_escape_string($itemName);

// 1. Dapatkan atau Buat Header Inspection
$res = $conn->query("SELECT id FROM inspections WHERE area = '$areaNameEsc' AND tahun = $tahun LIMIT 1");
if ($res->num_rows > 0) {
    $inspectionId = $res->fetch_assoc()['id'];
    $conn->query("UPDATE inspections SET pemeriksa = '$pemeriksa', updated_at = '$now' WHERE id = $inspectionId");
} else {
    $conn->query("INSERT INTO inspections (area, pengguna, pic, tahun, pemeriksa, created_at, updated_at) 
                  VALUES ('$areaNameEsc', '-', 'Checker', $tahun, '$pemeriksa', '$now', '$now')");
    $inspectionId = $conn->insert_id;
}

// 2. Dapatkan atau Buat Detail Item
$resDetail = $conn->query("SELECT id, bulan FROM inspection_details WHERE inspection_id = $inspectionId AND item_name = '$itemNameEsc' LIMIT 1");
if ($resDetail->num_rows > 0) {
    $detail = $resDetail->fetch_assoc();
    $detailId = $detail['id'];
    $currentBulan = json_decode($detail['bulan'], true) ?? [];

    if ($bulan !== '') {
        // Update status centang
        $currentBulan[$bulan] = $status;
        $bulanJson = $conn->real_escape_string(json_encode($currentBulan));
        $conn->query("UPDATE inspection_details SET bulan = '$bulanJson', updated_at = '$now' WHERE id = $detailId");
    }

    if ($keterangan !== null) {
        // Update keterangan
        $keteranganEsc = $conn->real_escape_string($keterangan);
        $conn->query("UPDATE inspection_details SET keterangan = '$keteranganEsc', updated_at = '$now' WHERE id = $detailId");
    }
} else {
    // Buat baru
    $currentBulan = [];
    if ($bulan !== '') $currentBulan[$bulan] = $status;
    $bulanJson = $conn->real_escape_string(json_encode($currentBulan));
    $keteranganEsc = $conn->real_escape_string($keterangan ?? '');
    
    $conn->query("INSERT INTO inspection_details (inspection_id, item_name, bulan, keterangan, created_at, updated_at) 
                  VALUES ($inspectionId, '$itemNameEsc', '$bulanJson', '$keteranganEsc', '$now', '$now')");
}

echo json_encode([
    'success' => true, 
    'message' => 'Saved',
    'time' => date('H:i:s')
]);
