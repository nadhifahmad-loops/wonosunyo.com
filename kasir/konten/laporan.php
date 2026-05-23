<?php
// Filter Default: Hari Ini
$filter_dari   = $_GET['dari'] ?? date('Y-m-d');
$filter_sampai = $_GET['sampai'] ?? date('Y-m-d');

// Base Where Clause untuk Laporan
$whereClause = "kasir_id = '$user_id' AND DATE(created_at) BETWEEN '$filter_dari' AND '$filter_sampai'";

// 1. Query data laporan lengkap
$qLaporan = mysqli_query($conn, "
    SELECT 
        COUNT(CASE WHEN status = 'paid' THEN 1 END) as total_transaksi,
        COALESCE(SUM(CASE WHEN status = 'paid' THEN total_harga ELSE 0 END), 0) as total_penjualan,
        -- Hitung jumlah transaksi per metode
        COUNT(CASE WHEN status = 'paid' AND metode_bayar = 'cash' THEN 1 END) as transaksi_cash,
        COUNT(CASE WHEN status = 'paid' AND metode_bayar = 'qris' THEN 1 END) as transaksi_qris,
        COUNT(CASE WHEN status = 'paid' AND metode_bayar = 'transfer' THEN 1 END) as transaksi_transfer,
        -- Hitung nominal per metode
        COALESCE(SUM(CASE WHEN status = 'paid' AND metode_bayar = 'cash' THEN total_harga ELSE 0 END), 0) as nominal_cash,
        COALESCE(SUM(CASE WHEN status = 'paid' AND metode_bayar = 'qris' THEN total_harga ELSE 0 END), 0) as nominal_qris,
        COALESCE(SUM(CASE WHEN status = 'paid' AND metode_bayar = 'transfer' THEN total_harga ELSE 0 END), 0) as nominal_transfer
    FROM transaksi 
    WHERE $whereClause
");
$laporan = mysqli_fetch_assoc($qLaporan);

// 2. Query untuk menghitung margin admin (keuntungan website) dan total untuk UMKM
$qMargin = mysqli_query($conn, "
    SELECT 
        COALESCE(SUM(td.subtotal - (td.qty * p.harga_asli)), 0) as total_margin_admin,
        COALESCE(SUM(td.qty * p.harga_asli), 0) as total_untuk_umkm
    FROM transaksi t
    INNER JOIN transaksi_detail td ON t.id = td.transaksi_id
    INNER JOIN produk p ON td.produk_id = p.id
    WHERE t.kasir_id = '$user_id' 
    AND DATE(t.created_at) BETWEEN '$filter_dari' AND '$filter_sampai'
    AND t.status = 'paid'
");
$marginData = mysqli_fetch_assoc($qMargin);

// 3. Query detail per UMKM
$qPerUmkm = mysqli_query($conn, "
    SELECT 
        u.id,
        u.nama_umkm,
        u.nama_pemilik,
        COUNT(DISTINCT t.id) as jumlah_transaksi,
        SUM(td.qty) as total_qty_produk,
        COALESCE(SUM(td.qty * p.harga_asli), 0) as total_pendapatan_umkm,
        COALESCE(SUM(td.subtotal - (td.qty * p.harga_asli)), 0) as margin_admin_dari_umkm
    FROM transaksi t
    INNER JOIN transaksi_detail td ON t.id = td.transaksi_id
    INNER JOIN produk p ON td.produk_id = p.id
    INNER JOIN umkm u ON p.umkm_id = u.id
    WHERE t.kasir_id = '$user_id' 
    AND DATE(t.created_at) BETWEEN '$filter_dari' AND '$filter_sampai'
    AND t.status = 'paid'
    GROUP BY u.id, u.nama_umkm, u.nama_pemilik
    ORDER BY total_pendapatan_umkm DESC
");

// 4. Query produk terlaris
$qTerlaris = mysqli_query($conn, "
    SELECT 
        td.nama_produk,
        SUM(td.qty) as total_qty,
        SUM(td.subtotal) as total_nominal
    FROM transaksi_detail td
    INNER JOIN transaksi t ON td.transaksi_id = t.id
    WHERE t.kasir_id = '$user_id' 
    AND DATE(t.created_at) BETWEEN '$filter_dari' AND '$filter_sampai'
    AND t.status = 'paid'
    GROUP BY td.nama_produk
    ORDER BY total_qty DESC
    LIMIT 5
");

// 5. Query kas manual
$qKas = mysqli_query($conn, "
    SELECT 
        COALESCE(SUM(CASE WHEN jenis = 'masuk' AND sumber = 'manual' THEN jumlah ELSE 0 END), 0) as kas_masuk_manual,
        COALESCE(SUM(CASE WHEN jenis = 'keluar' AND sumber = 'manual' THEN jumlah ELSE 0 END), 0) as kas_keluar_manual
    FROM kas
    WHERE DATE(tanggal) BETWEEN '$filter_dari' AND '$filter_sampai'
");
$kasData = mysqli_fetch_assoc($qKas);

// 6. Query sesi kasir
$qSesi = mysqli_query($conn, "
    SELECT * FROM kasir_session 
    WHERE user_id = '$user_id' 
    AND DATE(tanggal_buka) BETWEEN '$filter_dari' AND '$filter_sampai'
    ORDER BY tanggal_buka DESC 
    LIMIT 1
");
$sesi = mysqli_fetch_assoc($qSesi);

// Kalkulasi Saldo
$saldo_awal = $sesi['saldo_awal'] ?? 0;
$saldo_akhir_sistem = $saldo_awal + $laporan['total_penjualan'] + ($kasData['kas_masuk_manual'] ?? 0) - ($kasData['kas_keluar_manual'] ?? 0); 
?>

<style>
.report-header {
    background: linear-gradient(135deg, #0a6b4e 0%, #16a34a 100%);
    color: white;
    padding: 30px;
    border-radius: 20px;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px -5px rgba(10, 107, 78, 0.3);
}

.report-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.report-card {
    background: white;
    padding: 24px;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    transition: 0.3s;
}

.report-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08);
}

.report-label {
    font-size: 11px;
    color: #94a3b8;
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 1px;
    margin-bottom: 8px;
}

.report-value {
    font-size: 24px;
    font-weight: 800;
    color: #1e293b;
}

.report-section {
    background: white;
    padding: 28px;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    margin-bottom: 24px;
}

.section-title {
    font-size: 16px;
    font-weight: 800;
    color: #1e293b;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-print {
    background: #0a6b4e;
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 12px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: 0.2s;
}

.btn-print:hover {
    background: #16a34a;
    transform: translateY(-2px);
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 14px 0;
    border-bottom: 1px solid #f1f5f9;
}

.summary-row:last-child {
    border-bottom: none;
    padding-top: 16px;
    margin-top: 8px;
    border-top: 2px solid #e2e8f0;
}

.highlight-card {
    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
    border: 2px solid #fbbf24;
    padding: 20px;
    border-radius: 16px;
    margin-bottom: 24px;
}

.umkm-card {
    background: #f8fafc;
    padding: 16px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    margin-bottom: 12px;
    transition: 0.2s;
}

.umkm-card:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
}

@media print {

    .sidebar,
    .admin-header,
    .btn-print,
    .filter-bar {
        display: none !important;
    }

    .content {
        margin: 0;
        padding: 20px;
    }
}
</style>

<!-- Report Header -->
<div class="report-header">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
        <div>
            <h2 style="margin: 0 0 8px 0; font-size: 28px; font-weight: 800;">Laporan Penjualan</h2>
            <p style="margin: 0; opacity: 0.9; font-size: 15px;">
                <i class="fas fa-calendar-alt"></i>
                <?= date('d M Y', strtotime($filter_dari)) ?> — <?= date('d M Y', strtotime($filter_sampai)) ?>
            </p>
        </div>
        <div style="display: flex; gap: 12px; align-items: center;" class="no-print">
            <button onclick="downloadExcelLaporan()" class="btn-print"
                style="background: #16a34a; color: white; border: none; padding: 12px 20px; border-radius: 12px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-file-excel"></i> Export Excel
            </button>
            <button onclick="openModal('modalFilterLaporan')" class="btn-print"
                style="background: white; color: #0a6b4e; border: none; padding: 12px 20px; border-radius: 12px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 8px; border: 1px solid #e2e8f0;">
                <i class="fas fa-sliders-h"></i> Filter Periode
            </button>
        </div>
    </div>
</div>

<!-- Modal Filter -->
<div class="modal-overlay" id="modalFilterLaporan">
    <div class="modal" style="max-width: 450px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; font-weight: 800;">Filter Periode Laporan</h3>
            <button onclick="closeModal('modalFilterLaporan')"
                style="background: none; border: none; font-size: 24px; cursor: pointer; color: #94a3b8;">&times;</button>
        </div>

        <div style="margin-bottom: 16px;">
            <label style="font-size: 13px; font-weight: 700; color: #64748b; margin-bottom: 6px; display: block;">Dari
                Tanggal</label>
            <input type="date" id="popDari" value="<?= $filter_dari ?>"
                style="width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
        </div>

        <div style="margin-bottom: 20px;">
            <label style="font-size: 13px; font-weight: 700; color: #64748b; margin-bottom: 6px; display: block;">Sampai
                Tanggal</label>
            <input type="date" id="popSampai" value="<?= $filter_sampai ?>"
                style="width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px;">
        </div>

        <div style="display: flex; gap: 8px; margin-bottom: 20px;">
            <button onclick="setQuickDateLaporan('today')"
                style="flex: 1; padding: 8px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; cursor: pointer; font-size: 12px; font-weight: 600;">Hari
                Ini</button>
            <button onclick="setQuickDateLaporan('week')"
                style="flex: 1; padding: 8px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; cursor: pointer; font-size: 12px; font-weight: 600;">7
                Hari</button>
            <button onclick="setQuickDateLaporan('month')"
                style="flex: 1; padding: 8px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; cursor: pointer; font-size: 12px; font-weight: 600;">30
                Hari</button>
        </div>

        <button onclick="applyPopFilterLaporan()" class="btn-print" style="width: 100%; justify-content: center;">
            <i class="fas fa-check"></i> Terapkan Filter
        </button>
    </div>
</div>

<!-- RINGKASAN PENGHASILAN (HIGHLIGHT) -->
<div class="highlight-card">
    <h3
        style="margin: 0 0 20px 0; font-size: 18px; font-weight: 800; color: #92400e; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-chart-line"></i>
        Ringkasan Penghasilan Hari Ini
    </h3>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
        <!-- Total Penghasilan Keseluruhan -->
        <div style="background: white; padding: 16px; border-radius: 12px; border: 2px solid #fbbf24;">
            <div
                style="font-size: 11px; color: #92400e; font-weight: 700; margin-bottom: 6px; text-transform: uppercase;">
                💰 TOTAL PENGHASILAN
            </div>
            <div style="font-size: 24px; font-weight: 900; color: #92400e;">
                Rp <?= number_format($laporan['total_penjualan'], 0, ',', '.') ?>
            </div>
            <div style="font-size: 11px; color: #78716c; margin-top: 4px;">
                Dari <?= $laporan['total_transaksi'] ?> transaksi
            </div>
        </div>

        <!-- Keuntungan Website (Margin Admin) -->
        <div style="background: white; padding: 16px; border-radius: 12px; border: 2px solid #10b981;">
            <div
                style="font-size: 11px; color: #065f46; font-weight: 700; margin-bottom: 6px; text-transform: uppercase;">
                💵 KEUNTUNGAN WEBSITE
            </div>
            <div style="font-size: 24px; font-weight: 900; color: #059669;">
                Rp <?= number_format($marginData['total_margin_admin'], 0, ',', '.') ?>
            </div>
            <div style="font-size: 11px; color: #78716c; margin-top: 4px;">
                Margin dari penjualan
            </div>
        </div>

        <!-- Total untuk UMKM -->
        <div style="background: white; padding: 16px; border-radius: 12px; border: 2px solid #3b82f6;">
            <div
                style="font-size: 11px; color: #1e3a8a; font-weight: 700; margin-bottom: 6px; text-transform: uppercase;">
                🏪 TOTAL UNTUK UMKM
            </div>
            <div style="font-size: 24px; font-weight: 900; color: #2563eb;">
                Rp <?= number_format($marginData['total_untuk_umkm'], 0, ',', '.') ?>
            </div>
            <div style="font-size: 11px; color: #78716c; margin-top: 4px;">
                Harga asli produk
            </div>
        </div>
    </div>

    <!-- Penjelasan Singkat -->
    <div style="background: white; padding: 12px; border-radius: 8px; margin-top: 16px; border: 1px dashed #d97706;">
        <div style="font-size: 12px; color: #78716c; line-height: 1.6;">
            <strong style="color: #92400e;">Info:</strong>
            Total Penghasilan = Keuntungan Website + Total untuk UMKM
            <br>
            <em>(Rp
                <?= number_format($marginData['total_margin_admin'] + $marginData['total_untuk_umkm'], 0, ',', '.') ?>)</em>
        </div>
    </div>
</div>

<!-- DETAIL PER UMKM -->
<div class="report-section">
    <h3 class="section-title">
        <i class="fas fa-store" style="color: #3b82f6;"></i>
        Detail Penghasilan Per UMKM
    </h3>

    <?php if(mysqli_num_rows($qPerUmkm) > 0): ?>
    <?php while($umkm = mysqli_fetch_assoc($qPerUmkm)): ?>
    <div class="umkm-card">
        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
            <div>
                <h4 style="margin: 0 0 4px 0; font-size: 16px; font-weight: 800; color: #1e293b;">
                    <?= htmlspecialchars($umkm['nama_umkm']) ?>
                </h4>
                <p style="margin: 0; font-size: 13px; color: #64748b;">
                    <i class="fas fa-user"></i> <?= htmlspecialchars($umkm['nama_pemilik']) ?>
                </p>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 20px; font-weight: 900; color: #2563eb;">
                    Rp <?= number_format($umkm['total_pendapatan_umkm'], 0, ',', '.') ?>
                </div>
                <div style="font-size: 11px; color: #64748b;">
                    Pendapatan UMKM
                </div>
            </div>
        </div>

        <div
            style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; padding-top: 12px; border-top: 1px solid #e2e8f0;">
            <div>
                <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Transaksi
                </div>
                <div style="font-size: 16px; font-weight: 800; color: #1e293b;"><?= $umkm['jumlah_transaksi'] ?>x</div>
            </div>
            <div>
                <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Produk
                    Terjual</div>
                <div style="font-size: 16px; font-weight: 800; color: #1e293b;"><?= $umkm['total_qty_produk'] ?> pcs
                </div>
            </div>
            <div>
                <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; font-weight: 700;">Margin Admin
                </div>
                <div style="font-size: 16px; font-weight: 800; color: #059669;">
                    Rp <?= number_format($umkm['margin_admin_dari_umkm'], 0, ',', '.') ?>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
    <?php else: ?>
    <div style="text-align: center; padding: 40px; color: #94a3b8;">
        <i class="fas fa-store-slash" style="font-size: 48px; opacity: 0.3; margin-bottom: 12px;"></i>
        <p style="margin: 0; font-size: 14px;">Belum ada transaksi dari UMKM pada periode ini</p>
    </div>
    <?php endif; ?>
</div>

<!-- Metrik Utama -->
<div class="report-grid">
    <div class="report-card">
        <div class="report-label">Total Transaksi</div>
        <div class="report-value"><?= $laporan['total_transaksi'] ?></div>
    </div>

    <div class="report-card">
        <div class="report-label">Total Penjualan</div>
        <div class="report-value" style="color: #0a6b4e;">
            Rp <?= number_format($laporan['total_penjualan'], 0, ',', '.') ?>
        </div>
    </div>

    <div class="report-card">
        <div class="report-label">Rata-rata Transaksi</div>
        <div class="report-value" style="color: #2563eb;">
            Rp
            <?= $laporan['total_transaksi'] > 0 ? number_format($laporan['total_penjualan'] / $laporan['total_transaksi'], 0, ',', '.') : '0' ?>
        </div>
    </div>
</div>

<!-- Breakdown Metode Pembayaran -->
<div class="report-section">
    <h3 class="section-title">
        <i class="fas fa-wallet" style="color: #8b5cf6;"></i>
        Breakdown Metode Pembayaran
    </h3>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
        <div style="background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                <i class="fas fa-money-bill-wave" style="color: #059669; font-size: 18px;"></i>
                <span style="font-weight: 700; color: #64748b; font-size: 13px;">CASH</span>
            </div>
            <div style="font-size: 12px; color: #94a3b8; margin-bottom: 4px;"><?= $laporan['transaksi_cash'] ?>
                transaksi</div>
            <div style="font-size: 18px; font-weight: 800; color: #059669;">Rp
                <?= number_format($laporan['nominal_cash'], 0, ',', '.') ?></div>
        </div>

        <div style="background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                <i class="fas fa-qrcode" style="color: #8b5cf6; font-size: 18px;"></i>
                <span style="font-weight: 700; color: #64748b; font-size: 13px;">QRIS</span>
            </div>
            <div style="font-size: 12px; color: #94a3b8; margin-bottom: 4px;"><?= $laporan['transaksi_qris'] ?>
                transaksi</div>
            <div style="font-size: 18px; font-weight: 800; color: #8b5cf6;">Rp
                <?= number_format($laporan['nominal_qris'], 0, ',', '.') ?></div>
        </div>

        <div style="background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                <i class="fas fa-university" style="color: #d97706; font-size: 18px;"></i>
                <span style="font-weight: 700; color: #64748b; font-size: 13px;">TRANSFER</span>
            </div>
            <div style="font-size: 12px; color: #94a3b8; margin-bottom: 4px;"><?= $laporan['transaksi_transfer'] ?>
                transaksi</div>
            <div style="font-size: 18px; font-weight: 800; color: #d97706;">Rp
                <?= number_format($laporan['nominal_transfer'], 0, ',', '.') ?></div>
        </div>
    </div>
</div>

<!-- Produk Terlaris -->
<div class="report-section">
    <h3 class="section-title">
        <i class="fas fa-star" style="color: #fbbf24;"></i>
        Top 5 Produk Terlaris
    </h3>
    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr style="background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                <th
                    style="padding: 12px; text-align: left; font-size: 11px; color: #94a3b8; text-transform: uppercase;">
                    No</th>
                <th
                    style="padding: 12px; text-align: left; font-size: 11px; color: #94a3b8; text-transform: uppercase;">
                    Nama Produk</th>
                <th
                    style="padding: 12px; text-align: center; font-size: 11px; color: #94a3b8; text-transform: uppercase;">
                    Terjual</th>
                <th
                    style="padding: 12px; text-align: right; font-size: 11px; color: #94a3b8; text-transform: uppercase;">
                    Total Nominal</th>
            </tr>
        </thead>
        <tbody>
            <?php if(mysqli_num_rows($qTerlaris) > 0): 
                $no = 1;
                while($prod = mysqli_fetch_assoc($qTerlaris)): ?>
            <tr style="border-bottom: 1px solid #f1f5f9;">
                <td style="padding: 14px 12px; font-weight: 700; color: #94a3b8;"><?= $no++ ?></td>
                <td style="padding: 14px 12px; font-weight: 700; color: #1e293b;">
                    <?= htmlspecialchars($prod['nama_produk']) ?></td>
                <td style="padding: 14px 12px; text-align: center; font-weight: 800; color: #2563eb;">
                    <?= $prod['total_qty'] ?> pcs</td>
                <td style="padding: 14px 12px; text-align: right; font-weight: 800; color: #0a6b4e;">Rp
                    <?= number_format($prod['total_nominal'], 0, ',', '.') ?></td>
            </tr>
            <?php endwhile; ?>
            <?php else: ?>
            <tr>
                <td colspan="4" style="text-align: center; padding: 30px; color: #94a3b8;">
                    <i class="fas fa-box-open" style="font-size: 40px; opacity: 0.3; margin-bottom: 8px;"></i>
                    <p>Belum ada data produk terjual</p>
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Ringkasan Kas -->
<?php if($sesi): ?>
<div class="report-section">
    <h3 class="section-title">
        <i class="fas fa-calculator" style="color: #059669;"></i>
        Ringkasan Kas
    </h3>

    <div style="background: #f8fafc; padding: 20px; border-radius: 12px;">
        <div class="summary-row">
            <span style="color: #64748b; font-weight: 600;">Saldo Awal</span>
            <span style="font-weight: 800; color: #1e293b;">Rp
                <?= number_format($sesi['saldo_awal'], 0, ',', '.') ?></span>
        </div>
        <div class="summary-row">
            <span style="color: #64748b; font-weight: 600;">Penjualan (Paid)</span>
            <span style="font-weight: 700; color: #059669;">+ Rp
                <?= number_format($laporan['total_penjualan'], 0, ',', '.') ?></span>
        </div>
        <div class="summary-row">
            <span style="color: #64748b; font-weight: 600;">Kas Masuk Manual</span>
            <span style="font-weight: 700; color: #059669;">+ Rp
                <?= number_format($kasData['kas_masuk_manual'], 0, ',', '.') ?></span>
        </div>
        <div class="summary-row">
            <span style="color: #64748b; font-weight: 600;">Kas Keluar Manual</span>
            <span style="font-weight: 700; color: #dc2626;">- Rp
                <?= number_format($kasData['kas_keluar_manual'], 0, ',', '.') ?></span>
        </div>
        <div class="summary-row">
            <span style="font-weight: 800; color: #1e293b; font-size: 16px;">SALDO AKHIR (Sistem)</span>
            <span style="font-weight: 800; color: #0a6b4e; font-size: 20px;">Rp
                <?= number_format($saldo_akhir_sistem, 0, ',', '.') ?></span>
        </div>

        <?php if($sesi['status'] == 'tutup'): ?>
        <div style="margin-top: 16px; padding-top: 16px; border-top: 2px dashed #e2e8f0;">
            <div class="summary-row" style="border: none; padding: 8px 0;">
                <span style="color: #64748b; font-weight: 600;">Uang Fisik (Aktual)</span>
                <span style="font-weight: 700; color: #1e293b;">Rp
                    <?= number_format($sesi['total_uang_fisik'], 0, ',', '.') ?></span>
            </div>
            <div class="summary-row" style="border: none; padding: 8px 0;">
                <span
                    style="font-weight: 700; color: <?= $sesi['selisih'] == 0 ? '#059669' : '#dc2626' ?>;">Selisih</span>
                <span
                    style="font-weight: 800; color: <?= $sesi['selisih'] == 0 ? '#059669' : '#dc2626' ?>; font-size: 18px;">
                    Rp <?= number_format(abs($sesi['selisih']), 0, ',', '.') ?>
                    <?= $sesi['selisih'] > 0 ? '(Lebih)' : ($sesi['selisih'] < 0 ? '(Kurang)' : '(Sesuai)') ?>
                </span>
            </div>
            <?php if($sesi['alasan_selisih']): ?>
            <div
                style="background: #fff7ed; padding: 12px; border-radius: 8px; margin-top: 12px; border: 1px solid #fed7aa;">
                <strong style="color: #ea580c; font-size: 12px;">Alasan Selisih:</strong>
                <p style="color: #9a3412; margin: 4px 0 0 0; font-size: 13px;">
                    <?= htmlspecialchars($sesi['alasan_selisih']) ?></p>
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div
            style="background: #fef3c7; padding: 12px; border-radius: 8px; margin-top: 16px; text-align: center; border: 1px solid #fde68a;">
            <i class="fas fa-info-circle" style="color: #d97706;"></i>
            <span style="color: #92400e; font-weight: 600; font-size: 13px; margin-left: 8px;">Sesi kasir masih aktif
                (belum ditutup)</span>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Footer Laporan -->
<div style="text-align: center; padding: 20px; color: #94a3b8; font-size: 12px;">
    <p>Laporan dicetak pada <?= date('d/m/Y H:i:s') ?> oleh <?= htmlspecialchars($kasir_name) ?></p>
    <p style="margin-top: 4px;">POS Wonosunyo - Sistem Kasir Terpadu</p>
</div>

<script>
function setQuickDateLaporan(type) {
    const today = new Date().toISOString().split('T')[0];
    let dari = today;

    if (type === 'week') {
        const d = new Date();
        d.setDate(d.getDate() - 7);
        dari = d.toISOString().split('T')[0];
    } else if (type === 'month') {
        const d = new Date();
        d.setDate(d.getDate() - 30);
        dari = d.toISOString().split('T')[0];
    }

    document.getElementById('popDari').value = dari;
    document.getElementById('popSampai').value = today;
}

function applyPopFilterLaporan() {
    const dari = document.getElementById('popDari').value;
    const sampai = document.getElementById('popSampai').value;

    if (new Date(sampai) < new Date(dari)) {
        Swal.fire('Error', 'Rentang tanggal tidak valid!', 'error');
        return;
    }

    window.location.href = `opening.php?page=laporan&dari=${dari}&sampai=${sampai}`;
}

function downloadExcelLaporan() {
    const dari = '<?= $filter_dari ?>';
    const sampai = '<?= $filter_sampai ?>';
    window.location.href = `ajax/export_laporan_excel.php?dari=${dari}&sampai=${sampai}`;
}

function openModal(id) {
    document.getElementById(id).classList.add('show');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('show');
}
</script>