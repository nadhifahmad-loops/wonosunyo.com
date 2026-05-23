<?php
session_start();
include 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Ambil data dari form dan bersihkan (Security)
    $nama      = mysqli_real_escape_string($conn, $_POST['nama']);
    $wa        = mysqli_real_escape_string($conn, $_POST['wa']);
    $nama_toko = mysqli_real_escape_string($conn, $_POST['nama_toko']);
    $alamat    = mysqli_real_escape_string($conn, $_POST['alamat_usaha']);
    $nib       = mysqli_real_escape_string($conn, $_POST['nib']);

    // 2. Konfigurasi Upload
    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
    $max_size    = 2 * 1024 * 1024; // Maksimal 2MB

    // Fungsi helper untuk upload
    function uploadFile($file, $target_dir, $allowed_ext, $max_size) {
        $file_name = $file['name'];
        $file_size = $file['size'];
        $file_tmp  = $file['tmp_name'];
        
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        // Cek ekstensi
        if (!in_array($ext, $allowed_ext)) {
            return ['status' => false, 'msg' => 'Format file harus JPG, PNG, atau WEBP'];
        }

        // Cek ukuran
        if ($file_size > $max_size) {
            return ['status' => false, 'msg' => 'Ukuran file maksimal 2MB'];
        }

        // Buat nama unik (agar tidak tertimpa)
        $new_name = uniqid() . '.' . $ext;
        $destination = $target_dir . $new_name;

        if (move_uploaded_file($file_tmp, $destination)) {
            return ['status' => true, 'name' => $new_name];
        } else {
            return ['status' => false, 'msg' => 'Gagal mengunggah file ke server'];
        }
    }

    // 3. Proses Upload KTP
    $upload_ktp = uploadFile($_FILES['foto_ktp'], 'assets/img/ktp_tenant/', $allowed_ext, $max_size);
    if (!$upload_ktp['status']) {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Foto KTP: ' . $upload_ktp['msg']];
        header("Location: gabung-tenant.php");
        exit();
    }


    // 5. Simpan ke Database
    $file_ktp_name    = $upload_ktp['name'];
    $file_produk_name = $upload_produk['name'];

    $query = "INSERT INTO tenant (nama_pemilik, nomor_wa, nama_toko, alamat_usaha, nib, foto_ktp, status) 
              VALUES ('$nama', '$wa', '$nama_toko', '$alamat', '$nib', '$file_ktp_name', 'pending')";

    if (mysqli_query($conn, $query)) {
        $_SESSION['alert'] = [
            'type' => 'success', 
            'message' => 'Pendaftaran berhasil! Mohon tunggu konfirmasi admin via WhatsApp.'
        ];
        header("Location: gabung-tenant.php");
    } else {
        $_SESSION['alert'] = ['type' => 'error', 'message' => 'Gagal menyimpan data ke database'];
        header("Location: gabung-tenant.php");
    }

} else {
    header("Location: gabung-tenant.php");
}