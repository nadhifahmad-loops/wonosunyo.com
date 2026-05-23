<?php
session_start();
include 'config/database.php';
$body_class = 'header-dark';
include 'partials/header.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<?php
// Banner khusus tenant atau gunakan fallback
$q = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='tenant_banner' LIMIT 1");
$banner = mysqli_fetch_assoc($q);
$bg_banner = $banner ? $banner['nilai'] : 'assets/img/tenant-default.jpg';
?>

  <section class="hero-tenant" style="background-image: url('<?= $bg_banner ?>');"> 
    <div class="overlay">
      <h1>Jadi Mitra Tenant UMKM Betro</h1>
      <p>Perluas jangkauan pasar Anda dengan bergabung di platform Digital UMKM Betro</p>
      <a href="#form-tenant" class="btn-cta-tenant">Daftarkan Usaha Anda</a>
    </div>
  </section>

  <section class="benefit-section">
    <h2>Mengapa Bergabung Bersama Kami?</h2>
    <div class="benefit-grid">
      <div class="benefit-card tenant-card">
        <i class="fas fa-bullhorn"></i>
        <h4>Promosi Digital Gratis</h4>
        <p>Produk Anda akan tampil di website resmi dan media sosial UMKM Betro</p>
      </div>

      <div class="benefit-card tenant-card">
        <i class="fas fa-users-viewfinder"></i>
        <h4>Akses Jaringan Reseller</h4>
        <p>Produk Anda berpotensi dijual kembali oleh puluhan reseller kami</p>
      </div>

      <div class="benefit-card tenant-card">
        <i class="fas fa-box-open"></i>
        <h4>Manajemen Produk Mudah</h4>
        <p>Pendataan produk dan stok yang lebih profesional dan terorganisir</p>
      </div>
    </div>
  </section>

  <section class="step-section-tenant">
    <h2>Alur Pendaftaran Tenant</h2>
    <div class="step-grid">
      <div class="step tenant-step">
        <span><i class="fa-solid fa-file-pen"></i></span>
        <p>Isi Data Diri & Data Usaha</p>
      </div>
      <div class="step tenant-step">
        <span><i class="fa-solid fa-magnifying-glass"></i></span>
        <p>Verifikasi oleh Admin Desa</p>
      </div>
      <div class="step tenant-step">
        <span><i class="fa-solid fa-store"></i></span>
        <p>Produk Ditayangkan di Website</p>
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

  <div class="form-wrapper tenant-form-wrapper" id="form-tenant">
    <h2>Formulir Kemitraan UMKM</h2>
    <p style="text-align: center; color: #666; margin-top: -20px; margin-bottom: 30px;">Mohon lengkapi data usaha Anda dengan benar</p>

<form method="post" enctype="multipart/form-data" action="proses-gabung-tenant.php">

  <div class="form-section-title">Informasi Pemilik Usaha</div>
  <div class="row">
    <div>
      <label>Nama Lengkap *</label>
      <input type="text" name="nama" placeholder="Sesuai KTP" required>
    </div>
    <div>
      <label>Nomor WhatsApp *</label>
      <input type="number" name="wa" placeholder="0812xxxx" required>
    </div>
  </div>

  <div class="form-section-title">Informasi Bisnis / UMKM</div>
  <label>Nama Brand / Toko *</label>
  <input type="text" name="nama_toko" placeholder="Contoh: Keripik Betro Jaya" required>

  <label>Alamat Produksi (Betro) *</label>
  <input type="text" name="alamat_usaha" placeholder="Dusun/RT/RW" required>

  <div class="form-section-title">Dokumen Pendukung</div>
  <div class="row">
    <div>
      <label>No. NIB (Opsional)</label>
      <input type="text" name="nib" placeholder="Jika ada">
    </div>
    <div>
      <label>Foto KTP Pemilik *</label>
      <input type="file" name="foto_ktp" required>
    </div>
  </div>

  <div class="container-button">
      <button type="submit" class="btn-submit-tenant">Kirim Pendaftaran</button>

  </div>


</form>
</div>

<?php include 'partials/footer.php'; ?>

<style>
/* CSS KHUSUS TENANT (BIRU/NAVY THEME) */
/* CSS MODEREN UNTUK HALAMAN GABUNG TENANT */
:root {
  --tenant-primary: #1e3a8a;      /* Navy Deep */
  --tenant-accent: #2563eb;       /* Blue Modern */
  --tenant-bg: #f8fafc;           /* Light Gray Blue */
  --text-main: #1e293b;
  --text-muted: #64748b;
  --white: #ffffff;
}

/* ====== GLOBAL REFINEMENT ====== */
section {
  padding: 100px 20px;
  text-align: center;
}

h2 {
  font-size: 32px;
  font-weight: 800;
  color: var(--text-main);
  margin-bottom: 40px;
  position: relative;
}

