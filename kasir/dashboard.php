<?php
session_start();
include '../partials/auth.php';

if ($_SESSION['user_session']['role'] !== 'kasir') {
    header("Location: ../auth/login.php");
    exit;
}

include '../config/database.php';

date_default_timezone_set('Asia/Jakarta');

$user_id = $_SESSION['user_session']['id'];
$kasir_name = $_SESSION['user_session']['nama_lengkap'] ?? $_SESSION['user_session']['username'];
$isGrosir = ($_SESSION['jenis_penjualan'] ?? 'normal') === 'grosir';

// Handle jenis penjualan change
if (isset($_GET['jenis'])) {
    $_SESSION['jenis_penjualan'] = $_GET['jenis'] === 'grosir' ? 'grosir' : 'normal';
    $isGrosir = $_SESSION['jenis_penjualan'] === 'grosir';
    if ($_SESSION['jenis_penjualan'] === 'normal') {
        unset($_SESSION['reseller_aktif']);
    }
}

// Handle reset reseller (Semua Reseller selected)
if (isset($_GET['reset_reseller']) && $_GET['reset_reseller'] == 1) {
    unset($_SESSION['reseller_aktif']);
}

// Handle reseller change
if (isset($_GET['reseller']) && $isGrosir) {
    $reseller_id = (int)$_GET['reseller'];
    $res_query = mysqli_query($conn, "SELECT id, nama_lengkap FROM reseller WHERE id = $reseller_id AND status = 'disetujui' LIMIT 1");
    if ($res_query && mysqli_num_rows($res_query) > 0) {
        $res_data = mysqli_fetch_assoc($res_query);
        $_SESSION['reseller_aktif'] = $res_data;
    }
}

// Helper function untuk harga
function calculateHarga($p, $isGrosir) {
    $harga_final = $p['harga_jual'];
    if ($isGrosir && ($p['harga_reseller'] ?? 0)) {
        $harga_final = $p['harga_reseller'];
    }
    return $harga_final;
}

