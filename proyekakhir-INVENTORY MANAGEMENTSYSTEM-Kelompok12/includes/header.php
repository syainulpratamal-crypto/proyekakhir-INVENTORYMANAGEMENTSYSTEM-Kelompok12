<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth_check.php';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title . ' - ' : '' ?><?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1a56db;
            --primary-dark: #1e429f;
            --secondary: #0e9f6e;
            --danger: #e02424;
            --warning: #ff5a1f;
            --sidebar-width: 260px;
            --sidebar-bg: #0f172a;
            --sidebar-text: #94a3b8;
            --sidebar-active: #1a56db;
            --topbar-height: 64px;
            --body-bg: #f1f5f9;
            --card-bg: #ffffff;
        }

        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: var(--body-bg); margin: 0; }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0; left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--sidebar-bg);
            z-index: 1000;
            overflow-y: auto;
            transition: transform 0.3s ease;
        }
        .sidebar-brand {
            padding: 20px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .sidebar-brand .brand-icon {
            width: 40px; height: 40px;
            background: var(--primary);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; color: white;
        }
        .sidebar-brand .brand-name {
            font-size: 14px; font-weight: 700;
            color: white; line-height: 1.2;
        }
        .sidebar-brand .brand-sub {
            font-size: 11px; color: var(--sidebar-text);
        }
        .sidebar-section {
            padding: 20px 16px 8px;
            font-size: 10px; font-weight: 700;
            color: #475569; text-transform: uppercase;
            letter-spacing: 1px;
        }
        .sidebar-menu { list-style: none; padding: 0 8px; margin: 0; }
        .sidebar-menu li a {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 16px;
            border-radius: 8px;
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 14px; font-weight: 500;
            transition: all 0.2s;
            margin-bottom: 2px;
        }
        .sidebar-menu li a:hover {
            background: rgba(255,255,255,0.06);
            color: white;
        }
        .sidebar-menu li a.active {
            background: var(--primary);
            color: white;
        }
        .sidebar-menu li a i { width: 18px; text-align: center; font-size: 15px; }

        /* Main content */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex; flex-direction: column;
        }
        .topbar {
            height: var(--topbar-height);
            background: white;
            border-bottom: 1px solid #e2e8f0;
            display: flex; align-items: center;
            padding: 0 28px;
            position: sticky; top: 0; z-index: 100;
            gap: 16px;
        }
        .topbar .page-title {
            font-size: 18px; font-weight: 700; color: #0f172a;
            flex: 1;
        }
        .topbar .topbar-right { display: flex; align-items: center; gap: 12px; }
        .user-badge {
            display: flex; align-items: center; gap: 10px;
            background: #f8fafc; border: 1px solid #e2e8f0;
            border-radius: 10px; padding: 6px 14px;
        }
        .user-badge .avatar {
            width: 32px; height: 32px;
            border-radius: 8px;
            background: var(--primary);
            color: white; font-size: 13px; font-weight: 700;
            display: flex; align-items: center; justify-content: center;
        }
        .user-badge .user-info { line-height: 1.2; }
        .user-badge .user-name { font-size: 13px; font-weight: 600; color: #0f172a; }
        .user-badge .user-role {
            font-size: 11px; color: #64748b;
            text-transform: capitalize;
        }
        .content-area { padding: 28px; flex: 1; }

        /* Cards */
        .card {
            border: none;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.07), 0 1px 2px rgba(0,0,0,0.05);
        }
        .card-header {
            background: white; border-bottom: 1px solid #f1f5f9;
            border-radius: 14px 14px 0 0 !important;
            padding: 18px 24px;
            font-weight: 700; font-size: 15px; color: #0f172a;
        }

        /* Stat cards */
        .stat-card {
            border-radius: 14px; padding: 24px;
            position: relative; overflow: hidden;
            border: none;
        }
        .stat-card .stat-icon {
            width: 52px; height: 52px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; margin-bottom: 16px;
        }
        .stat-card .stat-value { font-size: 28px; font-weight: 800; color: #0f172a; }
        .stat-card .stat-label { font-size: 13px; color: #64748b; font-weight: 500; }

        /* Badges */
        .badge-admin { background: #eff6ff; color: #1d4ed8; }
        .badge-staff { background: #f0fdf4; color: #15803d; }

        /* Table */
        .table th {
            font-size: 12px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.5px;
            color: #64748b; background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 16px;
        }
        .table td { padding: 14px 16px; vertical-align: middle; font-size: 14px; color: #334155; }
        .table tbody tr:hover { background: #f8fafc; }

        /* Buttons */
        .btn { border-radius: 8px; font-weight: 600; font-size: 13px; }
        .btn-primary { background: var(--primary); border-color: var(--primary); }
        .btn-primary:hover { background: var(--primary-dark); border-color: var(--primary-dark); }

        /* Alert */
        .alert { border-radius: 10px; border: none; font-size: 14px; }

        /* Low stock badge */
        .stock-low { color: var(--danger); font-weight: 700; }
        .stock-ok { color: var(--secondary); font-weight: 600; }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-wrapper { margin-left: 0; }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-boxes-stacked"></i></div>
        <div>
            <div class="brand-name">IMS</div>
            <div class="brand-sub">Inventory System</div>
        </div>
    </div>

    <div class="sidebar-section">Main Menu</div>
    <ul class="sidebar-menu">
        <li>
            <a href="<?= BASE_URL ?>/pages/dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-pie"></i> Dashboard
            </a>
        </li>
    </ul>

    <div class="sidebar-section">Inventori</div>
    <ul class="sidebar-menu">
        <li>
            <a href="<?= BASE_URL ?>/pages/barang_list.php" class="<?= in_array($current_page, ['barang_list.php','barang_create.php','barang_edit.php']) ? 'active' : '' ?>">
                <i class="fas fa-box"></i> Data Barang
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/pages/stok_masuk.php" class="<?= $current_page === 'stok_masuk.php' ? 'active' : '' ?>">
                <i class="fas fa-arrow-down"></i> Stok Masuk
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/pages/stok_keluar.php" class="<?= $current_page === 'stok_keluar.php' ? 'active' : '' ?>">
                <i class="fas fa-arrow-up"></i> Stok Keluar
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/pages/stok_list.php" class="<?= $current_page === 'stok_list.php' ? 'active' : '' ?>">
                <i class="fas fa-list-check"></i> Riwayat Stok
            </a>
        </li>
    </ul>

    <?php if (isAdmin()): ?>
    <div class="sidebar-section">Master Data</div>
    <ul class="sidebar-menu">
        <li>
            <a href="<?= BASE_URL ?>/pages/kategori.php" class="<?= $current_page === 'kategori.php' ? 'active' : '' ?>">
                <i class="fas fa-tags"></i> Kategori
            </a>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/pages/users.php" class="<?= $current_page === 'users.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i> Kelola User
            </a>
        </li>
    </ul>
    <?php endif; ?>

    <div class="sidebar-section">Laporan</div>
    <ul class="sidebar-menu">
        <li>
            <a href="<?= BASE_URL ?>/pages/laporan.php" class="<?= $current_page === 'laporan.php' ? 'active' : '' ?>">
                <i class="fas fa-file-chart-column"></i> Laporan
            </a>
        </li>
    </ul>

    <div style="padding: 16px 8px 24px;">
        <ul class="sidebar-menu">
            <li>
                <a href="<?= BASE_URL ?>/logout.php" style="color: #ef4444;">
                    <i class="fas fa-right-from-bracket"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</nav>

<!-- Main Wrapper -->
<div class="main-wrapper">
    <div class="topbar">
        <button class="btn btn-sm btn-light d-md-none" onclick="document.getElementById('sidebar').classList.toggle('show')">
            <i class="fas fa-bars"></i>
        </button>
        <div class="page-title"><?= isset($page_title) ? $page_title : APP_NAME ?></div>
        <div class="topbar-right">
            <div class="user-badge">
                <div class="avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></div>
                <div class="user-info">
                    <div class="user-name"><?= htmlspecialchars($_SESSION['username']) ?></div>
                    <div class="user-role"><?= $_SESSION['role'] ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="content-area">
