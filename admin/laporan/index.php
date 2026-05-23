<?php
session_start();
include '../../config/database.php';
$page = "Laporan Penjualan";

// Set timezone to Asia/Jakarta (Indonesia)
date_default_timezone_set('Asia/Jakarta');

// ======================
// AMBIL PARAMETER FILTER
// ======================
$filter  = $_GET['filter'] ?? 'harian';
$today   = date('Y-m-d');
$start   = (!empty($_GET['start'])) ? $_GET['start'] : $today;
$end     = (!empty($_GET['end'])) ? $_GET['end'] : $today;
$umkm_id  = $_GET['umkm_id'] ?? 'all';
$produk_id = $_GET['produk_id'] ?? 'all';
$kategori_id = $_GET['kategori_id'] ?? 'all';
$reseller_id = $_GET['reseller_id'] ?? 'all';
$view    = $_GET['view'] ?? 'tabel';

// ======================
// FILTER UMKM
// ======================
$whereUMKM = "1";
if ($umkm_id !== 'all') {
    $umkm_id = (int)$umkm_id;
    $whereUMKM = "t.umkm_id = $umkm_id";
}

// ======================
// FILTER PRODUK
// ======================
$whereProduk = "1";
if ($produk_id !== 'all') {
    $produk_id = (int)$produk_id;
    $whereProduk = "td.produk_id = $produk_id";
}

// ======================
// FILTER KATEGORI
// ======================
$whereKategori = "1";
if ($kategori_id !== 'all') {
    $kategori_id = (int)$kategori_id;
    $whereKategori = "p.kategori_id = $kategori_id";
}

// ======================
// FILTER RESELLER
// ======================
$whereReseller = "1";
if ($reseller_id !== 'all') {
    $reseller_id = (int)$reseller_id;
    $whereReseller = "t.reseller_id = $reseller_id";
}

// ======================
// FILTER TIPE PEMBELI (umkm / reseller / all)
// ======================
$tipe_pembeli = $_GET['tipe_pembeli'] ?? 'all';
$whereTipe = "1";
if ($tipe_pembeli === 'umkm') {
    $whereTipe = "t.tipe_pembeli = 'umkm'";
} elseif ($tipe_pembeli === 'reseller') {
    $whereTipe = "t.tipe_pembeli = 'reseller'";
}

// ======================
// FILTER TANGGAL
// ======================
switch ($filter) {
    case 'harian':
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$start 23:59:59'";
        $periodeText  = "Harian ($start)";
        break;
    case '7hari':
        $end   = $end ?: $today;
        $start = date('Y-m-d', strtotime("$end -6 days"));
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = "7 Hari Terakhir ($start s/d $end)";
        break;
    case '1bulan':
        $end   = $end ?: $today;
        $start = date('Y-m-d', strtotime("$end -1 month +1 day"));
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = "1 Bulan Terakhir ($start s/d $end)";
        break;
    case 'range':
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = "Custom ($start s/d $end)";
        break;
    default:
        $whereTanggal = "t.tanggal BETWEEN '$today 00:00:00' AND '$today 23:59:59'";
        $periodeText  = "Hari ini ($today)";
}

if ($filter === 'range' || $filter === '7hari' || $filter === '1bulan') {
    if ($start > $end) {
        $end = $start;
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
    }
}

// ======================
// PAGINATION SETUP
// ======================
$items_per_page = 10;
$current_page = $_GET['page'] ?? 1;
$current_page = (int)$current_page;
if ($current_page < 1) $current_page = 1;

// ======================
// QUERY COUNT UNTUK PAGINATION
// ======================
$queryCount = "
SELECT COUNT(DISTINCT t.id) AS total_rows
FROM transaksi t
JOIN transaksi_detail td ON td.transaksi_id = t.id
JOIN produk p ON p.id = td.produk_id
LEFT JOIN kategori k ON k.id = p.kategori_id
LEFT JOIN umkm u ON u.id = t.umkm_id
WHERE t.status = 'paid'
  AND $whereTanggal
  AND $whereUMKM
  AND $whereProduk
  AND $whereKategori
  AND $whereReseller
  AND $whereTipe
";
$resultCount = mysqli_query($conn, $queryCount);
$rowCount = mysqli_fetch_assoc($resultCount);
$total_rows = $rowCount['total_rows'];
$total_pages = ceil($total_rows / $items_per_page);

// Pastikan page tidak melebihi total pages
if ($current_page > $total_pages && $total_pages > 0) {
    $current_page = $total_pages;
}

$offset = ($current_page - 1) * $items_per_page;
$queryDetail = "
SELECT
    t.id,
    t.no_nota AS kode_transaksi,
    t.tanggal,
    t.tipe_pembeli,
    t.reseller_id,
    u.nama_umkm,
    p.nama_produk,
    k.nama_kategori,
    t.total_harga,
    (t.total_harga - SUM(p.harga_asli * td.qty)) AS keuntungan_admin,
    SUM(p.harga_asli * td.qty) AS netto_umkm,
    r.nama_lengkap AS nama_reseller
FROM transaksi t
JOIN transaksi_detail td ON td.transaksi_id = t.id
JOIN produk p ON p.id = td.produk_id
LEFT JOIN kategori k ON k.id = p.kategori_id
LEFT JOIN umkm u ON u.id = t.umkm_id
LEFT JOIN reseller r ON r.id = t.reseller_id
WHERE t.status = 'paid'
  AND $whereTanggal
  AND $whereUMKM
  AND $whereProduk
  AND $whereKategori
  AND $whereReseller
  AND $whereTipe