// Display harga info
function displayHargaInfo($p, $isGrosir) {
    if ($isGrosir && ($p['harga_reseller'] ?? 0)) {
        return '<small style="color: #0a6b4e; font-weight: 600; display: block; margin-bottom: 4px;">
                    <i class="fas fa-user"></i> Harga Reseller
                </small>';
    }
    return '';
}
// Ambil data - FAVORIT berdasarkan history penjualan yang sudah PAID
if ($isGrosir) {
    // Mode Grosir: Produk paling laku di kategori transaksi 'reseller' yang sudah 'paid'
    $favorit = mysqli_query($conn, "
        SELECT 
            p.*, 
            SUM(td.qty) as total_qty
        FROM produk p
        INNER JOIN transaksi_detail td ON p.id = td.produk_id
        INNER JOIN transaksi t ON td.transaksi_id = t.id
        WHERE p.is_aktif = 1 
        AND p.bisa_reseller = 1
        AND t.status = 'paid'
        AND t.tipe_pembeli = 'reseller'
        GROUP BY p.id
        ORDER BY total_qty DESC
        LIMIT 20
    ");

    // Query untuk Tab 'Semua Produk' Grosir
    if (isset($_SESSION['reseller_aktif']['id'])) {
        $reseller_id = $_SESSION['reseller_aktif']['id'];
        $produk = mysqli_query($conn, "
            SELECT p.* FROM produk p
            INNER JOIN reseller_produk rp ON p.id = rp.produk_id
            WHERE p.is_aktif = 1 AND rp.reseller_id = $reseller_id
            ORDER BY p.nama_produk ASC
        ");
    } else {
        $produk = mysqli_query($conn, "SELECT * FROM produk WHERE is_aktif = 1 AND bisa_reseller = 1 ORDER BY nama_produk ASC");
    }
} else {
    // Mode Normal: Produk paling laku di kategori transaksi 'umkm' yang sudah 'paid'
    $favorit = mysqli_query($conn, "
        SELECT 
            p.*, 
            SUM(td.qty) as total_qty
        FROM produk p
        INNER JOIN transaksi_detail td ON p.id = td.produk_id
        INNER JOIN transaksi t ON td.transaksi_id = t.id
        WHERE p.is_aktif = 1
        AND t.status = 'paid'
        AND t.tipe_pembeli = 'umkm'
        GROUP BY p.id
        ORDER BY total_qty DESC
        LIMIT 20
    ");

    // Query untuk Tab 'Semua Produk' Normal
    $produk = mysqli_query($conn, "SELECT * FROM produk WHERE is_aktif = 1 ORDER BY nama_produk ASC");
}

if ($isGrosir && isset($_SESSION['reseller_aktif']['id'])) {
    $reseller_id = $_SESSION['reseller_aktif']['id'];
    $kategoriQuery = mysqli_query($conn, "
        SELECT k.id, k.nama_kategori, COUNT(p.id) AS total_produk
        FROM kategori k
        LEFT JOIN produk p ON p.kategori_id = k.id AND p.is_aktif = 1
        LEFT JOIN reseller_produk rp ON p.id = rp.produk_id AND rp.reseller_id = $reseller_id
        WHERE rp.produk_id IS NOT NULL
        GROUP BY k.id, k.nama_kategori
        ORDER BY k.nama_kategori ASC
    ");

    $tanpaKategori = mysqli_query($conn, "
        SELECT 0 AS id, 'Tanpa Kategori' AS nama_kategori, COUNT(p.id) AS total_produk
        FROM produk p
        INNER JOIN reseller_produk rp ON p.id = rp.produk_id
        WHERE p.kategori_id IS NULL AND p.is_aktif = 1 AND rp.reseller_id = $reseller_id
    ");
} else if ($isGrosir) {
    // Default grosir mode - show all bisa_reseller = 1
    $kategoriQuery = mysqli_query($conn, "
        SELECT k.id, k.nama_kategori, COUNT(p.id) AS total_produk
        FROM kategori k
        LEFT JOIN produk p ON p.kategori_id = k.id AND p.is_aktif = 1 AND p.bisa_reseller = 1
        GROUP BY k.id, k.nama_kategori
        ORDER BY k.nama_kategori ASC
    ");

    $tanpaKategori = mysqli_query($conn, "
        SELECT 0 AS id, 'Tanpa Kategori' AS nama_kategori, COUNT(id) AS total_produk
        FROM produk
        WHERE kategori_id IS NULL AND is_aktif = 1 AND bisa_reseller = 1
    ");
} else {
    $kategoriQuery = mysqli_query($conn, "
        SELECT k.id, k.nama_kategori, COUNT(p.id) AS total_produk
        FROM kategori k
        LEFT JOIN produk p ON p.kategori_id = k.id AND p.is_aktif = 1
        GROUP BY k.id, k.nama_kategori
        ORDER BY k.nama_kategori ASC
    ");

    $tanpaKategori = mysqli_query($conn, "
        SELECT 0 AS id, 'Tanpa Kategori' AS nama_kategori, COUNT(id) AS total_produk
        FROM produk
        WHERE kategori_id IS NULL AND is_aktif = 1
    ");
}

$selected_kategori = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;

// Ambil data reseller untuk dropdown
$reseller = mysqli_query($conn, "
    SELECT id, nama_lengkap FROM reseller
    WHERE status = 'disetujui'
    ORDER BY nama_lengkap ASC
");

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir - Wonosunyo</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        background: #f5f7fa;
        height: 100vh;
        overflow: hidden;
        /* Mencegah scroll pada level body */
    }

    .dashboard {
        display: flex;
        flex-direction: column;
        height: 100vh;
        /* Pastikan tinggi dashboard penuh layar */
    }

    /* Membuat Header tetap di atas */
    .dashboard-header {
        background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
        color: white;
        padding: 15px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        flex-shrink: 0;
        /* Mencegah header gepeng */
        z-index: 100;
    }

    .header-left h2 {
        font-size: 24px;
        margin: 0;
    }

    .header-left small {
        display: block;
        opacity: 0.9;
        font-size: 12px;
    }

    .header-right {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    .dropdown-wrapper {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    /* Container Box Dropdown */
    .dropdown-group {
        background: rgba(255, 255, 255, 0.15);
        padding: 8px 12px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        transition: all 0.2s ease-in-out;
        cursor: pointer;
    }

    .dropdown-group:hover {
        background: rgba(255, 255, 255, 0.25);
    }

    /* Styling Select Element */
    .dropdown-group select {
        background: transparent;
        color: white;
        border: none;
        font-size: 14px;
        font-weight: 700;
        cursor: pointer;
        outline: none;
        appearance: none;
        /* Hilangkan arrow default */
        -webkit-appearance: none;
        padding-right: 15px;
        /* Tambahkan icon arrow custom via SVG */
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='white' width='18px' height='18px'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right center;
    }

    /* Styling Options (Daftar Pilihan) */
    .dropdown-group select option {
        background-color: #0a6b4e;
        /* Latar belakang putih agar bersih */
        color: #f0f0f0;
        /* Tulisan gelap agar terbaca jelas */
        padding: 15px;
        /* Memberi ruang (hanya bekerja di beberapa browser) */
        font-weight: 500;
    }

    /* Jika ingin tetap pakai tema gelap pada option */
    .dropdown-group select option:hover {
        background-color: #085a3e;
        /* Warna hijau Wonosunyo */
    }

    .dropdown-group i {
        font-size: 14px;
    }

    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }

    .btn-back {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .btn-back:hover {
        background: rgba(255, 255, 255, 0.3);
    }


    /* TAB NAVIGATION */
    .tab-navigation {
        display: flex;
        gap: 0;
        border-bottom: 2px solid #e0e0e0;
        background: white;
        padding: 0 30px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        flex-shrink: 0;
        /* Mencegah nav gepeng */
        position: sticky;
        top: 0;
        z-index: 90;
    }

    /* Area Konten yang bisa di-scroll */
    .dashboard-content {
        flex: 1;
        /* Mengambil sisa ruang yang ada */
        overflow-y: auto;
        /* Aktifkan scroll hanya di area ini */
        padding: 0;
        /* Padding akan diatur di dalam tab-content */
        background: #f5f7fa;
    }

    /* Tambahkan padding pada tab-content agar tidak nempel ke pinggir area scroll */
    .tab-content {
        display: none;
        padding: 25px 30px 100px 30px;
        /* Padding bawah ekstra agar produk terakhir tidak tertutup */
        animation: fadeIn 0.3s ease;
    }

    .tab-content.active {
        display: block;
    }

    /* Opsional: Membuat barisan kotak kategori tetap diam saat list produk di bawahnya di scroll */
    .kategori-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
        position: sticky;
        top: 0;
        background: #f5f7fa;
        /* Harus sama dengan background dashboard */
        padding: 10px 0;
        z-index: 10;
        border-bottom: 1px solid #ddd;
    }

    .tab-button {
        flex: 1;
        max-width: 150px;
        padding: 16px 20px;
        background: none;
        border: none;
        font-size: 15px;
        font-weight: 600;
        color: #666;
        cursor: pointer;
        border-bottom: 3px solid transparent;
        transition: all 0.3s;
        white-space: nowrap;
    }

    .tab-button:hover {
        color: #0a6b4e;
    }

    .tab-button.active {
        color: #0a6b4e;
        border-bottom-color: #0a6b4e;
    }

    /* TAB CONTENT */
    .tab-content {
        display: none;
        padding: 30px;
        animation: fadeIn 0.3s ease;
        flex: 1;
        overflow-y: auto;
    }

    .tab-content.active {
        display: block;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    /* SEARCH */
    .search-section {
        margin-bottom: 30px;
    }

    .search-input {
        width: 100%;
        max-width: 400px;
        padding: 12px 16px;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        font-size: 14px;
        transition: all 0.3s;
    }

    .search-input:focus {
        outline: none;
        border-color: #0a6b4e;
        box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
    }

    /* PRODUK GRID */
    .produk-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 20px;
    }

    .produk-card {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        transition: all 0.3s;
        cursor: pointer;
        display: flex;
        flex-direction: column;
    }

    .produk-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
    }

    .produk-image {
        width: 100%;
        height: 180px;
        background: linear-gradient(135deg, #f5f7fa 0%, #e8f0ea 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 48px;
        color: #d0d0d0;
        overflow: hidden;
    }

    .produk-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .produk-info {
        padding: 16px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .produk-nama {
        font-size: 14px;
        font-weight: 600;
        color: #1a1a1a;
        margin-bottom: 8px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .produk-stok {
        font-size: 12px;
        color: #999;
        margin-bottom: 5px;
    }

    .produk-stok.warning {
        color: #ff9800;
        font-weight: 600;
    }

    .produk-stok.danger {
        color: #ff4757;
        font-weight: 600;
    }

    .produk-harga {
        font-size: 18px;
        font-weight: 700;
        color: #0a6b4e;
        margin-top: auto;
        margin-bottom: 12px;
    }

    .produk-action {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
    }

    .btn-small {
        padding: 8px 12px;
        border: none;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }

    .btn-add {
        background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
        color: white;
    }

    .btn-add:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(10, 107, 78, 0.2);
    }

    .btn-detail {
        background: #f0f0f0;
        color: #666;
        border: 1px solid #e0e0e0;
    }

    .btn-detail:hover {
        background: #e8e8e8;
    }

    /* KATEGORI GRID */
    .kategori-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: 15px;
        margin-bottom: 30px;
    }

    .kategori-card {
        background: white;
        padding: 20px;
        text-align: center;
        border-radius: 10px;
        cursor: pointer;
        border: 2px solid #e0e0e0;
        transition: all 0.3s;
        font-weight: 600;
        color: #333;
        font-size: 14px;
    }

    .kategori-card:hover,
    .kategori-card.active {
        background: #0a6b4e;
        color: white;
        border-color: #0a6b4e;
    }

    /* CUSTOM TAB */
    .custom-form {
        background: white;
        padding: 30px;
        border-radius: 12px;
        max-width: 500px;
        margin: 0 auto;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #666;
        margin-bottom: 8px;
        text-transform: uppercase;
    }

    .form-group input {
        width: 100%;
        padding: 12px;
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        font-size: 14px;
        font-family: inherit;
        transition: all 0.3s;
    }

    .form-group input:focus {
        outline: none;
        border-color: #0a6b4e;
        box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
    }

    .form-group button {
        width: 100%;
        padding: 12px;
        background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }

    .form-group button:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(10, 107, 78, 0.3);
    }

    /* EMPTY STATE */
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #999;
        grid-column: 1 / -1;
    }

    .empty-state i {
        font-size: 64px;
        color: #ddd;
        margin-bottom: 20px;
    }

    /* MODAL */
    .modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        z-index: 1000;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(4px);
    }

    .modal-overlay.show {
        display: flex;
        animation: fadeIn 0.2s ease;
    }

    .modal {
        background: white;
        border-radius: 16px;
        padding: 0;
        max-width: 420px;
        width: 90%;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        animation: slideUp 0.3s ease;
        overflow: hidden;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .modal-header {
        background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
        color: white;
        padding: 20px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-header h2 {
        font-size: 18px;
        margin: 0;
        font-weight: 600;
    }

    .modal-close-btn {
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        font-size: 20px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s;
    }

    .modal-close-btn:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: rotate(90deg);
    }

    .modal-body {
        padding: 24px;
    }

    .modal-product-info {
        text-align: center;
        margin-bottom: 24px;
        padding-bottom: 20px;
        border-bottom: 2px solid #f0f0f0;
    }

    .modal-product-name {
        font-size: 20px;
        font-weight: 700;
        color: #1a1a1a;
        margin: 0 0 12px 0;
    }

    .modal-product-price {
        font-size: 28px;
        font-weight: 800;
        color: #0a6b4e;
        margin-bottom: 8px;
    }

    .modal-product-stock {
        font-size: 13px;
        color: #666;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .modal-form-group {
        margin-bottom: 24px;
    }

    .modal-form-label {
        display: block;
        font-size: 14px;
        font-weight: 600;
        color: #333;
        margin-bottom: 10px;
    }

    .modal-qty-control {
        display: flex;
        align-items: center;
        gap: 16px;
        justify-content: center;
    }

    .modal-qty-btn {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        border: 2px solid #0a6b4e;
        background: white;
        color: #0a6b4e;
        font-size: 24px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-qty-btn:hover:not(:disabled) {
        background: #0a6b4e;
        color: white;
        transform: scale(1.1);
    }

    .modal-qty-btn:disabled {
        opacity: 0.3;
        cursor: not-allowed;
    }

    .modal-qty-input {
        width: 80px;
        height: 56px;
        text-align: center;
        font-size: 24px;
        font-weight: 700;
        border: 2px solid #e0e0e0;
        border-radius: 12px;
        transition: all 0.3s;
    }

    .modal-qty-input:focus {
        outline: none;
        border-color: #0a6b4e;
        box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
    }

    .modal-error {
        color: #ff4757;
        font-size: 13px;
        font-weight: 600;
        margin-top: 8px;
        text-align: center;
        min-height: 20px;
    }

    .modal-actions {
        display: flex;
        gap: 12px;
        margin-top: 24px;
    }

    .modal-btn {
        flex: 1;
        padding: 16px;
        border: none;
        border-radius: 12px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .modal-btn-primary {
        background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
        color: white;
    }

    .modal-btn-primary:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(10, 107, 78, 0.3);
    }

    .modal-btn-primary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .modal-btn-secondary {
        background: #f0f0f0;
        color: #666;
    }

    .modal-btn-secondary:hover {
        background: #e0e0e0;
    }

    .btn-primary {
        background: linear-gradient(135deg, #0a6b4e 0%, #085a3e 100%);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(10, 107, 78, 0.3);
    }

    .btn-secondary {
        background: #f0f0f0;
        color: #666;
    }

    .btn-secondary:hover {
        background: #e8e8e8;
    }

    /* RESPONSIVE */
    @media (max-width: 768px) {
        .produk-grid {
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 12px;
        }

        .dashboard-header {
            flex-direction: column;
            text-align: center;
            gap: 15px;
        }

        .header-right {
            justify-content: center;
            width: 100%;
        }

        .tab-navigation {
            padding: 0 15px;
            overflow-x: auto;
        }

        .tab-button {
            max-width: none;
        }

        .tab-content {
            padding: 20px;
        }
    }

    .cart-button {
        position: relative;
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.3);
        padding: 10px 20px;
        border-radius: 8px;
        font-size: 18px;
        cursor: pointer;
        transition: all 0.3s;
    }

    .cart-button:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: translateY(-2px);
    }

    .cart-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background: #ff4757;
        color: white;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 700;
        border: 2px solid #0a6b4e;
    }

    /* Badge Harga Reseller agar konsisten */
    .reseller-badge {
        color: #0a6b4e;
        font-weight: 700;
        font-size: 10px;
        display: inline-block;
        margin-bottom: 8px;
        background: #e8f5e9;
        padding: 3px 8px;
        border-radius: 6px;
        text-transform: uppercase;
        border: 1px solid #c8e6c9;
    }

    /* Penegasan warna stok */
    .produk-stok.warning {
        color: #ff9800 !important;
        font-weight: 700;
    }

    .produk-stok.danger {
        color: #ff4757 !important;
        font-weight: 700;
    }
    </style>
</head>

<body>
    <div class="dashboard">
        <!-- HEADER -->
        <div class="dashboard-header">
            <div class="header-left">
                <div>
                    <h2><i class="fas fa-leaf"></i> Dashboard Kasir</h2>
                    <small><?= htmlspecialchars($kasir_name) ?> | <?= date('l, d F Y') ?></small>
                </div>
            </div>
            <div class="header-right">
                <div class="dropdown-wrapper">
                    <div class="dropdown-group">
                        <i class="fas fa-tag"></i>
                        <select id="jenisSelect" onchange="changeJenis()">
                            <option value="normal"
                                <?= ($_SESSION['jenis_penjualan'] ?? 'normal') === 'normal' ? 'selected' : '' ?>>Normal
                            </option>
                            <option value="grosir"
                                <?= ($_SESSION['jenis_penjualan'] ?? 'normal') === 'grosir' ? 'selected' : '' ?>>Grosir
                            </option>
                        </select>
                    </div>

                    <?php if ($isGrosir): ?>
                    <div class="dropdown-group">
                        <i class="fas fa-user"></i>
                        <select id="resellerSelect" onchange="changeReseller()">
                            <option value="" <?= !isset($_SESSION['reseller_aktif']['id']) ? 'selected' : '' ?>>
                                Semua Reseller
                            </option>
                            <?php 
                            $reseller2 = mysqli_query($conn, "
                                SELECT id, nama_lengkap FROM reseller
                                WHERE status = 'disetujui'
                                ORDER BY nama_lengkap ASC
                            ");
                            while ($r = mysqli_fetch_assoc($reseller2)): 
                                $isSelected = ($_SESSION['reseller_aktif']['id'] ?? null) == $r['id'];
                            ?>
                            <option value="<?= $r['id'] ?>" <?= $isSelected ? 'selected' : '' ?>>
                                <?= htmlspecialchars($r['nama_lengkap']) ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>

                <button class="cart-button" onclick="goToCart()" id="cartButton">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-badge" id="cartBadge">0</span>
                </button>

                <a href="opening.php" class="btn btn-back">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <!-- TAB NAVIGATION -->
        <div class="tab-navigation">
            <button class="tab-button active" onclick="switchTab(event, 'favorit')">
                <i class="fas fa-star"></i> Favorit
            </button>
            <button class="tab-button" onclick="switchTab(event, 'kategori')">
                <i class="fas fa-th"></i> Kategori
            </button>
            <button class="tab-button" onclick="switchTab(event, 'produk')">
                <i class="fas fa-box"></i> Semua Produk
            </button>
            <button class="tab-button" onclick="switchTab(event, 'custom')">
                <i class="fas fa-plus-circle"></i> Custom
            </button>
        </div>

        <!-- CONTENT -->
        <div class="dashboard-content">
            <!-- TAB FAVORIT -->
            <div id="favorit" class="tab-content active">
                <div class="search-section">
                    <input type="text" class="search-input" id="searchFavorit" placeholder="Cari favorit...">
                </div>
                <div class="produk-grid" id="produkFavorit">
                    <?php
                    if (mysqli_num_rows($favorit) > 0) {
                        while ($p = mysqli_fetch_assoc($favorit)) {
                            $harga_final = calculateHarga($p, $isGrosir);
                            $img = !empty($p['foto']) ? '../assets/img/' . $p['foto'] : null;
                            $stok_status = $p['stok'] > 0 ? 
                                ($p['stok'] <= 5 ? 'Stok: ' . $p['stok'] . ' (Menipis)' : 'Stok: ' . $p['stok']) : 
                                'STOK HABIS';
                            $stok_class = $p['stok'] <= 0 ? 'danger' : ($p['stok'] <= 5 ? 'warning' : '');
                    ?>
                    <div class="produk-card" data-nama="<?= strtolower($p['nama_produk']) ?>" data-id="<?= $p['id'] ?>"
                        onclick="openAddModal(<?= $p['id'] ?>, '<?= addslashes($p['nama_produk']) ?>', <?= $harga_final ?>, <?= $p['stok'] ?>)"
                        style="cursor: pointer;">
                        <div class="produk-image">
                            <?php if ($img && file_exists($img)): ?>
                            <img src="<?= $img ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
                            <?php else: ?>
                            <i class="fas fa-image"></i>
                            <?php endif; ?>
                        </div>
                        <div class="produk-info">
                            <div class="produk-nama"><?= htmlspecialchars($p['nama_produk']) ?></div>

                            <?php if ($isGrosir && ($p['harga_reseller'] ?? 0) > 0): ?>
                            <div class="reseller-badge">
                                <i class="fas fa-tag"></i> Harga Reseller
                            </div>
                            <?php endif; ?>

                            <div class="produk-stok <?= $stok_class ?>" style="margin-bottom: 4px;">
                                <i class="fas fa-box"></i> <?= $stok_status ?>
                            </div>

                            <div class="produk-harga" style="margin-top: 0;">
                                Rp <?= number_format($harga_final, 0, ',', '.') ?>
                            </div>
                        </div>
                    </div>
                    <?php
                        }
                    } else {
                    ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Tidak ada produk favorit</p>
                    </div>
                    <?php } ?>
                </div>
            </div>

            <!-- TAB KATEGORI -->
            <div id="kategori" class="tab-content">
                <div class="kategori-grid" id="kategoriGrid">
                    <?php
                    $tk = mysqli_fetch_assoc($tanpaKategori);
                    $isDefaultKategori = ($selected_kategori === 0);
                    ?>
                    <div class="kategori-card <?= $isDefaultKategori ? 'active' : '' ?>" data-kategori-id="0"
                        onclick="selectKategori(0, this, 'Tanpa Kategori')">
                        <i class="fas fa-tag"></i><br>
                        <?= $tk['nama_kategori'] ?>
                    </div>
                    <?php
                    while($k = mysqli_fetch_assoc($kategoriQuery)) {
                        $isKategoriSelected = ($selected_kategori === (int)$k['id']);
                    ?>
                    <div class="kategori-card <?= $isKategoriSelected ? 'active' : '' ?>"
                        data-kategori-id="<?= $k['id'] ?>"
                        onclick="selectKategori(<?= $k['id'] ?>, this, '<?= addslashes($k['nama_kategori']) ?>')">
                        <i class="fas fa-th"></i><br>
                        <?= htmlspecialchars($k['nama_kategori']) ?>
                    </div>
                    <?php } ?>
                </div>
                <div class="search-section">
                    <input type="text" class="search-input" id="searchKategori"
                        placeholder="Cari produk dalam kategori...">
                </div>
                <div class="produk-grid" id="produkKategori"></div>
            </div>

            <!-- TAB SEMUA PRODUK -->
            <div id="produk" class="tab-content">
                <div class="search-section">
                    <input type="text" class="search-input" id="searchProduk" placeholder="Cari produk...">
                </div>
                <div class="produk-grid" id="produkAll">
                    <?php
                    if (mysqli_num_rows($produk) > 0) {
                        while ($p = mysqli_fetch_assoc($produk)) {
                            $harga_final = calculateHarga($p, $isGrosir);
                            $img = !empty($p['foto']) ? '../assets/img/' . $p['foto'] : null;
                            $stok_status = $p['stok'] > 0 ? 
                                ($p['stok'] <= 5 ? 'Stok: ' . $p['stok'] . ' (Menipis)' : 'Stok: ' . $p['stok']) : 
                                'STOK HABIS';
                            $stok_class = $p['stok'] <= 0 ? 'danger' : ($p['stok'] <= 5 ? 'warning' : '');
                    ?>
                    <div class="produk-card" data-nama="<?= strtolower($p['nama_produk']) ?>" data-id="<?= $p['id'] ?>"
                        onclick="openAddModal(<?= $p['id'] ?>, '<?= addslashes($p['nama_produk']) ?>', <?= $harga_final ?>, <?= $p['stok'] ?>)"
                        style="cursor: pointer;">
                        <div class="produk-image">
                            <?php if ($img && file_exists($img)): ?>
                            <img src="<?= $img ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
                            <?php else: ?>
                            <i class="fas fa-image"></i>
                            <?php endif; ?>
                        </div>
                        <div class="produk-info">
                            <div class="produk-nama"><?= htmlspecialchars($p['nama_produk']) ?></div>

                            <?php if ($isGrosir && ($p['harga_reseller'] ?? 0) > 0): ?>
                            <div class="reseller-badge">
                                <i class="fas fa-tag"></i> Harga Reseller
                            </div>
                            <?php endif; ?>

                            <div class="produk-stok <?= $stok_class ?>" style="margin-bottom: 4px;">
                                <i class="fas fa-box"></i> <?= $stok_status ?>
                            </div>

                            <div class="produk-harga" style="margin-top: 0;">
                                Rp <?= number_format($harga_final, 0, ',', '.') ?>
                            </div>
                        </div>
                    </div>
                    <?php
                        }
                    } else {
                    ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Tidak ada produk yang tersedia</p>
                    </div>
                    <?php } ?>
                </div>
            </div>

            <!-- TAB CUSTOM -->
            <div id="custom" class="tab-content">
                <div class="custom-form">
                    <h3 style="text-align: center; margin-bottom: 30px; color: #333;">
                        <i class="fas fa-plus-circle"></i> Tambah Item Custom
                    </h3>
                    <div class="form-group">
                        <label>Nama Item</label>
                        <input type="text" id="customNama" placeholder="Contoh: Servis, Konsultasi, dll..."
                            maxlength="100">
                    </div>
                    <div class="form-group">
                        <label>Harga (Rp)</label>
                        <input type="number" id="customHarga" placeholder="Masukkan harga..." min="0" max="999999999">
                    </div>
                    <div class="form-group">
                        <label>Jumlah</label>
                        <input type="number" id="customQty" placeholder="Jumlah item" min="1" value="1" max="999">
                    </div>
                    <div class="form-group">
                        <button onclick="tambahCustom()" style="margin-bottom: 15px;">
                            <i class="fas fa-plus"></i> Tambah ke Keranjang
                        </button>
                        <button onclick="clearCustomForm()" style="background: #f0f0f0; color: #666;">
                            <i class="fas fa-times"></i> Bersihkan
                        </button>
                    </div>
                    <div
                        style="margin-top: 20px; padding: 15px; background: #f5f7fa; border-radius: 8px; font-size: 13px; color: #666;">
                        <i class="fas fa-info-circle"></i> Gunakan untuk item yang tidak ada di daftar produk
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL ADD TO CART -->
    <!-- MODAL ADD TO CART -->
    <div class="modal-overlay" id="addToCartModal">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-cart-plus"></i> Tambah ke Keranjang</h2>
                <button class="modal-close-btn" onclick="closeAddModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="modal-product-info">
                    <h3 class="modal-product-name" id="addModalTitle"></h3>
                    <div class="modal-product-price" id="addModalPrice"></div>
                    <div class="modal-product-stock">
                        <i class="fas fa-box"></i>
                        <span id="addModalStock"></span>
                    </div>
                </div>

                <div class="modal-form-group">
                    <label class="modal-form-label">Jumlah (qty)</label>
                    <div class="modal-qty-control">
                        <button class="modal-qty-btn" id="btnMinus" onclick="changeQty(-1)">
                            <i class="fas fa-minus"></i>
                        </button>
                        <input type="number" class="modal-qty-input" id="addModalQty" min="1" value="1"
                            oninput="validateQtyInput()">
                        <button class="modal-qty-btn" id="btnPlus" onclick="changeQty(1)">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <div class="modal-error" id="addModalError"></div>
                </div>

                <div class="modal-actions">
                    <button class="modal-btn modal-btn-primary" id="addModalSimpan" onclick="simpanKeCart()">
                        <i class="fas fa-check"></i> Tambahkan
                    </button>
                    <button class="modal-btn modal-btn-secondary" onclick="closeAddModal()">
                        <i class="fas fa-times"></i> Batal
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL DETAIL -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal">
            <div class="modal-header">
                <h2 id="modalTitle">Detail Produk</h2>
            </div>
            <div id="modalContent"></div>
        </div>
    </div>

    <script>
    // AMANKAN JSON.parse
    var cart = [];
    try {
        const savedCart = localStorage.getItem('pos_cart');
        cart = savedCart ? JSON.parse(savedCart) : [];
    } catch (e) {
        console.warn('Cart rusak, reset ulang');
        localStorage.removeItem('pos_cart');
        cart = [];
    }

    // VAR → supaya aman dipanggil dari onclick HTML
    var selectedKategoriId = 0;
    var currentProductData = null;

    /* =============================
       INIT
    ============================= */
    document.addEventListener('DOMContentLoaded', function() {
        const kategoriDefault = document.querySelector('[data-kategori-id="0"]');
        if (kategoriDefault) {
            selectKategori(0, kategoriDefault, 'Tanpa Kategori');
        }
        updateCartBadge();
    });

    /* =============================
       CART
    ============================= */
    function updateCartBadge() {
        const badge = document.getElementById('cartBadge');
        const total = cart.reduce((s, i) => s + i.qty, 0);
        badge.textContent = total;
        badge.style.display = total > 0 ? 'flex' : 'none';
    }

    function goToCart() {
        if (!cart.length) {
            Swal.fire({
                icon: 'info',
                title: 'Keranjang kosong',
                text: 'Tambahkan produk terlebih dahulu',
                confirmButtonColor: '#0a6b4e'
            });
            return;
        }
        window.location.href = 'nota.php';
    }

    /* =============================
       HEADER ACTION
    ============================= */
    /* =============================
       HEADER ACTION
    ============================= */

    function changeJenis() {
        const jenis = document.getElementById('jenisSelect').value;

        if (cart.length > 0) {
            Swal.fire({
                title: 'Ganti Jenis Penjualan?',
                text: 'Keranjang akan dikosongkan',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, lanjutkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#0a6b4e'
            }).then(res => {
                if (res.isConfirmed) {
                    localStorage.removeItem('pos_cart');
                    location.href = 'dashboard.php?jenis=' + jenis;
                }
            });
            return;
        }

        location.href = 'dashboard.php?jenis=' + jenis;
    }

    function changeReseller() {
        const reseller = document.getElementById('resellerSelect').value;
        // Langsung redirect tanpa hapus keranjang
        location.href = reseller ?
            'dashboard.php?reseller=' + reseller :
            'dashboard.php?reset_reseller=1';
    }



    function redirectReseller() {
        const val = document.getElementById('resellerSelect').value;
        location.href = val ?
            'dashboard.php?reseller=' + val :
            'dashboard.php?reset_reseller=1';
    }


    /* =============================
       TAB
    ============================= */
    function switchTab(e, tab) {
        e.preventDefault();

        document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-button').forEach(b => b.classList.remove('active'));

        document.getElementById(tab).classList.add('active');
        e.currentTarget.classList.add('active');

        if (tab === 'kategori' && selectedKategoriId === 0) {
            const def = document.querySelector('[data-kategori-id="0"]');
            if (def) selectKategori(0, def, 'Tanpa Kategori');
        }
    }

    /* =============================
       SEARCH
    ============================= */
    function filterCards(gridId, keyword) {
        const k = keyword.toLowerCase();
        document.querySelectorAll(`#${gridId} .produk-card`).forEach(card => {
            card.style.display = card.dataset.nama.includes(k) ? 'block' : 'none';
        });
    }

    ['Favorit', 'Kategori', 'Produk'].forEach(t => {
        const el = document.getElementById('search' + t);
        if (el) el.addEventListener('input', e => filterCards('produk' + t, e.target.value));
    });

    /* =============================
       KATEGORI
    ============================= */
    function selectKategori(id, el, nama) {
        selectedKategoriId = id;

        document.querySelectorAll('.kategori-card').forEach(k => k.classList.remove('active'));
        el.classList.add('active');

        const fd = new FormData();
        fd.append('kategori_id', id);

        fetch('ajax/get_produk_kategori.php', {
                method: 'POST',
                body: fd
            })
            .then(r => r.text())
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    renderProdukKategori(data);
                } catch {
                    console.error('JSON ERROR:', text);
                }
            });
    }


    function renderProdukKategori(data) {
        const grid = document.getElementById('produkKategori');
        if (!data || !data.length) {
            grid.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><p>Tidak ada produk</p></div>';
            return;
        }

        grid.innerHTML = data.map(p => {
            const img = p.foto ? `../assets/img/${p.foto}` : null;

            // Logika Status Stok
            let stokTeks = '';
            let stokClass = '';
            if (p.stok <= 0) {
                stokTeks = 'STOK HABIS';
                stokClass = 'danger';
            } else if (p.stok <= 5) {
                stokTeks = `Stok: ${p.stok} (Menipis)`;
                stokClass = 'warning';
            } else {
                stokTeks = `Stok: ${p.stok}`;
                stokClass = '';
            }

            // Render Badge hanya jika perlu (Mencegah spasi hantu)
            const badgeHTML = p.pakai_harga_reseller ?
                `<div class="reseller-badge"><i class="fas fa-tag"></i> Harga Reseller</div>` :
                '';

            return `
        <div class="produk-card" data-nama="${p.nama_produk.toLowerCase()}" 
             onclick="openAddModal(${p.id}, '${p.nama_produk.replace(/'/g,"\\'")}', ${p.harga_aktif}, ${p.stok})">
            <div class="produk-image">
                ${img ? `<img src="${img}" alt="${p.nama_produk}">` : '<i class="fas fa-image"></i>'}
            </div>
            <div class="produk-info">
                <div class="produk-nama">${p.nama_produk}</div>
                
                ${badgeHTML}

                <div class="produk-stok ${stokClass}">
                    <i class="fas fa-box"></i> ${stokTeks}
                </div>
                <div class="produk-harga">
                    Rp ${new Intl.NumberFormat('id-ID').format(p.harga_aktif)}
                </div>
            </div>
        </div>`;
        }).join('');
    }


    /* =============================
       MODAL
    ============================= */
    function openAddModal(id, nama, harga, stok) {

        // ❌ STOP jika stok habis
        if (stok <= 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Stok Habis',
                text: 'Produk ini tidak tersedia',
                confirmButtonColor: '#0a6b4e'
            });
            return;
        }

        currentProductData = {
            id,
            nama,
            harga,
            stok
        };

        document.getElementById('addModalTitle').textContent = nama;
        document.getElementById('addModalPrice').textContent =
            'Rp ' + harga.toLocaleString('id-ID');
        document.getElementById('addModalStock').textContent = stok;

        document.getElementById('addModalQty').value = 1;
        document.getElementById('addModalError').textContent = '';

        document.getElementById('addToCartModal').classList.add('show');
    }



    function closeAddModal() {
        const modal = document.getElementById('addToCartModal');
        modal.classList.remove('show');

        // reset state
        currentProductData = null;
        document.getElementById('addModalQty').value = 1;
        document.getElementById('addModalError').textContent = '';
    }



    function simpanKeCart() {
        if (!currentProductData) return;

        const qtyInput = document.getElementById('addModalQty');
        const qty = parseInt(qtyInput.value);

        // Validasi input
        if (isNaN(qty) || qty <= 0) {
            document.getElementById('addModalError').textContent = 'Jumlah tidak valid';
            return;
        }

        if (qty > currentProductData.stok) {
            document.getElementById('addModalError').textContent = 'Jumlah melebihi stok';
            return;
        }

        // Persiapkan data item
        const itemData = {
            id: currentProductData.id,
            nama: currentProductData.nama,
            harga: currentProductData.harga,
            qty: qty,
            jenis: '<?= $isGrosir ? "grosir" : "normal" ?>'
        };

        // Tambahkan info reseller jika mode grosir
        <?php if ($isGrosir && isset($_SESSION['reseller_aktif']['id'])): ?>
        itemData.reseller_id = <?= $_SESSION['reseller_aktif']['id'] ?>;
        itemData.reseller_nama = '<?= addslashes($_SESSION['reseller_aktif']['nama_lengkap']) ?>';
        <?php endif; ?>

        // Cek apakah produk sudah ada di cart
        const index = cart.findIndex(i => i.id === currentProductData.id);
        if (index !== -1) {
            cart[index].qty += qty;
        } else {
            cart.push(itemData);
        }

        // Simpan ke LocalStorage & Update UI
        localStorage.setItem('pos_cart', JSON.stringify(cart));
        updateCartBadge();

        // PENTING: Tutup modal terlebih dahulu sebelum memunculkan Alert
        closeAddModal();

        // Notifikasi sukses
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: 'Produk ditambahkan ke keranjang',
            timer: 1200,
            showConfirmButton: false
        });
    }



    function changeQty(val) {
        const input = document.getElementById('addModalQty');
        let qty = parseInt(input.value) || 1;
        qty += val;
        if (qty < 1) qty = 1;
        input.value = qty;
    }

    function validateQtyInput() {
        const input = document.getElementById('addModalQty');
        if (input.value < 1) input.value = 1;
    }


    /* =============================
       CUSTOM ITEM
    ============================= */
    function tambahCustom() {
        const nama = document.getElementById('customNama').value.trim();
        const harga = parseInt(document.getElementById('customHarga').value);
        const qty = parseInt(document.getElementById('customQty').value) || 1;

        if (!nama || isNaN(harga) || harga <= 0) {
            Swal.fire('Error', 'Data custom tidak valid', 'error');
            return;
        }

        const item = {
            id: 'custom_' + Date.now(),
            nama,
            harga,
            qty,
            is_custom: true,
            jenis: '<?= $isGrosir ? "grosir" : "normal" ?>'
        };

        cart.push(item);
        localStorage.setItem('pos_cart', JSON.stringify(cart));
        updateCartBadge();

        // Hapus baris renderNota(); jika tidak ada fungsinya
        clearCustomForm();

        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: 'Item custom ditambahkan',
            timer: 1200,
            showConfirmButton: false
        });
    }


    function clearCustomForm() {
        document.getElementById('customNama').value = '';
        document.getElementById('customHarga').value = '';
        document.getElementById('customQty').value = 1;
    }
    </script>

</body>

</html>