<?php
// Set timezone globally
date_default_timezone_set('Asia/Jakarta');

// 1. Konfigurasi Database
$host = "localhost";
$user = "root";
$pass = "";
$db   = "umkm_wonosunyo";

$conn = mysqli_connect($host, $user, $pass, $db);
if(!$conn){
    die("Koneksi gagal: " . mysqli_connect_error());
}


// 2. Logika Penentuan BASE_URL Otomatis
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https://" : "http://";
$host_url = $_SERVER['HTTP_HOST'];

// Cek apakah berjalan di localhost
if ($host_url == 'localhost') {
    // Sesuaikan dengan nama folder project kamu di htdocs
    $base_url = $protocol . $host_url . "/wonosunyo/"; 
} else {
    // Jika di hosting, biasanya langsung ke root domain
    // Jika file ditaruh di subdomain/folder, sesuaikan path-nya
    $base_url = $protocol . $host_url . "/";
}

if (!defined('BASE_URL')) {
    define('BASE_URL', $base_url);
}

// Mendeteksi folder project secara dinamis
// Jika di localhost/wonosunyo, hasilnya '/wonosunyo/'
// Jika di hosting root, hasilnya '/'
$project_path = str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);

// Membersihkan path jika dipanggil dari subfolder (seperti admin/tenant atau admin/includes)
// Ini memastikan BASE_URL selalu merujuk ke root folder project
// Ambil folder project utama saja
$clean_path = explode('/', trim($project_path, '/'))[0];
$clean_path = '/' . $clean_path . '/';


// Gabungkan semuanya menjadi satu konstanta
$base_url = $protocol . $host_url . $clean_path;

// Definisikan BASE_URL agar bisa dipanggil di semua file
if (!defined('BASE_URL')) {
    define('BASE_URL', rtrim($base_url, '/') . '/');
}

/* Contoh Penggunaan:
  echo BASE_URL; 
  Hasil di lokal: http://localhost/wonosunyo/
  Hasil di hosting: http://domainanda.com/
*/
?>