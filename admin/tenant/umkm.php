<?php
session_start();
include '../../config/database.php';
$page = "Tambah UMKM";

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $nama_umkm    = mysqli_real_escape_string($conn, $_POST['nama_umkm']);
  $nama_pemilik = mysqli_real_escape_string($conn, $_POST['nama_pemilik']);
  $alamat       = mysqli_real_escape_string($conn, $_POST['alamat']);
  $kontak       = mysqli_real_escape_string($conn, $_POST['kontak']);
  $is_aktif     = isset($_POST['is_aktif']) ? 1 : 0;

  if($nama_umkm == '' || $nama_pemilik == ''){
    $_SESSION['alert'] = [
      'type' => 'error',
      'message' => 'Nama UMKM dan Nama Pemilik wajib diisi'
    ];
  } else {
    // Menambahkan nama_pemilik dan kategori ke dalam query
    $insert = mysqli_query($conn, "
      INSERT INTO umkm (nama_umkm, nama_pemilik, alamat, kontak, is_aktif)
      VALUES ('$nama_umkm', '$nama_pemilik', '$alamat', '$kontak', '$is_aktif')
    ");

    if($insert){
      $_SESSION['alert'] = [
        'type' => 'success',
        'message' => 'UMKM berhasil ditambahkan'
      ];
    } else {
      $_SESSION['alert'] = [
        'type' => 'error',
        'message' => 'Gagal menambahkan UMKM: ' . mysqli_error($conn)
      ];
    }
  }
    header('Location: umkm.php');
    exit;
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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

    <div class="header-tambah">
        <h2></h2>
        <div class="box-publish">
            <button type="submit" class="btn-primary" form="contentForm">Simpan Data UMKM</button>
        </div>
    </div>

    <form method="post" class="form-umkm" id="contentForm">

        <div class="row-form">
            <div class="col">
                <label>Nama UMKM *</label>
                <input type="text" name="nama_umkm" placeholder="Contoh: Keripik Betro Jaya" required>
            </div>
            <div class="col">
                <label>Nama Pemilik *</label>
                <input type="text" name="nama_pemilik" placeholder="Nama Lengkap Pemilik" required>
            </div>
        </div>

        <div class="row-form">
            <div class="col">
                <label>Kontak (WhatsApp)</label>
                <input type="number" name="kontak" placeholder="0812xxxx">
            </div>
        </div>

        <label>Alamat Produksi</label>
        <textarea name="alamat" rows="3" placeholder="Alamat lengkap di Desa Wonosunyo"></textarea>

    </form>
</div>

<style>
.header-tambah {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.form-umkm {
    width: 100%;
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
}

.row-form {
    display: flex;
    gap: 20px;
    margin-bottom: 10px;
}

.row-form .col {
    flex: 1;
}

.form-umkm label {
    display: block;
    margin-bottom: 8px;
    font-size: 14px;
    font-weight: 600;
    color: #444;
}

.form-umkm input,
.form-umkm textarea,
.form-umkm select {
    width: 100%;
    padding: 12px 15px;
    border-radius: 8px;
    border: 1px solid #ddd;
    margin-bottom: 15px;
    font-size: 14px;
    transition: border-color 0.3s;
}

.form-umkm input:focus,
.form-umkm select:focus {
    border-color: #0a6b4e;
    outline: none;
}

.status-box {
    margin-top: 10px;
    padding: 10px;
    background: #f9f9f9;
    border-radius: 8px;
}

.switch-label {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    font-size: 14px !important;
}

.btn-primary {
    padding: 12px 25px;
    border: none;
    border-radius: 8px;
    background: #0a6b4e;
    color: #fff;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.btn-primary:hover {
    background: #08523c;
    box-shadow: 0 4px 10px rgba(10, 107, 78, 0.3);
}

@media (max-width: 768px) {
    .row-form {
        flex-direction: column;
        gap: 0;
    }
}
</style>