<?php
session_start();
include '../../config/database.php';

if ($_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

$id = (int)$_GET['id'];

// 1. Ambil data pendaftar dari tabel tenant
$query_tenant = mysqli_query($conn, "SELECT * FROM tenant WHERE id = $id");
$t = mysqli_fetch_assoc($query_tenant);

if (!$t) {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Data pendaftaran tidak ditemukan!'];
    header("Location: index.php");
    exit;
}

// 2. Pindahkan data ke tabel utama (umkm) - TANPA KOLOM FOTO
$nama_umkm    = mysqli_real_escape_string($conn, $t['nama_toko']);
$nama_pemilik = mysqli_real_escape_string($conn, $t['nama_pemilik']);
$alamat       = mysqli_real_escape_string($conn, $t['alamat_usaha']);
$kontak       = mysqli_real_escape_string($conn, $t['nomor_wa']);

// Query INSERT disesuaikan (menghapus kolom foto)
$sql_insert_umkm = "INSERT INTO umkm (nama_umkm, nama_pemilik, alamat, kontak) 
                    VALUES ('$nama_umkm', '$nama_pemilik', '$alamat', '$kontak')";

if (mysqli_query($conn, $sql_insert_umkm)) {
    
    // 3. Update status di tabel pendaftaran
    mysqli_query($conn, "UPDATE tenant SET status = 'disetujui' WHERE id = $id");

    // 4. KIRIM NOTIFIKASI WHATSAPP (Ditambah instruksi kirim foto produk)
    $token = "BhNf8XDR1b5CZGYqjArU";
    $pesan = "Halo *{$t['nama_pemilik']}* 👋\n\n".
             "Selamat! Pendaftaran usaha *{$t['nama_toko']}* telah *DISETUJUI* oleh Admin ✅\n\n".
             "Usaha Anda telah terdaftar di sistem kami. Langkah selanjutnya:\n".
             "1. Kirimkan foto produk terbaik Anda ke nomor WA ini.\n".
             "2. Admin akan membantu mengunggah foto tersebut ke etalase website.\n\n".
             "Terima kasih 🙏";

    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => array(
            'target' => $kontak,
            'message' => $pesan,
        ),
        CURLOPT_HTTPHEADER => array(
            'Authorization: ' . $token
        ),
    ));

    $response = curl_exec($curl);
    curl_close($curl);

    $_SESSION['alert'] = [
        'type' => 'success',
        'message' => 'Tenant disetujui! Silakan tunggu foto produk dikirim via WA.'
    ];

} else {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Gagal input ke tabel UMKM'];
}

header("Location: index.php?status=disetujui");
exit;