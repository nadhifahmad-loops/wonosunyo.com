<?php include 'config/database.php'; ?>

<!DOCTYPE html>
<html>
<head>
  <title>UMKM Wonosunyo</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
</head>
<body class="<?= isset($body_class) ? $body_class : '' ?>">

<?php
$qLogo = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='site_logo' LIMIT 1");
$logo = mysqli_fetch_assoc($qLogo);
$logoPath = $logo['nilai'] ?? null;
?>

<header>
  <div class="site-logo">
    <a href="/index.php">
      <?php if($logoPath): ?>
        <img src="/<?= htmlspecialchars($logoPath) ?>" alt="UMKM Wonosunyo">
      <?php else: ?>
        UMKM WONOSUNYO
      <?php endif; ?>
    </a>
  </div>
  
  <!-- Hamburger Button -->
  <button class="hamburger" id="hamburger" aria-label="Toggle menu">
    <span></span>
    <span></span>
    <span></span>
  </button>
  
  <?php
  // Mendapatkan nama file saat ini untuk menentukan class 'active'
  $current_page = basename($_SERVER['SCRIPT_NAME']);
  ?>

  <nav id="nav">
    <a href="index.php" class="<?= ($current_page == 'index.php') ? 'active' : '' ?>">Beranda</a>
    <a href="tentang-kami.php" class="<?= ($current_page == 'tentang-kami.php') ? 'active' : '' ?>">Tentang Kami</a>
    <a href="produk.php" class="<?= ($current_page == 'produk.php') ? 'active' : '' ?>">Semua Produk</a>
    
    <div class="dropdown">
      <a href="javascript:void(0)" class="dropbtn <?= ($current_page == 'gabung-tenant.php' || $current_page == 'gabung-reseller.php') ? 'active' : '' ?>">
        Jadi Mitra <i class="fa fa-caret-down"></i>
      </a>
      <div class="dropdown-content">
        <a href="gabung-tenant.php">Gabung Tenant</a>
        <a href="gabung-reseller.php">Gabung Reseller</a>
      </div>
    </div>

    <a href="hubungi-kami.php" class="<?= ($current_page == 'hubungi-kami.php') ? 'active' : '' ?>">Hubungi Kami</a>
  </nav>
</header>

<style>
/* ================= RESET ================= */
* {
  box-sizing: border-box;
  font-family: 'Inter', 'Segoe UI', sans-serif;
}

body {
  margin: 0;
  background: #f4f6f8;
  color: #333;
}

/* ================= HEADER ================= */
header {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  z-index: 99;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 60px;
  transition: background 0.3s ease, box-shadow 0.3s ease;
}

/* ================= HEADER DARK FIX ================= */
/* Teks utama jadi putih transparan */
body.header-dark nav > a, 
body.header-dark nav .dropdown > a.dropbtn {
    color: rgba(255, 255, 255, 0.8);
}

/* Garis bawah menu utama saat dark */
body.header-dark nav > a::after,
body.header-dark nav .dropdown > a.dropbtn::after {
    background-color: #fff;
}

/* Hover & Active menu utama saat dark (Jadi Hijau Terang agar terlihat) */
body.header-dark nav > a:hover,
body.header-dark nav > a.active,
body.header-dark nav .dropdown:hover > a.dropbtn,
body.header-dark nav .dropdown > a.dropbtn.active {
    color: #5fa537 !important; /* Gunakan hijau yang agak terang untuk bg gelap */
    opacity: 1;
}

/* --- KONDISI HEADER LIGHT (Teks Gelap) --- */
body.header-light nav a {
  color: #444;
}

body.header-light nav a::after {
  background-color: #0a6b4e; /* Garis bawah hijau */
}

body.header-light nav a:hover,
body.header-light nav a.active {
  color: #0a6b4e !important;
}

/* Trigger Garis Bawah saat Hover/Active */
header nav a:hover::after,
header nav a.active::after {
  width: 100%;
}



/* ================= LOGO ================= */
.site-logo img {
  height: 90px;
  width: auto;
  display: block;
}

.site-logo a {
  text-decoration: none;
  font-size: 22px;
  font-weight: 700;
}

/* ================= NAV DESKTOP ================= */
/* ================= NAV DESKTOP ================= */
header nav {
  display: flex;
  align-items: center;
}

header nav a {
  text-decoration: none;
  margin-left: 22px;
  font-weight: 500;
  transition: 0.3s;
  position: relative;
  padding: 8px 0; /* Memberi ruang untuk garis bawah */
}

/* Indikator Garis Bawah untuk Hover & Active */
header nav a::after {
  content: '';
  position: absolute;
  width: 0;
  height: 2px;
  bottom: 0;
  left: 0;
  background-color: #0a6b4e;
  transition: width 0.3s ease;
}

header nav a:hover::after,
header nav a.active::after {
  width: 100%;
}

