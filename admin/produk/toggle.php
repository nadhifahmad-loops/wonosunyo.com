<?php
session_start();
include '../../config/database.php';

$id = (int)$_GET['id'];

mysqli_query($conn,"
  UPDATE produk
  SET is_aktif = IF(is_aktif=1,0,1)
  WHERE id=$id
");

$p = mysqli_fetch_assoc(mysqli_query($conn,"SELECT is_aktif as aktif FROM produk WHERE id=$id"));

$status = $p['aktif'] ? 0 : 1;
$label  = $status ? 'dinonaktifkan' : 'diaktifkan';

$_SESSION['alert'] = [
  'type' => 'success',
  'message' => "Produk berhasil $label"
];

header('Location: index.php');
exit;

