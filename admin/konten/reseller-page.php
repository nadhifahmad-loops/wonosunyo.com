<?php
session_start();
include '../../partials/auth.php';
include '../../config/database.php';
$page = "Halaman Pendaftaran";
include '../includes/header.php';
include '../includes/sidebar.php';

// Pastikan hanya admin yang bisa akses
if ($_SESSION['user_session']['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit;
}

function getSetting($conn, $name, $default = '') {
    $q = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting='$name' LIMIT 1");
    $d = mysqli_fetch_assoc($q);
    return $d ? $d['nilai'] : $default;
}

// Ambil Banner untuk Reseller dan Tenant
$resellerImg = getSetting($conn, 'reseller_banner', 'assets/img/default-bg.jpg');
$tenantImg   = getSetting($conn, 'tenant_banner', 'assets/img/default-bg.jpg');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    function uploadImage($file, $settingName) {
        global $conn;

        if (!$file['tmp_name']) return;

        // Validasi Ukuran (2MB)
        if ($file['size'] > 2 * 1024 * 1024) return;

        // Validasi Tipe
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array(mime_content_type($file['tmp_name']), $allowed)) return;

        // Hapus file lama jika ada
        $old_img = getSetting($conn, $settingName);
        if ($old_img && file_exists('../../' . $old_img)) {
            // Jangan hapus jika itu file default
            if (!strpos($old_img, 'default-')) {
                unlink('../../' . $old_img);
            }
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $settingName . '-' . time() . '.' . $ext;
        $path = 'assets/img/' . $filename;
        $target = '../../' . $path;

        if (move_uploaded_file($file['tmp_name'], $target)) {
            mysqli_query($conn, "UPDATE settings SET nilai='$path' WHERE nama_setting='$settingName'");
        }
    }

    // Jalankan upload untuk kedua banner
    if (isset($_FILES['reseller_image'])) uploadImage($_FILES['reseller_image'], 'reseller_banner');
    if (isset($_FILES['tenant_image'])) uploadImage($_FILES['tenant_image'], 'tenant_banner');

    echo "<script>
        sessionStorage.setItem('success','1');
        location.href='';
    </script>";
    exit;
}
?>
<div class="content">
    <div class="page-header">
        <h2 class="title">Edit Konten Halaman Pendaftaran</h2>
        <div class="form-actions">
            <button type="submit" class="btn-save top-save" form="contentForm">
                Simpan Perubahan
            </button>
        </div>
    </div>

    <form method="post" enctype="multipart/form-data" id="contentForm">
        <div class="content-grid">

            <div class="form-card">
                <h4>Banner Halaman Reseller</h4>
                <p class="form-hint">Tampil di halaman pendaftaran reseller. Rekomendasi 1920×1080.</p>
                <div class="img-picker large">
                    <img src="../../<?= $resellerImg ?>?v=<?= time() ?>" id="resellerPreview">
                    <input type="file" name="reseller_image" accept="image/*" hidden>
                </div>
            </div>

            <div class="form-card">
                <h4>Banner Halaman Tenant (UMKM)</h4>
                <p class="form-hint">Tampil di halaman pendaftaran tenant baru. Rekomendasi 1920×1080.</p>
                <div class="img-picker large">
                    <img src="../../<?= $tenantImg ?>?v=<?= time() ?>" id="tenantPreview">
                    <input type="file" name="tenant_image" accept="image/*" hidden>
                </div>
            </div>

        </div>
    </form>
</div>

<style>
.title {
    margin: 0;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin: 9px 0 30px;
    top: 20px;
    z-index: 10;
    background: #f6f8fa;
    padding: 10px 0;
}

#contentForm {
    max-width: none;
    width: 100%;
}

.content-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    margin-bottom: 150px;
}

@media (max-width: 900px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
}

.form-card {
    background: #fff;
    padding: 22px;
    border-radius: 14px;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
}

.form-card h4 {
    margin-bottom: 6px;
    font-size: 16px;
    color: #0a6b4e;
}

.form-hint {
    font-size: 12px;
    color: #666;
    margin-bottom: 12px;
}

.img-picker {
    position: relative;
    cursor: pointer;
    border-radius: 12px;
    overflow: hidden;
    border: 2px dashed #cfd8dc;
}

.img-picker.large img {
    height: 260px;
}

.img-picker img {
    width: 100%;
    height: 180px;
    object-fit: cover;
    transition: 0.3s;
}

.img-picker:hover img {
    filter: brightness(0.85);
}

.img-picker::after {
    content: "Klik untuk mengganti gambar";
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: #fff;
    background: rgba(0, 0, 0, 0.35);
    opacity: 0;
    transition: 0.3s;
}

.img-picker:hover::after {
    opacity: 1;
}

/* ACTION BAR */

/* SIMPAN */
.btn-save {
    background: #0a6b4e;
    color: #fff;
    border: none;
    padding: 12px 18px;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .15);
}

.btn-save:hover {
    background: #095c42;
}

/* RESPONSIVE */
@media(max-width:768px) {
    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .top-save {
        text-align: center;
    }
}
</style>

<script>
document.querySelectorAll('.img-picker').forEach(picker => {
    const input = picker.querySelector('input');
    const img = picker.querySelector('img');

    picker.addEventListener('click', () => input.click());

    input.addEventListener('change', () => {
        const file = input.files[0];
        if (!file) return;

        // VALIDASI
        if (!file.type.startsWith('image/')) {
            Swal.fire('Error', 'File harus berupa gambar', 'error');
            input.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            Swal.fire('Error', 'Ukuran maksimal 2MB', 'error');
            input.value = '';
            return;
        }

        // PREVIEW + KOMPRES
        const reader = new FileReader();
        reader.onload = e => {
            const image = new Image();
            image.onload = () => {
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d');

                const maxW = 1920;
                const scale = Math.min(maxW / image.width, 1);

                canvas.width = image.width * scale;
                canvas.height = image.height * scale;

                ctx.drawImage(image, 0, 0, canvas.width, canvas.height);

                img.src = canvas.toDataURL('image/jpeg', 0.85);
            };
            image.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
});
</script>


<script>
if (sessionStorage.getItem('success')) {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Konten berhasil diperbarui',
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true
    });
    sessionStorage.removeItem('success');
}

if (sessionStorage.getItem('error')) {
    Swal.fire({
        icon: 'error',
        title: 'Gagal',
        text: sessionStorage.getItem('error'),
        confirmButtonColor: '#0a6b4e'
    });
    sessionStorage.removeItem('error');
}
</script>