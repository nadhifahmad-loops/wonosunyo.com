<?php
session_start();
include '../../partials/auth.php';
include '../../config/database.php';
$page = "Dashboard Kas";
include '../includes/header.php';
include '../includes/sidebar.php';

// Set timezone to Asia/Jakarta (Indonesia)
date_default_timezone_set('Asia/Jakarta');

// ==========================================================
// FILTER TANGGAL (UNTUK RIWAYAT SAJA)
// ==========================================================
$today = date('Y-m-d');
$filter = $_GET['filter'] ?? 'harian';
$start_filter = (!empty($_GET['start'])) ? $_GET['start'] : $today;
$end_filter = (!empty($_GET['end'])) ? $_GET['end'] : $today;

// Determine periode tanggal untuk RIWAYAT
switch ($filter) {
    case 'harian':
        $start_date = $today . ' 00:00:00';
        $end_date = $today . ' 23:59:59';
        $filter_date = $today;
        $periodeText = "Harian (" . date('d/m/Y', strtotime($today)) . ")";
        break;
    case '7hari':
        $end_filter = $end_filter ?: $today;
        $start_filter = date('Y-m-d', strtotime("$end_filter -6 days"));
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "7 Hari Terakhir (" . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter)) . ")";
        break;
    case '1bulan':
        $end_filter = $end_filter ?: $today;
        $start_filter = date('Y-m-d', strtotime("$end_filter -1 month +1 day"));
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "1 Bulan Terakhir (" . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter)) . ")";
        break;
    case 'custom':
        $start_filter = !empty($_GET['start']) ? $_GET['start'] : $today;
        $end_filter = !empty($_GET['end']) ? $_GET['end'] : $today;
        if ($start_filter > $end_filter) {
            $end_filter = $start_filter;
        }
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "Custom (" . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter)) . ")";
        break;
    default:
        $start_date = $today . ' 00:00:00';
        $end_date = $today . ' 23:59:59';
        $filter_date = $today;
        $periodeText = "Harian (" . date('d/m/Y', strtotime($today)) . ")";
}

