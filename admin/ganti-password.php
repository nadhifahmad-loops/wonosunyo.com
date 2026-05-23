<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/wonosunyo/config/database.php';

// Cek session
if (!isset($_SESSION['user_session']['id'])) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$user_id = (int) $_SESSION['user_session']['id'];
$success_message = '';
$error_message = '';

// Proses form ketika di-submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass_lama = $_POST['password_lama'] ?? '';
    $pass_baru = $_POST['password_baru'] ?? '';
    $pass_konfirmasi = $_POST['password_konfirmasi'] ?? '';

    // VALIDASI BASIC
    if (empty($pass_lama) || empty($pass_baru) || empty($pass_konfirmasi)) {
        $error_message = 'Semua field password wajib diisi';
    }
    // VALIDASI KONFIRMASI PASSWORD
    elseif ($pass_baru !== $pass_konfirmasi) {
        $error_message = 'Konfirmasi password tidak cocok';
    }
    // VALIDASI PANJANG PASSWORD
    elseif (strlen($pass_baru) < 6) {
        $error_message = 'Password minimal 6 karakter';
    }
    else {
        // AMBIL PASSWORD USER
        $stmt = mysqli_prepare($conn, "SELECT password FROM admin WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if (!$user) {
            $error_message = 'User tidak ditemukan';
        }
        // VERIFIKASI PASSWORD LAMA DENGAN MD5
        elseif (md5($pass_lama) !== $user['password']) {
            $error_message = 'Password lama salah';
        }
        // CEK PASSWORD BARU ≠ PASSWORD LAMA
        elseif (md5($pass_baru) === $user['password']) {
            $error_message = 'Password baru tidak boleh sama dengan password lama';
        }
        else {
            // HASH PASSWORD BARU DENGAN MD5
            $new_hash = md5($pass_baru);

            // UPDATE PASSWORD
            $stmtUpdate = mysqli_prepare($conn, "UPDATE admin SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmtUpdate, "si", $new_hash, $user_id);
            $update = mysqli_stmt_execute($stmtUpdate);

            if ($update) {
                $success_message = 'Password berhasil diperbarui';
                // Reset form
                $_POST = array();
            } else {
                $error_message = 'Gagal update password';
            }
        }
    }
}

// Include header & sidebar
include_once $_SERVER['DOCUMENT_ROOT'] . '/wonosunyo/admin/includes/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/wonosunyo/admin/includes/sidebar.php';
?>

<style>
.security-container {
    max-width: 600px;
    margin: 0 auto;
}

.security-header {
    background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
    color: white;
    padding: 32px;
    border-radius: 20px;
    text-align: center;
    margin-bottom: 30px;
    box-shadow: 0 10px 30px -5px rgba(30, 41, 59, 0.3);
}

.security-icon {
    width: 70px;
    height: 70px;
    background: rgba(255, 255, 255, 0.15);
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    margin-bottom: 16px;
    backdrop-filter: blur(10px);
}

.form-card {
    background: white;
    padding: 35px;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.form-group {
    margin-bottom: 24px;
}

.form-label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    margin-bottom: 10px;
    letter-spacing: 0.5px;
}

.form-label .required {
    color: #dc2626;
    margin-left: 4px;
}

.input-wrapper {
    position: relative;
}

.form-input {
    width: 100%;
    padding: 15px 50px 15px 18px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 15px;
    font-weight: 600;
    transition: all 0.2s;
    background: #f8fafc;
}

.form-input:focus {
    outline: none;
    border-color: #0a6b4e;
    background: white;
    box-shadow: 0 0 0 4px rgba(10, 107, 78, 0.1);
}

.toggle-password {
    position: absolute;
    right: 16px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #94a3b8;
    cursor: pointer;
    padding: 8px;
    transition: 0.2s;
    font-size: 18px;
}

.toggle-password:hover {
    color: #0a6b4e;
}

