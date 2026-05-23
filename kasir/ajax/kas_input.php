<?php
session_start();
include __DIR__ . '/../../config/database.php';

date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_session']['id'];
$jenis = $_POST['jenis'] ?? 'masuk';
$jumlah = (int)$_POST['jumlah'] ?? 0;
$keterangan = mysqli_real_escape_string($conn, $_POST['keterangan'] ?? '');

if ($jumlah <= 0) {
    echo json_encode(['success' => false, 'message' => 'Jumlah harus lebih besar dari 0']);
    exit;
}

$now = date('Y-m-d H:i:s');
$query = "INSERT INTO kas (tanggal, jenis, jumlah, keterangan, sumber) 
          VALUES ('$now', '$jenis', $jumlah, '$keterangan', 'manual')";

if (mysqli_query($conn, $query)) {
    $jenis_text = ($jenis === 'masuk') ? 'Kas Masuk' : 'Kas Keluar';
    echo json_encode([
        'success' => true,
        'message' => $jenis_text . ' sebesar Rp ' . number_format($jumlah, 0, ',', '.') . ' berhasil disimpan'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
}
?>