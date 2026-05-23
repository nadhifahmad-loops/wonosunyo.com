<?php
session_start();
include __DIR__ . '/../../config/database.php';

$kategori_id = $_GET['kategori_id'] ?? '';
$jenis_penjualan = $_SESSION['jenis_penjualan'] ?? 'normal';
$isGrosir = ($jenis_penjualan === 'grosir');

$where = "is_aktif = 1";

// FILTER KATEGORI
if ($kategori_id === '0') {
    $where .= " AND kategori_id IS NULL";
} else {
    $where .= " AND kategori_id = " . intval($kategori_id);
}

// FILTER GROSIR
if ($isGrosir) {
    $where .= " AND bisa_reseller = 1";
}

$q = mysqli_query($conn, "SELECT * FROM produk WHERE $where");

if (mysqli_num_rows($q) > 0):
while($p = mysqli_fetch_assoc($q)):
    $harga = $p['harga_jual'];

    if ($isGrosir && $p['bisa_reseller']) {
        $harga = min($p['harga_reseller'], $p['harga_jual']);
    }
?>
<div class="produk-row" data-nama="<?= strtolower($p['nama_produk']) ?>" onclick='openDetail({
        id: <?= $p["id"] ?>,
        nama: "<?= addslashes($p["nama_produk"]) ?>",
        harga: <?= $harga ?>,
        stok: <?= $p["stok"] ?>
     })'>
    <div class="produk-nama">
        <?= htmlspecialchars($p['nama_produk']) ?>
    </div>
    <div class="produk-harga">
        <strong>Rp <?= number_format($harga,0,',','.') ?></strong>
    </div>
</div>
<?php endwhile; else: ?>
<div class="empty-state">Tidak ada produk</div>
<?php endif; ?>