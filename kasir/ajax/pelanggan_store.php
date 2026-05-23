<?php
include __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

$nama    = trim($_POST['nama'] ?? '');
$gender  = $_POST['gender'] ?? null;
$email   = $_POST['email'] ?? null;
$telp    = $_POST['no_telp'] ?? null;
$alamat  = $_POST['alamat'] ?? null;
$catatan = $_POST['catatan'] ?? null;

if($nama == ''){
    echo json_encode(['status' => 'error', 'msg' => 'Nama kosong']);
    exit;
}

$stmt = mysqli_prepare($conn, "
    INSERT INTO pelanggan 
    (nama, gender, email, no_telp, alamat, catatan)
    VALUES (?, ?, ?, ?, ?, ?)
");

mysqli_stmt_bind_param(
    $stmt,
    "ssssss",
    $nama,
    $gender,
    $email,
    $telp,
    $alamat,
    $catatan
);

if(mysqli_stmt_execute($stmt)){
    echo json_encode(['status' => 'success']);
}else{
    echo json_encode([
        'status' => 'error',
        'msg' => mysqli_error($conn)
    ]);
}