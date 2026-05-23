<?php
session_start();
include '../../config/database.php';

date_default_timezone_set('Asia/Jakarta');

// ======================
// AMBIL PARAMETER FILTER (sama dengan index.php)
// ======================
$filter      = $_GET['filter'] ?? 'harian';
$today       = date('Y-m-d');
$start       = (!empty($_GET['start'])) ? $_GET['start'] : $today;
$end         = (!empty($_GET['end'])) ? $_GET['end'] : $today;
$umkm_id     = $_GET['umkm_id'] ?? 'all';
$produk_id   = $_GET['produk_id'] ?? 'all';
$kategori_id = $_GET['kategori_id'] ?? 'all';
$reseller_id = $_GET['reseller_id'] ?? 'all';

// ======================
// BUILD WHERE CLAUSES
// ======================
$whereUMKM = "1";
if ($umkm_id !== 'all') {
    $umkm_id = (int)$umkm_id;
    $whereUMKM = "t.umkm_id = $umkm_id";
}

$whereProduk = "1";
if ($produk_id !== 'all') {
    $produk_id = (int)$produk_id;
    $whereProduk = "td.produk_id = $produk_id";
}

$whereKategori = "1";
if ($kategori_id !== 'all') {
    $kategori_id = (int)$kategori_id;
    $whereKategori = "p.kategori_id = $kategori_id";
}

$whereReseller = "1";
if ($reseller_id !== 'all') {
    $reseller_id = (int)$reseller_id;
    $whereReseller = "t.reseller_id = $reseller_id";
}

// ======================
// FILTER TIPE PEMBELI
// ======================
$tipe_pembeli = $_GET['tipe_pembeli'] ?? 'all';
$whereTipe = "1";
if ($tipe_pembeli === 'umkm') {
    $whereTipe = "t.tipe_pembeli = 'umkm'";
} elseif ($tipe_pembeli === 'reseller') {
    $whereTipe = "t.tipe_pembeli = 'reseller'";
}

// ======================
// FILTER TANGGAL (konsisten dengan index.php — pakai BETWEEN)
// ======================
switch ($filter) {
    case 'harian':
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$start 23:59:59'";
        $periodeText  = "Harian ($start)";
        break;
    case '7hari':
        $end   = $end ?: $today;
        $start = date('Y-m-d', strtotime("$end -6 days"));
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = "7 Hari Terakhir ($start s/d $end)";
        break;
    case '1bulan':
        $end   = $end ?: $today;
        $start = date('Y-m-d', strtotime("$end -1 month +1 day"));
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = "1 Bulan Terakhir ($start s/d $end)";
        break;
    case 'range':
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
        $periodeText  = "Custom ($start s/d $end)";
        break;
    default:
        $whereTanggal = "t.tanggal BETWEEN '$today 00:00:00' AND '$today 23:59:59'";
        $periodeText  = "Hari ini ($today)";
}

if ($filter === 'range' || $filter === '7hari' || $filter === '1bulan') {
    if ($start > $end) {
        $end = $start;
        $whereTanggal = "t.tanggal BETWEEN '$start 00:00:00' AND '$end 23:59:59'";
    }
}

// ======================
// QUERY HARIAN
// ======================
$queryChart = "
SELECT
    DATE(t.tanggal) AS tgl,
    SUM(t.total_harga) AS total_jual,
    SUM(p.harga_asli * td.qty) AS total_harga_asli
FROM transaksi t
JOIN transaksi_detail td ON td.transaksi_id = t.id
JOIN produk p ON p.id = td.produk_id
WHERE t.status = 'paid'
  AND $whereTanggal
  AND $whereUMKM
  AND $whereProduk
  AND $whereKategori
  AND $whereReseller
  AND $whereTipe
GROUP BY DATE(t.tanggal)
ORDER BY tgl ASC
";
$result = mysqli_query($conn, $queryChart);

// ======================
// OUTPUT EXCEL
// ======================
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Grafik_Penjualan_Harian_{$start}_sd_{$end}.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "<table border='1' cellpadding='4' cellspacing='0' style='font-family: Arial, sans-serif; font-size: 12px;'>";

// Title rows
echo "
<tr>
  <th colspan='4' style='background-color:#0a6b4e; color:#fff; font-size:15px; padding:12px;'>Laporan Tren Penjualan Harian</th>
</tr>
<tr>
  <th colspan='4' style='background-color:#e8f5e9; color:#0a6b4e; font-size:12px; padding:8px;'>Periode: $periodeText</th>
</tr>
";

// Header kolom
echo "
<tr style='background-color:#f8f9fa;'>
  <th style='border:1px solid #ccc; padding:10px;'>Tanggal</th>
  <th style='border:1px solid #ccc; padding:10px; text-align:right;'>Total Penjualan</th>
  <th style='border:1px solid #ccc; padding:10px; text-align:right;'>Pendapatan Website</th>
  <th style='border:1px solid #ccc; padding:10px; text-align:right;'>Netto UMKM</th>
</tr>
";

$total_penjualan = 0;
$total_admin     = 0;
$total_umkm      = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $jual       = (int)$row['total_jual'];
    $harga_asli = (int)$row['total_harga_asli'];
    $admin      = $jual - $harga_asli;
    $umkm       = $harga_asli;

    $total_penjualan += $jual;
    $total_admin     += $admin;
    $total_umkm      += $umkm;

    echo "
    <tr>
      <td style='border:1px solid #ddd; padding:8px;'>".date('d/m/Y', strtotime($row['tgl']))."</td>
      <td style='border:1px solid #ddd; padding:8px; text-align:right;'>".number_format($jual, 0, ',', '.')."</td>
      <td style='border:1px solid #ddd; padding:8px; text-align:right; color:#e6a817;'>".number_format($admin, 0, ',', '.')."</td>
      <td style='border:1px solid #ddd; padding:8px; text-align:right; color:#0a6b4e; font-weight:bold;'>".number_format($umkm, 0, ',', '.')."</td>
    </tr>
    ";
}

// Total row
echo "
<tr style='background-color:#e8f5e9; font-weight:bold;'>
  <td style='border:1px solid #ccc; padding:10px; color:#0a6b4e;'>TOTAL</td>
  <td style='border:1px solid #ccc; padding:10px; text-align:right;'>".number_format($total_penjualan, 0, ',', '.')."</td>
  <td style='border:1px solid #ccc; padding:10px; text-align:right; color:#e6a817;'>".number_format($total_admin, 0, ',', '.')."</td>
  <td style='border:1px solid #ccc; padding:10px; text-align:right; color:#0a6b4e;'>".number_format($total_umkm, 0, ',', '.')."</td>
</tr>
";

echo "</table>";
exit;
?>