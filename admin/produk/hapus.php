<?php
session_start();
include '../../config/database.php';

$type = $_GET['type'] ?? '';
$id   = (int)($_GET['id'] ?? 0);

if(!$id || !$type){
  $_SESSION['alert'] = [
    'type' => 'error',
    'message' => 'Data tidak valid'
  ];
  header('Location: index.php');
  exit;
}

if($type === 'produk'){
  $sql = "DELETE FROM produk WHERE id=$id";
  $redirect = 'index.php';

} elseif($type === 'umkm'){
  $sql = "DELETE FROM umkm WHERE id=$id";
  $redirect = 'daftar_umkm.php';

} else {
  $_SESSION['alert'] = [
    'type' => 'error',
    'message' => 'Tipe data tidak dikenali'
  ];
  header("Location: $redirect");
  exit;
}

if(mysqli_query($conn, $sql)){
  $_SESSION['alert'] = [
    'type' => 'success',
    'message' => ucfirst($type).' berhasil dihapus'
  ];
} else {
  $_SESSION['alert'] = [
    'type' => 'error',
    'message' => 'Gagal menghapus '. $type
  ];
}

header("Location: $redirect");
exit;