/* Warna saat Active */
body.header-dark nav a.active { color: #5fa537}
body.header-light nav a.active { color: #0a6b4e !important; }

/* ================= DROPDOWN FIXES ================= */
.dropdown { 
  position: relative; 
  display: flex; 
  align-items: center;
}

.dropdown-content {
  display: block; 
  position: absolute;
  top: 100%; 
  left: 22px; /* Menyesuaikan dengan margin-left menu utama agar sejajar teks */
  min-width: 200px;
  background-color: #ffffff;
  box-shadow: 0 10px 30px rgba(0,0,0,0.15);
  border-radius: 10px;
  overflow: hidden;
  z-index: 1000;
  opacity: 0;
  visibility: hidden;
  transform: translateY(10px);
  transition: all 0.3s ease;
  padding: 0; /* Memastikan tidak ada padding internal yang menggeser isi */
}

/* Link di dalam dropdown HARUS selalu gelap karena background kotaknya putih */
.dropdown-content a {
    color: #333 !important; /* Paksa tetap gelap */
    margin-left: 0 !important;
    padding: 12px 20px !important;
    width: 100%;
    display: block;
    font-size: 14px;
    border-bottom: 1px solid #f0f0f0;
    text-align: left;
    transition: all 0.2s ease;
}

/* Hilangkan garis bawah animasi di dalam list dropdown agar tidak berantakan */
.dropdown-content a::after {
    display: none !important;
}

/* HOVER DI DALAM DROPDOWN (Selalu Hijau) */
.dropdown-content a:hover {
    background-color: #f1f8f5 !important; /* Background hijau sangat muda */
    color: #0a6b4e !important; /* Teks hijau gelap */
    padding-left: 25px !important;
}

.dropdown:hover .dropdown-content { 
  opacity: 1;
  visibility: visible;
  transform: translateY(0);
}

/* Memperbaiki alignment dropdown di Mobile */
@media (max-width: 768px) {
  .dropdown {
    flex-direction: column;
    width: 100%;
  }
  .dropdown-content {
    position: static;
    opacity: 1;
    visibility: visible;
    transform: none;
    box-shadow: none;
    background: rgba(255,255,255,0.05);
    width: 100%;
    max-height: 0; /* Untuk animasi toggle mobile jika diinginkan */
    overflow: hidden;
    left: 0;
  }
  /* Jika di klik/hover di mobile */
  .dropdown:hover .dropdown-content {
    max-height: 200px;
    margin-bottom: 10px;
  }
  .dropdown-content a {
    color: #fff !important;
    text-align: center;
  }
}

/* Putar panah saat hover */
.dropdown:hover .dropbtn i {
    transform: rotate(180deg);
}

.hamburger {
  display: none;
  flex-direction: column;
  background: none;
  border: none;
  cursor: pointer;
  padding: 10px;
}

.hamburger span {
  width: 26px;
  height: 3px;
  background: #fff;
  border-radius: 2px;
  margin: 4px 0;
  transition: 0.35s ease;
}

body.header-light .hamburger span {
  background: #111;
}

/* Hamburger animation */
.hamburger.active span:nth-child(1) {
  transform: rotate(45deg) translate(6px, 6px);
}

.hamburger.active span:nth-child(2) {
  opacity: 0;
}

.hamburger.active span:nth-child(3) {
  transform: rotate(-45deg) translate(6px, -6px);
}

/* ================= TABLET ================= */
@media (max-width: 1024px) {
  header {
    padding: 8px 40px;
  }

  .site-logo img {
    height: 70px;
  }

  header nav a {
    margin-left: 18px;
    font-size: 14px;
  }
}

/* ================= MOBILE ================= */
@media (max-width: 768px) {
  header {
    padding: 10px 20px;
  }

  .site-logo img {
    height: 60px;
  }

  .site-logo a {
    font-size: 18px;
  }

  /* Show hamburger */
  .hamburger {
    display: flex;
    z-index: 10001;
  }

  /* Mobile nav */
  header nav {
    position: fixed;
    top: 0;
    right: -100%;
    width: 260px;
    height: 100vh;
    background: rgba(0, 0, 0, 0.95);
    flex-direction: column;
    justify-content: center;
    align-items: center;
    transition: right 0.4s ease;
    z-index: 10000;
  }

  body.header-light header nav {
    background: #fff;
    box-shadow: -6px 0 25px rgba(0,0,0,0.1);
  }

  header nav.active {
    right: 0;
  }

  header nav a {
    margin: 16px 0;
    font-size: 18px;
    width: 100%;
    text-align: center;
    padding: 12px 0;
    color: #fff;
  }

  body.header-light header nav a {
    color: #111;
  }

  header nav a:hover {
    background: rgba(255,255,255,0.1);
    text-decoration: none;
  }

  body.header-light header nav a:hover {
    background: rgba(0,0,0,0.05);
  }
}

/* ================= SMALL MOBILE ================= */
@media (max-width: 480px) {
  .site-logo img {
    height: 50px;
  }

  .site-logo a {
    font-size: 16px;
  }

  header nav {
    width: 240px;
  }

  header nav a {
    font-size: 16px;
  }
}

</style>

<script>
const hamburger = document.getElementById('hamburger');
const nav = document.getElementById('nav');

hamburger.onclick = () => {
  hamburger.classList.toggle('active');
  nav.classList.toggle('active');
};

// Tutup menu saat klik link
nav.querySelectorAll('a').forEach(link => {
  link.onclick = () => {
    hamburger.classList.remove('active');
    nav.classList.remove('active');
  };
});
</script>
