<?php
session_start();

// Proteksi Kasir
if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'kasir') {
    header("Location: ../auth/login.php");
    exit;
}

include '../config/database.php';
date_default_timezone_set('Asia/Jakarta');

$user_id = $_SESSION['user_session']['id'];
$kasir_name = $_SESSION['user_session']['nama_lengkap'] ?? $_SESSION['user_session']['username'];
$today = date('Y-m-d');
$page = $_GET['page'] ?? 'dashboard';

// Cek Sesi Kasir
// Cari sesi TERAKHIR milik user ini yang statusnya masih 'buka'
$qCheck = mysqli_query($conn, "SELECT * FROM kasir_session WHERE user_id = $user_id AND status = 'buka' ORDER BY tanggal_buka DESC LIMIT 1");
$sessionAktif = mysqli_fetch_assoc($qCheck);

// VALIDASI: Jika ada sesi terbuka dari hari sebelumnya, paksa tutup dulu
$harusTutupDulu = false;
if ($sessionAktif) {
    $tanggal_sesi = date('Y-m-d', strtotime($sessionAktif['tanggal_buka']));
    if ($tanggal_sesi < $today) {
        $harusTutupDulu = true;
    }
}

// Session hanya aktif jika belum expired (masih hari yang sama)
$isSessionActive = ($sessionAktif && !$harusTutupDulu) ? true : false;

// Ambil saldo awal dari sesi yang sedang berjalan
$saldo_awal = $isSessionActive ? $sessionAktif['saldo_awal'] : 0;
$waktu_buka_sesi = $sessionAktif ? $sessionAktif['tanggal_buka'] : date('Y-m-d H:i:s');

// Hitung Total Penjualan sejak sesi dibuka sampai sekarang
$qPenjualan = mysqli_query($conn, "
    SELECT COALESCE(SUM(total_harga), 0) as total 
    FROM transaksi 
    WHERE kasir_id = '$user_id' 
    AND created_at >= '$waktu_buka_sesi' 
    AND status = 'paid'
");
$resultPenjualan = mysqli_fetch_assoc($qPenjualan);
$total_penjualan = $resultPenjualan['total'];

// Hitung Total Kas Masuk (Manual) selama sesi aktif
$qKasMasuk = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) as total 
    FROM kas 
    WHERE kasir_id = '$user_id' 
    AND sumber = 'manual'
    AND jenis = 'masuk'
    AND tanggal >= '$waktu_buka_sesi'
");
$total_kas_masuk = mysqli_fetch_assoc($qKasMasuk)['total'];