GROUP BY t.id
ORDER BY t.tanggal DESC
LIMIT $offset, $items_per_page
";
$dataDetail = mysqli_query($conn, $queryDetail);

// ======================
// QUERY CHART & SUMMARY
// ======================
$queryChart = "
SELECT
    DATE(t.tanggal) AS tgl,
    SUM(t.total_harga) AS total_jual,
    SUM(p.harga_asli * td.qty) AS total_harga_asli
FROM transaksi t
JOIN transaksi_detail td ON td.transaksi_id = t.id
JOIN produk p ON p.id = td.produk_id
WHERE t.status = 'paid'
  AND $whereTanggal
  AND $whereUMKM
  AND $whereProduk
  AND $whereKategori
  AND $whereReseller
GROUP BY DATE(t.tanggal)
ORDER BY tgl ASC
";
$dataChart = mysqli_query($conn, $queryChart);

$chartLabel = []; $chartJual = []; $chartAdmin = []; $chartUmkm = [];
$total_penjualan = 0;
$total_admin = 0;

while ($c = mysqli_fetch_assoc($dataChart)) {
    $chartLabel[] = date('d/m', strtotime($c['tgl']));
    
    $jual_hari_ini      = (int)$c['total_jual'];
    $harga_asli_hari_ini = (int)$c['total_harga_asli'];
    $admin_hari_ini     = $jual_hari_ini - $harga_asli_hari_ini;
    $umkm_hari_ini      = $harga_asli_hari_ini;

    $chartJual[]  = $jual_hari_ini;
    $chartAdmin[] = $admin_hari_ini;
    $chartUmkm[]  = $umkm_hari_ini;
    
    $total_penjualan += $jual_hari_ini;
    $total_admin     += $admin_hari_ini;
}

$total_umkm = $total_penjualan - $total_admin;

// ======================
// PERBANDINGAN PERIODE SEBELUMNYA (sesuai filter)
// ======================
switch ($filter) {
    case 'harian':
        // Bandingkan dengan hari kemarin
        $prev_start = date('Y-m-d', strtotime("$start -1 day"));
        $prev_end   = $prev_start;
        $periodeCompareText = "hari kemarin";
        break;
    case '7hari':
        // Bandingkan dengan 7 hari sebelumnya
        $prev_end   = date('Y-m-d', strtotime("$start -1 day"));
        $prev_start = date('Y-m-d', strtotime("$prev_end -6 days"));
        $periodeCompareText = "7 hari sebelumnya";
        break;
    case '1bulan':
        // Bandingkan dengan bulan lalu (rentang yang sama, mundur 1 bulan)
        $prev_start = date('Y-m-d', strtotime("$start -1 month"));
        $prev_end   = date('Y-m-d', strtotime("$end -1 month"));
        $periodeCompareText = "bulan lalu";
        break;
    case 'range':
    default:
        // Custom: hitung durasi rentang, bandingkan dengan rentang yang sama sebelumnya
        $duration_days = (int)(strtotime($end) - strtotime($start)) / 86400; // jumlah hari selisih
        $prev_end   = date('Y-m-d', strtotime("$start -1 day"));
        $prev_start = date('Y-m-d', strtotime("$prev_end -$duration_days days"));
        $periodeCompareText = "periode sebelumnya";
        break;
}

$queryPrevPeriode = "
SELECT
    SUM(t.total_harga) AS total_jual,
    SUM(p.harga_asli * td.qty) AS total_harga_asli
FROM transaksi t
JOIN transaksi_detail td ON td.transaksi_id = t.id
JOIN produk p ON p.id = td.produk_id
WHERE t.status = 'paid'
  AND t.tanggal BETWEEN '$prev_start 00:00:00' AND '$prev_end 23:59:59'
  AND $whereUMKM
  AND $whereProduk
  AND $whereKategori
  AND $whereReseller
  AND $whereTipe
";
$resultPrevPeriode = mysqli_query($conn, $queryPrevPeriode);
$dataPrevPeriode = mysqli_fetch_assoc($resultPrevPeriode);

$total_penjualan_lalu = (int)($dataPrevPeriode['total_jual'] ?? 0);
$total_harga_asli_lalu = (int)($dataPrevPeriode['total_harga_asli'] ?? 0);
$total_admin_lalu = $total_penjualan_lalu - $total_harga_asli_lalu;
$total_umkm_lalu = $total_harga_asli_lalu;

// Hitung persentase perubahan
$persen_penjualan = $total_penjualan_lalu > 0 ? (($total_penjualan - $total_penjualan_lalu) / $total_penjualan_lalu * 100) : ($total_penjualan > 0 ? 100 : 0);
$persen_admin = $total_admin_lalu > 0 ? (($total_admin - $total_admin_lalu) / $total_admin_lalu * 100) : ($total_admin > 0 ? 100 : 0);
$persen_umkm = $total_umkm_lalu > 0 ? (($total_umkm - $total_umkm_lalu) / $total_umkm_lalu * 100) : ($total_umkm > 0 ? 100 : 0);

// ======================
// TOP PRODUK AKTIF BULAN INI (semua, dari terlaris hingga tidak laku)
// ======================
$bulan_ini_start = date('Y-m-01');
$bulan_ini_end = date('Y-m-t');

