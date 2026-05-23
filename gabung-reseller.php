<?php
session_start();
include 'config/database.php';
$body_class = 'header-dark';
include 'partials/header.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<?php
$q = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='reseller_banner' LIMIT 1");
$banner = mysqli_fetch_assoc($q);
// fallback kalau kosong
$bg_banner = $banner ? $banner['nilai'] : 'assets/img/default-bg.jpg';
?>

  <!-- HERO -->
  <section class="hero-reseller" style="background-image: url('<?= $bg_banner ?>');"> 
    <div class="overlay">
      <h1>Gabung Jadi Reseller UMKM Betro</h1>
      <p>Dapatkan harga khusus reseller dan peluang usaha bersama UMKM lokal Betro</p>
      <a href="#form-wrapper" class="btn-cta">Daftar Sekarang</a>
    </div>
  </section>


  <!-- KEUNTUNGAN -->
  <section class="benefit-section">
    <h2>Keuntungan Menjadi Reseller</h2>

    <div class="benefit-grid">
      <div class="benefit-card">
        <i class="fas fa-tag"></i>
        <h4>Harga Khusus Reseller</h4>
        <p>Dapatkan harga lebih murah untuk margin keuntungan maksimal</p>
      </div>

      <div class="benefit-card">
        <i class="fas fa-globe"></i>
        <h4>Produk Lokal Berkualitas</h4>
        <p>Produk asli UMKM Betro terjamin kualitasnya</p>
      </div>

      <div class="benefit-card">
        <i class="fas fa-chart-line"></i>
        <h4>Potensi Keuntungan Besar</h4>
        <p>Cocok untuk usaha rumahan maupun online shop</p>
      </div>
    </div>
  </section>

  <!-- DAFTAR RESELLER -->
    <section class="step-section">
    <h2>Cara Bergabung Menjadi Reseller</h2>

    <div class="step-grid">
      <div class="step">
        <span><i class="fa-solid fa-1"></i></span>
        <p>Isi Formulir Pendaftaran dibawah ini</p>
      </div>
      <div class="step">
        <span><i class="fa-solid fa-2"></i></span>
        <p>Menunggu Konfirmasi dari Admin</p>
      </div>
      <div class="step">
        <span><i class="fa-solid fa-3"></i></span>
        <p>Dapatkan Konfirmasi Persetujuan Melalui WhatsApp</p>
      </div>
      <div class="step">
        <span><i class="fa-solid fa-4"></i></span>
        <p>Mulai Berjualan</p>
      </div>
    </div>
  </section>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php if(isset($_SESSION['alert'])): ?>
<script>
Swal.fire({
  toast: true,
  position: 'top-end',
  icon: '<?= $_SESSION['alert']['type'] ?>',
  title: '<?= $_SESSION['alert']['message'] ?>',
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true
});
</script>
<?php unset($_SESSION['alert']); endif; ?>

  <!-- FORM -->
<div class="form-wrapper" id="form-wrapper">
    <h2>Formulir Pendaftaran</h2>
  <?php if(isset($_SESSION['error'])): ?>
    <div class="alert error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
  <?php endif; ?>

  <?php if(isset($_SESSION['success'])): ?>
    <div class="alert success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
  <?php endif; ?>

<form method="post" enctype="multipart/form-data" action="proses-gabung-reseller.php">

  <label>Nama Lengkap *</label>
  <input type="text" name="nama" required>

  <label>Nomor HP *</label>
  <input type="text" name="wa" required>

  <label>Alamat *</label>
  <input type="text" name="alamat" required>

  <label>NPWP *</label>
  <input type="text" name="npwp" required>

  <label>No KTP *</label>
  <input type="text" name="ktp" required>

  <label>Upload KTP *</label>
  <input type="file" name="foto_ktp" required>

  <h4>Pilih Produk</h4>
  <p class="hint">Scroll untuk melihat lebih banyak produk</p>

  <?php
  $produk = mysqli_query($conn,"SELECT * FROM produk WHERE bisa_reseller=1 AND is_aktif=1");
  ?>

  <div class="produk-container">
    <div class="produk-list">
      <?php while($p=mysqli_fetch_assoc($produk)): ?>
        <label class="produk-card">
          <input type="checkbox" name="produk[]" value="<?= $p['id'] ?>">
          <div class="produk-content">
            <strong><?= $p['nama_produk'] ?></strong>
            <span>Produk UMKM</span>
          </div>
          <span class="checkmark"></span>
        </label>
      <?php endwhile ?>
    </div>
  </div>

  <button type="submit" class="btn-submit">Submit</button>

</form>
</div>


<?php include 'partials/footer.php'; ?>

<style>
/* ====== GLOBAL ====== */
* {
  box-sizing: border-box;
}
body{
  font-family: 'Segoe UI', sans-serif;
  background:#f6f7f9;
  color:#333;
}

h1,h2,h3,h4{
  margin:0 0 15px;
}

section{
  padding:80px 20px;
}

/* ====== HERO ====== */
.hero-reseller{
  position: relative;
  height: 70vh;
  background-size: cover;
  background-position: center;
  color: #fff;
}

.hero-reseller .overlay{
  position:absolute;
  inset:0;
  background:rgba(0,0,0,.55);
  display:flex;
  flex-direction:column;
  justify-content:center;
  align-items:center;
  text-align:center;
  color:#fff;
}


.hero-reseller h1{
  font-size:38px;
  margin-bottom:10px;
}

