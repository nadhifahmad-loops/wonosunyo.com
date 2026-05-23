<?php
session_start();
header('Content-Type: application/json');

// Disable error display untuk menghindari output yang merusak JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Log errors to file instead
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_kas.log');

// 1. Cek autentikasi & role
if (!isset($_SESSION['user_session'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi tidak ditemukan, silakan login ulang']);
    exit;
}


// Include database - coba beberapa path yang mungkin
$possible_paths = [
    __DIR__ . '/../../config/database.php',   // Jika di kasir/ajax/
    __DIR__ . '/../config/database.php',      // Alternatif 1
    __DIR__ . '/../../../config/database.php', // Alternatif 2
    $_SERVER['DOCUMENT_ROOT'] . '/config/database.php' // Absolute path
];

$db_loaded = false;
foreach ($possible_paths as $path) {
    if (file_exists($path)) {
        include $path;
        $db_loaded = true;
        break;
    }
}

if (!$db_loaded) {
    echo json_encode([
        'success' => false,
        'message' => 'File database.php tidak ditemukan. Periksa struktur folder.'
    ]);
    exit;
}

// Cek koneksi database
if (!isset($conn) || !$conn) {
    echo json_encode([
        'success' => false,
        'message' => 'Koneksi database gagal.'
    ]);
    exit;
}

date_default_timezone_set('Asia/Jakarta');

// 2. Ambil data dari POST
$kasir_id = $_SESSION['user_session']['id']; 
$jenis = mysqli_real_escape_string($conn, $_POST['jenis'] ?? '');
$jumlah = intval($_POST['jumlah'] ?? 0); 
$keterangan = mysqli_real_escape_string($conn, $_POST['keterangan'] ?? '');
$tanggal = date('Y-m-d H:i:s');

// 3. Validasi
if (empty($jenis) || !in_array($jenis, ['masuk', 'keluar'])) {
    echo json_encode([
        'success' => false, 
        'message' => 'Jenis kas tidak valid. Harus "masuk" atau "keluar".'
    ]);
    exit;
}

if ($jumlah <= 0) {
    echo json_encode([
        'success' => false, 
        'message' => 'Nominal harus lebih dari 0'
    ]);
    exit;
}

if (empty($keterangan)) {
    echo json_encode([
        'success' => false, 
        'message' => 'Keterangan harus diisi'
    ]);
    exit;
}

// 4. Cek apakah kasir punya sesi aktif
$check_session = mysqli_query($conn, "
    SELECT id FROM kasir_session 
    WHERE user_id = '$kasir_id' 
    AND status = 'buka' 
    ORDER BY tanggal_buka DESC 
    LIMIT 1
");

if (mysqli_num_rows($check_session) == 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Tidak ada sesi kasir aktif. Silakan buka sesi kasir terlebih dahulu.'
    ]);
    exit;
}

// 5. Insert ke tabel kas
// Sesuai struktur tabel: kasir_id, jenis, sumber, transaksi_id, jumlah, keterangan, tanggal
$query = "INSERT INTO kas (kasir_id, jenis, sumber, transaksi_id, jumlah, keterangan, tanggal) 
          VALUES ('$kasir_id', '$jenis', 'manual', NULL, '$jumlah', '$keterangan', '$tanggal')";

if (mysqli_query($conn, $query)) {
    // Berhasil insert
    $kas_id = mysqli_insert_id($conn);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Data kas ' . $jenis . ' berhasil disimpan',
        'data' => [
            'id' => $kas_id,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'keterangan' => $keterangan,
            'tanggal' => $tanggal
        ]
    ]);
} else {
    // Gagal insert
    $error_msg = mysqli_error($conn);
    error_log("MySQL Error: " . $error_msg);
    
    echo json_encode([
        'success' => false, 
        'message' => 'Database Error: ' . $error_msg
    ]);
}

// Close connection
mysqli_close($conn);