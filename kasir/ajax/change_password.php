<?php
session_start();
header('Content-Type: application/json');

// Menggunakan path yang aman ke config database
include __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_session'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi berakhir, silakan login kembali']);
    exit;
}

$user_id = $_SESSION['user_session']['id'];
$pass_lama = $_POST['password_lama'] ?? '';
$pass_baru = $_POST['password_baru'] ?? '';

if (empty($pass_lama) || empty($pass_baru)) {
    echo json_encode(['success' => false, 'message' => 'Password lama dan baru harus diisi']);
    exit;
}

// 1. Ambil data password dari tabel 'admin' sesuai struktur database Anda
$qUser = mysqli_query($conn, "SELECT password FROM admin WHERE id = '$user_id'");
$user = mysqli_fetch_assoc($qUser);

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Data pengguna tidak ditemukan']);
    exit;
}

// 2. Verifikasi Password Lama
// Menggunakan password_verify untuk mengecek hash keamanan PHP
if (md5($pass_lama) !== $user['password'] && !password_verify($pass_lama, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Password lama yang Anda masukkan salah']);
    exit;
}
// 3. Cek agar password baru tidak sama dengan password lama
if (password_verify($pass_baru, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Password baru tidak boleh sama dengan password lama']);
    exit;
}

// 4. Proses Update ke tabel 'admin'
$hashed_password = password_hash($pass_baru, PASSWORD_DEFAULT);
$update = mysqli_query($conn, "UPDATE admin SET password = '$hashed_password' WHERE id = '$user_id'");

if ($update) {
    echo json_encode(['success' => true, 'message' => 'Password berhasil diperbarui']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan ke database: ' . mysqli_error($conn)]);
}