// Hitung Total Kas Keluar (Manual) selama sesi aktif
$qKasKeluar = mysqli_query($conn, "
    SELECT COALESCE(SUM(jumlah), 0) as total 
    FROM kas 
    WHERE kasir_id = '$user_id' 
    AND sumber = 'manual'
    AND jenis = 'keluar'
    AND tanggal >= '$waktu_buka_sesi'
");
$total_kas_keluar = mysqli_fetch_assoc($qKasKeluar)['total'];

// Rumus Saldo Akhir Sistem
$saldo_akhir_sistem = ($saldo_awal + $total_penjualan + $total_kas_masuk) - $total_kas_keluar;

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="content">
    <?php 
    switch ($page) {
        case 'pelanggan':
            include 'konten/pelanggan.php';
            break;
        case 'laporan':
            include 'konten/laporan.php';
            break;
        case 'password':
            include 'konten/password.php';
            break;
        case 'riwayat':
            include 'konten/riwayat.php';
            break;
        default:
            include 'konten/dashboard.php';
            break;
    }
    ?>
</div>

<?php include 'konten/modals.php'; ?>

<script>
// ===========================================
// JAVASCRIPT UNTUK opening.php
// Dengan validasi pergantian hari
// ===========================================

// Variable PHP ke JS
const harusTutupDulu = <?php echo $harusTutupDulu ? 'true' : 'false'; ?>;
const sessionAktifData = <?php echo $sessionAktif ? json_encode([
    'tanggal_buka' => $sessionAktif['tanggal_buka'],
    'saldo_awal' => $sessionAktif['saldo_awal']
]) : 'null'; ?>;

// Fungsi Modal
function showKasMasukModal() {
    document.getElementById('modalKasMasuk').classList.add('show');
}

function showKasKeluarModal() {
    document.getElementById('modalKasKeluar').classList.add('show');
}

function showCloseModal() {
    document.getElementById('modalTutupKasir').classList.add('show');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('show');
    const form = document.querySelector(`#${id} form`);
    if (form) form.reset();
}

// Hitung Selisih Uang
function calculateSelisih() {
    const fisik = parseInt(document.getElementById('totalUangFisik').value) || 0;
    const sistem = <?= $saldo_akhir_sistem ?>;
    const selisih = fisik - sistem;

    const box = document.getElementById('boxSelisih');
    const text = document.getElementById('textSelisih');
    const alasan = document.getElementById('alasanSelisih');

    if (fisik > 0) {
        box.style.display = 'block';
        if (selisih === 0) {
            box.style.background = '#ecfdf5';
            text.style.color = '#059669';
            text.innerHTML = '<i class="fas fa-check-circle"></i> Saldo Sesuai';
            alasan.style.display = 'none';
            alasan.required = false;
        } else {
            box.style.background = '#fff7ed';
            text.style.color = '#ea580c';
            text.innerHTML =
                `<i class="fas fa-exclamation-triangle"></i> Selisih: Rp ${new Intl.NumberFormat('id-ID').format(Math.abs(selisih))} ${selisih > 0 ? '(Lebih)' : '(Kurang)'}`;
            alasan.style.display = 'block';
            alasan.required = true;
        }
    } else {
        box.style.display = 'none';
    }
}

// Submit Kas Masuk
async function submitKasMasuk(e) {
    e.preventDefault();

    const jumlah = parseInt(e.target.jumlah.value);
    const keterangan = e.target.keterangan.value.trim();

    if (!jumlah || jumlah <= 0) {
        Swal.fire('Perhatian', 'Jumlah harus lebih dari 0', 'warning');
        return;
    }

    if (!keterangan) {
        Swal.fire('Perhatian', 'Keterangan harus diisi', 'warning');
        return;
    }

    const formData = new FormData(e.target);
    formData.append('jenis', 'masuk');

    Swal.fire({
        title: 'Memproses...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    try {
        const response = await fetch('ajax/save_kas.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const text = await response.text();
        console.log("Raw Response:", text);

        let res;
        try {
            res = JSON.parse(text);
        } catch (parseError) {
            console.error("Parse Error:", parseError);
            console.error("Response text:", text);
            throw new Error('Response bukan JSON valid. Mungkin ada error PHP.');
        }

        if (res.success) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: res.message,
                timer: 2000,
                showConfirmButton: false
            }).then(() => location.reload());
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: res.message || 'Terjadi kesalahan',
                footer: res.code ? `Error Code: ${res.code}` : ''
            });
        }
    } catch (err) {
        console.error("Error Detail:", err);
        Swal.fire({
            icon: 'error',
            title: 'Error Sistem',
            html: `
                <p>Gagal memproses data.</p>
                <small style="color: #666;">
                    Kemungkinan penyebab:<br>
                    1. File save_kas.php tidak ditemukan<br>
                    2. Path database.php salah<br>
                    3. Session expired<br>
                    4. Error di PHP (cek browser console)
                </small>
            `,
            confirmButtonText: 'OK'
        });
    }
}

