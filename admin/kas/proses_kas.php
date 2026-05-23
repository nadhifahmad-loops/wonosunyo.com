<?php
session_start();
include '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data dari form
    $jenis      = mysqli_real_escape_string($conn, $_POST['jenis']); // 'masuk' atau 'keluar'
    $jumlah     = (int)$_POST['jumlah'];
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $kasir_id   = $_SESSION['user_session']['id'] ?? null;

    // Validasi sederhana
    if ($jumlah <= 0) {
        $_SESSION['alert'] = [
            'type' => 'error',
            'message' => 'Jumlah harus lebih besar dari Rp 0'
        ];
        header("Location: index.php");
        exit;
    }

    // Query simpan ke tabel kas
    // Sumber diset 'manual' karena diinput melalui tombol tambah kas
    $query = "INSERT INTO kas (tanggal, jenis, jumlah, keterangan, sumber) 
              VALUES (NOW(), '$jenis', $jumlah, '$keterangan', 'manual')";

    if (mysqli_query($conn, $query)) {
        $jenis_text = ($jenis === 'masuk') ? 'Kas Masuk' : 'Kas Keluar';
        $_SESSION['alert'] = [
            'type' => 'success',
            'message' => $jenis_text . ' sebesar Rp ' . number_format($jumlah, 0, ',', '.') . ' berhasil disimpan'
        ];
    } else {
        $_SESSION['alert'] = [
            'type' => 'error',
            'message' => 'Gagal menyimpan transaksi: ' . mysqli_error($conn)
        ];
    }

    // Kembali ke halaman dashboard kas
    header("Location: index.php");
    exit;
}