$queryTopProduk = "
SELECT
    p.id AS produk_id,
    p.nama_produk,
    u.nama_umkm,
    COALESCE(SUM(CASE WHEN t.status = 'paid' AND t.tanggal BETWEEN '$bulan_ini_start 00:00:00' AND '$bulan_ini_end 23:59:59' THEN td.qty ELSE 0 END), 0) AS total_terjual,
    COALESCE(SUM(CASE WHEN t.status = 'paid' AND t.tanggal BETWEEN '$bulan_ini_start 00:00:00' AND '$bulan_ini_end 23:59:59' THEN td.qty * p.harga_jual ELSE 0 END), 0) AS total_pendapatan
FROM produk p
LEFT JOIN umkm u ON u.id = p.umkm_id
LEFT JOIN transaksi_detail td ON td.produk_id = p.id
LEFT JOIN transaksi t ON t.id = td.transaksi_id
WHERE p.is_aktif = 1
GROUP BY p.id, p.nama_produk, u.nama_umkm
ORDER BY total_terjual DESC, p.nama_produk ASC
";
$topProduk = mysqli_query($conn, $queryTopProduk);

// Grand total pendapatan bulan ini untuk progress bar
$queryGrandTotal = "
SELECT COALESCE(SUM(td.qty * p.harga_jual), 0) AS grand_total
FROM transaksi_detail td
JOIN transaksi t ON t.id = td.transaksi_id
JOIN produk p ON p.id = td.produk_id
WHERE t.status = 'paid'
  AND t.tanggal BETWEEN '$bulan_ini_start 00:00:00' AND '$bulan_ini_end 23:59:59'
";
$resultGrandTotal = mysqli_query($conn, $queryGrandTotal);
$rowGrandTotal = mysqli_fetch_assoc($resultGrandTotal);
$grand_total_produk = (int)($rowGrandTotal['grand_total'] ?? 0);

