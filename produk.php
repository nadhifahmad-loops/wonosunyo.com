<?php
include 'config/database.php';
$body_class = 'header-light';
include 'partials/header.php';

$limit = 12;
$page  = max((int)($_GET['page'] ?? 1), 1);
$start = ($page - 1) * $limit;

// Ambil semua kategori
$listKategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

// Ambil kategori yang dipilih
$kategori = $_GET['kategori'] ?? 'all';

$search = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? 'terbaru';

$where = [];
$where[] = "p.is_aktif = 1"; // Hanya mengambil produk aktif
$order = "p.created_at DESC";

/* SEARCH */
if ($search !== '') {
  $s = mysqli_real_escape_string($conn, $search);
  $where[] = "p.nama_produk LIKE '%$s%'";
}

/* FILTER */
switch ($filter) {
  case 'tersedia':
    $where[] = "p.stok > 0";
    break;
  case 'termurah':
    $order = "p.harga_jual ASC";
    break;
  case 'termahal':
    $order = "p.harga_jual DESC";
    break;
  case 'terlaris':
    $order = "total_terjual DESC, p.created_at DESC";
    break;
}

/* FILTER KATEGORI */
if ($kategori === 'null') {
    $where[] = "p.kategori_id IS NULL";
} elseif ($kategori !== 'all') {
    $where[] = "p.kategori_id = " . (int)$kategori;
}

$kategoriNamaAktif = null;

if ($kategori !== 'all' && $kategori !== 'null') {
    $katId = (int)$kategori;
    $katQ = mysqli_query($conn, "SELECT nama_kategori FROM kategori WHERE id = $katId LIMIT 1");
    if ($katQ && mysqli_num_rows($katQ) > 0) {
        $kategoriNamaAktif = mysqli_fetch_assoc($katQ)['nama_kategori'];
    }
}

$whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

