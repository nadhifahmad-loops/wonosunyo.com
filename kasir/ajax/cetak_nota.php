<?php
session_start();
include __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_session'])) {
    die("Unauthorized access.");
}

$id = intval($_GET['id'] ?? 0);

// 1. Ambil data transaksi lengkap
$qTransaksi = mysqli_query($conn, "
    SELECT t.*, p.nama as nama_pelanggan, r.nama_lengkap as nama_reseller
    FROM transaksi t 
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id 
    LEFT JOIN reseller r ON t.reseller_id = r.id 
    WHERE t.id = $id
");

$t = mysqli_fetch_assoc($qTransaksi);

if (!$t) {
    die("Transaksi tidak ditemukan.");
}

// Untuk menampilkan nama kasir, kita gunakan session saja karena kasir yang mencetak adalah kasir yang sedang login
$nama_kasir = $_SESSION['user_session']['nama_lengkap'] ?? 'Kasir';

// 2. Ambil item belanja
$qItems = mysqli_query($conn, "
    SELECT td.*, p.nama_produk 
    FROM transaksi_detail td 
    JOIN produk p ON td.produk_id = p.id 
    WHERE td.transaksi_id = $id
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Nota - <?= $t['no_nota'] ?></title>
    <style>
    @page {
        size: 80mm 200mm;
        margin: 0;
    }

    body {
        font-family: 'Courier New', Courier, monospace;
        width: 70mm;
        margin: 0 auto;
        padding: 5mm;
        font-size: 12px;
        color: #000;
    }

    .header {
        text-align: center;
        margin-bottom: 10px;
    }

    .header h2 {
        margin: 0;
        font-size: 16px;
    }

    .header p {
        margin: 2px 0;
        font-size: 10px;
    }

    .info {
        margin-bottom: 10px;
        border-bottom: 1px dashed #000;
        padding-bottom: 5px;
    }

    .info table {
        width: 100%;
        font-size: 11px;
    }

    .items {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
    }

    .items th {
        border-bottom: 1px dashed #000;
        text-align: left;
        padding: 5px 0;
    }

    .items td {
        padding: 5px 0;
        vertical-align: top;
    }

    .total-section {
        border-top: 1px dashed #000;
        padding-top: 5px;
    }

    .total-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 3px;
    }

    .total-row.bold {
        font-weight: bold;
        font-size: 13px;
    }

    .footer {
        text-align: center;
        margin-top: 15px;
        font-size: 10px;
    }

    @media print {
        .no-print {
            display: none;
        }
    }
    </style>
</head>

<body>

    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; cursor: pointer;">Klik Cetak</button>
        <button onclick="window.close()" style="padding: 10px 20px; cursor: pointer;">Tutup</button>
    </div>

    <div class="header">
        <h2>UMKM WONOSUNYO</h2>
        <p>Desa Wonosunyo, Kec. Gempol, Pasuruan</p>
        <p>Telp: 08XXXXXXXXXX</p>
    </div>

    <div class="info">
        <table>
            <tr>
                <td>Nota</td>
                <td>: <?= $t['no_nota'] ?></td>
            </tr>
            <tr>
                <td>Tgl</td>
                <td>: <?= date('d/m/Y H:i', strtotime($t['tanggal'])) ?></td>
            </tr>
            <tr>
                <td>Kasir</td>
                <td>: <?= $t['nama_kasir'] ?? 'Sistem' ?></td>
            </tr>
            <tr>
                <td>Cust</td>
                <td>: <?= $t['nama_reseller'] ?? $t['nama_pelanggan'] ?? 'Umum' ?></td>
            </tr>
        </table>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th width="50%">Produk</th>
                <th width="10%">Qty</th>
                <th width="40%" style="text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php while($item = mysqli_fetch_assoc($qItems)): ?>
            <tr>
                <td><?= $item['nama_produk'] ?></td>
                <td><?= $item['qty'] ?></td>
                <td style="text-align: right;"><?= number_format($item['subtotal'], 0, ',', '.') ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="total-section">
        <div class="total-row bold">
            <span>TOTAL</span>
            <span>Rp <?= number_format($t['total_harga'], 0, ',', '.') ?></span>
        </div>
        <div class="total-row">
            <span>BAYAR (<?= strtoupper($t['metode_bayar']) ?>)</span>
            <span>Rp <?= number_format($t['bayar'], 0, ',', '.') ?></span>
        </div>
        <div class="total-row">
            <span>KEMBALI</span>
            <span>Rp <?= number_format($t['kembalian'], 0, ',', '.') ?></span>
        </div>
    </div>

    <?php if($t['catatan']): ?>
    <div style="margin-top: 10px; font-size: 10px; font-style: italic;">
        Catatan: <?= $t['catatan'] ?>
    </div>
    <?php endif; ?>

    <div class="footer">
        <p>*** TERIMA KASIH ***</p>
        <p>Barang yang sudah dibeli tidak dapat ditukar atau dikembalikan.</p>
    </div>

    <script>
    // Otomatis memicu dialog print saat halaman dimuat
    window.onload = function() {
        window.print();
        // window.onafterprint = function() { window.close(); } // Aktifkan jika ingin tutup otomatis setelah cetak
    }
    </script>
</body>

</html>