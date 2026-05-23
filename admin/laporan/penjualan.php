<?php
include '../../partials/auth.php';
include '../../config/database.php';

date_default_timezone_set('Asia/Jakarta');

$page = "Laporan Penjualan Detail";
include '../includes/header.php';
include '../includes/sidebar.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="content">
    <div class="header-laporan">
        <div>
            <h3><i class="fas fa-shopping-cart"></i> Laporan Penjualan Detail</h3>
            <p class="periode-info"><i class="fas fa-calendar"></i> Semua Periode</p>
        </div>
    </div>

    <?php
    // ======================
    // QUERY — per baris transaksi_detail (satu baris = satu produk dalam satu nota)
    // ======================
    $tipe_pembeli = $_GET['tipe_pembeli'] ?? 'all';
    $whereTipe = "1";
    if ($tipe_pembeli === 'umkm') {
        $whereTipe = "t.tipe_pembeli = 'umkm'";
    } elseif ($tipe_pembeli === 'reseller') {
        $whereTipe = "t.tipe_pembeli = 'reseller'";
    }

    $query = "
    SELECT
        t.no_nota,
        t.tanggal,
        t.tipe_pembeli,
        u.nama_umkm,
        p.nama_produk,
        COALESCE(k.nama_kategori, 'Tanpa Kategori') AS nama_kategori,
        td.qty,
        td.harga AS harga_satuan,
        td.subtotal,
        r.nama_lengkap AS nama_reseller
    FROM transaksi t
    JOIN transaksi_detail td ON td.transaksi_id = t.id
    JOIN produk p ON p.id = td.produk_id
    LEFT JOIN kategori k ON k.id = p.kategori_id
    LEFT JOIN umkm u ON u.id = t.umkm_id
    LEFT JOIN reseller r ON r.id = t.reseller_id
    WHERE t.status = 'paid'
      AND $whereTipe
    ORDER BY t.tanggal DESC, t.id DESC
    ";
    $result = mysqli_query($conn, $query);

    $grand_qty      = 0;
    $grand_subtotal = 0;
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
        $grand_qty      += (int)$row['qty'];
        $grand_subtotal += (int)$row['subtotal'];
    }
    ?>

    <!-- SUMMARY CARDS -->
    <div class="summary-row">
        <div class="summary-card green">
            <div class="summary-icon"><i class="fas fa-receipt"></i></div>
            <div>
                <small>TOTAL TRANSAKSI DETAIL</small>
                <h3><?= number_format(count($rows), 0, ',', '.') ?> baris</h3>
            </div>
        </div>
        <div class="summary-card blue">
            <div class="summary-icon"><i class="fas fa-box"></i></div>
            <div>
                <small>TOTAL ITEM TERJUAL</small>
                <h3><?= number_format($grand_qty, 0, ',', '.') ?> pcs</h3>
            </div>
        </div>
        <div class="summary-card orange">
            <div class="summary-icon"><i class="fas fa-money-bill-wave"></i></div>
            <div>
                <small>TOTAL PENDAPATAN</small>
                <h3>Rp <?= number_format($grand_subtotal, 0, ',', '.') ?></h3>
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-wrapper">
        <div class="table-header">
            <h4><i class="fas fa-list"></i> Detail Penjualan per Produk</h4>
        </div>
        <div class="table-container">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>No. Nota</th>
                        <th>Tanggal</th>
                        <th>UMKM</th>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th>Tipe Pembeli</th>
                        <th style="text-align:right;">Qty</th>
                        <th style="text-align:right;">Harga Satuan</th>
                        <th style="text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($rows) > 0): ?>
                    <?php $no = 1; foreach ($rows as $d): ?>
                    <?php $is_tanpa_kat = ($d['nama_kategori'] === 'Tanpa Kategori'); ?>
                    <tr>
                        <td class="col-no"><?= $no ?></td>
                        <td>
                            <span class="nota-badge"><?= htmlspecialchars($d['no_nota']) ?></span>
                        </td>
                        <td class="col-date"><?= date('d M Y H:i', strtotime($d['tanggal'])) ?></td>
                        <td><?= htmlspecialchars($d['nama_umkm'] ?? '—') ?></td>
                        <td class="col-produk"><?= htmlspecialchars($d['nama_produk']) ?></td>
                        <td>
                            <span class="badge <?= $is_tanpa_kat ? 'badge-tanpa-kategori' : '' ?>">
                                <?= htmlspecialchars($d['nama_kategori']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($d['tipe_pembeli'] === 'reseller'): ?>
                            <span class="badge badge-reseller">
                                <i class="fas fa-users"></i> Reseller
                                <?php if (!empty($d['nama_reseller'])): ?>—
                                <?= htmlspecialchars($d['nama_reseller']) ?><?php endif; ?>
                            </span>
                            <?php else: ?>
                            <span class="badge badge-umkm"><i class="fas fa-store"></i> UMKM</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-number"><?= number_format((int)$d['qty'], 0, ',', '.') ?></td>
                        <td class="col-number">Rp <?= number_format((int)$d['harga_satuan'], 0, ',', '.') ?></td>
                        <td class="col-number text-success">Rp <?= number_format((int)$d['subtotal'], 0, ',', '.') ?>
                        </td>
                    </tr>
                    <?php $no++; endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="10" class="col-empty">
                            <i class="fas fa-inbox"></i><br>
                            Tidak ada data penjualan.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
                <!-- TOTAL ROW -->
                <?php if (count($rows) > 0): ?>
                <tfoot>
                    <tr>
                        <td colspan="7" class="col-total-label">TOTAL</td>
                        <td class="col-number col-total"><?= number_format($grand_qty, 0, ',', '.') ?></td>
                        <td class="col-total">—</td>
                        <td class="col-number col-total text-success">Rp
                            <?= number_format($grand_subtotal, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<style>
/* ============ LAYOUT ============ */
.content {
    padding: 24px;
    max-width: 1200px;
    margin: 0 auto;
}

.header-laporan {
    margin-bottom: 24px;
}

.header-laporan h3 {
    font-size: 20px;
    font-weight: 700;
    color: #1a1a1a;
    margin-bottom: 6px;
}

.header-laporan h3 i {
    color: #0a6b4e;
    margin-right: 8px;
}

.periode-info {
    font-size: 13px;
    color: #888;
    display: flex;
    align-items: center;
    gap: 6px;
}

.periode-info i {
    color: #0a6b4e;
}

/* ============ SUMMARY CARDS ============ */
.summary-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 28px;
}

.summary-card {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.summary-card small {
    display: block;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #888;
    margin-bottom: 4px;
}

.summary-card h3 {
    font-size: 20px;
    font-weight: 700;
    color: #1a1a1a;
}

.summary-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.summary-card.green .summary-icon {
    background: #e8f5e9;
    color: #0a6b4e;
}

.summary-card.blue .summary-icon {
    background: #e3f2fd;
    color: #1976d2;
}

.summary-card.orange .summary-icon {
    background: #fff3e0;
    color: #f9a825;
}

/* ============ TABLE ============ */
.table-wrapper {
    margin-top: 8px;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.table-header h4 {
    font-size: 17px;
    font-weight: 700;
    color: #1a1a1a;
}

.table-header h4 i {
    color: #0a6b4e;
    margin-right: 8px;
}

.table-container {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

.report-table {
    width: 100%;
    border-collapse: collapse;
}

.report-table thead th {
    background: #f8f9fa;
    padding: 14px 16px;
    font-size: 11px;
    font-weight: 700;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e0e0e0;
    text-align: left;
    white-space: nowrap;
    position: sticky;
    top: 0;
    z-index: 10;
}

.report-table tbody td {
    padding: 13px 16px;
    font-size: 14px;
    color: #1a1a1a;
    border-bottom: 1px solid #f0f0f0;
}

.report-table tbody tr:hover {
    background: #fafbfc;
}

.col-no {
    text-align: center;
    color: #999;
    font-size: 13px;
    width: 40px;
}

.col-produk {
    font-weight: 600;
}

.col-date {
    white-space: nowrap;
    color: #555;
    font-size: 13px;
}

.col-number {
    text-align: right;
    font-variant-numeric: tabular-nums;
}

.col-empty {
    text-align: center;
    padding: 48px 16px !important;
    color: #999;
}

.col-empty i {
    font-size: 28px;
    color: #ccc;
    display: block;
    margin-bottom: 8px;
}

/* No. Nota badge */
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

/* Kategori badge */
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

/* Colors */
.text-success {
    color: #0a6b4e;
    font-weight: 600;
}

/* TFOOT — total row */
.report-table tfoot td {
    padding: 14px 16px;
    font-size: 14px;
    background: #e8f5e9;
    border-top: 2px solid #0a6b4e;
    font-weight: 700;
    color: #0a6b4e;
}

.col-total-label {
    text-align: right;
}

.col-total {
    text-align: right;
}

/* Responsive */
@media (max-width: 768px) {
    .summary-row {
        grid-template-columns: 1fr;
    }

    .table-container {
        overflow-x: auto;
    }
}
</style>

<?php include '../includes/footer.php'; ?>