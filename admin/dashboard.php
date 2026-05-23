<?php
session_start();
// Proteksi Admin
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}
$page = "Dashboard";

include '../config/database.php';
include 'includes/header.php';
include 'includes/sidebar.php';

// --- STATISTIK ---
// 1. Produk Aktif
$produk_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM produk WHERE is_aktif = 1"))['total'];

// 2. Reseller Aktif (Status disetujui)
$reseller_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM reseller WHERE status = 'disetujui'"))['total'];

// 3. Tenant/UMKM Aktif
$umkm_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM umkm WHERE is_aktif = 1"))['total'];

// 4. Total Rupiah Penjualan Bulan Ini
$bulan_ini = date('m');
$tahun_ini = date('Y');

$q_penjualan = mysqli_query($conn, "
    SELECT SUM(total_harga) as total_rupiah 
    FROM transaksi 
    WHERE MONTH(tanggal) = '$bulan_ini' 
    AND YEAR(tanggal) = '$tahun_ini' 
    AND status = 'paid'
");

$res_penjualan = mysqli_fetch_assoc($q_penjualan);
// Jika belum ada penjualan (NULL), set ke 0
$total_penjualan = $res_penjualan['total_rupiah'] ?? 0;

// --- DATA VERIFIKASI (PENDING) ---
// Reseller Pending
$data_reseller = mysqli_query($conn, "SELECT * FROM reseller WHERE status = 'pending' ORDER BY created_at DESC LIMIT 5");

// Tenant Pending (Asumsi pendaftar masuk ke tabel 'tenant' sebelum ke 'umkm')
// Jika pendaftar langsung ke tabel 'umkm' dengan status is_aktif=0, sesuaikan querynya
$data_tenant = mysqli_query($conn, "SELECT * FROM tenant WHERE status = 'pending' ORDER BY tgl_daftar DESC LIMIT 5");
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<div class="content">
    <div class="welcome-banner">
        <div>
            <h2>Halo, Admin 👋</h2>
            <p>Berikut adalah ringkasan operasional UMKM Wonosunyo hari ini.</p>
        </div>
    </div>

    <div class="admin-stats">
        <div class="stat-card card-produk">
            <div class="stat-icon"><i class="fas fa-box"></i></div>
            <div class="stat-data">
                <h3>Produk Aktif</h3>
                <p class="stat-number"><?= $produk_aktif ?></p>
            </div>
        </div>
        <div class="stat-card card-reseller">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-data">
                <h3>Reseller Aktif</h3>
                <p class="stat-number"><?= $reseller_aktif ?></p>
            </div>
        </div>
        <div class="stat-card card-umkm">
            <div class="stat-icon"><i class="fas fa-store"></i></div>
            <div class="stat-data">
                <h3>UMKM/Tenant</h3>
                <p class="stat-number"><?= $umkm_aktif ?></p>
            </div>
        </div>
        <div class="stat-card card-omzet">
            <div class="stat-icon"><i class="fas fa-wallet"></i></div>
            <div class="stat-data">
                <h3>Omzet (Bulan Ini)</h3>
                <p class="stat-number">Rp <?= number_format($total_penjualan, 0, ',', '.') ?></p>
            </div>
        </div>
    </div>

    <div class="verification-grid">
        <div class="table-container">
            <div class="table-header">
                <h3>Verifikasi Reseller Baru</h3>
                <a href="reseller/index.php?status=pending" class="btn-view-all">Lihat Semua</a>
            </div>
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>WhatsApp</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($data_reseller) > 0): ?>
                    <?php while($r = mysqli_fetch_assoc($data_reseller)): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($r['nama_lengkap']) ?></strong><br>
                            <small><?= date('d/m/y', strtotime($r['created_at'])) ?></small>
                        </td>
                        <td><?= $r['no_hp'] ?></td>
                        <td>
                            <div class="action-btns">
                                <a href="reseller/approve.php?id=<?= $r['id'] ?>" class="btn-approve" title="Setujui"><i
                                        class="fas fa-check"></i></a>
                                <a href="reseller/reject.php?id=<?= $r['id'] ?>" class="btn-tolak" title="Tolak"><i
                                        class="fas fa-x"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="3" class="text-center">Tidak ada antrian reseller.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h3>Verifikasi Tenant Baru</h3>
                <a href="tenant/index.php?status=pending" class="btn-view-all">Lihat Semua</a>
            </div>
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>Nama Toko</th>
                        <th>Kategori</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($data_tenant) > 0): ?>
                    <?php while($t = mysqli_fetch_assoc($data_tenant)): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($t['nama_toko']) ?></strong><br>
                            <small><?= $t['nama_pemilik'] ?></small>
                        </td>
                        <td><span class="badge-cat"><?= $t['kategori_produk'] ?></span></td>
                        <td>
                            <div class="action-btns">
                                <a href="tenant/approve.php?id=<?= $t['id'] ?>" class="btn-approve" title="Setujui"><i
                                        class="fas fa-check"></i></a>
                                <a href="tenant/reject.php?id=<?= $t['id'] ?>" class="btn-tolak" title="Tolak"><i
                                        class="fas fa-x"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="3" class="text-center">Tidak ada antrian tenant baru.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.welcome-banner {
    margin-bottom: 30px;
}

