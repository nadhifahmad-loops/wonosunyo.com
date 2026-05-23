<?php
session_start();
include '../../config/database.php';
$page = "Verifikasi Tenant/UMKM";
include '../includes/header.php';
include '../includes/sidebar.php';
$page = "Daftar Tenant / UMKM";
// Ambil status filter dari URL
$status = $_GET['status'] ?? 'all';

$where = '';
if($status == 'pending')    $where = "WHERE status='pending'";
if($status == 'disetujui')  $where = "WHERE status='disetujui'";
if($status == 'ditolak')    $where = "WHERE status='ditolak'";

// Query Data Tenant
$data = mysqli_query($conn,"
    SELECT * FROM tenant 
    $where 
    ORDER BY tgl_daftar DESC
");

// Hitung Statistik untuk Angka di Filter
$total_all = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM tenant"))['total'];
$total_pending = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM tenant WHERE status='pending'"))['total'];
$total_approved = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM tenant WHERE status='disetujui'"))['total'];
$total_rejected = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) total FROM tenant WHERE status='ditolak'"))['total'];
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<div class="content">

    <div class="filter-produk">
        <a href="?status=all" class="<?= $status=='all'?'active':'' ?>">Semua (<?= $total_all ?>)</a>
        <a href="?status=pending" class="<?= $status=='pending'?'active':'' ?>">Menunggu (<?= $total_pending ?>)</a>
        <a href="?status=disetujui" class="<?= $status=='disetujui'?'active':'' ?>">Disetujui
            (<?= $total_approved ?>)</a>
        <a href="?status=ditolak" class="<?= $status=='ditolak'?'active':'' ?>">Ditolak (<?= $total_rejected ?>)</a>
    </div>

    <?php if(mysqli_num_rows($data) == 0): ?>
    <div class="empty-state">
        <img src="<?= BASE_URL ?>assets/img/Empty-cuate.svg" alt="Data kosong">
        <h3>Belum ada pendaftaran tenant</h3>
        <p>Data tenant dengan status <strong><?= htmlspecialchars($status) ?></strong> belum tersedia.</p>
    </div>
    <?php else: ?>
    <table class="product-table">
        <thead>
            <tr>
                <th>Nama Toko / Pemilik</th>
                <th>Kontak & Alamat</th>
                <th>Dokumen</th>
                <th>Status</th>
                <th>Tanggal Daftar</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php while($r = mysqli_fetch_assoc($data)): ?>
            <tr class="product-row">
                <td class="product-name">
                    <strong><?= htmlspecialchars($r['nama_toko']) ?></strong><br>
                    <small class="text-muted"><?= htmlspecialchars($r['nama_pemilik']) ?></small>
                </td>

                <td>
                    <?= htmlspecialchars($r['nomor_wa']) ?><br>
                    <small style="color:#777;"><?= htmlspecialchars($r['alamat_usaha']) ?></small>
                </td>

                <td>
                    <a href="javascript:void(0)" class="view-image-popup doc-link"
                        data-src="<?= BASE_URL ?>assets/img/ktp_tenant/<?= $r['foto_ktp'] ?>"
                        data-title="KTP: <?= htmlspecialchars($r['nama_pemilik']) ?>">
                        <i class="fas fa-id-card"></i> Lihat KTP
                    </a>
                </td>

                <td>
                    <?php
                      if($r['status'] == 'disetujui'){
                          echo '<span class="status aktif">Disetujui</span>';
                      } elseif($r['status'] == 'ditolak'){
                          echo '<span class="status nonaktif">Ditolak</span>';
                      } else {
                          echo '<span class="status pending">Menunggu</span>';
                      }
                      ?>
                </td>

                <td>
                    <?= date('d M Y', strtotime($r['tgl_daftar'])) ?>
                </td>

                <td style="text-align: center;">
                    <div class="action-links">
                        <?php if($r['status'] == 'pending'): ?>
                        <a href="approve.php?id=<?= $r['id'] ?>" class="btn-table approve"
                            onclick="return confirm('Setujui UMKM ini?')">Setujui</a>
                        <a href="reject.php?id=<?= $r['id'] ?>" class="btn-table reject"
                            onclick="return confirm('Tolak pendaftaran?')">Tolak</a>
                        <?php else: ?>
                        <span class="text-muted" style="font-size: 11px;">Selesai</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<style>
