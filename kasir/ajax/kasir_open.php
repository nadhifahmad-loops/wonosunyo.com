<?php
session_start();
header('Content-Type: application/json');

// 1. Proteksi Akses
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    echo json_encode(['success' => false, 'message' => 'Sesi berakhir atau tidak memiliki izin.']);
    exit;
}

include __DIR__ . '/../../config/database.php';
date_default_timezone_set('Asia/Jakarta');

$user_id = $_SESSION['user_session']['id'];
// Pastikan mengambil input dengan benar (filter angka)
$saldo_awal = isset($_POST['saldo_awal']) ? filter_var($_POST['saldo_awal'], FILTER_SANITIZE_NUMBER_INT) : 0;
$catatan = mysqli_real_escape_string($conn, $_POST['catatan'] ?? '');
$today = date('Y-m-d');

// 2. Validasi Input
if ($saldo_awal < 0) {
    echo json_encode(['success' => false, 'message' => 'Saldo awal tidak boleh minus!']);
    exit;
}

// 3. Cek Sesi Aktif dengan Prepared Statement (Lebih Aman)
$stmtCheck = $conn->prepare("SELECT id FROM kasir_session WHERE user_id = ? AND status = 'buka' LIMIT 1");
$stmtCheck->bind_param("i", $user_id);
$stmtCheck->execute();
$resCheck = $stmtCheck->get_result();

if ($resCheck->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Anda masih memiliki sesi kasir yang aktif.']);
    exit;
}

// 4. Proses Simpan Sesi Baru
$tanggal_buka = date('Y-m-d H:i:s');
$status = 'buka';

$stmtInsert = $conn->prepare("INSERT INTO kasir_session (user_id, saldo_awal, catatan, status, tanggal_buka) VALUES (?, ?, ?, ?, ?)");
$stmtInsert->bind_param("idsss", $user_id, $saldo_awal, $catatan, $status, $tanggal_buka);

if ($stmtInsert->execute()) {
    // PENTING: Update flag session agar frontend langsung tahu kasir sudah buka
    $_SESSION['is_session_active'] = true; 
    $_SESSION['kasir_session_id'] = $stmtInsert->insert_id; // Simpan ID sesi untuk kebutuhan closing nanti

    echo json_encode([
        'success' => true, 
        'message' => 'Kasir berhasil dibuka',
        'data' => [
            'saldo_awal' => $saldo_awal,
            'tanggal_buka' => $tanggal_buka
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data: ' . $conn->error]);
}

$stmtCheck->close();
$stmtInsert->close();
$conn->close();