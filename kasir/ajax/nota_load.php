<?php
include __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');

$id = intval($_GET['id'] ?? 0); // 🔥 VALIDASI INPUT

if($id <= 0){
  echo json_encode(['status'=>'error','msg'=>'ID tidak valid']);
  exit;
}

// Gunakan JOIN untuk mengambil data pelanggan jika ada
$q = mysqli_query($conn,"
  SELECT t.nama_nota, t.pelanggan_id, p.nama AS nama_pelanggan
  FROM transaksi t
  LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
  WHERE t.id=$id AND t.status IN ('draft', 'active')
  LIMIT 1
");

if(!$q){
  echo json_encode(['status'=>'error','msg'=>'Query error: ' . mysqli_error($conn)]);
  exit;
}

if(mysqli_num_rows($q) == 0){
  echo json_encode(['status'=>'error','msg'=>'Nota tidak ditemukan']);
  exit;
}

$trx = mysqli_fetch_assoc($q);

// 🔥 AMBIL DETAIL PRODUK + JENIS
$d = mysqli_query($conn,"
  SELECT produk_id, nama_produk, harga, qty, catatan, jenis
  FROM transaksi_detail
  WHERE transaksi_id=$id
");

if(!$d){
  echo json_encode(['status'=>'error','msg'=>'Query detail error: ' . mysqli_error($conn)]);
  exit;
}

$cart = [];
while($r = mysqli_fetch_assoc($d)){
  $cart[] = [
    'id' => $r['produk_id'] ? (int)$r['produk_id'] : 'custom-' . time(),
    'nama' => $r['nama_produk'],
    'harga' => (int)$r['harga'],
    'qty' => (int)$r['qty'],
    'catatan' => $r['catatan'] ?? '',
    'locked' => true,
    'custom' => empty($r['produk_id']),
    'jenis' => $r['jenis'] ?? 'normal'
  ];
}

// Penentuan nama untuk ditampilkan di header
$nama_tampil = $trx['nama_pelanggan'] ? $trx['nama_pelanggan'] : $trx['nama_nota'];

echo json_encode([
  'status' => 'success',
  'cart' => $cart,
  'pelanggan' => [
    'id' => $trx['pelanggan_id'],
    'nama' => $nama_tampil
  ],
  'nama_nota' => $trx['nama_nota']
]);