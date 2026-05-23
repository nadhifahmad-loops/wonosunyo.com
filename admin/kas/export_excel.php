<?php
session_start();
include '../../config/database.php';

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Ambil filter (SAMA DENGAN HALAMAN UTAMA)
$today = date('Y-m-d');
$filter = $_GET['filter'] ?? 'harian';
$start_filter = (!empty($_GET['start'])) ? $_GET['start'] : $today;
$end_filter = (!empty($_GET['end'])) ? $_GET['end'] : $today;

// Determine periode tanggal untuk query
$start_date = "";
$end_date = "";
$periodeText = "";

switch ($filter) {
    case 'harian':
        $start_date = $today . ' 00:00:00';
        $end_date = $today . ' 23:59:59';
        $periodeText = "Harian (" . date('d/m/Y', strtotime($today)) . ")";
        break;
    case '7hari':
        $end_filter = $end_filter ?: $today;
        $start_filter = date('Y-m-d', strtotime("$end_filter -6 days"));
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "7 Hari Terakhir (" . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter)) . ")";
        break;
    case '1bulan':
        $end_filter = $end_filter ?: $today;
        $start_filter = date('Y-m-d', strtotime("$end_filter -1 month +1 day"));
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "1 Bulan Terakhir (" . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter)) . ")";
        break;
    case 'custom':
        $start_filter = !empty($_GET['start']) ? $_GET['start'] : $today;
        $end_filter = !empty($_GET['end']) ? $_GET['end'] : $today;
        if ($start_filter > $end_filter) {
            $end_filter = $start_filter;
        }
        $start_date = $start_filter . ' 00:00:00';
        $end_date = $end_filter . ' 23:59:59';
        $periodeText = "Custom (" . date('d/m/Y', strtotime($start_filter)) . " s/d " . date('d/m/Y', strtotime($end_filter)) . ")";
        break;
    default:
        $start_date = $today . ' 00:00:00';
        $end_date = $today . ' 23:59:59';
        $periodeText = "Harian (" . date('d/m/Y', strtotime($today)) . ")";
}

// ==========================================================
// HITUNG KAS SUMMARY
// ==========================================================

