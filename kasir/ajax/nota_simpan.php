<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');

try {
    $data = json_decode(file_get_contents("php://input"), true);
    
    if(!$data){
        throw new Exception('Data JSON tidak valid');
    }

    $nama_nota = trim($data['nama_nota'] ?? '');
    $pelanggan_id = $data['pelanggan_id'] ?? null;
    $cart = $data['cart'] ?? [];

    if($nama_nota === '' || empty($cart)){
      echo json_encode(['status'=>'error','msg'=>'Data tidak lengkap']);
      exit;
    }

    $total = 0;
    foreach($cart as $i){
      $total += $i['qty'] * $i['harga'];
    }

    $no_nota = 'DRAFT-' . date('YmdHis');

    /* INSERT TRANSAKSI DRAFT */
    $stmt = mysqli_prepare($conn,"
      INSERT INTO transaksi
      (no_nota, total_harga, bayar, kembalian, pelanggan_id, nama_nota, status)
      VALUES (?, ?, 0, 0, ?, ?, 'draft')
    ");

    if(!$stmt){
        throw new Exception('Prepare failed: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
      $stmt,
      "siis",
      $no_nota,
      $total,
      $pelanggan_id,
      $nama_nota
    );

    if(!mysqli_stmt_execute($stmt)){
        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
    }

    $transaksi_id = mysqli_insert_id($conn);
    
    if(!$transaksi_id){
        throw new Exception('Failed to get insert ID');
    }

    /* INSERT DETAIL ITEM */
    foreach($cart as $item){
      $sub = $item['qty'] * $item['harga'];
      
      // Jika ID bukan angka (item custom), set jadi NULL
      $produk_id = is_numeric($item['id']) ? intval($item['id']) : null;
      
      // 🔥 AMBIL JENIS DARI CART
      $jenis = mysqli_real_escape_string($conn, $item['jenis'] ?? 'normal');
      $nama = mysqli_real_escape_string($conn, $item['nama']);
      $catatan = mysqli_real_escape_string($conn, $item['catatan'] ?? '');
      $harga = intval($item['harga']);
      $qty = intval($item['qty']);

      $sql = "
        INSERT INTO transaksi_detail
        (transaksi_id, produk_id, nama_produk, harga, qty, subtotal, catatan, jenis)
        VALUES
        ($transaksi_id, " . ($produk_id ? $produk_id : 'NULL') . ", '$nama', $harga, $qty, $sub, '$catatan', '$jenis')
      ";
      
      if(!mysqli_query($conn, $sql)){
        throw new Exception('Insert detail failed: ' . mysqli_error($conn));
      }
    }

    echo json_encode([
        'status' => 'success', 
        'transaksi_id' => $transaksi_id
    ]);

} catch(Exception $e) {
    error_log('ERROR: ' . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'msg' => $e->getMessage()
    ]);
}
?>