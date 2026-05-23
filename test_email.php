<?php
require_once __DIR__ . '/config/email_config.php';

$test_email = 'ahmadnadhif2702@gmail.com'; // GANTI dengan email Anda
$subject = 'Test Email - UMKM Wonosunyo';
$body = '<h1>Test Email</h1><p>Jika Anda menerima email ini, SMTP sudah bekerja!</p>';

if (send_email($test_email, $subject, $body)) {
    echo "✅ Email sent successfully! Check your inbox.";
} else {
    echo "❌ Email failed to send. Check error logs.";
}
?>