// ==========================================================
// 1. HITUNG MARGIN OTOMATIS (TOTAL KESELURUHAN - TANPA FILTER)
// ==========================================================
$qMarginAll = mysqli_query($conn, "
    SELECT SUM(t.total_harga - detail.total_modal) as total_margin
    FROM transaksi t
    JOIN (
        SELECT transaksi_id, SUM(p.harga_asli * td.qty) as total_modal
        FROM transaksi_detail td
        JOIN produk p ON td.produk_id = p.id
        GROUP BY transaksi_id
    ) detail ON t.id = detail.transaksi_id
    WHERE t.status = 'paid'
");
$margin_otomatis_all = mysqli_fetch_assoc($qMarginAll)['total_margin'] ?? 0;

// ==========================================================
// 2. HITUNG KAS MANUAL (TOTAL KESELURUHAN - TANPA FILTER)
// ==========================================================
$qManualMasukAll = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM kas WHERE jenis='masuk' AND sumber='manual'");
$manual_masuk_all = mysqli_fetch_assoc($qManualMasukAll)['total'] ?? 0;

$qManualKeluarAll = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM kas WHERE jenis='keluar'");
$manual_keluar_all = mysqli_fetch_assoc($qManualKeluarAll)['total'] ?? 0;

// ==========================================================
// 3. FINALISASI SALDO TOTAL KESELURUHAN
// ==========================================================
$masuk_all = $margin_otomatis_all + $manual_masuk_all;
$keluar_all = $manual_keluar_all;
$saldo_all = $masuk_all - $keluar_all;

// ==========================================================
// 4. PAGINATION SETUP
// ==========================================================
$items_per_page = 10;
$current_page = $_GET['page'] ?? 1;
$current_page = (int)$current_page;
if ($current_page < 1) $current_page = 1;
$offset = ($current_page - 1) * $items_per_page;

// ==========================================================
// 5. COUNT TOTAL RECORDS DENGAN FILTER
// ==========================================================
$countQuery = "
    (SELECT 
        t.tanggal, 
        'masuk' as jenis, 
        'transaksi' as sumber, 
        (t.total_harga - detail.total_modal) as jumlah, 
        CONCAT('Margin Transaksi ', t.no_nota) as keterangan 
    FROM transaksi t
    JOIN (
        SELECT transaksi_id, SUM(p.harga_asli * td.qty) as total_modal
        FROM transaksi_detail td
        JOIN produk p ON td.produk_id = p.id
        GROUP BY transaksi_id
    ) detail ON t.id = detail.transaksi_id
    WHERE t.status = 'paid' AND t.tanggal BETWEEN '$start_date' AND '$end_date')
    
    UNION ALL
    
    (SELECT tanggal, jenis, sumber, jumlah, keterangan FROM kas WHERE tanggal BETWEEN '$start_date' AND '$end_date')
";
$countResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM ($countQuery) as combined");
$totalRows = mysqli_fetch_assoc($countResult)['total'] ?? 0;
$totalPages = ceil($totalRows / $items_per_page);

// ==========================================================
// 6. RIWAYAT GABUNGAN (UNION) UNTUK TABEL DENGAN PAGINATION
// ==========================================================
$queryRiwayat = "
    (SELECT 
        t.tanggal, 
        'masuk' as jenis, 
        'transaksi' as sumber, 
        (t.total_harga - detail.total_modal) as jumlah, 
        CONCAT('Margin Transaksi ', t.no_nota) as keterangan 
    FROM transaksi t
    JOIN (
        SELECT transaksi_id, SUM(p.harga_asli * td.qty) as total_modal
        FROM transaksi_detail td
        JOIN produk p ON td.produk_id = p.id
        GROUP BY transaksi_id
    ) detail ON t.id = detail.transaksi_id
    WHERE t.status = 'paid' AND t.tanggal BETWEEN '$start_date' AND '$end_date')
    
    UNION ALL
    
    (SELECT tanggal, jenis, sumber, jumlah, keterangan FROM kas WHERE tanggal BETWEEN '$start_date' AND '$end_date')
    
    ORDER BY tanggal DESC
    LIMIT $offset, $items_per_page
";
$kas = mysqli_query($conn, $queryRiwayat);
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- NOTIFICATION ALERT -->
<?php if(isset($_SESSION['alert'])): ?>
<script>
Swal.fire({
    toast: true,
    position: 'top-end',
    icon: '<?= $_SESSION['alert']['type'] ?>',
    title: '<?= $_SESSION['alert']['message'] ?>',
    showConfirmButton: false,
    timer: 2500,
    timerProgressBar: true
});
</script>
<?php unset($_SESSION['alert']); endif; ?>

<div class="content">
    <div class="header-section">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3>Dashboard Kas</h3>
            <div style="display: flex; gap: 12px;">
                <a href="export_excel.php?<?= http_build_query($_GET) ?>" class="btn-export" target="_blank"
                    title="Unduh Laporan Kas">
                    <i class="fas fa-download"></i> Export Excel
                </a>
                <button class="btn-header-filter" onclick="openFilterModal()">
                    <i class="fas fa-filter"></i> Filter
                </button>
            </div>
        </div>
        <p style="font-size: 12px; color: #999; margin-top: 8px;"><i class="fas fa-calendar"></i> <?= $periodeText ?>
        </p>
    </div>

    <div class="kas-container">
        <div class="card-main">
            <small>Saldo Bersih Saat Ini</small>
            <h1>Rp <?= number_format($saldo_all, 0, ',', '.') ?></h1>
        </div>

        <div class="kas-sub">
            <div class="card card-masuk">
                <div class="card-icon"><i class="fas fa-arrow-down"></i></div>
                <small>Total Pendapatan</small>
                <h3>Rp <?= number_format($masuk_all, 0, ',', '.') ?></h3>
            </div>
            <div class="card card-keluar">
                <div class="card-icon"><i class="fas fa-arrow-up"></i></div>
                <small>Total Pengeluaran</small>
                <h3>Rp <?= number_format($keluar_all, 0, ',', '.') ?></h3>
            </div>
        </div>
    </div>

    <div class="table-container">
        <div class="table-header-info">
            <div class="table-title">
                <i class="fas fa-history"></i> Riwayat Transaksi
            </div>
            <div class="table-stats">
                Total: <strong><?= $totalRows ?> record</strong> | Halaman <strong><?= $current_page ?> dari
                    <?= $totalPages ?: 1 ?></strong>
            </div>
        </div>
        <table class="product-table">
            <thead>
                <tr>
                    <th style="width: 12%;">Tanggal</th>
                    <th style="width: 10%;">Jenis</th>
                    <th style="width: 12%;">Sumber</th>
                    <th style="width: 28%;">Keterangan</th>
                    <th style="width: 18%; text-align: right;">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($kas) > 0): ?>
                <?php while($k=mysqli_fetch_assoc($kas)): ?>
                <tr>
                    <td style="color: #666; font-size: 13px;"><?= date('d/m/Y H:i', strtotime($k['tanggal'])) ?></td>
                    <td>
                        <span class="badge <?= $k['jenis'] == 'masuk' ? 'bg-green' : 'bg-red' ?>">
                            <i class="fas fa-<?= $k['jenis'] == 'masuk' ? 'plus' : 'minus' ?>"></i>
                            <?= strtoupper($k['jenis']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="sumber-tag <?= $k['sumber'] == 'transaksi' ? 'tag-blue' : 'tag-orange' ?>">
                            <?= ucfirst($k['sumber']) ?>
                        </span>
                    </td>
                    <td style="color: #555; font-size: 13px;"><?= htmlspecialchars($k['keterangan']) ?></td>
                    <td
                        style="font-weight: 700; color: <?= $k['jenis'] == 'masuk' ? '#28a745' : '#dc3545' ?>; text-align: right; font-size: 13px;">
                        <?= $k['jenis'] == 'masuk' ? '+' : '-' ?> Rp <?= number_format($k['jumlah'], 0, ',', '.') ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center; padding: 60px 20px; color: #999;"><i class="fas fa-inbox"
                            style="font-size: 32px; margin-bottom: 10px; display: block;"></i>Belum ada riwayat keuangan
                        untuk periode ini.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- PAGINATION -->
        <?php if($totalPages > 1): ?>
        <div class="pagination-container">
            <div class="pagination-info">
                Menampilkan <?= $totalRows > 0 ? ($offset + 1) : 0 ?> -
                <?= min($offset + $items_per_page, $totalRows) ?> dari <?= $totalRows ?> data
            </div>
            <div class="pagination-controls">
                <?php if($current_page > 1): ?>
                <a href="?filter=<?= $filter ?>&start=<?= $start_filter ?>&end=<?= $end_filter ?>&page=1"
                    class="pagination-btn">«</a>
                <a href="?filter=<?= $filter ?>&start=<?= $start_filter ?>&end=<?= $end_filter ?>&page=<?= $current_page - 1 ?>"
                    class="pagination-btn">‹</a>
                <?php endif; ?>

                <?php 
                $start = max(1, $current_page - 2);
                $end = min($totalPages, $current_page + 2);
                for($i = $start; $i <= $end; $i++): 
                ?>
                <a href="?filter=<?= $filter ?>&start=<?= $start_filter ?>&end=<?= $end_filter ?>&page=<?= $i ?>"
                    class="pagination-btn <?= $i == $current_page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if($current_page < $totalPages): ?>
                <a href="?filter=<?= $filter ?>&start=<?= $start_filter ?>&end=<?= $end_filter ?>&page=<?= $current_page + 1 ?>"
                    class="pagination-btn">›</a>
                <a href="?filter=<?= $filter ?>&start=<?= $start_filter ?>&end=<?= $end_filter ?>&page=<?= $totalPages ?>"
                    class="pagination-btn">»</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="floating-action-buttons">
    <button class="btn-kasir btn-masuk" onclick="openModal('masuk')">
        <i class="fas fa-plus-circle"></i>
        <span>Kas Masuk</span>
    </button>
    <button class="btn-kasir btn-keluar" onclick="openModal('keluar')">
        <i class="fas fa-minus-circle"></i>
        <span>Kas Keluar</span>
    </button>
</div>

<div id="kasModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h4 id="modalTitle">Tambah Kas</h4>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form action="proses_kas.php" method="POST" style="padding: 20px;">
            <input type="hidden" name="jenis" id="formJenis">
            <div class="form-group">
                <label>Jumlah (Rp)</label>
                <input type="number" name="jumlah" required placeholder="Contoh: 50000" min="1" step="1">
            </div>
            <div class="form-group">
                <label>Keterangan</label>
                <textarea name="keterangan" rows="3" required placeholder="Catatan transaksi..."></textarea>
            </div>
            <button type="submit" class="btn-submit">Simpan Transaksi</button>
        </form>
    </div>
</div>

<!-- FILTER MODAL -->
<div id="filterModal" class="modal">
    <div class="modal-content modal-filter">
        <div class="modal-header">
            <h4>Filter Periode</h4>
            <span class="close" onclick="closeFilterModal()">&times;</span>
        </div>
        <form onsubmit="applyFilter(event)" style="padding: 20px;">
            <div class="filter-buttons">
                <button type="button" class="filter-btn <?= $filter == 'harian' ? 'active' : '' ?>"
                    onclick="selectFilter(this, 'harian')">
                    <i class="fas fa-calendar-day"></i> Harian
                </button>
                <button type="button" class="filter-btn <?= $filter == '7hari' ? 'active' : '' ?>"
                    onclick="selectFilter(this, '7hari')">
                    <i class="fas fa-calendar-week"></i> 7 Hari
                </button>
                <button type="button" class="filter-btn <?= $filter == '1bulan' ? 'active' : '' ?>"
                    onclick="selectFilter(this, '1bulan')">
                    <i class="fas fa-calendar"></i> 1 Bulan
                </button>
                <button type="button" class="filter-btn <?= $filter == 'custom' ? 'active' : '' ?>"
                    onclick="selectFilter(this, 'custom')">
                    <i class="fas fa-calendar-alt"></i> Custom
                </button>
            </div>

            <input type="hidden" name="filter" id="selectedFilter" value="<?= $filter ?>">

            <div id="customDateSection" style="display: <?= $filter == 'custom' ? 'block' : 'none' ?>;">
                <div class="form-group">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="start" id="startDate" value="<?= $start_filter ?>"
                        max="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Tanggal Akhir</label>
                    <input type="date" name="end" id="endDate" value="<?= $end_filter ?>" max="<?= date('Y-m-d') ?>">
                </div>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-apply-filter">Terapkan Filter</button>
                <button type="button" class="btn-reset-filter" onclick="resetFilter()">Reset</button>
            </div>
        </form>
    </div>
</div>

<style>
/* ========== MAIN LAYOUT ========== */
.header-section {
    margin-bottom: 25px;
}

.header-section h3 {
    font-size: 20px;
    font-weight: 700;
    color: #1a1a1a;
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 6px;
}

.btn-header-filter {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 10px 16px;
    background: #0a6b4e;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-header-filter:hover {
    background: #085a41;
    transform: scale(1.02);
}

.btn-export {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 16px;
    background: linear-gradient(135deg, #059669 0%, #047857 100%);
    color: white !important;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
    box-shadow: 0 2px 8px rgba(5, 150, 105, 0.2);
}

.btn-export:hover {
    background: linear-gradient(135deg, #047857 0%, #065f46 100%);
    transform: scale(1.02);
    box-shadow: 0 4px 12px rgba(5, 150, 105, 0.3);
    text-decoration: none;
}

/* ========== DASHBOARD CARDS ========== */
.kas-container {
    margin-bottom: 30px;
}

.card-main {
    background: linear-gradient(135deg, #0a6b4e 0%, #085a41 100%);
    color: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(10, 107, 78, 0.2);
    margin-bottom: 20px;
    transition: all 0.3s ease;
}

.card-main:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 35px rgba(10, 107, 78, 0.25);
}

.card-main small {
    display: block;
    font-size: 12px;
    opacity: 0.9;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 10px;
}

.card-main h1 {
    font-size: 2.5rem;
    font-weight: 800;
    margin: 0;
}

.kas-sub {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.card {
    background: #fff;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    transition: all 0.3s ease;
    border-top: 4px solid #0a6b4e;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
}

.card-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    font-size: 18px;
    margin-bottom: 12px;
}

.card-masuk {
    border-top-color: #28a745;
}

.card-masuk .card-icon {
    background: #e8f5e9;
    color: #28a745;
}

.card-keluar {
    border-top-color: #dc3545;
}

.card-keluar .card-icon {
    background: #ffebee;
    color: #dc3545;
}

.card small {
    display: block;
    font-size: 11px;
    color: #999;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.card h3 {
    font-size: 1.8rem;
    font-weight: 700;
    color: #1a1a1a;
    margin: 0;
}

/* ========== FILTER SECTION ========== */
.filter-container {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    border-left: 4px solid #0a6b4e;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}

.filter-group label {
    font-size: 14px;
    font-weight: 600;
    color: #333;
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
}

.filter-group input[type="date"] {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    transition: all 0.2s;
}

.filter-group input[type="date"]:focus {
    outline: none;
    border-color: #0a6b4e;
    box-shadow: 0 0 0 3px rgba(10, 107, 78, 0.1);
}

.btn-filter-apply {
    padding: 8px 16px;
    background: #0a6b4e;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-filter-apply:hover {
    background: #085a41;
    transform: scale(1.02);
}

.btn-filter-reset {
    padding: 8px 16px;
    background: #f1f1f1;
    color: #666;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-filter-reset:hover {
    background: #e8e8e8;
}

.filter-info {
    font-size: 12px;
    color: #666;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* ========== TABLE STYLES ========== */
.table-container {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    overflow: hidden;
    border: 1px solid #f0f0f0;
}

.table-header-info {
    padding: 16px 20px;
    background: #f8f9fa;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.table-title {
    font-weight: 600;
    color: #333;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.table-stats {
    font-size: 12px;
    color: #666;
}

.table-stats strong {
    color: #0a6b4e;
}

.product-table {
    width: 100%;
    border-collapse: collapse;
}

.product-table thead th {
    background: #f8f9fa;
    padding: 14px 16px;
    text-align: left;
    color: #666;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #f0f0f0;
}

.product-table tbody td {
    padding: 14px 16px;
    border-bottom: 1px solid #f5f5f5;
    font-size: 13px;
    vertical-align: middle;
}

.product-table tbody tr:hover {
    background: #fafafa;
}

.badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    color: white;
}

.bg-green {
    background: #28a745;
}

.bg-red {
    background: #dc3545;
}

.sumber-tag {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
}

.tag-blue {
    background: #e7f1ff;
    color: #0d6efd;
    border: 1px solid #cfe2ff;
}

.tag-orange {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffeeba;
}

/* ========== PAGINATION ========== */
.pagination-container {
    padding: 16px 20px;
    background: #f8f9fa;
    border-top: 1px solid #f0f0f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.pagination-info {
    font-size: 12px;
    color: #666;
}

.pagination-controls {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
}

.pagination-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 8px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 4px;
    color: #333;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    text-decoration: none;
}

.pagination-btn:hover:not(.active) {
    background: #f5f5f5;
    border-color: #0a6b4e;
    color: #0a6b4e;
}

.pagination-btn.active {
    background: #0a6b4e;
    color: white;
    border-color: #0a6b4e;
}

/* ========== ACTION BUTTONS ========== */
.floating-action-buttons {
    position: fixed;
    bottom: 80px;
    right: 30px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    z-index: 1000;
}

.btn-kasir {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px 20px;
    border: none;
    border-radius: 50px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    color: white;
    min-width: 150px;
}

.btn-masuk {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
}

.btn-masuk:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
}

.btn-keluar {
    background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
}

.btn-keluar:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(220, 53, 69, 0.3);
}

/* ========== MODAL ========== */
.modal {
    display: none;
    position: fixed;
    z-index: 2000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    animation: fadeIn 0.2s ease;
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
    margin: 5% auto;
    padding: 0;
    border-radius: 12px;
    width: 90%;
    max-width: 420px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
    animation: slideUp 0.3s ease;
}

.modal-content::-webkit-scrollbar {
    width: 6px;
}

.modal-content::-webkit-scrollbar-track {
    background: #f5f5f5;
}

.modal-content::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 3px;
}