// Submit Kas Keluar
async function submitKasKeluar(e) {
    e.preventDefault();

    const jumlah = parseInt(e.target.jumlah.value);
    const keterangan = e.target.keterangan.value.trim();

    if (!jumlah || jumlah <= 0) {
        Swal.fire('Perhatian', 'Jumlah harus lebih dari 0', 'warning');
        return;
    }

    if (!keterangan) {
        Swal.fire('Perhatian', 'Keterangan harus diisi', 'warning');
        return;
    }

    const formData = new FormData(e.target);
    formData.append('jenis', 'keluar');

    Swal.fire({
        title: 'Memproses...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    try {
        const response = await fetch('ajax/save_kas.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const text = await response.text();
        console.log("Raw Response:", text);

        let res;
        try {
            res = JSON.parse(text);
        } catch (parseError) {
            console.error("Parse Error:", parseError);
            throw new Error('Response bukan JSON valid');
        }

        if (res.success) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Kas keluar telah dicatat',
                timer: 2000,
                showConfirmButton: false
            }).then(() => location.reload());
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: res.message || 'Terjadi kesalahan'
            });
        }
    } catch (err) {
        console.error("Error Detail:", err);
        Swal.fire({
            icon: 'error',
            title: 'Error Sistem',
            text: 'Gagal memproses data. Periksa console untuk detail.'
        });
    }
}

