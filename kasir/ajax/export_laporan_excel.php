<?php
session_start();
include '../../config/database.php';

if (!isset($_SESSION['user_session'])) { die("Unauthorized"); }

$user_id = $_SESSION['user_session']['id'];
$kasir_name = $_SESSION['user_session']['username'];
$filter_dari = $_GET['dari'] ?? date('Y-m-d');
$filter_sampai = $_GET['sampai'] ?? date('Y-m-d');

// 1. Query Laporan Omzet & Metode Bayar
$qLaporan = mysqli_query($conn, "
    SELECT 
        COUNT(CASE WHEN status = 'paid' THEN 1 END) as total_transaksi,
        COALESCE(SUM(CASE WHEN status = 'paid' THEN total_harga ELSE 0 END), 0) as total_penjualan,
        COUNT(CASE WHEN status = 'paid' AND metode_bayar = 'cash' THEN 1 END) as transaksi_cash,
        COUNT(CASE WHEN status = 'paid' AND metode_bayar = 'qris' THEN 1 END) as transaksi_qris,
        COUNT(CASE WHEN status = 'paid' AND metode_bayar = 'transfer' THEN 1 END) as transaksi_transfer,
        COALESCE(SUM(CASE WHEN status = 'paid' AND metode_bayar = 'cash' THEN total_harga ELSE 0 END), 0) as nominal_cash,
        COALESCE(SUM(CASE WHEN status = 'paid' AND metode_bayar = 'qris' THEN total_harga ELSE 0 END), 0) as nominal_qris,
        COALESCE(SUM(CASE WHEN status = 'paid' AND metode_bayar = 'transfer' THEN total_harga ELSE 0 END), 0) as nominal_transfer
    FROM transaksi 
    WHERE kasir_id = '$user_id' AND DATE(created_at) BETWEEN '$filter_dari' AND '$filter_sampai'
");
$l = mysqli_fetch_assoc($qLaporan);

// 2. Query Margin Admin & Total untuk UMKM
$qMargin = mysqli_query($conn, "
    SELECT 
        COALESCE(SUM(td.subtotal - (td.qty * p.harga_asli)), 0) as total_margin_admin,
        COALESCE(SUM(td.qty * p.harga_asli), 0) as total_untuk_umkm
    FROM transaksi t
    INNER JOIN transaksi_detail td ON t.id = td.transaksi_id
    INNER JOIN produk p ON td.produk_id = p.id
    WHERE t.kasir_id = '$user_id' 
    AND DATE(t.created_at) BETWEEN '$filter_dari' AND '$filter_sampai'
    AND t.status = 'paid'
");
$margin = mysqli_fetch_assoc($qMargin);

// 3. Query Detail Per UMKM
$qPerUmkm = mysqli_query($conn, "
    SELECT 
        u.id,
        u.nama_umkm,
        u.nama_pemilik,
        COUNT(DISTINCT t.id) as jumlah_transaksi,
        SUM(td.qty) as total_qty_produk,
        COALESCE(SUM(td.qty * p.harga_asli), 0) as total_pendapatan_umkm,
        COALESCE(SUM(td.subtotal - (td.qty * p.harga_asli)), 0) as margin_admin_dari_umkm
    FROM transaksi t
    INNER JOIN transaksi_detail td ON t.id = td.transaksi_id
    INNER JOIN produk p ON td.produk_id = p.id
    INNER JOIN umkm u ON p.umkm_id = u.id
    WHERE t.kasir_id = '$user_id' 
    AND DATE(t.created_at) BETWEEN '$filter_dari' AND '$filter_sampai'
    AND t.status = 'paid'
    GROUP BY u.id, u.nama_umkm, u.nama_pemilik
    ORDER BY total_pendapatan_umkm DESC
");

// 4. Query Produk Terlaris
$qTerlaris = mysqli_query($conn, "
    SELECT td.nama_produk, SUM(td.qty) as total_qty, SUM(td.subtotal) as total_nominal
    FROM transaksi_detail td
    INNER JOIN transaksi t ON td.transaksi_id = t.id
    WHERE t.kasir_id = '$user_id' AND DATE(t.created_at) BETWEEN '$filter_dari' AND '$filter_sampai' AND t.status = 'paid'
    GROUP BY td.nama_produk ORDER BY total_qty DESC LIMIT 5
");

// 5. Query Kas & Sesi
$qKas = mysqli_query($conn, "SELECT 
    COALESCE(SUM(CASE WHEN jenis = 'masuk' AND sumber = 'manual' THEN jumlah ELSE 0 END), 0) as kas_masuk,
    COALESCE(SUM(CASE WHEN jenis = 'keluar' AND sumber = 'manual' THEN jumlah ELSE 0 END), 0) as kas_keluar
    FROM kas WHERE DATE(tanggal) BETWEEN '$filter_dari' AND '$filter_sampai'");
$k = mysqli_fetch_assoc($qKas);

$qSesi = mysqli_query($conn, "SELECT * FROM kasir_session WHERE user_id = '$user_id' AND DATE(tanggal_buka) BETWEEN '$filter_dari' AND '$filter_sampai' ORDER BY tanggal_buka DESC LIMIT 1");
$s = mysqli_fetch_assoc($qSesi);

$saldo_akhir = ($s['saldo_awal'] ?? 0) + $l['total_penjualan'] + $k['kas_masuk'] - $k['kas_keluar'];

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Lengkap_".$filter_dari."_sd_".$filter_sampai.".xls");
?>

<table border="1" cellpadding="5" cellspacing="0">
    <!-- HEADER LAPORAN -->
    <tr>
        <th colspan="4" bgcolor="#0a6b4e" style="color:white; font-size:16px; padding:10px;">
            LAPORAN PENJUALAN TERPADU
        </th>
    </tr>
    <tr>
        <td colspan="4" align="center" style="padding:8px;">
            <b>Periode: <?= date('d/m/Y', strtotime($filter_dari)) ?> s/d
                <?= date('d/m/Y', strtotime($filter_sampai)) ?></b>
            <br>
            Kasir: <?= htmlspecialchars($kasir_name) ?>
            <br>
            Dicetak: <?= date('d/m/Y H:i:s') ?>
        </td>
    </tr>

    <tr>
        <td colspan="4"></td>
    </tr>

    <!-- RINGKASAN PENGHASILAN -->
    <tr>
        <th colspan="4" bgcolor="#fbbf24" style="font-size:14px; padding:8px;">
            💰 RINGKASAN PENGHASILAN
        </th>
    </tr>
    <tr bgcolor="#fff7ed">
        <td width="40%"><b>Total Penghasilan Keseluruhan</b></td>
        <td width="20%" align="right"><b>Rp <?= number_format($l['total_penjualan'], 0, ',', '.') ?></b></td>
        <td width="20%">Dari <?= $l['total_transaksi'] ?> transaksi</td>
        <td width="20%"></td>
    </tr>
    <tr bgcolor="#dcfce7">
        <td><b>💵 Keuntungan Website (Margin Admin)</b></td>
        <td align="right"><b>Rp <?= number_format($margin['total_margin_admin'], 0, ',', '.') ?></b></td>
        <td colspan="2">Selisih harga jual - harga asli</td>
    </tr>
    <tr bgcolor="#dbeafe">
        <td><b>🏪 Total untuk UMKM</b></td>
        <td align="right"><b>Rp <?= number_format($margin['total_untuk_umkm'], 0, ',', '.') ?></b></td>
        <td colspan="2">Modal yang dibayar ke UMKM</td>
    </tr>
    <tr>
        <td colspan="4" style="font-size:11px; color:#666; padding:8px;">
            <i>Catatan: Total Penghasilan = Keuntungan Website + Total untuk UMKM</i>
        </td>
    </tr>

    <tr>
        <td colspan="4"></td>
    </tr>

    <!-- DETAIL PER UMKM -->
    <tr>
        <th colspan="4" bgcolor="#3b82f6" style="color:white; font-size:14px; padding:8px;">
            🏪 DETAIL PENGHASILAN PER UMKM
        </th>
    </tr>
    <tr bgcolor="#f1f5f9">
        <td><b>Nama UMKM</b></td>
        <td align="center"><b>Pemilik</b></td>
        <td align="center"><b>Transaksi / Produk</b></td>
        <td align="right"><b>Pendapatan UMKM</b></td>
    </tr>
    <?php 
    $no_umkm = 1;
    $total_check = 0;
    if(mysqli_num_rows($qPerUmkm) > 0):
        while($umkm = mysqli_fetch_assoc($qPerUmkm)): 
            $total_check += $umkm['total_pendapatan_umkm'];
    ?>
    <tr>
        <td><?= $no_umkm++. '. ' . htmlspecialchars($umkm['nama_umkm']) ?></td>
        <td align="center"><?= htmlspecialchars($umkm['nama_pemilik']) ?></td>
        <td align="center"><?= $umkm['jumlah_transaksi'] ?>x / <?= $umkm['total_qty_produk'] ?> pcs</td>
        <td align="right" bgcolor="#dbeafe"><b>Rp <?= number_format($umkm['total_pendapatan_umkm'], 0, ',', '.') ?></b>
        </td>
    </tr>
    <tr>
        <td colspan="3" style="padding-left:30px; font-size:11px; color:#666;">
            └ Margin Admin dari UMKM ini: Rp <?= number_format($umkm['margin_admin_dari_umkm'], 0, ',', '.') ?>
        </td>
        <td></td>
    </tr>
    <?php 
        endwhile;
    else: 
    ?>
    <tr>
        <td colspan="4" align="center" style="padding:20px; color:#999;">
            Belum ada transaksi dari UMKM pada periode ini
        </td>
    </tr>
    <?php endif; ?>

    <?php if($total_check > 0): ?>
    <tr bgcolor="#f8fafc">
        <td colspan="3" align="right"><b>TOTAL UNTUK SEMUA UMKM:</b></td>
        <td align="right" bgcolor="#dbeafe"><b>Rp <?= number_format($total_check, 0, ',', '.') ?></b></td>
    </tr>
    <?php endif; ?>

    <tr>
        <td colspan="4"></td>
    </tr>

    <!-- RINCIAN PEMBAYARAN -->
    <tr>
        <th colspan="4" bgcolor="#2563eb" style="color:white; font-size:14px; padding:8px;">
            💳 RINCIAN METODE PEMBAYARAN
        </th>
    </tr>
    <tr bgcolor="#f1f5f9">
        <td><b>Metode</b></td>
        <td align="center"><b>Jumlah Transaksi</b></td>
        <td align="right" colspan="2"><b>Total Nominal</b></td>
    </tr>
    <tr>
        <td>💵 CASH</td>
        <td align="center"><?= $l['transaksi_cash'] ?> Transaksi</td>
        <td align="right" colspan="2" bgcolor="#dcfce7">Rp <?= number_format($l['nominal_cash'], 0, ',', '.') ?></td>
    </tr>
    <tr>
        <td>📱 QRIS</td>
        <td align="center"><?= $l['transaksi_qris'] ?> Transaksi</td>
        <td align="right" colspan="2" bgcolor="#ede9fe">Rp <?= number_format($l['nominal_qris'], 0, ',', '.') ?></td>
    </tr>
    <tr>
        <td>🏦 TRANSFER</td>
        <td align="center"><?= $l['transaksi_transfer'] ?> Transaksi</td>
        <td align="right" colspan="2" bgcolor="#fed7aa">Rp <?= number_format($l['nominal_transfer'], 0, ',', '.') ?>
        </td>
    </tr>
    <tr bgcolor="#f8fafc">
        <td colspan="2" align="right"><b>TOTAL:</b></td>
        <td align="right" colspan="2"><b>Rp <?= number_format($l['total_penjualan'], 0, ',', '.') ?></b></td>
    </tr>

    <tr>
        <td colspan="4"></td>
    </tr>

    <!-- TOP 5 PRODUK TERLARIS -->
    <tr>
        <th colspan="4" bgcolor="#fbbf24" style="font-size:14px; padding:8px;">
            ⭐ TOP 5 PRODUK TERLARIS
        </th>
    </tr>
    <tr bgcolor="#f1f5f9">
        <td><b>Nama Produk</b></td>
        <td align="center"><b>Terjual</b></td>
        <td align="right" colspan="2"><b>Total Nominal</b></td>
    </tr>
    <?php 
    $no_produk = 1;
    if(mysqli_num_rows($qTerlaris) > 0):
        mysqli_data_seek($qTerlaris, 0); // Reset pointer
        while($p = mysqli_fetch_assoc($qTerlaris)): 
    ?>
    <tr>
        <td><?= $no_produk++. '. ' . htmlspecialchars($p['nama_produk']) ?></td>
        <td align="center" bgcolor="#dbeafe"><b><?= $p['total_qty'] ?> pcs</b></td>
        <td align="right" colspan="2" bgcolor="#dcfce7"><b>Rp <?= number_format($p['total_nominal'], 0, ',', '.') ?></b>
        </td>
    </tr>
    <?php 
        endwhile;
    else:
    ?>
    <tr>
        <td colspan="4" align="center" style="padding:20px; color:#999;">
            Belum ada produk terjual
        </td>
    </tr>
    <?php endif; ?>

    <tr>
        <td colspan="4"></td>
    </tr>

    <!-- RINGKASAN KAS -->
    <tr>
        <th colspan="4" bgcolor="#059669" style="color:white; font-size:14px; padding:8px;">
            🧮 RINGKASAN KAS (SESI KASIR)
        </th>
    </tr>
    <tr>
        <td colspan="2">Saldo Awal Sesi</td>
        <td align="right" colspan="2">Rp <?= number_format($s['saldo_awal'] ?? 0, 0, ',', '.') ?></td>
    </tr>
    <tr>
        <td colspan="2">Total Penjualan</td>
        <td align="right" colspan="2" bgcolor="#dcfce7">+ Rp <?= number_format($l['total_penjualan'], 0, ',', '.') ?>
        </td>
    </tr>
    <tr>
        <td colspan="2">Kas Masuk Manual</td>
        <td align="right" colspan="2" bgcolor="#dcfce7">+ Rp <?= number_format($k['kas_masuk'], 0, ',', '.') ?></td>
    </tr>
    <tr>
        <td colspan="2">Kas Keluar Manual</td>
        <td align="right" colspan="2" bgcolor="#fecaca">- Rp <?= number_format($k['kas_keluar'], 0, ',', '.') ?></td>
    </tr>
    <tr bgcolor="#e0f2fe">
        <td colspan="2"><b>SALDO AKHIR SISTEM</b></td>
        <td align="right" colspan="2"><b>Rp <?= number_format($saldo_akhir, 0, ',', '.') ?></b></td>
    </tr>

    <?php if($s && $s['status'] == 'tutup'): ?>
    <tr>
        <td colspan="4" style="padding:5px;"></td>
    </tr>
    <tr>
        <td colspan="2">Uang Fisik (Aktual)</td>
        <td align="right" colspan="2">Rp <?= number_format($s['total_uang_fisik'], 0, ',', '.') ?></td>
    </tr>
    <tr bgcolor="<?= $s['selisih'] == 0 ? '#dcfce7' : '#fecaca' ?>">
        <td colspan="2"><b>Selisih</b></td>
        <td align="right" colspan="2">
            <b>Rp <?= number_format(abs($s['selisih']), 0, ',', '.') ?>
                <?= $s['selisih'] > 0 ? '(Lebih)' : ($s['selisih'] < 0 ? '(Kurang)' : '(Sesuai)') ?></b>
        </td>
    </tr>
    <?php if($s['alasan_selisih']): ?>
    <tr>
        <td colspan="4" style="padding:8px; background:#fff7ed;">
            <b>Alasan Selisih:</b> <?= htmlspecialchars($s['alasan_selisih']) ?>
        </td>
    </tr>
    <?php endif; ?>
    <?php endif; ?>

    <tr>
        <td colspan="4"></td>
    </tr>

    <!-- FOOTER -->
    <tr>
        <td colspan="4" align="center" style="padding:15px; background:#f8fafc; font-size:11px; color:#666;">
            Laporan ini dicetak pada <?= date('d/m/Y H:i:s') ?> oleh kasir <?= htmlspecialchars($kasir_name) ?>
            <br>
            <b>POS Wonosunyo - Sistem Kasir Terpadu</b>
        </td>
    </tr>
</table>