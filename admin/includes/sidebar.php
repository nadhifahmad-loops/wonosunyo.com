<?php
// Menggunakan Path Absolut agar bisa dipanggil dari folder mana saja
include_once $_SERVER['DOCUMENT_ROOT'] . '/wonosunyo/config/database.php';

$currentUrl = $_SERVER['REQUEST_URI'];
$currentFile = basename($_SERVER['PHP_SELF']);
?>

<style>
/* ===== ADMIN LAYOUT ===== */
* {
    box-sizing: border-box;
}

:root {
    --sidebar-width: 240px;
    --header-height: 65px;
    --brand-green: #0a6b4e;
}

body {
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 14px;
    color: #333;
    background: #f5f7fa;
    margin: 0;
    overflow-x: hidden;
}

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 240px;
    height: 100vh;
    background: #0a6b4e;
    padding: 20px 15px;
    display: flex;
    flex-direction: column;
    z-index: 999;
    box-shadow: 2px 0 10px rgba(0, 0, 0, .1);
}

.sidebar-logo {
    text-align: center;
    border-bottom: 1px solid rgba(255, 255, 255, .1);
}

.sidebar-logo img {
    height: 70px
}

.sidebar-logo h3 {
    color: #fff;
    font-size: 16px;
    font-weight: 800;
}

.menu-label {
    font-size: 10px;
    color: rgba(255, 255, 255, .5);
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 1px;
    margin: 20px 0 10px 14px;
}

.sidebar a {
    color: #e8f5f0;
    text-decoration: none;
    padding: 12px 14px;
    border-radius: 10px;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
    font-weight: 500;
    transition: .25s;
}

.sidebar a i {
    width: 20px;
    text-align: center;
}

.sidebar a:hover {
    background: rgba(255, 255, 255, .1);
    transform: translateX(3px);
}

.sidebar a.active {
    background: #fff;
    color: #0a6b4e;
    font-weight: 700;
    box-shadow: 0 4px 10px rgba(0, 0, 0, .15);
}

.sidebar a i {
    width: 20px;
    text-align: center;
}


/* DROPDOWN */
.sidebar-dropdown .dropdown-menu {
    display: flex;
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    transition: max-height 0.35s ease, opacity 0.25s ease;
    flex-direction: column;
    margin-left: 10px;
}

.sidebar-dropdown.open .dropdown-menu {
    max-height: 300px;
    /* cukup besar untuk isi menu */
    opacity: 1;
}

.dropdown-toggle {
    display: flex;
    justify-content: space-between;
    cursor: pointer;
}

/* ===== CONTENT ===== */
/* Update pada sidebar.php */
.content {
    background: #f5f7fa;
    margin-left: 240px;
    padding: 20px;
    /* Tambahkan baris di bawah ini */
    padding-top: calc(var(--header-height) + 20px);
    min-height: 100vh;
    overflow-y: auto;
}

.dropdown-toggle .arrow {
    transition: transform 0.3s ease;
}

.sidebar-dropdown.open .dropdown-toggle .arrow {
    transform: rotate(180deg);
}

.logo-wrap {
    display: flex;
    align-items: center;
    gap: 12px;
    justify-content: center;
    padding: 10px 0 15px;
}


.logo-text {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    line-height: 1.1;
}

.logo-text .brand {
    color: #fff;
    font-size: 15px;
    font-weight: 800;
    letter-spacing: .5px;
}

.logo-text .brand-sub {
    color: rgba(255, 255, 255, .7);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1px;
}

.menu-divider {
    height: 1px;
    background: rgba(255, 255, 255, .1);
    margin: 15px 10px;
}

