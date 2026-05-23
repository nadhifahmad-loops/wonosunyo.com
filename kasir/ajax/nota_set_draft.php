<?php
include __DIR__ . '/../../config/database.php';
$id = $_GET['id'] ?? 0;
if($id > 0){
    // Kembalikan status ke draft agar muncul di list lagi
    mysqli_query($conn, "UPDATE transaksi SET status='draft' WHERE id='$id'");
}