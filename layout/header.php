<?php
requireLogin();
$currentUri = $_SERVER['REQUEST_URI'];

function renderNavMenu($currentUri) {
    ob_start();
    ?>
    <div class="profile-pill p-3 mb-4">
        <div class="fw-bold text-truncate" style="font-size:0.9rem;"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Pengguna') ?></div>
        <div class="mt-1">
            <span class="badge bg-info text-dark rounded-pill px-2 py-1" style="font-size:0.7rem;">
                <i class="bi bi-person-badge me-1"></i><?= htmlspecialchars($_SESSION['role_name'] ?? 'User') ?>
            </span>
        </div>
    </div>

    <ul class="nav flex-column nav-menu">
        <li class="nav-item">
            <a class="nav-link <?= str_contains($currentUri, 'dashboard.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/dashboard.php">
                <i class="bi bi-grid-1x2-fill me-2"></i>Dashboard
            </a>
        </li>

        <?php if (hasPermission('create_order_pos') || hasPermission('create_order_self')): ?>
        <li class="nav-item">
            <a class="nav-link <?= str_contains($currentUri, 'transaksi/pos.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/transaksi/pos.php">
                <i class="bi bi-cart-check-fill me-2"></i><?= hasPermission('create_order_pos') ? 'Kasir / Input POS' : 'Pesan Menu Padang' ?>
            </a>
        </li>
        <?php endif; ?>

        <?php if (hasPermission('manage_all_orders') || hasPermission('view_own_orders')): ?>
        <li class="nav-item">
            <a class="nav-link <?= (str_contains($currentUri, 'transaksi/') && !str_contains($currentUri, 'pos.php')) ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/transaksi/index.php">
                <i class="bi bi-receipt-cutoff me-2"></i><?= hasPermission('manage_all_orders') ? 'Data Transaksi' : 'Pesanan Saya' ?>
            </a>
        </li>
        <?php endif; ?>

        <?php if (hasPermission('view_menu_etalase') || hasPermission('manage_menu')): ?>
        <li class="nav-item">
            <a class="nav-link <?= str_contains($currentUri, 'modules/menu') ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/menu/index.php">
                <i class="bi bi-journal-richtext me-2"></i>Menu & Etalase
            </a>
        </li>
        <?php endif; ?>

        <li class="nav-item">
            <a class="nav-link <?= str_contains($currentUri, 'modules/testimoni') ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/testimoni/index.php">
                <i class="bi bi-star-half me-2"></i>Testimoni & Ulasan
            </a>
        </li>

        <?php if (hasPermission('manage_ingredients')): ?>
        <li class="nav-item">
            <a class="nav-link <?= str_contains($currentUri, 'modules/bahan') ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/bahan/index.php">
                <i class="bi bi-box-seam-fill me-2"></i>Stok Bahan Baku
            </a>
        </li>
        <?php endif; ?>

        <?php if (hasPermission('manage_users')): ?>
        <li class="nav-item">
            <a class="nav-link <?= str_contains($currentUri, 'modules/users') ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/users/index.php">
                <i class="bi bi-people-fill me-2"></i>Manajemen User
            </a>
        </li>
        <?php endif; ?>

        <?php if (hasPermission('manage_rbac')): ?>
        <li class="nav-item">
            <a class="nav-link <?= str_contains($currentUri, 'modules/rbac') ? 'active' : '' ?>" href="<?= BASE_URL ?>/modules/rbac/index.php">
                <i class="bi bi-shield-lock-fill me-2"></i>Pengaturan RBAC
            </a>
        </li>
        <?php endif; ?>

        <li class="nav-item mt-4 pt-3 border-top border-white border-opacity-10">
            <a class="nav-link text-info" href="<?= BASE_URL ?>/index.php"><i class="bi bi-globe me-2"></i>Katalog Depan</a>
            <a class="nav-link text-white-50" href="<?= BASE_URL ?>/auth/logout.php"><i class="bi bi-box-arrow-left me-2"></i>Keluar</a>
        </li>
    </ul>
    <?php
    return ob_get_clean();
}
$navHtml = renderNavMenu($currentUri);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RM Padang AGP — Modern Culinary POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --brand-primary: #1d4ed8;
            --brand-dark: #0f172a;
            --bg-surface: #f1f5f9;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-surface);
            color: #0f172a;
            overflow-x: hidden;
        }
        .sidebar-desktop, .offcanvas-sidebar {
            background: linear-gradient(180deg, #1e3a8a 0%, #0f172a 100%);
        }
        @media (min-width: 768px) {
            .sidebar-desktop {
                min-height: 100vh;
                position: sticky;
                top: 0;
                box-shadow: 4px 0 24px rgba(15, 23, 42, 0.08);
            }
        }
        .nav-menu .nav-link {
            color: rgba(255,255,255,0.78);
            border-radius: 12px;
            padding: 11px 16px;
            margin-bottom: 6px;
            font-weight: 500;
            font-size: 0.92rem;
            transition: all 0.2s ease;
        }
        .nav-menu .nav-link:hover {
            background-color: rgba(255,255,255,0.12);
            color: #fff;
        }
        .nav-menu .nav-link.active {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: #fff;
            font-weight: 700;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.45);
        }
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        }
        .card-header {
            border-top-left-radius: 16px !important;
            border-top-right-radius: 16px !important;
            border-bottom: 1px solid #e2e8f0;
        }
        .btn { border-radius: 10px; font-weight: 600; }
        .form-control, .form-select { border-radius: 10px; border: 1px solid #cbd5e1; }
        .form-control:focus, .form-select:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .profile-pill {
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 14px;
        }
    </style>
</head>
<body>

<!-- Topbar Khusus Layar HP (< 768px) -->
<div class="d-flex d-md-none justify-content-between align-items-center text-white px-3 py-2 sticky-top shadow" style="background: linear-gradient(90deg, #1e3a8a, #0f172a); z-index: 1040;">
    <div class="d-flex align-items-center gap-2">
        <button class="btn btn-primary btn-sm d-flex align-items-center gap-1 px-2 py-1" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar">
            <i class="bi bi-list fs-5"></i>
            <span class="small fw-bold">Menu</span>
        </button>
        <span class="fw-bold ms-1">RM PADANG AGP</span>
    </div>
    <span class="badge bg-info text-dark rounded-pill"><?= htmlspecialchars($_SESSION['role_name'] ?? 'User') ?></span>
</div>

<!-- Offcanvas Drawer Menu untuk Layar HP -->
<div class="offcanvas offcanvas-start text-white d-md-none" tabindex="-1" id="mobileSidebar" style="width: 270px; background: linear-gradient(180deg, #1e3a8a 0%, #0f172a 100%);">
    <div class="offcanvas-header border-bottom border-white border-opacity-10">
        <h6 class="offcanvas-title fw-bold">
            <i class="bi bi-shop me-2 text-info"></i>RM PADANG AGP
        </h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body p-3">
        <?= $navHtml ?>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Khusus Tablet & Desktop (>= 768px) -->
        <nav class="col-md-3 col-lg-2 d-none d-md-block sidebar-desktop p-3 text-white">
            <div class="d-flex align-items-center gap-2 px-2 py-2 mb-3">
                <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width:38px;height:38px;font-size:1.2rem;">
                    <i class="bi bi-shop"></i>
                </div>
                <div>
                    <h6 class="fw-bold text-white mb-0">RM PADANG AGP</h6>
                    <small class="text-info" style="font-size:0.72rem;">Padang Culinary System</small>
                </div>
            </div>
            <?= $navHtml ?>
        </nav>

        <!-- Konten Utama -->
        <main class="col-12 col-md-9 ms-sm-auto col-lg-10 px-3 px-md-4 py-3 py-md-4">