.sidebar-bottom {
    margin-top: auto;
    padding-top: 15px;
}
</style>
<div class="admin-wrapper">

    <?php
    $qLogo = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='site_logo' LIMIT 1");
    $logo = mysqli_fetch_assoc($qLogo);
    $logoPath = $logo['nilai'] ?? null;
    ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <div class="sidebar">
        <div class="sidebar-logo">
            <a href="<?= BASE_URL ?>admin/dashboard.php" class="logo-wrap">
                <?php if($logoPath): ?>
                <img src="<?= BASE_URL . htmlspecialchars($logoPath) ?>" alt="Logo">
                <?php endif; ?>

                <div class="logo-text">
                    <span class="brand">UMKM</span>
                    <span class="brand-sub">WONOSUNYO</span>
                </div>
            </a>
        </div>


        <a href="<?= BASE_URL ?>admin/dashboard.php"
            class="<?= strpos($currentUrl,'dashboard.php') !== false ? 'active' : '' ?>">
            <i class="fa-solid fa-gauge"></i>
            Dashboard
        </a>


        <div class="sidebar-dropdown <?= strpos($currentUrl,'/admin/konten') !== false ? 'open' : '' ?>">
            <a href="javascript:void(0)" class="dropdown-toggle">
                <span>
                    <i class="fa-solid fa-pen-to-square"></i>
                    Edit Konten
                </span>
                <span class="arrow">▾</span>
            </a>
            <div class="dropdown-menu">
                <a href="<?= BASE_URL ?>admin/konten/home.php"
                    class="<?= strpos($currentUrl,'konten/home') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-house"></i>
                    Beranda
                </a>

                <a href="<?= BASE_URL ?>admin/konten/tentang.php"
                    class="<?= strpos($currentUrl,'konten/tentang') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-circle-info"></i>
                    Tentang Kami
                </a>

                <a href="<?= BASE_URL ?>admin/konten/reseller-page.php"
                    class="<?= strpos($currentUrl,'konten/reseller-page') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-user-plus"></i>
                    Pendaftaran
                </a>
            </div>
        </div>


        <div
            class="sidebar-dropdown <?= strpos($currentUrl,'/admin/produk') !== false && strpos($currentUrl,'tenant') === false ? 'open' : '' ?>">
            <a href="javascript:void(0)" class="dropdown-toggle">
                <span>
                    <i class="fa-solid fa-box-open"></i>
                    Produk
                </span>
                <span class="arrow">▾</span>
            </a>
            <div class="dropdown-menu">
                <a href="<?= BASE_URL ?>admin/produk/index.php"
                    class="<?= strpos($currentUrl,'produk/index') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-list"></i>
                    Semua Produk
                </a>

                <a href="<?= BASE_URL ?>admin/produk/tambah.php"
                    class="<?= strpos($currentUrl,'produk/tambah') !== false ? 'active' : '' ?>">
                    <i class="fa-solid fa-plus"></i>
                    Tambah Produk
                </a>
            </div>
        </div>


        <div class="sidebar-dropdown <?= strpos($currentUrl,'/admin/tenant') !== false ? 'open' : '' ?>">
            <a href="javascript:void(0)" class="dropdown-toggle">
                <span>
                    <i class="fa-solid fa-store"></i>
                    Tenant / UMKM
                </span>
                <span class="arrow">▾</span>
            </a>
            <div class="dropdown-menu">
                <a href="<?= BASE_URL ?>admin/tenant/index.php"
                    class="<?= ($currentFile == 'index.php' && strpos($currentUrl, '/tenant/') !== false) ? 'active' : '' ?>">
                    <i class="fa-solid fa-user-check"></i>
                    Verifikasi Tenant
                </a>

                <a href="<?= BASE_URL ?>admin/tenant/daftar_umkm.php"
                    class="<?= ($currentFile == 'daftar_umkm.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-list-check"></i>
                    Daftar UMKM
                </a>

                <a href="<?= BASE_URL ?>admin/tenant/umkm.php"
                    class="<?= ($currentFile == 'umkm.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-circle-plus"></i>
                    Tambah UMKM
                </a>
            </div>
        </div>

        <div class="sidebar-dropdown <?= strpos($currentUrl,'/admin/reseller') !== false ? 'open' : '' ?>">
            <a href="javascript:void(0)" class="dropdown-toggle">
                <span>
                    <i class="fa-solid fa-users"></i>
                    Reseller
                </span>
                <span class="arrow">▾</span>
            </a>
            <div class="dropdown-menu">
                <a href="<?= BASE_URL ?>admin/reseller/index.php"
                    class="<?= ($currentFile == 'index.php' && strpos($currentUrl, '/reseller/') !== false) ? 'active' : '' ?>">
                    <i class="fa-solid fa-user-check"></i>
                    Verifikasi Reseller
                </a>

                <a href="<?= BASE_URL ?>admin/reseller/daftar_reseller.php"
                    class="<?= ($currentFile == 'daftar_reseller.php' || $currentFile == 'kelola_produk.php') ? 'active' : '' ?>">
                    <i class="fa-solid fa-list-check"></i>
                    Daftar Reseller
                </a>
            </div>
        </div>


        <a href="<?= BASE_URL ?>admin/laporan/index.php"
            class="<?= strpos($currentUrl,'/admin/laporan') !== false ? 'active' : '' ?>">
            <i class="fa-solid fa-chart-line"></i>
            Laporan Penjualan
        </a>

        <a href="<?= BASE_URL ?>admin/kas/index.php"
            class="<?= strpos($currentUrl,'/admin/kas') !== false ? 'active' : '' ?>">
            <i class="fa-solid fa-wallet"></i>
            Kas
        </a>
        <a href="<?= BASE_URL ?>admin/ganti-password.php"
            class="<?= strpos($currentUrl,'/admin/ganti-password') !== false ? 'active' : '' ?>">
            <i class="fa-solid fa-key"></i>
            Ganti Password
        </a>

    </div>

    <script>
    // Logic Dropdown tetap sama
    document.querySelectorAll('.dropdown-toggle').forEach(toggle => {
        toggle.addEventListener('click', e => {
            e.preventDefault();
            const parent = toggle.parentElement;
            parent.classList.toggle('open');
        });
    });
    </script>