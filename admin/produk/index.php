<?php
session_start();
include '../../config/database.php';

// Tentukan judul halaman sebelum include header
$page = "Semua Produk"; 

include '../includes/header.php';
include '../includes/sidebar.php';

// Ambil status filter dari query string
$status = $_GET['status'] ?? 'all';
$where = '';
if($status == 'aktif') $where = "WHERE produk.is_aktif = 1";
if($status == 'nonaktif') $where = "WHERE produk.is_aktif = 0";

// Hitung total
$total_all = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM produk"))['total'];
$total_aktif = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM produk WHERE is_aktif=1"))['total'];
$total_nonaktif = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM produk WHERE is_aktif=0"))['total'];

// Ambil data produk + nama UMKM
$data = mysqli_query($conn,"
    SELECT produk.*, umkm.nama_umkm
    FROM produk
    LEFT JOIN umkm ON produk.umkm_id = umkm.id
    $where
    ORDER BY produk.created_at DESC
");
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="content">
    <div class="header-produk">
        <div class="filter-produk">
            <a href="?status=all" class="<?= $status=='all'?'active':'' ?>">Semua (<?= $total_all ?>)</a>
            <a href="?status=aktif" class="<?= $status=='aktif'?'active':'' ?>">Aktif (<?= $total_aktif ?>)</a>
            <a href="?status=nonaktif" class="<?= $status=='nonaktif'?'active':'' ?>">Nonaktif
                (<?= $total_nonaktif ?>)</a>
        </div>
        <a href="tambah.php" class="btn-primary"><i class="fas fa-plus"></i> Tambah Produk</a>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="product-table">
                <thead>
                    <tr>
                        <th>Info Produk</th>
                        <th>Pemilik UMKM</th>
                        <th>Stok</th>
                        <th>Harga Jual</th>
                        <th>Status</th>
                        <th style="text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($p = mysqli_fetch_assoc($data)): ?>
                    <tr>
                        <td>
                            <div class="product-info">
                                <img src="../../assets/img/<?= $p['foto'] ?: 'default.jpg' ?>"
                                    alt="<?= $p['nama_produk'] ?>">
                                <div>
                                    <span class="product-id">#<?= $p['id'] ?></span>
                                    <div class="product-name-text"><?= htmlspecialchars($p['nama_produk']) ?></div>
                                    <small class="text-muted"><?= date('d M Y', strtotime($p['created_at'])) ?></small>
                                </div>
                            </div>
                        </td>

                        <td>
                            <div class="umkm-owner">
                                <i class="fas fa-store"></i> <?= htmlspecialchars($p['nama_umkm'] ?? '-') ?>
                            </div>
                        </td>

                        <td>
                            <span class="stock-badge <?= $p['stok'] > 0 ? 'in' : 'out' ?>">
                                <?= $p['stok'] > 0 ? "Tersedia: {$p['stok']}" : "Habis" ?>
                            </span>
                        </td>

                        <td>
                            <div class="price-container">
                                <?php if ($p['diskon_nilai'] > 0): 
                                    $harga_sebelum_diskon = $p['harga_asli'] + $p['margin_admin'];
                                ?>
                                <small class="price-old">Rp <?= number_format($harga_sebelum_diskon) ?></small>
                                <?php endif; ?>
                                <div class="price-new">Rp <?= number_format($p['harga_jual']) ?></div>
                            </div>
                        </td>

                        <td>
                            <span class="status-pill <?= $p['is_aktif'] ? 'aktif' : 'nonaktif' ?>">
                                <?= $p['is_aktif'] ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>

                        <td>
                            <div class="action-buttons">
                                <a href="edit.php?id=<?= $p['id'] ?>" class="btn-icon edit" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="toggle.php?id=<?= $p['id'] ?>"
                                    class="btn-icon toggle <?= $p['is_aktif'] ? 'off' : 'on' ?>"
                                    title="<?= $p['is_aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                    <i class="fas <?= $p['is_aktif'] ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </a>
                                <a href="javascript:void(0)" onclick="confirmDelete(<?= $p['id'] ?>)"
                                    class="btn-icon delete" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
/* CSS Reset & Content Spacing */
.content {
    padding-top: 85px !important;
    /* Jarak agar tidak tertutup header */
}

.header-produk {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 15px;
}

/* Filter Styling */
.filter-produk {
    display: flex;
    background: #fff;
    padding: 5px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.filter-produk a {
    text-decoration: none;
    color: #64748b;
    padding: 8px 16px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    transition: 0.3s;
}

.filter-produk a.active {
    background: #0a6b4e;
    color: #fff;
}

/* Table Card Styling */
.table-card {
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    overflow: hidden;
}

.product-table {
    width: 100%;
    border-collapse: collapse;
}

.product-table th {
    background: #f8fafc;
    padding: 15px;
    font-size: 13px;
    text-transform: uppercase;
    color: #64748b;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #edf2f7;
}

.product-table td {
    padding: 15px;
    border-bottom: 1px solid #edf2f7;
    vertical-align: middle;
}

/* Product Info */
.product-info {
    display: flex;
    gap: 15px;
    align-items: center;
}

.product-info img {
    width: 55px;
    height: 55px;
    object-fit: cover;
    border-radius: 10px;
    border: 1px solid #eee;
}

.product-id {
    font-size: 10px;
    background: #f1f5f9;
    padding: 2px 6px;
    border-radius: 4px;
    color: #64748b;
}

.product-name-text {
    font-weight: 700;
    color: #1e293b;
    margin: 2px 0;
}

/* Badges */
.stock-badge {
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.stock-badge.in {
    background: #dcfce7;
    color: #166534;
}

.stock-badge.out {
    background: #fee2e2;
    color: #991b1b;
}

.status-pill {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
}

.status-pill.aktif {
    background: #0a6b4e;
    color: #fff;
}

.status-pill.nonaktif {
    background: #94a3b8;
    color: #fff;
}

/* Price Styling */
.price-old {
    text-decoration: line-through;
    color: #94a3b8;
    font-size: 12px;
}

.price-new {
    color: #0a6b4e;
    font-weight: 800;
    font-size: 15px;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 8px;
    justify-content: center;
}

.btn-icon {
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    text-decoration: none;
    transition: 0.2s;
}

.btn-icon.edit {
    background: #eff6ff;
    color: #2563eb;
}

.btn-icon.toggle.on {
    background: #ecfdf5;
    color: #059669;
}

.btn-icon.toggle.off {
    background: #fff7ed;
    color: #ea580c;
}

.btn-icon.delete {
    background: #fef2f2;
    color: #dc2626;
}

.btn-icon:hover {
    transform: translateY(-2px);
    filter: brightness(0.9);
}

/* Standard Buttons */
.btn-primary {
    background: #0a6b4e;
    color: #fff;
    padding: 10px 20px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 4px 12px rgba(10, 107, 78, 0.2);
}
</style>

<script>
function confirmDelete(id) {
    Swal.fire({
        title: 'Hapus Produk?',
        text: "Data yang dihapus tidak dapat dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `hapus.php?type=produk&id=${id}`;
        }
    })
}
</script>