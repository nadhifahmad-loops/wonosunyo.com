<?php
session_start();
include __DIR__ . '/../../config/database.php';

$id = (int)$_POST['id'];

$q = mysqli_query($conn,"SELECT id, nama FROM reseller WHERE id=$id");
$r = mysqli_fetch_assoc($q);

$_SESSION['reseller_aktif'] = [
    'id'   => $r['id'],
    'nama' => $r['nama']
];