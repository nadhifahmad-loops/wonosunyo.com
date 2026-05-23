<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Tangkap data dari form (Pastikan 'name' di input HTML sesuai)
    $name    = htmlspecialchars($_POST['nama']);
    $email   = htmlspecialchars($_POST['email']);
    $message = htmlspecialchars($_POST['pesan']);

    // 2. Pengaturan Email Penerima
    $to      = "umkm@wonosunyo.id"; 
    $subject = "Pesan Baru: $name melalui Website UMKM";
    
    // 3. Konten Email (Format yang lebih rapi)
    $body = "Anda menerima pesan baru dari form kontak website.\n\n".
            "-----------------------------------\n".
            "Detail Pengirim:\n".
            "Nama  : $name\n".
            "Email : $email\n".
            "-----------------------------------\n\n".
            "Isi Pesan:\n$message\n\n".
            "-----------------------------------";

    // 4. Header Email
    // Penting: Gunakan email domain asli website Anda di 'From' agar tidak dianggap Spam oleh penyedia email
    $headers = "From: no-reply@wonosunyo.id" . "\r\n" . 
               "Reply-To: $email" . "\r\n" .
               "Content-Type: text/plain; charset=UTF-8" . "\r\n" .
               "X-Mailer: PHP/" . phpversion();

    // 5. Eksekusi Pengiriman
    // Catatan: Fungsi mail() memerlukan konfigurasi SMTP pada server/hosting
    if (mail($to, $subject, $body, $headers)) {
        // Set session sukses untuk dibaca oleh SweetAlert di halaman kontak
        $_SESSION['success'] = "Pesan Anda telah berhasil dikirim. Kami akan segera menghubungi Anda!";
        header("Location: hubungi-kami.php");
    } else {
        // Jika gagal, kirim notifikasi error
        $_SESSION['error'] = "Maaf, server gagal mengirim email. Silakan coba lagi nanti.";
        header("Location: hubungi-kami.php");
    }
    exit();
} else {
    header("Location: hubungi-kami.php");
    exit();
}