/* TOTAL DATA */
$total = mysqli_fetch_assoc(
  mysqli_query($conn,"
    SELECT COUNT(*) total
    FROM produk p
    LEFT JOIN (
        SELECT 
            td.produk_id, 
            SUM(td.qty) as total_terjual
        FROM transaksi_detail td
        JOIN transaksi t ON td.transaksi_id = t.id
        WHERE t.status = 'paid'
        GROUP BY td.produk_id
    ) AS penjualan ON p.id = penjualan.produk_id
    $whereSql
  ")
)['total'];

$pages = ceil($total / $limit);

/* DATA DENGAN JOIN KE PENJUALAN */
$data = mysqli_query($conn,"
  SELECT 
    p.*,
    COALESCE(penjualan.total_terjual, 0) as total_terjual
  FROM produk p
  LEFT JOIN (
      SELECT 
          td.produk_id, 
          SUM(td.qty) as total_terjual
      FROM transaksi_detail td
      JOIN transaksi t ON td.transaksi_id = t.id
      WHERE t.status = 'paid'
      GROUP BY td.produk_id
  ) AS penjualan ON p.id = penjualan.produk_id
  $whereSql
  ORDER BY $order
  LIMIT $start, $limit
");
?>

<section class="product-section">
    <div class="container">

        <div class="product-header">
            <h2>Semua Produk</h2>

            <form method="get" class="filter-box" id="filterForm">
                <input type="text" name="q" placeholder="Cari produk..." value="<?= htmlspecialchars($search) ?>"
                    class="search-input" autocomplete="off">

                <select name="kategori">
                    <option value="all" <?= $kategori=='all'?'selected':'' ?>>Semua Kategori</option>
                    <option value="null" <?= $kategori=='null'?'selected':'' ?>>Tanpa Kategori</option>

                    <?php while($k = mysqli_fetch_assoc($listKategori)): ?>
                    <option value="<?= $k['id'] ?>" <?= $kategori==$k['id']?'selected':'' ?>>
                        <?= htmlspecialchars($k['nama_kategori']) ?>
                    </option>
                    <?php endwhile ?>
                </select>
                <select name="filter">
                    <option value="">Urutkan</option>
                    <option value="tersedia" <?= $filter=='tersedia'?'selected':'' ?>>Produk Tersedia</option>
                    <option value="terlaris" <?= $filter=='terlaris'?'selected':'' ?>>Produk Terlaris</option>
                    <option value="termurah" <?= $filter=='termurah'?'selected':'' ?>>Produk Termurah</option>
                    <option value="termahal" <?= $filter=='termahal'?'selected':'' ?>>Produk Termahal</option>
                </select>
            </form>

        </div>

        <div class="product-grid">

            <?php if(mysqli_num_rows($data) == 0): ?>

            <div class="empty-product">

                <img src="assets/img/Empty-cuate.svg" alt="empty-cuate" width="300" height="300">

                <h3>
                    <?php
        if ($search !== '') {
            echo "Tidak ada produk dengan kata \"$search\"";
        } elseif ($kategori === 'null') {
            echo "Belum ada produk tanpa kategori";
        } elseif ($kategoriNamaAktif) {
            echo "Belum ada produk di kategori \"$kategoriNamaAktif\"";
        } else {
            echo "Belum ada produk tersedia";
        }
        ?>
                </h3>

                <p>
                    <?php
        if ($search !== '') {
            echo "Coba gunakan kata kunci lain";
        } elseif ($kategori !== 'all') {
            echo "Coba pilih kategori lain atau reset filter";
        } else {
            echo "Silakan cek kembali nanti";
        }
        ?>
                </p>

                <a href="produk.php" class="btn-reset">
                    Reset Filter
                </a>

            </div>

            <?php else: ?>

            <?php while($p = mysqli_fetch_assoc($data)):
        // 1. Hitung harga normal (Harga UMKM + Margin)
        $harga_normal = $p['harga_asli'] + $p['margin_admin'];
        
        // 2. Ambil harga final (Sudah dipotong diskon di database)
        $harga_final = $p['harga_jual'];

        // 3. Cek apakah sedang diskon
        $is_diskon = ($harga_final < $harga_normal);
        
        // 4. Buat label diskon (ambil dari kolom diskon database)
        $diskon_label = null;
        if($is_diskon && !empty($p['diskon_nilai'])) {
            if ($p['diskon_tipe'] === 'persen') {
                $diskon_label = $p['diskon_nilai'] . '%';
            } else {
                $diskon_label = 'Rp ' . number_format($p['diskon_nilai'], 0, ',', '.');
            }
        }
    ?>

            <a href="produk-detail.php?id=<?= $p['id'] ?>" class="product-card">

                <div class="img-box">
                    <?php 
                      // Logika Gambar Default
                    $foto_produk = $p['foto'];
                    $path_foto = "assets/img/" . $foto_produk;

                    if (empty($foto_produk) || !file_exists($path_foto)) {
                        $gambar_tampil = "assets/img/default-produk.jpg";
                    } else {
                        $gambar_tampil = $path_foto;
                    }
                ?>

                    <img src="<?= $gambar_tampil ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">

                    <?php if($p['stok'] == 0): ?>
                    <span class="badge habis">Habis</span>
                    <?php endif ?>

                    <?php if($diskon_label): ?>
                    <span class="badge diskon">-<?= $diskon_label ?></span>
                    <?php endif ?>

                </div>

                <div class="info">
                    <h3><?= htmlspecialchars($p['nama_produk']) ?></h3>

                    <?php if($is_diskon): ?>
                    <small class="coret">Rp <?= number_format($harga_normal, 0, ',', '.') ?></small>
                    <?php endif ?>

                    <p class="harga">Rp <?= number_format($harga_final, 0, ',', '.') ?></p>

                    <p class="stok">Stok: <?= $p['stok'] ?></p>

                    <?php if($p['bisa_reseller']): ?>
                    <span class="badge reseller">Grosir</span>
                    <?php endif ?>
                </div>
            </a>

            <?php endwhile ?>

            <?php endif ?>

        </div>

    </div>

    <!-- PAGINATION -->
    <div class="pagination">
        <?php for($i=1;$i<=$pages;$i++): ?>
        <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&filter=<?= urlencode($filter) ?>&kategori=<?= urlencode($kategori) ?>"
            class="<?= $i==$page?'active':'' ?>">
            <?= $i ?>
        </a>
        <?php endfor ?>
    </div>

</section>

<?php include 'partials/footer.php'; ?>

<style>
.empty-product {
    grid-column: 1/-1;
    text-align: center;
    padding: 70px 20px;
}

.empty-icon {
    font-size: 70px;
    margin-bottom: 15px;
}

.empty-product h3 {
    font-size: 22px;
    margin-bottom: 10px;
}

.empty-product p {
    color: #777;
    margin-bottom: 20px;
}

.btn-reset {
    display: inline-block;
    padding: 10px 18px;
    background: #0a6b4e;
    color: white;
    border-radius: 8px;
    text-decoration: none;
}

.product-section {
    padding: 120px 0;
}

.container {
    max-width: 1200px;
    margin: auto;
    padding: 0 20px;
}

.product-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.filter-box {
    display: flex;
    gap: 12px;
    align-items: center;
}

.search-input {
    padding: 10px 14px;
    border-radius: 10px;
    border: 1px solid #ddd;
    font-size: 14px;
    min-width: 220px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .06);
}

.search-input:focus {
    outline: none;
    border-color: #0a6b4e;
}

.filter-box select {
    padding: 10px 14px;
    border-radius: 10px;
    border: 1px solid #ddd;
    background: #fff;
    font-size: 14px;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .06);
}

