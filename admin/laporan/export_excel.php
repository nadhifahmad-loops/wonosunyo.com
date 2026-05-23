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
// QUERY — ambil per transaksi (GROUP BY t.id)
// ======================
$query = "
SELECT
    t.id,
    t.no_nota AS kode_transaksi,
    t.tanggal,
    t.tipe_pembeli,
    u.nama_umkm,
    t.total_harga,
    (t.total_harga - SUM(p.harga_asli * td.qty)) AS keuntungan_admin,
    SUM(p.harga_asli * td.qty) AS netto_umkm,
    r.nama_lengkap AS nama_reseller
FROM transaksi t
JOIN transaksi_detail td ON td.transaksi_id = t.id
JOIN produk p ON p.id = td.produk_id
LEFT JOIN kategori k ON k.id = p.kategori_id
LEFT JOIN umkm u ON u.id = t.umkm_id
LEFT JOIN reseller r ON r.id = t.reseller_id
WHERE t.status = 'paid'
  AND $whereTanggal
  AND $whereUMKM
  AND $whereProduk
  AND $whereKategori
  AND $whereReseller
  AND $whereTipe
GROUP BY t.id
ORDER BY t.tanggal DESC
";
$result = mysqli_query($conn, $query);

// Collect semua transaksi IDs untuk sub-query produk & kategori
$transactions = [];
while ($row = mysqli_fetch_assoc($result)) {
    $transactions[] = $row;
}

// ======================
// OUTPUT EXCEL
// ======================
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Detail_Transaksi_{$start}_sd_{$end}.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "<table border='1' cellpadding='4' cellspacing='0' style='font-family: Arial, sans-serif; font-size: 12px;'>";

// Title rows
echo "
<tr>
  <th colspan='10' style='background-color:#0a6b4e; color:#fff; font-size:15px; padding:12px;'>Laporan Detail Transaksi</th>
</tr>
<tr>
  <th colspan='10' style='background-color:#e8f5e9; color:#0a6b4e; font-size:12px; padding:8px;'>Periode: $periodeText</th>
</tr>
";

// Header kolom
echo "
<tr style='background-color:#f8f9fa;'>
  <th style='border:1px solid #ccc; padding:10px;'>#</th>
  <th style='border:1px solid #ccc; padding:10px;'>No. Nota</th>
  <th style='border:1px solid #ccc; padding:10px;'>Tanggal</th>
  <th style='border:1px solid #ccc; padding:10px;'>UMKM</th>
  <th style='border:1px solid #ccc; padding:10px;'>Tipe Pembeli</th>
  <th style='border:1px solid #ccc; padding:10px;'>Produk</th>
  <th style='border:1px solid #ccc; padding:10px;'>Kategori</th>
  <th style='border:1px solid #ccc; padding:10px;'>Total Penjualan</th>
  <th style='border:1px solid #ccc; padding:10px;'>Admin Website</th>
  <th style='border:1px solid #ccc; padding:10px;'>Netto UMKM</th>
</tr>
";

$no = 1;
$grand_total_penjualan = 0;
$grand_total_admin     = 0;
$grand_total_netto     = 0;

foreach ($transactions as $row) {
    $total_harga      = (int)$row['total_harga'];
    $keuntungan_admin = (int)$row['keuntungan_admin'];
    $netto            = (int)$row['netto_umkm'];

    $grand_total_penjualan += $total_harga;
    $grand_total_admin     += $keuntungan_admin;
    $grand_total_netto     += $netto;

    // Ambil produk & kategori dari transaksi ini
    $qDetail = mysqli_query($conn, "
        SELECT
            p.nama_produk,
            COALESCE(k.nama_kategori, 'Tanpa Kategori') AS nama_kategori
        FROM transaksi_detail td
        JOIN produk p ON p.id = td.produk_id
        LEFT JOIN kategori k ON k.id = p.kategori_id
        WHERE td.transaksi_id = {$row['id']}
    ");
    $produk_list   = [];
    $kategori_list = [];
    while ($det = mysqli_fetch_assoc($qDetail)) {
        if (!in_array($det['nama_produk'], $produk_list)) {
            $produk_list[] = $det['nama_produk'];
        }
        if (!in_array($det['nama_kategori'], $kategori_list)) {
            $kategori_list[] = $det['nama_kategori'];
        }
    }
    $produk_str   = implode(', ', $produk_list);
    $kategori_str = implode(', ', $kategori_list);

    echo "
    <tr>
      <td style='border:1px solid #ddd; padding:8px; text-align:center; color:#999;'>{$no}</td>
      <td style='border:1px solid #ddd; padding:8px; font-family: Courier New; font-weight:bold; color:#0a6b4e;'>{$row['kode_transaksi']}</td>
      <td style='border:1px solid #ddd; padding:8px;'>".date('d/m/Y H:i', strtotime($row['tanggal']))."</td>
      <td style='border:1px solid #ddd; padding:8px;'>{$row['nama_umkm']}</td>
      <td style='border:1px solid #ddd; padding:8px;'>".($row['tipe_pembeli']==='reseller' ? 'Reseller'.(!empty($row['nama_reseller']) ? ' — '.$row['nama_reseller'] : '') : 'UMKM')."</td>
      <td style='border:1px solid #ddd; padding:8px;'>{$produk_str}</td>
      <td style='border:1px solid #ddd; padding:8px;'>{$kategori_str}</td>
      <td style='border:1px solid #ddd; padding:8px; text-align:right;'>".number_format($total_harga, 0, ',', '.')."</td>
      <td style='border:1px solid #ddd; padding:8px; text-align:right; color:#e6a817;'>".number_format($keuntungan_admin, 0, ',', '.')."</td>
      <td style='border:1px solid #ddd; padding:8px; text-align:right; color:#0a6b4e; font-weight:bold;'>".number_format($netto, 0, ',', '.')."</td>
    </tr>
    ";
    $no++;
}

// Summary / Total row
echo "
<tr style='background-color:#e8f5e9; font-weight:bold;'>
  <td colspan='7' style='border:1px solid #ccc; padding:10px; text-align:right; color:#0a6b4e;'>TOTAL</td>
  <td style='border:1px solid #ccc; padding:10px; text-align:right;'>".number_format($grand_total_penjualan, 0, ',', '.')."</td>
  <td style='border:1px solid #ccc; padding:10px; text-align:right; color:#e6a817;'>".number_format($grand_total_admin, 0, ',', '.')."</td>
  <td style='border:1px solid #ccc; padding:10px; text-align:right; color:#0a6b4e;'>".number_format($grand_total_netto, 0, ',', '.')."</td>
</tr>
";

echo "</table>";
exit;
?>