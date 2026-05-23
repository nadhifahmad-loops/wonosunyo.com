<?php
session_start();
include __DIR__ . '/../../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$cart         = $data['cart'];
$pelanggan_id = $data['pelanggan_id'] ?? null;
$bayar        = $data['bayar'];
$metode       = $data['metode'] ?? 'cash';
$kasir_id     = $_SESSION['user_session']['id'] ?? null;

$no_nota = 'INV'.date('YmdHis');

$total = 0;
foreach($cart as $item){
  $total += $item['qty'] * $item['harga'];
}

$kembalian = $bayar - $total;

/* =======================
   INSERT TRANSAKSI
======================= */
$sql = "INSERT INTO transaksi 
(no_nota, total_harga, bayar, kembalian, metode_bayar, pelanggan_id, kasir_id)
VALUES
('$no_nota', '$total', '$bayar', '$kembalian', '$metode', ".($pelanggan_id ?: 'NULL').", '$kasir_id')";

mysqli_query($conn, $sql);
$transaksi_id = mysqli_insert_id($conn);

/* =======================
   INSERT DETAIL
======================= */
foreach($cart as $item){
  $sub = $item['qty'] * $item['harga'];

  mysqli_query($conn, "
    INSERT INTO transaksi_detail
    (transaksi_id, produk_id, nama_produk, harga, qty, subtotal)
    VALUES
    ('$transaksi_id', '{$item['id']}', '{$item['nama']}', '{$item['harga']}', '{$item['qty']}', '$sub')
  ");
}

echo json_encode([
  'status' => 'success',
  'transaksi_id' => $transaksi_id,
  'no_nota' => $no_nota
]);