.btn-submit {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #0a6b4e 0%, #16a34a 100%);
    color: white;
    border: none;
    border-radius: 14px;
    font-weight: 800;
    font-size: 15px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.3s;
    box-shadow: 0 8px 20px -6px rgba(10, 107, 78, 0.4);
    margin-top: 28px;
}

.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 24px -8px rgba(10, 107, 78, 0.5);
}

.btn-submit:active {
    transform: translateY(0);
}

.alert {
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
    font-weight: 600;
}

.alert-success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #6ee7b7;
}

.alert-error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

.alert-info {
    background: #eff6ff;
    color: #1e40af;
    border: 1px solid #bfdbfe;
}

.match-message {
    margin-top: 8px;
    font-size: 13px;
    font-weight: 700;
}
</style>

<div class="content">
    <div class="security-container">
        <div class="security-header">
            <div class="security-icon">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h2 style="margin: 0 0 8px 0; font-size: 24px; font-weight: 800;">Keamanan Akun</h2>
            <p style="margin: 0; opacity: 0.9; font-size: 14px;">Kelola password untuk melindungi akun Anda</p>
        </div>

        <?php if ($success_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle" style="font-size: 18px;"></i>
            <span><?php echo htmlspecialchars($success_message); ?></span>
        </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle" style="font-size: 18px;"></i>
            <span><?php echo htmlspecialchars($error_message); ?></span>
        </div>
        <?php endif; ?>

        <div class="alert alert-info">
            <i class="fas fa-info-circle" style="font-size: 18px;"></i>
            <span>Gunakan kombinasi hurif dan angka agar password lebih kuat.</span>
        </div>

        <div class="form-card">
            <form method="POST" action="" onsubmit="return validateForm()">
                <div class="form-group">
                    <label class="form-label">Password Lama <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <input type="password" name="password_lama" id="passwordLama" class="form-input"
                            placeholder="Masukkan password saat ini" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('passwordLama')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password Baru <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <input type="password" id="passwordBaru" name="password_baru" class="form-input"
                            placeholder="Buat password baru (min. 6 karakter)" required minlength="6"
                            oninput="checkPasswordMatch()">
                        <button type="button" class="toggle-password" onclick="togglePassword('passwordBaru')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Konfirmasi Password Baru <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <input type="password" id="passwordKonfirmasi" name="password_konfirmasi" class="form-input"
                            placeholder="Ketik ulang password baru" required minlength="6"
                            oninput="checkPasswordMatch()">
                        <button type="button" class="toggle-password" onclick="togglePassword('passwordKonfirmasi')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div id="matchMessage" class="match-message"></div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-lock"></i>
                    <span>Update Password</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// Fungsi untuk melihat/sembunyikan password
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const btn = input.nextElementSibling.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        btn.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        btn.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

// Fungsi validasi kecocokan password
function checkPasswordMatch() {
    const passBaru = document.getElementById('passwordBaru').value;
    const konfirmasi = document.getElementById('passwordKonfirmasi').value;
    const msg = document.getElementById('matchMessage');

    if (konfirmasi === "") {
        msg.textContent = "";
        return;
    }

    if (passBaru === konfirmasi) {
        msg.textContent = "✓ Password cocok";
        msg.style.color = "#059669";
    } else {
        msg.textContent = "✗ Password tidak cocok";
        msg.style.color = "#dc2626";
    }
}

// Validasi sebelum submit
function validateForm() {
    const passBaru = document.getElementById('passwordBaru').value;
    const konfirmasi = document.getElementById('passwordKonfirmasi').value;

    if (passBaru !== konfirmasi) {
        alert('Konfirmasi password tidak cocok!');
        return false;
    }

    if (passBaru.length < 6) {
        alert('Password minimal 6 karakter!');
        return false;
    }

    return true;
}
</script>

<?php
// Include footer jika ada
// include_once $_SERVER['DOCUMENT_ROOT'] . '/wonosunyo/admin/includes/footer.php';
?>