.filter-box select:focus {
    outline: none;
    border-color: #0a6b4e;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
}

.product-card {
    display: block;
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 20px rgba(0, 0, 0, .08);
    text-decoration: none;
    color: #333;
    transition: .3s;
}

.product-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 25px rgba(0, 0, 0, .12);
}

.img-box {
    position: relative;
}

.img-box img {
    width: 100%;
    height: 200px;
    object-fit: cover;
}

.badge {
    position: absolute;
    top: 10px;
    left: 10px;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    color: #fff;
}

.badge.diskon {
    background: #d32f2f;
    top: 10px;
    right: 10px;
    left: auto;
}

.badge.habis {
    background: #c62828;
}

.badge.terjual {
    background: #1976d2;
    top: 50px;
    left: 10px;
}

.badge.reseller {
    background: #0a6b4e;
    position: static;
}

.info {
    padding: 15px;
}

.harga {
    font-size: 18px;
    font-weight: 700;
    color: #0a6b4e;
    margin-top: 4px;
}

.coret {
    text-decoration: line-through;
    color: #a0a0a0;
    font-size: 13px;
    display: block;
    margin-bottom: -4px;
}

.stok {
    font-size: 13px;
    color: #666;
}

.pagination {
    margin-top: 30px;
    display: flex;
    gap: 10px;
    justify-content: center;
}

.pagination a {
    padding: 8px 12px;
    border-radius: 6px;
    background: #eee;
    text-decoration: none;
    color: #333;
}

.pagination a.active {
    background: #0a6b4e;
    color: #fff;
}
</style>

<script>
const form = document.getElementById('filterForm');
let typingTimer;

// SEARCH INPUT
form.querySelector('.search-input').addEventListener('input', () => {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => {
        form.submit();
    }, 400);
});

// SEMUA SELECT
form.querySelectorAll('select').forEach(select => {
    select.addEventListener('change', () => {
        form.submit();
    });
});

window.onload = function() {
    const input = document.querySelector('[name="q"]');
    if (input) {
        input.focus();
        input.selectionStart = input.value.length;
    }
};
</script>