/* ====== FILTER STYLE (RESELLER) ====== */
.filter-produk {
    display: flex;
    gap: 10px;
    margin-bottom: 18px;
}

.filter-produk a {
    text-decoration: none;
    padding: 6px 16px;
    border-radius: 20px;
    background: #eee;
    font-size: 13px;
    color: #555;
    transition: .2s;
}

.filter-produk a:hover {
    background: #ddd;
}

.filter-produk a.active {
    background: #0a6b4e;
    color: #fff;
}

/* ====== TABLE & HOVER ACTION (RESELLER) ====== */
.product-table {
    width: 100%;
    background: #fff;
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .05);
}

.product-table thead {
    background: #f5f7f9;
}

.product-table th {
    padding: 14px 12px;
    font-size: 13px;
    text-transform: uppercase;
    color: #666;
    text-align: left;
}

.product-table td {
    padding: 14px 12px;
    border-top: 1px solid #eee;
    vertical-align: top;
    font-size: 14px;
}

.product-row:hover {
    background: #f9fbfc;
}

/* Menampilkan Aksi saat Hover */
.row-actions {
    max-height: 0;
    opacity: 0;
    overflow: hidden;
    transition: max-height .3s ease, opacity .2s ease, margin-top .2s ease;
}

.product-row:hover .row-actions {
    max-height: 80px;
    opacity: 1;
    margin-top: 6px;
}

.action-links {
    display: flex;
    gap: 10px;
}

.action-links a {
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    color: #0a6b4e;
}

.action-links .approve {
    color: #2e7d32;
}

.action-links .reject {
    color: #d84315;
}

/* ====== STATUS BADGE ====== */
.status {
    display: inline-block;
    padding: 5px 14px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    color: #fff;
}

.status.aktif {
    background: #2e7d32;
}

.status.nonaktif {
    background: #9e9e9e;
}

.status.pending {
    background: #f9a825;
}

/* ====== DOKUMEN POPUP STYLE ====== */
.doc-link {
    font-size: 13px;
    color: #2563eb;
    text-decoration: none;
    font-weight: 500;
    display: inline-block;
    margin-bottom: 4px;
}

.doc-link:hover {
    transform: translateX(3px);
    transition: 0.2s;
    color: #1e40af;
}

/* ====== EMPTY STATE ====== */
.empty-state {
    background: #fff;
    border-radius: 14px;
    padding: 70px 20px;
    text-align: center;
    box-shadow: 0 6px 16px rgba(0, 0, 0, .06);
}

.empty-state img {
    max-width: 260px;
    margin-bottom: 24px;
}

.swal2-image {
    border-radius: 10px;
}

/* Menetapkan tampilan gambar agar seragam di dalam modal */
.swal2-fixed-image {
    border-radius: 10px;
    border: 3px solid #f1f5f9;
    /* Kunci agar foto tidak gepeng walau ukuran dipaksa */
    object-fit: cover;
    margin-top: 15px !important;
    margin-bottom: 10px !important;
}

/* Opsional: Efek loading jika gambar berat */
.swal2-popup.swal2-modal {
    padding: 1.5rem;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
// Logic Preview Gambar Popup
// Logic Preview Gambar Popup dengan Ukuran Tetap
document.querySelectorAll('.view-image-popup').forEach(link => {
    link.addEventListener('click', function() {
        const imageSrc = this.getAttribute('data-src');
        const title = this.getAttribute('data-title');

        Swal.fire({
            title: title,
            imageUrl: imageSrc,
            imageAlt: 'Dokumen Tenant',
            // Menetapkan ukuran foto di dalam modal
            imageWidth: 500, // Lebar maksimal 500px
            imageHeight: 350, // Tinggi tetap 350px
            imagePlaceholder: 'blur',
            showConfirmButton: false,
            showCloseButton: true,
            width: '600px', // Lebar modal container
            customClass: {
                image: 'swal2-fixed-image'
            }
        });
    });
});
</script>