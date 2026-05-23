<?php
session_start();
header('Content-Type: application/json');

// Cek autentikasi
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

include __DIR__ . '/../../config/database.php';

date_default_timezone_set('Asia/Jakarta');

$user_id = $_SESSION['user_session']['id'];
$total_uang_fisik = intval($_POST['total_uang_fisik'] ?? 0);
$selisih = intval($_POST['selisih'] ?? 0);
$alasan_selisih = mysqli_real_escape_string($conn, $_POST['alasan_selisih'] ?? '');
$today = date('Y-m-d');


// Cek apakah ada selisih tapi tidak ada alasan
if ($selisih != 0 && empty(trim($alasan_selisih))) {
    echo json_encode(['success' => false, 'message' => 'Alasan selisih harus diisi']);
    exit;
}

// Cek apakah kasir sudah buka hari ini
// --- FILE: kasir_close.php ---

// HAPUS filter DATE(tanggal_buka) = '$today'
// Cek apakah ada sesi kasir milik user ini yang statusnya masih 'buka' (kapanpun dibukanya)
$qCheck = mysqli_query($conn, "
    SELECT * FROM kasir_session 
    WHERE user_id = $user_id 
    AND status = 'buka'
    ORDER BY tanggal_buka DESC
    LIMIT 1
");

if (mysqli_num_rows($qCheck) == 0) {
    echo json_encode(['success' => false, 'message' => 'Tidak ada sesi kasir yang aktif']);
    exit;
}

$session = mysqli_fetch_assoc($qCheck);
$session_id = $session['id'];
$tanggal_tutup = date('Y-m-d H:i:s');

// Update kasir session
$qUpdate = mysqli_query($conn, "
    UPDATE kasir_session 
    SET status = 'tutup',
        tanggal_tutup = '$tanggal_tutup',
        total_uang_fisik = $total_uang_fisik,
        selisih = $selisih,
        alasan_selisih = '$alasan_selisih'
    WHERE id = $session_id
");

if ($qUpdate) {
    echo json_encode([
        'success' => true, 
        'message' => 'Kasir berhasil ditutup',
        'data' => [
            'total_uang_fisik' => $total_uang_fisik,
            'selisih' => $selisih,
            'tanggal_tutup' => $tanggal_tutup
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menutup kasir: ' . mysqli_error($conn)]);
}