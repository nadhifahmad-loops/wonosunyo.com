<?php
include __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');

$id = $_GET['id'] ?? 0;

if($id > 0){
    // Ubah status jadi active agar hilang dari list query (status='draft')
    mysqli_query($conn, "UPDATE transaksi SET status='active' WHERE id='$id'");
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error']);
}