// Dropdown Lists
$umkmList = mysqli_query($conn, "SELECT id, nama_umkm FROM umkm ORDER BY nama_umkm ASC");
$produkList = mysqli_query($conn, "SELECT DISTINCT p.id, p.nama_produk FROM produk p ORDER BY p.nama_produk ASC");
$kategoriList = mysqli_query($conn, "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
$resellerList = mysqli_query($conn, "SELECT id, nama_lengkap FROM reseller WHERE status = 'disetujui' ORDER BY nama_lengkap ASC");

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="content">
    <div class="header-laporan">
        <div>
            <h3>Laporan Penjualan</h3>
            <p class="periode-info"><i class="fas fa-calendar"></i> <?= $periodeText ?></p>
        </div>
        <div class="header-actions">
            <div class="toggle-buttons">
                <button onclick="showSection('tabel')" id="btnTabel" class="<?= $view=='tabel'?'active':'' ?>">
                    <i class="fas fa-table"></i> Tabel
                </button>
                <button onclick="showSection('grafik')" id="btnGrafik" class="<?= $view=='grafik'?'active':'' ?>">
                    <i class="fas fa-chart-bar"></i> Grafik
                </button>
            </div>
            <button class="btn-filter" onclick="openFilterModal()">
                <i class="fas fa-filter"></i> Filter
            </button>
        </div>
    </div>

    <!-- TOPIK LAPORAN HALAMAN -->
    <div id="sectionTabel" style="<?= $view=='grafik' ? 'display:none;' : '' ?>">
        <div class="top-produk-section">
            <div class="top-produk-card">
                <div class="top-produk-header">
                    <div>
                        <h4><i class="fas fa-trophy"></i> Top Produk Terlaris</h4>
                        <p>Berdasarkan volume penjualan bulan ini</p>
                    </div>
                </div>
                <div class="top-produk-list" id="topProdukList">
                    <?php 
                    $rank = 1;
                    $allProducts = [];
                    mysqli_data_seek($topProduk, 0);
                    while($tp = mysqli_fetch_assoc($topProduk)): 
                        $persentase = $grand_total_produk > 0 ? ((int)$tp['total_pendapatan'] / $grand_total_produk * 100) : 0;
                        $allProducts[] = [
                            'rank' => $rank,
                            'nama' => $tp['nama_produk'],
                            'umkm' => $tp['nama_umkm'],
                            'qty' => (int)$tp['total_terjual'],
                            'pendapatan' => (int)$tp['total_pendapatan'],
                            'persentase' => $persentase
                        ];
                        $rank++;
                    endwhile;
                    
                    // Tampilkan semua produk dengan scrolling
                    for($i = 0; $i < count($allProducts); $i++):
                        $prod = $allProducts[$i];
                    ?>
                    <div class="top-produk-item <?= $prod['qty'] === 0 ? 'produk-no-sale' : '' ?>">
                        <div class="rank <?= $prod['rank'] <= 3 ? 'rank-'.$prod['rank'] : 'rank-other' ?>">
                            #<?= $prod['rank'] ?></div>
                        <div class="produk-info">
                            <div class="produk-name"><?= htmlspecialchars($prod['nama']) ?></div>
                            <div class="produk-umkm"><?= htmlspecialchars($prod['umkm'] ?? '—') ?> •
                                <?= $prod['qty'] > 0 ? $prod['qty'].' terjual' : '<span class="label-belum-terjual">Belum terjual</span>' ?>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= min($prod['persentase'], 100) ?>%"></div>
                            </div>
                        </div>
                        <div class="produk-value <?= $prod['qty'] === 0 ? 'value-zero' : '' ?>">
                            <?= $prod['pendapatan'] > 0 ? 'Rp '.number_format($prod['pendapatan'], 0, ',', '.') : 'Rp 0' ?>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>

            <div class="summary-cards-right">
                <div class="summary-card-small">
                    <div class="icon-wrapper" style="background: #e8f5e9;">
                        <i class="fas fa-money-bill-wave" style="color: #0a6b4e;"></i>
                    </div>
                    <small>TOTAL PENJUALAN</small>
                    <h3>Rp <?= number_format($total_penjualan,0,',','.') ?></h3>
                    <span class="percentage <?= $persen_penjualan >= 0 ? 'positive' : 'negative' ?>">
                        <i class="fas fa-arrow-<?= $persen_penjualan >= 0 ? 'up' : 'down' ?>"></i>
                        <?= number_format(abs($persen_penjualan), 1) ?>% vs <?= $periodeCompareText ?>
                    </span>
                </div>
                <div class="summary-card-small">
                    <div class="icon-wrapper" style="background: #fff3e0;">
                        <i class="fas fa-globe" style="color: #f9a825;"></i>
                    </div>
                    <small>PENDAPATAN WEBSITE</small>
                    <h3>Rp <?= number_format($total_admin,0,',','.') ?></h3>
                    <span class="percentage <?= $persen_admin >= 0 ? 'positive' : 'negative' ?>">
                        <i class="fas fa-arrow-<?= $persen_admin >= 0 ? 'up' : 'down' ?>"></i>
                        <?= number_format(abs($persen_admin), 1) ?>% vs <?= $periodeCompareText ?>
                    </span>
                </div>
                <div class="summary-card-small">
                    <div class="icon-wrapper" style="background: #e3f2fd;">
                        <i class="fas fa-store" style="color: #1976d2;"></i>
                    </div>
                    <small>NETTO UMKM</small>
                    <h3>Rp <?= number_format($total_umkm,0,',','.') ?></h3>
                    <span class="percentage <?= $persen_umkm >= 0 ? 'positive' : 'negative' ?>">
                        <i class="fas fa-arrow-<?= $persen_umkm >= 0 ? 'up' : 'down' ?>"></i>
                        <?= number_format(abs($persen_umkm), 1) ?>% vs <?= $periodeCompareText ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="table-header-actions" style="margin-top: 32px;">
            <h4><i class="fas fa-list"></i> Detail Transaksi</h4>
            <a href="export_excel.php?<?= http_build_query($_GET) ?>" class="btn-export-excel" target="_blank">
                <i class="fas fa-download"></i> Unduh Laporan
            </a>
        </div>

        <div class="table-container">
            <table class="product-table">
                <thead>
                    <tr>
                        <th style="width:40px;">#</th>
                        <th>No. Nota</th>
                        <th>Tanggal</th>
                        <th>Nama UMKM</th>
                        <th>Tipe Pembeli</th>
                        <th>Kategori</th>
                        <th style="text-align:right;">Total Penjualan</th>
                        <th style="text-align:right;">Admin Website</th>
                        <th style="text-align:right;">Netto UMKM</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($dataDetail) > 0): ?>
                    <?php 
                        mysqli_data_seek($dataDetail, 0);
                        $row_num = (($current_page - 1) * $items_per_page) + 1;
                        while($d = mysqli_fetch_assoc($dataDetail)): 
                        $kategori_display = (!empty($d['nama_kategori'])) ? $d['nama_kategori'] : 'Tanpa Kategori';
                        ?>
                    <tr>
                        <td style="color:#999; font-size:13px; text-align:center;"><?= $row_num ?></td>
                        <td><span class="nota-badge"><?= htmlspecialchars($d['kode_transaksi']) ?></span></td>
                        <td><?= date('d M Y H:i', strtotime($d['tanggal'])) ?></td>
                        <td><?= htmlspecialchars($d['nama_umkm'] ?? '—') ?></td>
                        <td>
                            <?php if ($d['tipe_pembeli'] === 'reseller'): ?>
                            <span class="badge badge-reseller">
                                <i class="fas fa-users"></i> Reseller
                                <?php if (!empty($d['nama_reseller'])): ?>
                                — <?= htmlspecialchars($d['nama_reseller']) ?>
                                <?php endif; ?>
                            </span>
                            <?php else: ?>
                            <span class="badge badge-umkm">
                                <i class="fas fa-store"></i> UMKM
                            </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= empty($d['nama_kategori']) ? 'badge-tanpa-kategori' : '' ?>">
                                <?= htmlspecialchars($kategori_display) ?>
                            </span>
                        </td>
                        <td style="text-align:right;">Rp <?= number_format($d['total_harga'], 0, ',', '.') ?></td>
                        <td style="text-align:right;" class="text-warning">Rp
                            <?= number_format($d['keuntungan_admin'], 0, ',', '.') ?></td>
                        <td style="text-align:right;" class="text-success">Rp
                            <?= number_format($d['netto_umkm'], 0, ',', '.') ?></td>
                    </tr>
                    <?php $row_num++; endwhile; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align:center; padding: 40px 16px; color:#999;">
                            <i class="fas fa-inbox"
                                style="font-size:32px; margin-bottom:10px; display:block; color:#ccc;"></i>
                            Tidak ada data pada periode ini.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- PAGINATION -->
        <?php if ($total_rows > 0): ?>
        <div class="pagination-wrapper">
            <div class="pagination-info">
                Menampilkan <?= (($current_page - 1) * $items_per_page) + 1 ?> -
                <?= min($current_page * $items_per_page, $total_rows) ?> dari <?= $total_rows ?> transaksi
            </div>
            <div class="pagination">
                <?php 
                $query_string = http_build_query(array_merge($_GET, ['page' => 1]));
                if ($current_page > 1): 
                ?>
                <a href="?<?= $query_string ?>" class="pagination-btn" title="Halaman pertama">
                    <i class="fas fa-step-backward"></i>
                </a>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page - 1])) ?>"
                    class="pagination-btn" title="Halaman sebelumnya">
                    <i class="fas fa-chevron-left"></i>
                </a>
                <?php endif; ?>

                <?php 
                $start_page = max(1, $current_page - 2);
                $end_page = min($total_pages, $current_page + 2);
                
                if ($start_page > 1): 
                ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" class="pagination-btn">1</a>
                <?php if ($start_page > 2): ?>
                <span class="pagination-dots">...</span>
                <?php endif; ?>
                <?php endif; ?>

                <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
                    class="pagination-btn <?= $i === $current_page ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
                <?php endfor; ?>

                <?php if ($end_page < $total_pages): ?>
                <?php if ($end_page < $total_pages - 1): ?>
                <span class="pagination-dots">...</span>
                <?php endif; ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>"
                    class="pagination-btn"><?= $total_pages ?></a>
                <?php endif; ?>

                <?php if ($current_page < $total_pages): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $current_page + 1])) ?>"
                    class="pagination-btn" title="Halaman berikutnya">
                    <i class="fas fa-chevron-right"></i>
                </a>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" class="pagination-btn"
                    title="Halaman terakhir">
                    <i class="fas fa-step-forward"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- GRAFIK SECTION -->
    <div id="sectionGrafik" style="<?= $view=='grafik' ? '' : 'display:none;' ?>">
        <div class="chart-header">
            <div>
                <h4>Tren Penjualan Harian</h4>
                <p>Periode: <?= date('d M Y', strtotime($start)) ?> s/d <?= date('d M Y', strtotime($end)) ?></p>
            </div>
            <div class="chart-legend">
                <span><i class="fas fa-circle" style="color: #0a6b4e;"></i> Total Penjualan</span>
                <span><i class="fas fa-circle" style="color: #f9a825;"></i> Website</span>
                <span><i class="fas fa-circle" style="color: #1976d2;"></i> Netto UMKM</span>
            </div>
        </div>
        <div style="text-align: right; margin-top: 15px; margin-bottom: 15px;">
            <a href="export_chart.php?<?= http_build_query($_GET) ?>" class="btn-export-excel" target="_blank">
                <i class="fas fa-download"></i> Unduh Laporan
            </a>
        </div>
        <div class="chart-card">
            <canvas id="umkmChart"></canvas>
        </div>
    </div>
