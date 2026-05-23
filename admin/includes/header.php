<?php
$username = $_SESSION['user_session']['username'] ?? 'Admin';
$initial  = strtoupper(substr($username, 0, 1));
$page     = $page ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
    :root {
        --sidebar-width: 240px;
        --header-height: 65px;
        --brand-green: #0a6b4e;
    }

    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
    }


    /* HEADER */
    .admin-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0 30px;
        height: var(--header-height);
        background: rgba(255, 255, 255, .9);
        backdrop-filter: blur(10px);
        border-bottom: 1px solid #e2e8f0;
        position: fixed;
        top: 0;
        left: var(--sidebar-width);
        right: 0;
        z-index: 998;
    }

    /* PAGE INFO */
    .page-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .status-dot {
        width: 8px;
        height: 8px;
        background: #22c55e;
        border-radius: 50%;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, .2);
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        50% {
            opacity: .5
        }
    }

    .page-title {
        font-size: 16px;
        font-weight: 700;
        color: var(--text-main);
    }

    /* PROFILE */
    .profile {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 6px 12px;
        border-radius: 10px;
        cursor: pointer;
        position: relative;
    }

    .profile:hover {
        background: #f1f5f9
    }

    .profile-info {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        margin: 10px 0 15px;
        background: rgba(255, 255, 255, .12);
        border-radius: 12px;
        color: #fff;
    }

    .profile-info .avatar {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #fff;
        color: #0a6b4e;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        font-weight: bold;
    }

    .profile-info .info {
        line-height: 1.2;
    }

    .profile-info .info .name {
        font-weight: 700;
        font-size: 14px;
    }

    .profile-info .info .role {
        font-size: 12px;
        opacity: .8;
    }

    /* profile bawah */
    .profile-bottom {
        margin-top: auto;
        padding-top: 15px;
        border-top: 1px solid rgba(255, 255, 255, .15);
    }


    .profile-name {
        font-size: 13px;
        font-weight: 700;
    }

    .profile-role {
        font-size: 10px;
        color: #64748b;
    }

    .avatar {
        width: 34px;
        height: 34px;
        background: var(--brand-green);
        color: #fff;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
    }

    /* DROPDOWN */
    .profile-dropdown {
        position: absolute;
        top: 55px;
        right: 0;
        width: 200px;
        background: #fff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 10px 25px rgba(0, 0, 0, .1);
        padding: 8px;
        opacity: 0;
        pointer-events: none;
        transform: translateY(10px);
        transition: .2s;
    }

    .profile.open .profile-dropdown {
        opacity: 1;
        pointer-events: auto;
        transform: translateY(0);
    }

    .dropdown-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
    }

    .dropdown-link:hover {
        background: #f1f5f9;
        color: var(--brand-green);
    }

    .dropdown-link.logout {
        color: #e11d48;
        border-top: 1px solid #f1f5f9;
        margin-top: 5px;
    }
    </style>
</head>

<body>

    <header class="admin-header">
        <div class="page-info">
            <div class="status-dot"></div>
            <span class="page-title"><?= htmlspecialchars($page) ?></span>
        </div>

        <div class="profile" id="profileToggle">
            <div class="avatar"><?= $initial ?></div>

            <div>
                <div class="profile-name"><?= htmlspecialchars($username) ?></div>
                <div class="profile-role">Administrator</div>
            </div>

            <i class="fas fa-chevron-down" style="font-size:10px;color:#94a3b8"></i>

            <div class="profile-dropdown">
                <a href="<?= BASE_URL ?>ganti-password.php" class="dropdown-link">
                    <i class="fas fa-shield-alt"></i> Keamanan
                </a>
                <a href="javascript:void(0)" onclick="confirmLogout()" class="dropdown-link logout">
                    <i class="fas fa-power-off"></i> Logout
                </a>
            </div>
        </div>

    </header>

    <script>
    const profile = document.getElementById('profileToggle');
    profile.addEventListener('click', e => {
        e.stopPropagation();
        profile.classList.toggle('open');
    });
    document.addEventListener('click', () => profile.classList.remove('open'));

    function confirmLogout() {
        Swal.fire({
            title: 'Logout?',
            text: 'Keluar dari admin?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Logout',
            confirmButtonColor: '#e11d48'
        }).then(r => {
            if (r.isConfirmed) location.href = '<?= BASE_URL ?>auth/logout.php';
        });
    }
    </script>