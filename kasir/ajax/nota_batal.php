<?php
// Pastikan tidak ada output sebelum header
ob_start();
session_start();

// Include database
include __DIR__ . '/../../config/database.php';

// Set header JSON
header('Content-Type: application/json; charset=utf-8');

// Bersihkan buffer jika ada output tidak sengaja
ob_clean();

try {
    // Ambil input JSON
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    // Validasi input
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Invalid JSON format');
    }

    $transaksi_id = isset($data['transaksi_id']) ? (int)$data['transaksi_id'] : 0;
    $alasan = isset($data['alasan']) ? mysqli_real_escape_string($conn, trim($data['alasan'])) : '';

    // Validasi ID transaksi
    if ($transaksi_id <= 0) {
        throw new Exception('ID Transaksi tidak valid');
    }

    // Validasi alasan
    if (empty($alasan)) {
        throw new Exception('Alasan pembatalan harus diisi');
    }

    // Cek apakah transaksi ada dan statusnya draft/active
    $check_query = "SELECT id, status FROM transaksi WHERE id = $transaksi_id LIMIT 1";
    $check_result = mysqli_query($conn, $check_query);
    
    if (!$check_result) {
        throw new Exception('Database error: ' . mysqli_error($conn));
    }

    if (mysqli_num_rows($check_result) === 0) {
        throw new Exception('Transaksi tidak ditemukan');
    }

    $transaksi = mysqli_fetch_assoc($check_result);
    
    if ($transaksi['status'] === 'paid') {
        throw new Exception('Transaksi yang sudah dibayar tidak dapat dibatalkan');
    }

    if ($transaksi['status'] === 'cancelled') {
        throw new Exception('Transaksi sudah dibatalkan sebelumnya');
    }

    // Update status transaksi menjadi cancelled
    $update_query = "UPDATE transaksi SET 
                     status = 'cancelled',
                     catatan = '$alasan',
                     canceled_at = NOW()
                     WHERE id = $transaksi_id";

    if (mysqli_query($conn, $update_query)) {
        echo json_encode([
            'status' => 'success',
            'msg' => 'Nota berhasil dibatalkan'
        ]);
    } else {
        throw new Exception('Gagal membatalkan nota: ' . mysqli_error($conn));
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => $e->getMessage()
    ]);
}

// Pastikan tidak ada output tambahan
exit;
?>