</div>

<!-- FILTER MODAL -->
<div id="filterModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-filter"></i> Filter Laporan</h3>
            <button class="close-modal" onclick="closeFilterModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="GET" id="filterForm">
            <input type="hidden" name="view" id="viewInput" value="<?= $view ?>">

            <div class="modal-body">
                <div class="filter-section">
                    <label><i class="fas fa-calendar-alt"></i> Rentang Waktu</label>
                    <select id="periode" name="filter" class="filter-input">
                        <option value="harian" <?= $filter=='harian'?'selected':'' ?>>Hari Spesifik</option>
                        <option value="7hari" <?= $filter=='7hari'?'selected':'' ?>>7 Hari Terakhir</option>
                        <option value="1bulan" <?= $filter=='1bulan'?'selected':'' ?>>1 Bulan Terakhir</option>
                        <option value="range" <?= $filter=='range'?'selected':'' ?>>Custom Range</option>
                    </select>
                </div>

                <div class="filter-section" id="groupStart">
                    <label id="labelStart"><i class="fas fa-calendar"></i> Tanggal</label>
                    <input type="date" name="start" id="tanggal_awal" class="filter-input" value="<?= $start ?>"
                        max="<?= $today ?>">
                </div>

                <div class="filter-section" id="groupEnd">
                    <label><i class="fas fa-calendar-check"></i> Sampai Tanggal</label>
                    <input type="date" name="end" id="tanggal_akhir" class="filter-input" value="<?= $end ?>"
                        max="<?= $today ?>">
                </div>

                <div class="divider"></div>

                <div class="filter-section">
                    <label><i class="fas fa-store"></i> UMKM</label>
                    <select name="umkm_id" class="filter-input">
                        <option value="all">Semua UMKM</option>
                        <?php mysqli_data_seek($umkmList, 0); while($u=mysqli_fetch_assoc($umkmList)): ?>
                        <option value="<?= $u['id'] ?>" <?= $umkm_id==$u['id']?'selected':'' ?>><?= $u['nama_umkm'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="filter-section">
                    <label><i class="fas fa-tags"></i> Kategori</label>
                    <select name="kategori_id" class="filter-input">
                        <option value="all">Semua Kategori</option>
                        <?php mysqli_data_seek($kategoriList, 0); while($k=mysqli_fetch_assoc($kategoriList)): ?>
                        <option value="<?= $k['id'] ?>" <?= $kategori_id==$k['id']?'selected':'' ?>>
                            <?= $k['nama_kategori'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="filter-section">
                    <label><i class="fas fa-box"></i> Produk</label>
                    <select name="produk_id" class="filter-input">
                        <option value="all">Semua Produk</option>
                        <?php mysqli_data_seek($produkList, 0); while($pr=mysqli_fetch_assoc($produkList)): ?>
                        <option value="<?= $pr['id'] ?>" <?= $produk_id==$pr['id']?'selected':'' ?>>
                            <?= $pr['nama_produk'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="divider"></div>

                <div class="filter-section">
                    <label><i class="fas fa-user-tag"></i> Tipe Pembeli</label>
                    <select name="tipe_pembeli" id="tipePembeliSelect" class="filter-input"
                        onchange="updateResellerVisibility()">
                        <option value="all" <?= $tipe_pembeli=='all'?'selected':'' ?>>Semua Tipe</option>
                        <option value="umkm" <?= $tipe_pembeli=='umkm'?'selected':'' ?>>UMKM (Penjualan Biasa)</option>
                        <option value="reseller" <?= $tipe_pembeli=='reseller'?'selected':'' ?>>Reseller (Harga
                            Reseller)</option>
                    </select>
                </div>

                <div class="filter-section" id="groupReseller"
                    style="<?= $tipe_pembeli !== 'reseller' ? 'display:none;' : '' ?>">
                    <label><i class="fas fa-users"></i> Reseller</label>
                    <select name="reseller_id" class="filter-input">
                        <option value="all">Semua Reseller</option>
                        <?php mysqli_data_seek($resellerList, 0); while($rs=mysqli_fetch_assoc($resellerList)): ?>
                        <option value="<?= $rs['id'] ?>" <?= $reseller_id==$rs['id']?'selected':'' ?>>
                            <?= $rs['nama_lengkap'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn-reset" onclick="resetFilter()">
                    <i class="fas fa-redo"></i> Reset Filter
                </button>
                <button type="submit" class="btn-apply">
                    <i class="fas fa-check"></i> Terapkan
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Toggle Top Produk - Removed (all products shown with scrolling)

// Modal Functions
function openFilterModal() {
    document.getElementById('filterModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeFilterModal() {
    document.getElementById('filterModal').style.display = 'none';
    document.body.style.overflow = 'auto';
}

function resetFilter() {
    window.location.href = window.location.pathname + '?view=' + document.getElementById('viewInput').value;
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('filterModal');
    if (event.target == modal) {
        closeFilterModal();
    }
}

// Section Toggle
function showSection(section) {
    const tabel = document.getElementById('sectionTabel');
    const grafik = document.getElementById('sectionGrafik');
    const btnTabel = document.getElementById('btnTabel');
    const btnGrafik = document.getElementById('btnGrafik');
    const viewInput = document.getElementById('viewInput');

    if (section === 'tabel') {
        tabel.style.display = 'block';
        grafik.style.display = 'none';
        btnTabel.classList.add('active');
        btnGrafik.classList.remove('active');
        viewInput.value = 'tabel';
    } else {
        tabel.style.display = 'none';
        grafik.style.display = 'block';
        btnTabel.classList.remove('active');
        btnGrafik.classList.add('active');
        viewInput.value = 'grafik';
    }
}

// Chart
const ctx = document.getElementById('umkmChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($chartLabel) ?>,
        datasets: [{
                label: 'Total Penjualan',
                data: <?= json_encode($chartJual) ?>,
                backgroundColor: '#0a6b4e',
                borderRadius: 5
            },
            {
                label: 'Website',
                data: <?= json_encode($chartAdmin) ?>,
                backgroundColor: '#f9a825',
                borderRadius: 5
            },
            {
                label: 'Netto UMKM',
                data: <?= json_encode($chartUmkm) ?>,
                backgroundColor: '#1976d2',
                borderRadius: 5
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            tooltip: {
                callbacks: {
                    label: c => c.dataset.label + ': Rp ' + c.raw.toLocaleString('id-ID')
                }
            },
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});

// Filter UI Updates
const periodeSelect = document.getElementById('periode');
const groupEnd = document.getElementById('groupEnd');
const labelStart = document.getElementById('labelStart');
const inputStart = document.getElementById('tanggal_awal');
const inputEnd = document.getElementById('tanggal_akhir');
const filterForm = document.getElementById('filterForm');
const todayStr = "<?= $today ?>";

function updateFilterUI() {
    const val = periodeSelect.value;
    inputStart.max = todayStr;
    inputEnd.max = todayStr;

    if (val === 'harian') {
        groupEnd.style.display = 'none';
        labelStart.innerHTML = '<i class="fas fa-calendar"></i> Pilih Tanggal';
        inputStart.readOnly = false;
        inputStart.style.background = '#fff';
        inputStart.max = todayStr;
    } else {
        groupEnd.style.display = 'block';
        labelStart.innerHTML = '<i class="fas fa-calendar"></i> Dari Tanggal';

        if (val === 'range') {
            inputStart.readOnly = false;
            inputStart.style.background = '#fff';
            inputStart.max = inputEnd.value > todayStr ? todayStr : inputEnd.value;
            inputEnd.min = inputStart.value;
        } else {
            const endValue = new Date(inputEnd.value);
            let startValue = new Date(endValue);

            if (val === '7hari') startValue.setDate(endValue.getDate() - 6);
            if (val === '1bulan') startValue.setMonth(endValue.getMonth() - 1);

            inputStart.value = startValue.toISOString().split('T')[0];
            inputStart.readOnly = true;
            inputStart.style.background = '#f5f7fa';
        }
    }
}

periodeSelect.addEventListener('change', updateFilterUI);

inputStart.addEventListener('change', () => {
    inputEnd.min = inputStart.value;
});

inputEnd.addEventListener('change', () => {
    inputStart.max = inputEnd.value;
    updateFilterUI();
});

document.addEventListener('DOMContentLoaded', updateFilterUI);

// Tipe Pembeli → show/hide reseller dropdown
function updateResellerVisibility() {
    const tipe = document.getElementById('tipePembeliSelect').value;
    const groupReseller = document.getElementById('groupReseller');
    groupReseller.style.display = (tipe === 'reseller') ? 'block' : 'none';
    // Reset reseller_id if tipe bukan reseller
    if (tipe !== 'reseller') {
        const resellerSelect = groupReseller.querySelector('select');
        if (resellerSelect) resellerSelect.value = 'all';
    }
}
</script>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: #f5f7fa;
}


.header-laporan {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.header-laporan h3 {
    font-size: 20 px;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 8px;
}

.periode-info {
    font-size: 14px;
    color: #666;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
}

.periode-info i {
    color: #0a6b4e;
}

.header-actions {
    display: flex;
    gap: 12px;
    align-items: center;
}

.toggle-buttons {
    display: flex;
    gap: 8px;
}

.toggle-buttons button {
    background: #fff;
    border: 2px solid #e0e0e0;
    padding: 10px 20px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    color: #666;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.toggle-buttons button:hover {
    border-color: #0a6b4e;
    color: #0a6b4e;
}

.toggle-buttons button.active {
    background: #0a6b4e;
    color: #fff;
    border-color: #0a6b4e;
}

.btn-filter {
    background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
    color: #fff;
    border: none;
    padding: 10px 24px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.2);
}

.btn-filter:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(10, 107, 78, 0.3);
}

/* MODAL STYLES */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(4px);
    align-items: center;
    justify-content: center;
    animation: fadeIn 0.3s;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }

    to {
        opacity: 1;
    }
}

.modal-content {
    background: #fff;
    border-radius: 16px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: slideDown 0.3s;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-50px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px 28px;
    border-bottom: 1px solid #e0e0e0;
    background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
}

.modal-header h3 {
    font-size: 20px;
    font-weight: 700;
    color: #1a1a1a;
    display: flex;
    align-items: center;
    gap: 10px;
}

.modal-header h3 i {
    color: #0a6b4e;
}

.close-modal {
    background: #f0f0f0;
    border: none;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
    color: #666;
}

.close-modal:hover {
    background: #e0e0e0;
    color: #1a1a1a;
}

.modal-body {
    padding: 28px;
    max-height: calc(90vh - 180px);
    overflow-y: auto;
}

.filter-section {
    margin-bottom: 20px;
}

.filter-section label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 700;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 10px;
}

.filter-section label i {
    color: #0a6b4e;
}

.filter-input {
    width: 100%;
    height: 46px;
    padding: 0 16px;
    border-radius: 10px;
    border: 2px solid #e0e0e0;
    font-size: 14px;
    font-family: inherit;
    transition: all 0.3s;
    background: #fff;
}

.filter-input:focus {
    outline: none;
    border-color: #0a6b4e;
    box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
}

.filter-input:read-only {
    background: #f5f7fa;
    cursor: not-allowed;
}

.divider {
    height: 1px;
    background: linear-gradient(90deg, transparent, #e0e0e0, transparent);
    margin: 24px 0;
}

.modal-footer {
    display: flex;
    gap: 12px;
    padding: 20px 28px;
    border-top: 1px solid #e0e0e0;
    background: #f8f9fa;
}

.btn-reset {
    flex: 1;
    background: #fff;
    border: 2px solid #e0e0e0;
    padding: 12px 24px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    color: #666;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.3s;
}

.btn-reset:hover {
    border-color: #ef4444;
    color: #ef4444;
    background: #fef2f2;
}

.btn-apply {
    flex: 1;
    background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
    color: #fff;
    border: none;
    padding: 12px 24px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.3s;
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.2);
}

.btn-apply:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(10, 107, 78, 0.3);
}

