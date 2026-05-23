<?php
// pelanggan_simpan.php - Menyimpan pelanggan baru

include __DIR__ . '/../../config/database.php';

// Set header JSON
header('Content-Type: application/json');

// Ambil data dari POST
$nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
$gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$no_telp = isset($_POST['no_telp']) ? trim($_POST['no_telp']) : '';
$alamat = isset($_POST['alamat']) ? trim($_POST['alamat']) : '';
$catatan = isset($_POST['catatan']) ? trim($_POST['catatan']) : '';

// Validasi nama wajib
if (empty($nama)) {
    echo json_encode([
        'status' => 'error',
        'msg' => 'Nama pelanggan wajib diisi'
    ]);
    exit;
}

// Validasi panjang nama
if (strlen($nama) < 2) {
    echo json_encode([
        'status' => 'error',
        'msg' => 'Nama pelanggan minimal 2 karakter'
    ]);
    exit;
}

// Validasi email jika diisi
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'status' => 'error',
        'msg' => 'Format email tidak valid'
    ]);
    exit;
}

// Cek apakah nama sudah ada (pelanggan aktif)
$nama_safe = mysqli_real_escape_string($conn, $nama);
$check_sql = "SELECT id FROM pelanggan WHERE nama = '{$nama_safe}' AND deleted_at IS NULL";
$check_result = mysqli_query($conn, $check_sql);

if (mysqli_num_rows($check_result) > 0) {
    echo json_encode([
        'status' => 'error',
        'msg' => 'Pelanggan dengan nama tersebut sudah ada'
    ]);
    exit;
}

// Escape semua data
$nama_safe = mysqli_real_escape_string($conn, $nama);
$gender_safe = mysqli_real_escape_string($conn, $gender);
$email_safe = mysqli_real_escape_string($conn, $email);
$no_telp_safe = mysqli_real_escape_string($conn, $no_telp);
$alamat_safe = mysqli_real_escape_string($conn, $alamat);
$catatan_safe = mysqli_real_escape_string($conn, $catatan);

// Insert ke database
$sql = "INSERT INTO pelanggan (nama, gender, email, no_telp, alamat, catatan, created_at) 
        VALUES (
            '{$nama_safe}', 
            " . ($gender ? "'{$gender_safe}'" : "NULL") . ", 
            " . ($email ? "'{$email_safe}'" : "NULL") . ", 
            " . ($no_telp ? "'{$no_telp_safe}'" : "NULL") . ", 
            " . ($alamat ? "'{$alamat_safe}'" : "NULL") . ", 
            " . ($catatan ? "'{$catatan_safe}'" : "NULL") . ", 
            NOW()
        )";

if (mysqli_query($conn, $sql)) {
    $new_id = mysqli_insert_id($conn);
    
    echo json_encode([
        'status' => 'success',
        'msg' => 'Pelanggan berhasil ditambahkan',
        'id' => $new_id,
        'nama' => $nama
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'msg' => 'Gagal menyimpan pelanggan: ' . mysqli_error($conn)
    ]);
}

mysqli_close($conn);
?>