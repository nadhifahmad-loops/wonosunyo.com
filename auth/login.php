<?php
session_start();
include '../config/database.php';

$error = '';
$success = '';

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    setcookie('remember_username', '', time() - 3600, '/');
    setcookie('remember_token', '', time() - 3600, '/');
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_GET['reset']) && $_GET['reset'] == 'success') {
    $success = "Password berhasil direset. Silakan login dengan password baru Anda.";
}

if (!isset($_SESSION['user_session']) && isset($_COOKIE['remember_token']) && isset($_COOKIE['remember_username'])) {
    $token = $_COOKIE['remember_token'];
    $username = $_COOKIE['remember_username'];
    
    $stmt = mysqli_prepare($conn, "SELECT id, username, role FROM admin WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        if (md5($username . $row['id']) === $token) {
            $_SESSION['user_session'] = [
                'id' => $row['id'],
                'username' => $row['username'],
                'role' => $row['role']
            ];
            
            if ($row['role'] == 'admin') {
                header("Location: ../admin/dashboard.php");
            } elseif ($row['role'] == 'kasir') {
                header("Location: ../kasir/opening.php");
            }
            exit;
        }
    }
}

if (isset($_POST['login'])) {
    $u = trim($_POST['username']);
    $p = trim($_POST['password']);
    $remember = isset($_POST['remember']);

    if ($u == '' || $p == '') {
        $error = "Username dan password wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, username, password, role FROM admin WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $u);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($row = mysqli_fetch_assoc($result)) {
            $is_password_correct = false;
            $needs_upgrade = false;
            
            if (password_verify($p, $row['password'])) {
                $is_password_correct = true;
            } elseif (md5($p) == $row['password']) {
                $is_password_correct = true;
                $needs_upgrade = true;
            }

            if ($is_password_correct) {
                if ($needs_upgrade) {
                    $new_hash = password_hash($p, PASSWORD_DEFAULT);
                    $update_stmt = mysqli_prepare($conn, "UPDATE admin SET password = ? WHERE id = ?");
                    mysqli_stmt_bind_param($update_stmt, "si", $new_hash, $row['id']);
                    mysqli_stmt_execute($update_stmt);
                }
                
                $_SESSION['user_session'] = [
                    'id' => $row['id'],
                    'username' => $row['username'],
                    'role' => $row['role']
                ];

                if ($remember) {
                    $token = md5($row['username'] . $row['id']);
                    setcookie('remember_username', $row['username'], time() + (86400 * 30), '/');
                    setcookie('remember_token', $token, time() + (86400 * 30), '/');
                } else {
                    setcookie('remember_username', '', time() - 3600, '/');
                    setcookie('remember_token', '', time() - 3600, '/');
                }

                if ($row['role'] == 'admin') {
                    header("Location: ../admin/dashboard.php");
                } elseif ($row['role'] == 'kasir') {
                    header("Location: ../kasir/opening.php");
                }
                exit;
            } else {
                $error = "Password yang Anda masukkan salah.";
            }
        } else {
            $error = "Username tidak ditemukan.";
        }
    }
}

