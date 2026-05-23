<?php
session_start();
include '../../config/database.php';

// Pastikan hanya admin yang bisa akses
if ($_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}

$id = (int)$_GET['id'];

// 1. Ambil data pendaftar dari tabel tenant
$query_tenant = mysqli_query($conn, "SELECT * FROM tenant WHERE id = $id");
$t = mysqli_fetch_assoc($query_tenant);

if (!$t) {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Data tenant tidak ditemukan!'];
    header("Location: index.php");
    exit;
}

// 2. Update status di tabel tenant menjadi 'ditolak'
$update = mysqli_query($conn, "UPDATE tenant SET status = 'ditolak' WHERE id = $id");

if ($update) {
    // 3. KIRIM NOTIFIKASI WHATSAPP VIA FONNTE
    $token = "BhNf8XDR1b5CZGYqjArU"; // Token Anda
    $pesan = "Halo *{$t['nama_pemilik']}* 👋\n\n".
             "Terima kasih telah mendaftarkan usaha *{$t['nama_toko']}* di UMKM Wonosunyo.\n\n".
             "Mohon maaf 🙏, pendaftaran Anda *BELUM DAPAT KAMI SETUJUI* saat ini ❌\n\n".
             "Pastikan data usaha dan dokumen pendaftaran sudah sesuai. Silakan hubungi Admin untuk informasi lebih lanjut.\n\n".
             "Terima kasih.";

    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => array(
            'target' => $t['nomor_wa'],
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
        'message' => 'Pendaftaran telah ditolak dan notifikasi WA terkirim.'
    ];

} else {
    $_SESSION['alert'] = ['type' => 'error', 'message' => 'Gagal memperbarui status pendaftaran.'];
}

header("Location: index.php?status=ditolak");
exit;