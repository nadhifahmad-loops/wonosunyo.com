<?php
session_start();
include '../../config/database.php';
$page = "Daftar UMKM";
include '../includes/header.php';
include '../includes/sidebar.php';

$data = mysqli_query($conn,"
  SELECT 
    umkm.*,
    GROUP_CONCAT(produk.nama_produk SEPARATOR '||') AS daftar_produk
  FROM umkm
  LEFT JOIN produk ON produk.umkm_id = umkm.id
  GROUP BY umkm.id
  ORDER BY umkm.nama_umkm ASC
");


?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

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
    <div class="header-produk">
        <h2></h2>
        <a href="umkm.php" class="btn-primary">+ Tambah UMKM</a>
    </div>

    <table class="product-table">
        <thead>
            <tr>
                <th>UMKM</th>
                <th>Alamat</th>
                <th>Kontak</th>
                <th>Daftar Produk</th>
                <th style="text-align: center;">Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php while($u = mysqli_fetch_assoc($data)): ?>
            <tr class="product-row">
                <td class="product-name">
                    <div class="product-info">
                        <div class="umkm-avatar">
                            <?= strtoupper(substr($u['nama_umkm'], 0, 1)) ?>
                        </div>
                        <div>
                            <strong><?= htmlspecialchars($u['nama_umkm']) ?></strong><br>
                            <small class="text-muted">ID: #<?= $u['id'] ?></small>
                        </div>
                    </div>
                </td>

                <td style="max-width: 250px;">
                    <small><?= nl2br(htmlspecialchars($u['alamat'])) ?></small>
                </td>

                <td><?= htmlspecialchars($u['kontak']) ?></td>

                <td>
                    <div class="badge-container">
                        <?php if($u['daftar_produk']): ?>
                        <?php foreach(explode('||', $u['daftar_produk']) as $prd): ?>
                        <span class="badge-produk"><?= htmlspecialchars($prd) ?></span>
                        <?php endforeach ?>
                        <?php else: ?>
                        <span class="badge-empty">Belum ada produk</span>
                        <?php endif ?>
                    </div>
                </td>

                <td style="text-align: center;">
                    <div class="action-links">
                        <a href="edit_umkm.php?id=<?= $u['id'] ?>" class="btn-table edit"><i
                                class="fas fa-edit"></i></a>
                        <a href="hapus.php?type=umkm&id=<?= $u['id'] ?>" onclick="return confirm('Hapus UMKM ini?')"
                            class="btn-table delete"><i class="fas fa-trash"></i></a>
                    </div>
                </td>
            </tr>
            <?php endwhile ?>
        </tbody>
    </table>

</div>

<style>
.header-produk {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.badge-produk {
    display: flex;
    background: #e0f2f1;
    color: #00695c;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    margin: 2px;
}

.badge-empty {
    color: #999;
    font-size: 12px;
}

.btn-primary {
    background: #0a6b4e;
    color: #fff;
    padding: 8px 14px;
    border-radius: 6px;
    text-decoration: none;
}

.product-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
}

.product-table th,
.product-table td {
    padding: 12px;
    border-bottom: 1px solid #eee;
    text-align: left;
}

.product-row:hover {
    background: #f6f7f7;
}

.product-info {
    display: flex;
    gap: 12px;
    align-items: center;
}

.product-info img {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 6px;
}

.row-actions {
    font-size: 13px;
    color: #777;
    display: none;
}

.row-actions small {
    font-size: 11px;
    color: #999;
}

.row-actions .toggle {
    color: #ef6c00;
}


.product-row:hover .row-actions {
    display: block;
}

.row-actions a {
    text-decoration: none;
    margin-right: 5px;
}

.row-actions .delete {
    color: #c62828;
}

.product-row:hover {
    background: #f6f7f7;
}

.product-info {
    display: flex;
    gap: 12px;
    align-items: center;
}

.umkm-avatar {
    width: 50px;
    height: 50px;
    background: #0a6b4e;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    border-radius: 8px;
    font-size: 18px;
}

.row-actions {
    font-size: 13px;
    color: #777;
    display: none;
}

.row-actions small {
    font-size: 11px;
    color: #999;
}

.product-row:hover .row-actions {
    display: block;
}

.row-actions a {
    text-decoration: none;
    margin-right: 6px;
}

.row-actions .delete {
    color: #c62828;
}

/* Container utama untuk tombol */
.action-links {
    display: flex;
    gap: 8px;
    /* Mengatur jarak antar tombol */
    justify-content: center;
    /* Mengetengahkan tombol di dalam kolom */
    align-items: center;
}

/* Base style untuk semua tombol di dalam tabel */
.btn-table {
    width: 35px;
    height: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    /* Membuat sudut agak bulat */
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s ease;
    /* Efek halus saat dihover */
}

/* Warna khusus tombol EDIT (Biru) */
.action-links .edit {
    background-color: #e3f2fd;
    color: #1976d2;
    border: 1px solid #bbdefb;
}

.action-links .edit:hover {
    background-color: #1976d2;
    color: #ffffff;
    transform: translateY(-2px);
    /* Efek melayang sedikit */
    box-shadow: 0 4px 8px rgba(25, 118, 210, 0.2);
}

/* Warna khusus tombol DELETE (Merah) */
.action-links .delete {
    background-color: #ffebee;
    color: #d32f2f;
    border: 1px solid #ffcdd2;
}

.action-links .delete:hover {
    background-color: #d32f2f;
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(211, 47, 47, 0.2);
}
</style>