.modal-content::-webkit-scrollbar-thumb:hover {
    background: #999;
}

@keyframes slideUp {
    from {
        transform: translateY(30px);
        opacity: 0;
    }

    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 20px;
    border-bottom: 2.5px solid #f0f0f0;
    background: #fafafa;
}

.modal-header h4 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #1a1a1a;
}

.close {
    font-size: 26px;
    cursor: pointer;
    color: #999;
    transition: color 0.2s;
    background: none;
    border: none;
    padding: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.close:hover {
    color: #1a1a1a;
}

.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #333;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 11px 13px;
    border: 1.5px solid #e0e0e0;
    border-radius: 8px;
    font-size: 13px;
    font-family: inherit;
    transition: all 0.2s;
    box-sizing: border-box;
    background: #fafafa;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #0a6b4e;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(10, 107, 78, 0.08);
}

.form-group input::placeholder,
.form-group textarea::placeholder {
    color: #aaa;
}

.btn-submit {
    width: 100%;
    padding: 12px;
    background: #0a6b4e;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    margin-top: 4px;
}

.btn-submit:hover {
    background: #085a41;
    transform: scale(1.01);
}

.btn-submit:active {
    transform: scale(0.98);
}

/* ========== FILTER MODAL STYLES ========== */
.modal-filter {
    max-width: 450px;
}