/* SUMMARY CARDS */
.summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.card {
    background: #fff;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    display: flex;
    align-items: center;
    gap: 16px;
    transition: all 0.3s;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
}

.card-icon {
    width: 56px;
    height: 56px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.card-content {
    flex: 1;
}

.card small {
    color: #888;
    text-transform: uppercase;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.5px;
    display: block;
    margin-bottom: 6px;
}

.card h3 {
    font-size: 24px;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 4px;
}

.percentage {
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.percentage.positive {
    color: #10b981;
}

.percentage.negative {
    color: #ef4444;
}

/* TOP PRODUK SECTION */
.top-produk-section {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
    margin-bottom: 0;
}

.top-produk-card {
    background: #fff;
    padding: 16px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}

.top-produk-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.top-produk-header h4 {
    font-size: 18px;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.top-produk-header h4 i {
    color: #f9a825;
}

.top-produk-header p {
    font-size: 13px;
    color: #888;
}

.btn-view-all {
    background: #f0f0f0;
    border: none;
    padding: 8px 16px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    font-size: 13px;
    color: #666;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s;
}

.btn-view-all:hover {
    background: #0a6b4e;
    color: #fff;
}

.top-produk-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    max-height: 400px;
    overflow-y: auto;
    padding-right: 5px;
}

.top-produk-list::-webkit-scrollbar {
    width: 8px;
}

.top-produk-list::-webkit-scrollbar-track {
    background: #f5f5f5;
    border-radius: 10px;
}

.top-produk-list::-webkit-scrollbar-thumb {
    background: #cccccc;
    border-radius: 10px;
}

.top-produk-list::-webkit-scrollbar-thumb:hover {
    background: #999999;
}

.top-produk-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: #f8f9fa;
    border-radius: 12px;
    transition: all 0.3s;
}

.top-produk-item:hover {
    background: #f0f0f0;
    transform: translateX(4px);
}

.rank {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 16px;
    flex-shrink: 0;
}

.rank-1 {
    background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
}

.rank-2 {
    background: linear-gradient(135deg, #C0C0C0 0%, #808080 100%);
}

.rank-3 {
    background: linear-gradient(135deg, #CD7F32 0%, #8B4513 100%);
}

.rank-other {
    background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
}

/* Produk belum terjual — tampilan lebih redup */
.top-produk-item.produk-no-sale {
    background: #fafafa;
    opacity: 0.7;
}

.top-produk-item.produk-no-sale .produk-name {
    color: #666;
}

.label-belum-terjual {
    color: #999;
    font-style: italic;
}

.produk-value.value-zero {
    color: #999;
    font-weight: 500;
}

.produk-info {
    flex: 1;
}

.produk-name {
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 4px;
    font-size: 15px;
}

.produk-umkm {
    font-size: 12px;
    color: #888;
    margin-bottom: 8px;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background: #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #0a6b4e 0%, #10b981 100%);
    border-radius: 4px;
    transition: width 0.8s ease;
}

.produk-value {
    font-weight: 700;
    color: #0a6b4e;
    font-size: 15px;
    white-space: nowrap;
}

.summary-cards-right {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.summary-card-small {
    background: #fff;
    padding: 16px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    transition: all 0.3s;
}

.summary-card-small:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
}

.icon-wrapper {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    margin-bottom: 8px;
}

.summary-card-small small {
    color: #888;
    text-transform: uppercase;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.5px;
    display: block;
    margin-bottom: 8px;
}

.summary-card-small h3 {
    font-size: 18px;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 6px;
}

/* TABLE SECTION */
.table-header-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.table-header-actions h4 {
    font-size: 18px;
    font-weight: 700;
    color: #1a1a1a;
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-export-excel {
    background-color: #0a6b4e;
    color: #fff !important;
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    box-shadow: 0 2px 8px rgba(10, 107, 78, 0.2);
}

.btn-export-excel:hover {
    background-color: #085a3e;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.3);
}

.table-container {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    max-height: 600px;
    overflow-y: auto;
}

.product-table {
    width: 100%;
    border-collapse: collapse;
}

.product-table thead th {
    background: #f8f9fa;
    padding: 16px;
    text-align: left;
    font-size: 12px;
    font-weight: 700;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e0e0e0;
    position: sticky;
    top: 0;
    z-index: 10;
}

.product-table tbody td {
    padding: 16px;
    border-bottom: 1px solid #f0f0f0;
    font-size: 14px;
    color: #1a1a1a;
}

.product-table tbody tr:hover {
    background: #f8f9fa;
}

.badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    background: #e3f2fd;
    color: #1976d2;
}

.badge-tanpa-kategori {
    background: #f0f0f0;
    color: #999;
    font-style: italic;
}

.badge-reseller {
    background: #ede9fe;
    color: #7c3aed;
    font-weight: 600;
}

.badge-reseller i {
    margin-right: 4px;
}

.badge-umkm {
    background: #e8f5e9;
    color: #0a6b4e;
    font-weight: 600;
}

.badge-umkm i {
    margin-right: 4px;
}

.nota-badge {
    display: inline-block;
    font-size: 13px;
    font-weight: 600;
    color: #0a6b4e;
    background: #e8f5e9;
    padding: 3px 10px;
    border-radius: 5px;
    font-family: 'Courier New', monospace;
    letter-spacing: 0.5px;
}

.text-warning {
    color: #f9a825;
    font-weight: 600;
}

.text-success {
    color: #0a6b4e;
    font-weight: 600;
}

/* CHART SECTION */
.chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.chart-header h4 {
    font-size: 18px;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 4px;
}

.chart-header p {
    font-size: 13px;
    color: #888;
}

.chart-legend {
    display: flex;
    gap: 24px;
}

.chart-legend span {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #666;
}

.chart-card {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    height: 450px;
}

/* RESPONSIVE */
@media (max-width: 1024px) {
    .top-produk-section {
        grid-template-columns: 1fr;
    }

    .summary-cards-right {
        flex-direction: row;
    }
}

@media (max-width: 768px) {
    .header-laporan {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

    .header-actions {
        width: 100%;
        justify-content: space-between;
    }

    .summary {
        grid-template-columns: 1fr;
    }

    .summary-cards-right {
        flex-direction: column;
    }

    .top-produk-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }

    .chart-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }

    .chart-legend {
        flex-wrap: wrap;
    }

    .modal-content {
        width: 95%;
    }

    .table-container {
        overflow-x: auto;
    }
}

/* PAGINATION STYLES */
.pagination-wrapper {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    background: #fff;
    border-radius: 10px;
    margin-top: 15px;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
    flex-wrap: wrap;
    gap: 15px;
}

.pagination-info {
    font-size: 13px;
    color: #666;
}

.pagination {
    display: flex;
    gap: 5px;
    align-items: center;
    flex-wrap: wrap;
}

.pagination-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 36px;
    height: 36px;
    padding: 0 8px;
    background: #f0f0f0;
    border: 1px solid #ddd;
    border-radius: 6px;
    color: #333;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
}

.pagination-btn:hover {
    background: #e0e0e0;
    border-color: #999;
}

.pagination-btn.active {
    background: #0a6b4e;
    color: #fff;
    border-color: #0a6b4e;
    font-weight: 600;
}

.pagination-dots {
    padding: 0 5px;
    color: #999;
}

@media (max-width: 768px) {
    .pagination-wrapper {
        flex-direction: column;
        align-items: center;
    }

    .pagination {
        justify-content: center;
    }
}
</style>