// Margin otomatis dari transaksi
$qMargin = mysqli_query($conn, "
    SELECT SUM(t.total_harga - detail.total_modal) as total_margin
    FROM transaksi t
    JOIN (
        SELECT transaksi_id, SUM(p.harga_asli * td.qty) as total_modal
        FROM transaksi_detail td
        JOIN produk p ON td.produk_id = p.id
        GROUP BY transaksi_id
    ) detail ON t.id = detail.transaksi_id
    WHERE t.status = 'paid'
      AND t.tanggal BETWEEN '$start_date' AND '$end_date'
");
$margin_otomatis = mysqli_fetch_assoc($qMargin)['total_margin'] ?? 0;

// Manual masuk
$qManualMasuk = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM kas WHERE jenis='masuk' AND sumber='manual' AND tanggal BETWEEN '$start_date' AND '$end_date'");
$manual_masuk = mysqli_fetch_assoc($qManualMasuk)['total'] ?? 0;

// Manual keluar
$qManualKeluar = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM kas WHERE jenis='keluar' AND tanggal BETWEEN '$start_date' AND '$end_date'");
$manual_keluar = mysqli_fetch_assoc($qManualKeluar)['total'] ?? 0;

$masuk = $margin_otomatis + $manual_masuk;
$keluar = $manual_keluar;
$saldo = $masuk - $keluar;

// ==========================================================
// QUERY DETAIL TRANSAKSI
// ==========================================================
$queryRiwayat = "
    (SELECT 
        t.tanggal, 
        'Margin Transaksi' as jenis, 
        'Transaksi' as sumber, 
        (t.total_harga - detail.total_modal) as jumlah, 
        CONCAT('Margin Transaksi ', t.no_nota) as keterangan 
    FROM transaksi t
    JOIN (
        SELECT transaksi_id, SUM(p.harga_asli * td.qty) as total_modal
        FROM transaksi_detail td
        JOIN produk p ON td.produk_id = p.id
        GROUP BY transaksi_id
    ) detail ON t.id = detail.transaksi_id
    WHERE t.status = 'paid' AND t.tanggal BETWEEN '$start_date' AND '$end_date')
    
    UNION ALL
    
    (SELECT tanggal, 
            CASE WHEN jenis = 'masuk' THEN 'Kas Masuk' ELSE 'Kas Keluar' END as jenis, 
            sumber, 
            jumlah, 
            keterangan 
     FROM kas 
     WHERE tanggal BETWEEN '$start_date' AND '$end_date')
    
    ORDER BY tanggal DESC
";
$result = mysqli_query($conn, $queryRiwayat);

// HEADER EXCEL
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Kas_" . date('Y-m-d') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; }
        td, th { border: 1px solid #000; padding: 8px; font-family: Arial; font-size: 11pt; }
        th { background-color: #0a6b4e; color: white; font-weight: bold; }
        .summary-label { background-color: #f0f0f0; font-weight: bold; }
        .summary-value { background-color: #fff; text-align: right; }
        .number { text-align: right; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td colspan="5" style="font-size: 14pt; font-weight: bold; background-color: #0a6b4e; color: white; text-align: center;">
                LAPORAN KAS & KEUANGAN
            </td>
        </tr>
        <tr>
            <td colspan="5" style="text-align: center; background-color: #f8f9fa; font-size: 10pt;">
                Periode: <?= $periodeText ?>
            </td>
        </tr>
        <tr>
            <td colspan="5"></td>
        </tr>
        
        <!-- SUMMARY SECTION -->
        <tr>
            <th colspan="5" style="background-color: #0a6b4e; color: white; text-align: center;">RINGKASAN KAS</th>
        </tr>
        <tr>
            <td colspan="3" class="summary-label">Total Pendapatan (Masuk)</td>
            <td colspan="2" class="number summary-value">Rp <?= number_format($masuk, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td colspan="3" class="summary-label">Total Pengeluaran (Keluar)</td>
            <td colspan="2" class="number summary-value">Rp <?= number_format($keluar, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td colspan="3" style="background-color: #e8f5e9; font-weight: bold; color: #0a6b4e;">Saldo Bersih</td>
            <td colspan="2" class="number" style="background-color: #e8f5e9; font-weight: bold; color: #0a6b4e;">Rp <?= number_format($saldo, 0, ',', '.') ?></td>
        </tr>
        
        <tr>
            <td colspan="5"></td>
        </tr>
        
        <!-- DETAIL TRANSAKSI -->
        <tr>
            <th style="background-color: #0a6b4e; color: white;">Tanggal & Waktu</th>
            <th style="background-color: #0a6b4e; color: white;">Jenis</th>
            <th style="background-color: #0a6b4e; color: white;">Sumber</th>
            <th style="background-color: #0a6b4e; color: white;">Keterangan</th>
            <th style="background-color: #0a6b4e; color: white;">Jumlah</th>
        </tr>
        
        <?php 
        $total_masuk_detail = 0;
        $total_keluar_detail = 0;
        
        while($row = mysqli_fetch_assoc($result)): 
            $jumlah = (float)$row['jumlah'];
            if($row['jenis'] == 'Kas Masuk' || $row['jenis'] == 'Margin Transaksi') {
                $total_masuk_detail += $jumlah;
            } else {
                $total_keluar_detail += $jumlah;
            }
        ?>
        <tr>
            <td style="text-align: left;"><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
            <td style="text-align: center;"><?= htmlspecialchars($row['jenis']) ?></td>
            <td style="text-align: center;"><?= htmlspecialchars($row['sumber']) ?></td>
            <td style="text-align: left;"><?= htmlspecialchars($row['keterangan']) ?></td>
            <td class="number">Rp <?= number_format($jumlah, 0, ',', '.') ?></td>
        </tr>
        <?php endwhile; ?>
        
        <tr>
            <td colspan="5"></td>
        </tr>
        <tr>
            <td colspan="4" class="summary-label">Total Masuk Detail</td>
            <td class="number summary-value">Rp <?= number_format($total_masuk_detail, 0, ',', '.') ?></td>
        </tr>
        <tr>
            <td colspan="4" class="summary-label">Total Keluar Detail</td>
            <td class="number summary-value">Rp <?= number_format($total_keluar_detail, 0, ',', '.') ?></td>
        </tr>
    </table>
    
    <p style="margin-top: 20px; font-size: 10pt; color: #666;">
        Laporan ini diunduh pada: <?= date('d/m/Y H:i:s', strtotime('now')) ?> WIB
    </p>
</body>
</html>
