<?php
session_start();
include __DIR__ . '/../../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$id         = $data['transaksi_id'] ?? null;
$bayar      = (int) ($data['bayar'] ?? 0);
$metode     = $data['metode'] ?? 'cash';
$cart       = $data['cart'] ?? [];
$pelanggan  = $data['pelanggan'] ?? null;

// Ambil ID Kasir dari Session Login
$kasir_id   = $_SESSION['user_session']['id'] ?? null;

if(empty($cart)){
  echo json_encode(['status' => 'error', 'msg' => 'Keranjang kosong']);
  exit;
}

mysqli_begin_transaction($conn);

try {
    $total = 0;
    $final_umkm_id = null;
    
    // --- LOGIKA BARU: IDENTIFIKASI TIPE PEMBELI ---
    $tipe_pembeli = 'umkm'; // default
    $reseller_id = "NULL";

    foreach($cart as $item) {
        // Cek tipe dari item pertama yang punya informasi jenis
        if (isset($item['jenis'])) {
            $tipe_pembeli = ($item['jenis'] === 'grosir') ? 'reseller' : 'umkm';
        }
        // Ambil reseller_id jika ada di item keranjang
        if (isset($item['reseller_id'])) {
            $reseller_id = (int)$item['reseller_id'];
        }

        if (strpos($item['id'], 'custom-') === false) {
            $p_id = $item['id'];
            $res_umkm = mysqli_query($conn, "SELECT umkm_id FROM produk WHERE id = '$p_id'");
            $row_umkm = mysqli_fetch_assoc($res_umkm);
            if($row_umkm) {
                $final_umkm_id = $row_umkm['umkm_id'];
            }
        }
    }

    // Hitung total belanja
    foreach($cart as $c){
      $total += $c['qty'] * $c['harga'];
    }

    // 2. JIKA TRANSAKSI BARU (BELUM ADA DI DB)
    if(!$id){
      $pelanggan_id = $pelanggan['id'] ?? null;
      $no_nota = 'DRAFT-' . time();

      $queryInsert = "INSERT INTO transaksi 
        (no_nota, total_harga, bayar, kembalian, metode_bayar, pelanggan_id, umkm_id, kasir_id, status, tipe_pembeli, reseller_id) 
        VALUES 
        ('$no_nota', '$total', 0, 0, '$metode', 
        ".($pelanggan_id ?: "NULL").", 
        ".($final_umkm_id ?: "NULL").", 
        ".($kasir_id ?: "NULL").", 
        'draft',
        '$tipe_pembeli',
        $reseller_id)";
      
      mysqli_query($conn, $queryInsert);
      $id = mysqli_insert_id($conn);
    }

    // Ambil info transaksi saat ini
    $q = mysqli_query($conn,"SELECT no_nota, status FROM transaksi WHERE id = '$id'");
    $trx = mysqli_fetch_assoc($q);

    // 3. RE-WRITE DETAIL TRANSAKSI & POTONG STOK
    mysqli_query($conn,"DELETE FROM transaksi_detail WHERE transaksi_id = '$id'");

    foreach($cart as $c){
      $sub = $c['qty'] * $c['harga'];
      $produk_id = $c['id'];
      $qty_beli  = (int)$c['qty'];
      $jenis_item = $c['jenis'] ?? 'normal';

      // Simpan Detail
      mysqli_query($conn,"INSERT INTO transaksi_detail 
        (transaksi_id, produk_id, nama_produk, harga, qty, subtotal, jenis) 
        VALUES 
        ('$id','$produk_id','".mysqli_real_escape_string($conn, $c['nama'])."','{$c['harga']}','$qty_beli','$sub', '$jenis_item')");

      // Potong Stok Produk (Jika bukan custom item)
      if (strpos($produk_id, 'custom') === false) {
          $updateStok = mysqli_query($conn, "UPDATE produk SET stok = stok - $qty_beli WHERE id = '$produk_id' AND stok >= $qty_beli");
          if (mysqli_affected_rows($conn) <= 0) {
              throw new Exception("Stok produk '{$c['nama']}' tidak cukup atau sudah habis.");
          }
      }
    }

    // 4. VALIDASI PEMBAYARAN
    if($bayar < $total){
      throw new Exception("Jumlah bayar kurang dari total belanja.");
    }

    $kembalian = $bayar - $total;
    
    // Tentukan nomor nota final (NT-...)
    $no_nota_final = (str_starts_with($trx['no_nota'], 'DRAFT')) ? 'NT-' . date('Ymd-His') : $trx['no_nota'];

    // 5. UPDATE TRANSAKSI MENJADI PAID
    $queryUpdate = "UPDATE transaksi SET 
        no_nota = '$no_nota_final', 
        total_harga = '$total', 
        bayar = '$bayar', 
        kembalian = '$kembalian', 
        metode_bayar = '$metode', 
        umkm_id = ".($final_umkm_id ?: "NULL").", 
        kasir_id = ".($kasir_id ?: "NULL").", 
        tipe_pembeli = '$tipe_pembeli',
        reseller_id = $reseller_id,
        status = 'paid' 
        WHERE id = '$id'";
    
    mysqli_query($conn, $queryUpdate);

    // SELESAI & COMMIT
    mysqli_commit($conn);

    echo json_encode([
      'status'        => 'success',
      'transaksi_id'  => $id,
      'no_nota'       => $no_nota_final,
      'total'         => $total,
      'bayar'         => $bayar,
      'kembalian'     => $kembalian
    ]);

} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode([
      'status' => 'error',
      'msg'    => $e->getMessage()
    ]);
}