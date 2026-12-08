<div class="profile-pill p-3 mb-4">
    <div class="fw-bold text-truncate" style="font-size:0.9rem;"><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></div>
    <div class="mt-1">
        <span class="badge bg-info text-dark rounded-pill px-2 py-1" style="font-size:0.7rem;">
            <i class="bi bi-person-badge me-1"></i><?= htmlspecialchars($_SESSION['role_name']) ?>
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