.modal-filter .modal-header {
    border-bottom: 2px solid #0a6b4e;
}

.filter-buttons {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
    margin-bottom: 20px;
}

.filter-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 14px 12px;
    background: #f8f8f8;
    border: 2px solid #e8e8e8;
    border-radius: 10px;
    color: #666;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.filter-btn i {
    font-size: 18px;
}

.filter-btn:hover {
    border-color: #0a6b4e;
    color: #0a6b4e;
    background: #f0f8f5;
}

.filter-btn.active {
    background: #0a6b4e;
    color: white;
    border-color: #0a6b4e;
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.2);
}

#customDateSection {
    background: #f8f9fa;
    padding: 14px;
    border-radius: 10px;
    margin-bottom: 20px;
    border-left: 3px solid #0a6b4e;
}

#customDateSection .form-group {
    margin-bottom: 12px;
}

#customDateSection .form-group:last-child {
    margin-bottom: 0;
}

.filter-actions {
    display: flex;
    gap: 10px;
}

.btn-apply-filter {
    flex: 1;
    padding: 11px;
    background: #0a6b4e;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-apply-filter:hover {
    background: #085a41;
    transform: scale(1.01);
}

.btn-reset-filter {
    flex: 1;
    padding: 11px;
    background: #f1f1f1;
    color: #666;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}

.btn-reset-filter:hover {
    background: #e8e8e8;
    border-color: #ccc;
}

/* ========== RESPONSIVE ========== */
@media (max-width: 768px) {
    .kas-sub {
        grid-template-columns: 1fr;
    }

    .filter-group {
        flex-direction: column;
        align-items: flex-start;
    }

    .table-header-info {
        flex-direction: column;
        align-items: flex-start;
    }

    .pagination-container {
        flex-direction: column;
        align-items: flex-start;
    }

    .pagination-controls {
        width: 100%;
        justify-content: flex-start;
    }

    .floating-action-buttons {
        bottom: 20px;
        right: 20px;
    }

    .btn-kasir {
        min-width: 130px;
        padding: 10px 16px;
        font-size: 12px;
    }

    .product-table {
        font-size: 12px;
    }

    .product-table tbody td,
    .product-table thead th {
        padding: 10px 12px;
    }
}
</style>

<script>
// Filter Modal Functions
function openFilterModal() {
    document.getElementById('filterModal').style.display = 'block';

    // Initialize date validation jika custom filter sudah dipilih
    const selectedFilter = document.getElementById('selectedFilter').value;
    if (selectedFilter === 'custom') {
        setTimeout(() => {
            initializeDateValidation();
        }, 50);
    }
}

function closeFilterModal() {
    document.getElementById('filterModal').style.display = 'none';
}

function selectFilter(btn, filterType) {
    // Remove active class from all buttons
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));

    // Add active class to clicked button
    btn.classList.add('active');

    // Update hidden input
    document.getElementById('selectedFilter').value = filterType;

    // Show/hide custom date section
    const customSection = document.getElementById('customDateSection');
    if (filterType === 'custom') {
        customSection.style.display = 'block';
        // Initialize date validation
        initializeDateValidation();
    } else {
        customSection.style.display = 'none';
    }
}