$remembered_username = isset($_COOKIE['remember_username']) ? $_COOKIE['remember_username'] : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Login Admin - UMKM Wonosunyo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    html,
    body {
        height: 100vh;
        overflow: hidden;
    }

    body {
        background: linear-gradient(135deg, #0a6b4e 0%, #0f8f68 50%, #14a67d 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        position: relative;
    }

    body::before,
    body::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        opacity: 0.1;
        pointer-events: none;
    }

    body::before {
        width: 300px;
        height: 300px;
        background: white;
        top: -150px;
        right: -75px;
        animation: float 6s ease-in-out infinite;
    }

    body::after {
        width: 250px;
        height: 250px;
        background: white;
        bottom: -125px;
        left: -65px;
        animation: float 8s ease-in-out infinite reverse;
    }

    @keyframes float {

        0%,
        100% {
            transform: translateY(0) rotate(0deg);
        }

        50% {
            transform: translateY(-15px) rotate(5deg);
        }
    }

    .login-container {
        background: #fff;
        width: 90vw;
        max-width: 420px;
        height: auto;
        max-height: 100vh;
        border-radius: 0;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        overflow-y: auto;
        overflow-x: hidden;
        animation: slideUp 0.6s ease;
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .login-header {
        background: linear-gradient(135deg, #0a6b4e, #0f8f68);
        padding: 25px 20px;
        text-align: center;
        color: white;
        flex-shrink: 0;
    }

    .login-header .logo {
        width: 65px;
        height: 65px;
        background: white;
        border-radius: 50%;
        margin: 0 auto 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        color: #0a6b4e;
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
    }

    .login-header h2 {
        margin: 0 0 5px;
        font-size: 23px;
        font-weight: 600;
    }

    .login-header p {
        margin: 0;
        font-size: 12px;
        opacity: 0.95;
    }

    .login-body {
        padding: 20px;
        flex: 1;
        overflow-y: auto;
    }

    .alert {
        padding: 11px 14px;
        border-radius: 10px;
        font-size: 12px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .alert-error {
        background: #fee;
        color: #c00;
        border-left: 4px solid #c00;
    }

    .alert-success {
        background: #e8f5e9;
        color: #2e7d32;
        border-left: 4px solid #4caf50;
    }

    .alert i {
        font-size: 14px;
    }

    .form-group {
        position: relative;
        margin-bottom: 16px;
    }

    .form-group label {
        display: block;
        margin-bottom: 6px;
        color: #333;
        font-size: 13px;
        font-weight: 500;
    }

    .input-wrapper {
        position: relative;
    }

    .input-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #999;
        font-size: 14px;
        pointer-events: none;
    }

    .form-group input[type="text"],
    .form-group input[type="password"] {
        width: 100%;
        padding: 11px 40px 11px 38px;
        border-radius: 8px;
        border: 2px solid #e0e0e0;
        font-size: 13px;
        transition: all 0.3s;
        background: #fafafa;
    }

    .form-group input:focus {
        outline: none;
        border-color: #0a6b4e;
        background: white;
        box-shadow: 0 0 0 3px rgba(10, 107, 78, 0.1);
    }

    .toggle-password {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        font-size: 15px;
        color: #999;
        padding: 5px;
    }

    .form-options {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 18px;
        font-size: 13px;
    }

    .remember-me {
        display: flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
    }

    .remember-me input[type="checkbox"] {
        width: 16px;
        height: 16px;
        cursor: pointer;
        accent-color: #0a6b4e;
    }

    .remember-me label {
        cursor: pointer;
        color: #555;
        margin: 0;
    }

    .forgot-password {
        color: #0a6b4e;
        text-decoration: none;
        font-weight: 500;
    }

    .login-btn {
        width: 100%;
        background: linear-gradient(135deg, #0a6b4e, #0f8f68);
        color: #fff;
        border: none;
        padding: 13px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        box-shadow: 0 4px 10px rgba(10, 107, 78, 0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
    }

    .login-btn:hover {
        background: linear-gradient(135deg, #085c42, #0a6b4e);
        transform: translateY(-1px);
    }

    .login-footer {
        text-align: center;
        font-size: 11px;
        color: #999;
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px solid #e0e0e0;
    }

    .login-footer i {
        color: #e74c3c;
        font-size: 10px;
    }

    .login-container::-webkit-scrollbar,
    .login-body::-webkit-scrollbar {
        width: 5px;
    }

    .login-container::-webkit-scrollbar-thumb,
    .login-body::-webkit-scrollbar-thumb {
        background: #0a6b4e;
        border-radius: 3px;
    }

    @media (min-width: 481px) {
        .login-container {
            border-radius: 16px;
            max-height: 85vh;
        }
    }

    @media (max-height: 600px) {
        .login-header {
            padding: 18px 15px;
        }

        .login-header .logo {
            width: 55px;
            height: 55px;
            font-size: 28px;
        }

        .login-body {
            padding: 15px;
        }

        .form-group {
            margin-bottom: 12px;
        }
    }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <i class="fa-solid fa-store"></i>
            </div>
            <h2>Selamat Datang</h2>
            <p>UMKM Wonosunyo Management System</p>
        </div>

        <div class="login-body">
            <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
            <?php endif; ?>

            <form method="post" onsubmit="return validateLogin()">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <input type="text" name="username" id="username" placeholder="Masukkan username"
                            autocomplete="username" value="<?= htmlspecialchars($remembered_username) ?>" required>
                        <i class="fa-solid fa-user input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" name="password" id="password" placeholder="Masukkan password"
                            autocomplete="current-password" required>
                        <i class="fa-solid fa-lock input-icon"></i>
                        <span class="toggle-password" onclick="togglePassword()">
                            <i class="fa-solid fa-eye"></i>
                        </span>
                    </div>
                </div>

                <div class="form-options">
                    <div class="remember-me">
                        <input type="checkbox" name="remember" id="remember"
                            <?= $remembered_username ? 'checked' : '' ?>>
                        <label for="remember">Ingat saya</label>
                    </div>
                    <a href="forgot-password-email.php" class="forgot-password">Lupa Password?</a>
                </div>

                <button type="submit" class="login-btn" name="login">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Masuk</span>
                </button>
            </form>

            <div class="login-footer">
                <p>Made with <i class="fa-solid fa-heart"></i> for UMKM Wonosunyo</p>
                <p>&copy; <?= date('Y') ?> All Rights Reserved</p>
            </div>
        </div>
    </div>

    <script>
    function validateLogin() {
        const u = document.getElementById('username').value.trim();
        const p = document.getElementById('password').value.trim();
        if (!u || !p) {
            alert('Username dan password wajib diisi!');
            return false;
        }
        return true;
    }

    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const icon = document.querySelector('.toggle-password i');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.className = 'fa-solid fa-eye-slash';
        } else {
            passwordInput.type = 'password';
            icon.className = 'fa-solid fa-eye';
        }
    }
    </script>
</body>

</html>