.welcome-banner h2 {
    margin: 0;
    font-size: 24px;
    font-weight: 800;
    color: #1e293b;
}

.welcome-banner p {
    color: #64748b;
    margin-top: 5px;
}

/* Stat Cards */
.admin-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}

.stat-card {
    background: #fff;
    padding: 20px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    gap: 20px;
    border: 1px solid #edf2f7;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-icon {
    width: 55px;
    height: 55px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

/* Card Themes */
.card-produk .stat-icon {
    background: #ecfdf5;
    color: #059669;
}

.card-reseller .stat-icon {
    background: #eff6ff;
    color: #2563eb;
}

.card-umkm .stat-icon {
    background: #fef2f2;
    color: #dc2626;
}

.card-omzet .stat-icon {
    background: #fffbeb;
    color: #d97706;
}

.stat-data h3 {
    font-size: 13px;
    color: #64748b;
    margin: 0 0 5px 0;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 700;
}

.stat-number {
    font-size: 22px;
    font-weight: 800;
    color: #1e293b;
    margin: 0;
}

/* Verification Sections */
.table-container {
    background: #fff;
    border-radius: 16px;
    border: 1px solid #edf2f7;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
    padding: 24px;
}

.table-header h3 {
    font-weight: 800;
    color: #1e293b;
    font-size: 16px;
}

.btn-view-all {
    background: #f1f5f9;
    padding: 6px 12px;
    border-radius: 8px;
    transition: 0.3s;
}

.btn-view-all:hover {
    background: #e2e8f0;
    color: #0a6b4e;
}

/* Table Enhancements */
.dashboard-table th {
    font-weight: 700;
    color: #94a3b8;
    border-bottom: 2px solid #f1f5f9;
}

.dashboard-table td {
    padding: 16px 0;
}

.action-btns .btn-approve {
    background: #0a6b4e;
    box-shadow: 0 4px 10px rgba(10, 107, 78, 0.2);
}

.action-btns .btn-tolak {
    background: #fff;
    color: #ef4444;
    border: 1px solid #fee2e2;
}

.action-btns .btn-tolak:hover {
    background: #ef4444;
    color: #fff;
}

h2 {
    margin-bottom: 25px;
    color: #333;
    font-weight: 700;
}

/* Statistik Grid */


/* Verification Section */
.verification-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
    gap: 30px;
}

.table-container {
    background: #fff;
    padding: 20px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.table-header h3 {
    font-size: 18px;
    color: #333;
}

.btn-view-all {
    font-size: 12px;
    color: #0a6b4e;
    text-decoration: none;
    font-weight: 600;
}

/* Dashboard Table */
.dashboard-table {
    width: 100%;
    border-collapse: collapse;
}

.dashboard-table th {
    text-align: left;
    font-size: 12px;
    color: #aaa;
    text-transform: uppercase;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.dashboard-table td {
    padding: 15px 0;
    border-bottom: 1px solid #f9f9f9;
    font-size: 14px;
}

.badge-cat {
    background: #e8f5f0;
    color: #0a6b4e;
    padding: 4px 8px;
    border-radius: 6px;
    font-size: 11px;
}

/* Action Buttons */
.action-btns {
    display: flex;
    gap: 8px;
}

.btn-approve,
.btn-tolak {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    text-decoration: none;
    font-size: 12px;
}

.btn-approve {
    background: #2e7d32;
    color: #fff;
}

.btn-tolak {
    background: #c62828;
    color: #fff;
}

.text-center {
    text-align: center;
    color: #999;
    padding: 20px !important;
}

@media (max-width: 500px) {
    .verification-grid {
        grid-template-columns: 1fr;
    }
}
</style>