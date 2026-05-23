<?php
session_start();
include __DIR__ . '/../../config/database.php';

// Pastikan Content-Type adalah JSON di awal
header('Content-Type: application/json');

$isGrosir = ($_SESSION['jenis_penjualan'] ?? 'normal') === 'grosir';
$reseller_id = $_SESSION['reseller_aktif']['id'] ?? null;
$kategori_id_input = $_POST['kategori_id'] ?? '0';

if ($isGrosir && $reseller_id) {
    // Mode Grosir dengan Reseller Spesifik
    if ($kategori_id_input === '0') {
        $sql = "SELECT p.* FROM produk p 
                INNER JOIN reseller_produk rp ON p.id = rp.produk_id 
                WHERE p.is_aktif = 1 AND p.kategori_id IS NULL AND rp.reseller_id = $reseller_id";
    } else {
        $kategori_id = (int)$kategori_id_input;
        $sql = "SELECT p.* FROM produk p 
                INNER JOIN reseller_produk rp ON p.id = rp.produk_id 
                WHERE p.is_aktif = 1 AND p.kategori_id = $kategori_id AND rp.reseller_id = $reseller_id";
    }
} else if ($isGrosir) {
    // Mode Grosir Umum (Semua produk yang bisa reseller)
    if ($kategori_id_input === '0') {
        $sql = "SELECT * FROM produk WHERE is_aktif = 1 AND kategori_id IS NULL AND bisa_reseller = 1";
    } else {
        $kategori_id = (int)$kategori_id_input;
        $sql = "SELECT * FROM produk WHERE is_aktif = 1 AND kategori_id = $kategori_id AND bisa_reseller = 1";
    }
} else {
    // Mode Normal
    if ($kategori_id_input === '0') {
        $sql = "SELECT * FROM produk WHERE is_aktif = 1 AND kategori_id IS NULL";
    } else {
        $kategori_id = (int)$kategori_id_input;
        $sql = "SELECT * FROM produk WHERE is_aktif = 1 AND kategori_id = $kategori_id";
    }
}

$query = mysqli_query($conn, $sql . " ORDER BY nama_produk ASC");

$produk = [];
while ($row = mysqli_fetch_assoc($query)) {
    // Menambahkan flag tambahan untuk memudahkan JavaScript
    // Mengecek apakah produk ini akan menggunakan harga reseller
    $row['pakai_harga_reseller'] = ($isGrosir && ($row['harga_reseller'] ?? 0) > 0);
    
    // Tentukan harga mana yang dikirim untuk kalkulasi awal di JS
    $row['harga_aktif'] = $row['pakai_harga_reseller'] ? (int)$row['harga_reseller'] : (int)$row['harga_jual'];
    
    // Pastikan stok dikirim sebagai integer
    $row['stok'] = (int)$row['stok'];
    
    $produk[] = $row;
}

echo json_encode($produk);
exit;
?>