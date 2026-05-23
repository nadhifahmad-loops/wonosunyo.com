<?php
include '../../config/database.php';

$id = (int)$_GET['id'];

// update status reseller
mysqli_query($conn, "UPDATE reseller SET status='ditolak' WHERE id=$id");

// ambil data reseller
$r = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM reseller WHERE id=$id"));

if(!$r){
  die('Reseller tidak ditemukan');
}

// TOKEN FONNTE
$token = "BhNf8XDR1b5CZGYqjArU";


// pesan WA
$pesan = "Halo {$r['nama_lengkap']} 👋\n\n".
        "Mohon maaf 🙏\n".
        "Pendaftaran reseller Anda *BELUM DAPAT KAMI SETUJUI* ❌\n\n".
        "Silakan hubungi admin untuk informasi lebih lanjut.\n".
        "Terima kasih atas minat Anda.";

// kirim ke fonnte
$curl = curl_init();

curl_setopt_array($curl, array(
  CURLOPT_URL => 'https://api.fonnte.com/send',
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST => true,
  CURLOPT_POSTFIELDS => array(
    'target' => $r['no_hp'],
    'message' => $pesan,
  ),
  CURLOPT_HTTPHEADER => array(
    'Authorization: '.$token
  ),
));

$response = curl_exec($curl);
$error    = curl_error($curl);

curl_close($curl);

if($error){
  die('Gagal kirim WA: '.$error);
}

// redirect
header("Location: index.php?status=rejected");
exit;