// Date Validation Logic
function initializeDateValidation() {
    const startDateInput = document.getElementById('startDate');
    const endDateInput = document.getElementById('endDate');
    const today = new Date().toISOString().split('T')[0];

    // Set initial constraints
    updateDateConstraints();

    // Listen to changes
    startDateInput.addEventListener('change', updateDateConstraints);
    endDateInput.addEventListener('change', updateDateConstraints);
}

function updateDateConstraints() {
    const startDateInput = document.getElementById('startDate');
    const endDateInput = document.getElementById('endDate');
    const today = new Date().toISOString().split('T')[0];

    const startValue = startDateInput.value;
    const endValue = endDateInput.value;

    // Set max attribute untuk start date (tidak boleh > end date)
    if (endValue) {
        startDateInput.max = endValue;
    } else {
        startDateInput.max = today;
    }

    // Set min attribute untuk end date (tidak boleh < start date)
    if (startValue) {
        endDateInput.min = startValue;
    }

    // Set max untuk end date tetap hari ini
    endDateInput.max = today;
}

function applyFilter(event) {
    event.preventDefault();

    const filterType = document.getElementById('selectedFilter').value;
    let url = '?filter=' + filterType;

    if (filterType === 'custom') {
        const startDate = document.getElementById('startDate').value;
        const endDate = document.getElementById('endDate').value;

        if (!startDate || !endDate) {
            alert('Silakan pilih tanggal mulai dan tanggal akhir');
            return;
        }

        url += '&start=' + startDate + '&end=' + endDate;
    }

    url += '&page=1';
    window.location.href = url;
}