/* ====== HERO SECTION ====== */
.hero-tenant {
  position: relative;
  height: 65vh;
  min-height: 450px;
  background-size: cover;
  background-position: center;
  display: flex;
  align-items: center;
}

.hero-tenant .overlay {
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,.55);
  color: var(--white);
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  text-align: center;
  padding: 20px;
}

.hero-tenant h1 {
  font-size: 48px;
  font-weight: 800;
  letter-spacing: -1px;
  margin-bottom: 15px;
  line-height: 1.2;
}

.hero-tenant p {
  font-size: 18px;
  max-width: 600px;
  opacity: 0.9;
  margin-bottom: 30px;
}

.btn-cta-tenant {
  background: var(--tenant-accent);
  color: var(--white);
  padding: 16px 40px;
  border-radius: 50px;
  text-decoration: none;
  font-weight: 700;
  box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
  transition: all 0.3s ease;
}

.btn-cta-tenant:hover {
  transform: translateY(-3px);
  box-shadow: 0 15px 30px rgba(37, 99, 235, 0.5);
  background: #1d4ed8;
}

/* ====== BENEFIT GRID ====== */
.benefit-section {
  background: var(--white);
}

.benefit-grid {
  max-width: 1200px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 30px;
}

.tenant-card {
  padding: 45px 30px;
  background: var(--white);
  border: 1px solid #e2e8f0;
  border-radius: 20px;
  transition: all 0.4s ease;
  text-align: center;
}

.tenant-card:hover {
  border-color: var(--tenant-accent);
  transform: translateY(-10px);
  box-shadow: 0 20px 40px rgba(0,0,0,0.05);
}

.tenant-card i {
  font-size: 40px;
  margin-bottom: 25px;
  display: inline-block;
  background: #eff6ff;
  width: 90px;
  height: 90px;
  line-height: 90px;
  border-radius: 50%;
  color: var(--tenant-accent);
}

/* ====== STEP SECTION ====== */
.step-section-tenant {
  margin-bottom: 150px;
  background: var(--tenant-bg);
}

.step-grid {
  max-width: 1100px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 25px;
}

.tenant-step {
  background: var(--white);
  padding: 40px 25px;
  border-radius: 24px;
  box-shadow: 0 4px 6px rgba(0,0,0,0.02);
}

.tenant-step span {
  width: 60px;
  height: 60px;
  background: var(--tenant-primary);
  color: var(--white);
  font-size: 24px;
  border-radius: 18px;
  margin-bottom: 20px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

/* ====== FORM DESIGN ====== */
.tenant-form-wrapper {
  background: var(--white);
  max-width: 850px;
  margin: -80px auto 120px;
  padding: 60px 50px;
  border-radius: 30px;
  box-shadow: 0 30px 60px rgba(15, 23, 42, 0.15);
  border: 1px solid rgba(255,255,255,0.8);
}

.tenant-form-wrapper h2 {
    text-align: center;
}

.form-section-title {
  font-size: 13px;
  text-transform: uppercase;
  letter-spacing: 1.5px;
  color: var(--tenant-accent);
  font-weight: 800;
  margin: 40px 0 20px;
  display: flex;
  align-items: center;
  gap: 10px;
}

.form-section-title::after {
  content: '';
  flex: 1;
  height: 1px;
  background: #e2e8f0;
}

.tenant-form-wrapper label {
  font-weight: 600;
  color: var(--text-main);
  font-size: 14px;
  margin-bottom: 8px;
  display: block;
}

.tenant-form-wrapper input, 
.tenant-form-wrapper select {
  background: #f1f5f9;
  border: 2px solid transparent;
  padding: 14px 18px;
  border-radius: 12px;
  font-size: 15px;
  color: var(--text-main);
  transition: all 0.3s ease;
  margin-bottom: 25px;
  width: 100%;
}

.tenant-form-wrapper input:focus, 
.tenant-form-wrapper select:focus {
  background: var(--white);
  border-color: var(--tenant-accent);
  outline: none;
  box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
}

.row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

.container-button {
  display: flex;
  justify-content: center;
  align-items: center;
}

.btn-submit-tenant {
  background: var(--tenant-primary);
  color: var(--white);
  padding: 20px;
  border: none;
  border-radius: 15px;
  font-size: 18px;
  font-weight: 700;
  cursor: pointer;
  margin-top: 30px;
  transition: all 0.3s ease;
}

.btn-submit-tenant:hover {
  background: #111827;
  transform: translateY(-2px);
  box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.hint {
  color: var(--text-muted);
  font-size: 12px;
  margin-top: -15px;
  display: block;
  margin-bottom: 20px;
}

/* ====== RESPONSIVE ====== */
@media (max-width: 768px) {
  section { padding: 60px 20px; }
  .hero-tenant h1 { font-size: 32px; }
  .tenant-form-wrapper {
    margin: -40px 15px 80px;
    padding: 40px 25px;
  }
  .row { grid-template-columns: 1fr; gap: 0; }
}
</style>