.hero-reseller p{
  max-width:600px;
  margin-bottom:25px;
}

.btn-cta{
  background:#084d3a;
  color:#fff;
  padding:14px 28px;
  border-radius:8px;
  text-decoration:none;
  font-weight:600;
}

.btn-cta:hover{
  background:#0a6b4e;
}

/* ====== BENEFIT ====== */
.benefit-section{
  background:#fff;
  text-align:center;
}

.benefit-grid{
  max-width:1100px;
  margin:40px auto 0;
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
  gap:25px;
}

.benefit-card{
  background:#f9fafb;
  padding:30px 20px;
  border-radius:14px;
}

.benefit-card i{
  font-size:32px;
  width:55px;
  margin-bottom:15px;
}

/* ====== STEP ====== */
.step-section{
  background:#f6f7f9;
  text-align:center;
}

.step-grid{
  max-width:900px;
  margin:40px auto 0;
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
  gap:20px;
}

.step{
  background:#fff;
  border-radius:14px;
  padding:25px;
}

.step span{
  display:inline-flex;
  width:45px;
  height:45px;
  background:#0a6b4e;
  color:#fff;
  align-items:center;
  justify-content:center;
  border-radius:50%;
  font-weight:700;
  margin-bottom:10px;
}

.step p{
  font-size:14px;
  font-weight:600;
}

/* ====== FORM ====== */
.form-wrapper{
  max-width:650px;
  margin:0 auto 120px;
  background:#fff;
  padding:40px 28px;
  border-radius:16px;
  border:2px solid #e0e0e0;
}


.form-wrapper h2{
  text-align:center;
  margin-bottom:30px;
}

.form-wrapper label{
  font-size:14px;
  font-weight:600;
  display:block;
  margin-bottom:6px;
}

.form-wrapper input,
.form-wrapper select{
  width:100%;
  padding:12px 14px;
  border-radius:8px;
  border:1px solid #dcdcdc;
  margin-bottom:18px;
  font-size:14px;
}

.form-wrapper input:focus,
.form-wrapper select:focus{
  outline:none;
  border-color:#0a6b4e;
}

.form-wrapper .row{
  display:flex;
  gap:20px;
}

.form-wrapper .row > div{
  flex:1;
}

.form-wrapper input[type="file"]{
  padding:8px;
  background:#f9fafb;
}

.form-wrapper h4{
  margin:30px 0 15px;
}

/* ====== PRODUK LIST ====== */
.hint{
  font-size:13px;
  color:#777;
  margin-bottom:15px;
}

/* Penyesuaian Container Produk */
.produk-container {
    max-height: 300px; /* Batas tinggi maksimal */
    overflow-y: auto;  /* Munculkan scrollbar jika penuh */
    padding: 10px;
    background: #fdfdfd;
    border: 1px solid #eee;
    border-radius: 10px;
    margin-bottom: 30px;
}

/* Kustomisasi Scrollbar agar lebih cantik */
.produk-container::-webkit-scrollbar {
    width: 6px;
}
.produk-container::-webkit-scrollbar-track {
    background: #f1f1f1;
}
.produk-container::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 10px;
}
.produk-container::-webkit-scrollbar-thumb:hover {
    background: #0a6b4e;
}

/* Mengubah Grid agar lebih rapat (2 kolom di layar desktop) */
.produk-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 12px;
}

/* Membuat card produk lebih tipis */
.produk-card {
    padding: 12px 15px; /* Mengurangi padding vertikal */
    margin-bottom: 0;   /* Mengandalkan gap dari grid */
}

.produk-content strong {
    font-size: 14px; /* Sedikit lebih kecil agar compact */
}

.produk-content span {
    font-size: 11px;
}

.produk-card:hover{
  border-color:#0a6b4e;
  transform:translateY(-2px);
  box-shadow:0 6px 18px rgba(0,0,0,.06);
}

.produk-card input{
  display:none;
}

.produk-content strong{
  display:block;
  font-size:15px;
  margin-bottom:3px;
}

.produk-content span{
  font-size:12px;
  color:#777;
}

/* CHECK CIRCLE */
.checkmark{
  width:22px;
  height:22px;
  border-radius:50%;
  border:2px solid #cbd5e1;
  display:flex;
  align-items:center;
  justify-content:center;
  font-size:14px;
  color:#fff;
  transition:.25s;
}

/* ACTIVE */
.produk-card input:checked ~ .checkmark{
  background:#084d3a;
  border-color:#0a6b4e;
}

.produk-card input:checked ~ .checkmark::after{
  content:"✓";
}

.produk-card input:checked ~ .produk-content strong{
  color:#0a6b4e;
}

.produk-card input:checked ~ .produk-content span{
  color:#0a6b4e;
}

.produk-card input:checked{
  /* trick */
  position:absolute;
}

.produk-card input:checked ~ *{
  font-weight:600;
}


/* ====== BUTTON ====== */
.btn-submit{
  width:100%;
  background:#084d3a;
  color:#fff;
  padding:15px;
  border:none;
  border-radius:10px;
  font-size:16px;
  font-weight:700;
  cursor:pointer;
}

.btn-submit:hover{
  background:#0a6b4e;
}

/* ====== RESPONSIVE ====== */
@media(max-width:768px){
  .hero-reseller h1{
    font-size:28px;
  }

  .form-wrapper{
    padding:25px;
  }

  .form-wrapper .row{
    flex-direction:column;
  }
}

</style>