// Submit Tutup Kasir
async function submitClosing(e) {
    e.preventDefault();
    const fisik = parseInt(document.getElementById('totalUangFisik').value);
    const sistem = <?= $saldo_akhir_sistem ?>;
    const selisih = fisik - sistem;
    const alasan = document.getElementById('alasanSelisih').value;

    if (selisih !== 0 && !alasan) {
        Swal.fire('Perhatian', 'Harap berikan alasan untuk selisih kas', 'warning');
        return;
    }

    const result = await Swal.fire({
        title: 'Konfirmasi Tutup Kasir',
        html: `
            <div style="text-align: left; padding: 10px; font-size: 14px;">
                <p>Modal Awal: Rp <?= number_format($saldo_awal, 0, ',', '.') ?></p>
                <p>Penjualan: + Rp <?= number_format($total_penjualan, 0, ',', '.') ?></p>
                <p>Kas Masuk: + Rp <?= number_format($total_kas_masuk, 0, ',', '.') ?></p>
                <p>Kas Keluar: - Rp <?= number_format($total_kas_keluar, 0, ',', '.') ?></p>
                <hr>
                <p><strong>Saldo Sistem:</strong> Rp ${sistem.toLocaleString('id-ID')}</p>
                <p><strong>Uang Fisik:</strong> Rp ${fisik.toLocaleString('id-ID')}</p>
                <p><strong>Selisih:</strong> <span style="color:${selisih < 0 ? 'red' : 'green'}">
                    Rp ${Math.abs(selisih).toLocaleString('id-ID')} ${selisih > 0 ? '(Lebih)' : selisih < 0 ? '(Kurang)' : '(Sesuai)'}
                </span></p>
            </div>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Tutup Kasir',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0a6b4e'
    });

    if (result.isConfirmed) {
        const formData = new FormData();
        formData.append('total_fisik', fisik);
        formData.append('selisih', selisih);
        formData.append('alasan_selisih', alasan);

        try {
            const response = await fetch('ajax/kasir_close.php', {
                method: 'POST',
                body: formData
            });
            const res = await response.json();
            if (res.success) {
                Swal.fire('Berhasil!', 'Kasir telah ditutup', 'success').then(() => location.reload());
            } else {
                Swal.fire('Gagal', res.message || 'Terjadi kesalahan', 'error');
            }
        } catch (err) {
            Swal.fire('Error', 'Gagal memproses data', 'error');
        }
    }
}

// Handle Mode Kasir - DENGAN VALIDASI PERGANTIAN HARI
async function handleModeKasir() {
    const isSessionActive = <?php echo $isSessionActive ? 'true' : 'false'; ?>;

    // Jika ada sesi aktif (hari yang sama), langsung ke dashboard
    if (isSessionActive) {
        window.location.href = 'dashboard.php';
        return;
    }

    // JIKA ADA SESI KEMARIN YANG BELUM DITUTUP
    if (harusTutupDulu && sessionAktifData) {
        const tglBuka = new Date(sessionAktifData.tanggal_buka);
        const hariKemarin = tglBuka.toLocaleDateString('id-ID', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });

        const result = await Swal.fire({
            icon: 'warning',
            title: 'Ada Sesi Kasir yang Belum Ditutup!',
            html: `
                <div style="text-align: left; padding: 15px; background: #fff3cd; border-radius: 8px; margin: 15px 0;">
                    <p style="margin: 0 0 10px 0; font-weight: 700; color: #856404;">
                        <i class="fas fa-exclamation-triangle"></i> Informasi Sesi Sebelumnya:
                    </p>
                    <p style="margin: 5px 0; font-size: 14px;">
                        📅 <strong>Tanggal Buka:</strong> ${hariKemarin}
                    </p>
                    <p style="margin: 5px 0; font-size: 14px;">
                        💰 <strong>Modal Awal:</strong> Rp ${parseInt(sessionAktifData.saldo_awal).toLocaleString('id-ID')}
                    </p>
                </div>
                <p style="color: #dc2626; font-weight: 700; margin-top: 15px;">
                    ⚠️ Anda harus menutup kasir dari sesi sebelumnya terlebih dahulu sebelum membuka sesi baru!
                </p>
                <p style="color: #64748b; font-size: 13px; margin-top: 10px;">
                    Klik tombol "Rekap & Tutup Kasir" di bawah untuk melanjutkan.
                </p>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-file-invoice"></i> Rekap & Tutup Kasir',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            allowOutsideClick: false
        });

        if (result.isConfirmed) {
            // Buka modal tutup kasir
            showCloseModal();
        }
        return;
    }

    // JIKA TIDAK ADA SESI AKTIF, BUKA SESI BARU
    const {
        value: saldoAwal
    } = await Swal.fire({
        title: 'Buka Sesi Kasir Baru',
        html: `
            <p style="color: #64748b; margin-bottom: 15px;">
                Masukkan saldo awal (modal) untuk memulai sesi kasir hari ini
            </p>
            <p style="color: #94a3b8; font-size: 12px; font-style: italic;">
                💡 Isi 0 jika tidak ada modal awal
            </p>
        `,
        input: 'number',
        inputAttributes: {
            min: 0,
            step: 1000,
            placeholder: 'Contoh: 500000'
        },
        inputValue: 0,
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-door-open"></i> Buka Kasir',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0a6b4e',
        inputValidator: (value) => {
            if (value === "" || parseFloat(value) < 0) {
                return 'Saldo awal harus diisi (minimal 0)!';
            }
        }
    });

    if (saldoAwal !== undefined) {
        try {
            const formData = new FormData();
            formData.append('saldo_awal', saldoAwal);

            const response = await fetch('ajax/kasir_open.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil Membuka Sesi Kasir! 🎉',
                    html: `
                        <p style="font-size: 14px; color: #64748b;">
                            Sesi kasir dibuka dengan modal awal:<br>
                            <strong style="font-size: 20px; color: #0a6b4e;">
                                Rp ${parseInt(saldoAwal).toLocaleString('id-ID')}
                            </strong>
                        </p>
                    `,
                    timer: 2500,
                    showConfirmButton: false,
                    timerProgressBar: true
                }).then(() => {
                    window.location.href = 'dashboard.php';
                });
            } else {
                Swal.fire('Gagal', result.message, 'error');
            }
        } catch (error) {
            Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
        }
    }
}

// Auto-check saat halaman dimuat
document.addEventListener('DOMContentLoaded', function() {
    // Jika ada sesi yang harus ditutup, tampilkan notifikasi
    if (harusTutupDulu && sessionAktifData) {
        const tglBuka = new Date(sessionAktifData.tanggal_buka);
        const hariKemarin = tglBuka.toLocaleDateString('id-ID', {
            dateStyle: 'full'
        });

        // Toast notification
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'warning',
            title: 'Peringatan!',
            text: `Ada sesi kasir dari ${hariKemarin.split(',')[0]} yang belum ditutup`,
            showConfirmButton: false,
            timer: 5000,
            timerProgressBar: true
        });
    }
});
</script>
</body>

</html>