function resetFilter() {
    const today = new Date().toISOString().split('T')[0];
    window.location.href = '?filter=harian&page=1';
}

// Modal Logic for Kas Input
function openModal(jenis) {
    const form = document.querySelector('#kasModal form');
    form.reset();

    document.getElementById('kasModal').style.display = 'block';
    document.getElementById('formJenis').value = jenis;

    const modalTitle = document.getElementById('modalTitle');
    const modalHeader = document.querySelector('#kasModal .modal-header');

    if (jenis === 'masuk') {
        modalTitle.innerHTML = '<i class="fas fa-plus-circle" style="color: #28a745;"></i> Tambah Kas Masuk';
        modalHeader.style.borderBottom = '3px solid #28a745';
    } else {
        modalTitle.innerHTML = '<i class="fas fa-minus-circle" style="color: #dc3545;"></i> Tambah Kas Keluar';
        modalHeader.style.borderBottom = '3px solid #dc3545';
    }

    document.querySelector('#kasModal .modal-content').scrollTop = 0;
}

function closeModal() {
    document.getElementById('kasModal').style.display = 'none';
}

// Close modals when clicking outside
window.onclick = function(event) {
    const kasModal = document.getElementById('kasModal');
    const filterModal = document.getElementById('filterModal');

    if (event.target == kasModal) {
        closeModal();
    }
    if (event.target == filterModal) {
        closeFilterModal();
    }
}

// Close modals with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeModal();
        closeFilterModal();
    }
});
</script>