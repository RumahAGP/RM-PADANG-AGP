<?php
require_once '../../config/rbac.php';
if (!hasPermission('view_menu_etalase') && !hasPermission('manage_menu')) {
    requirePermission('view_menu_etalase');
}

$canFullManage  = hasPermission('manage_menu');
$canUpdateStock = hasPermission('update_menu_stock');

// Pastikan kolom 'urutan' tersedia di tabel categories untuk fitur Susun Ulang Kategori
$cekColUrutan = mysqli_query($conn, "SHOW COLUMNS FROM categories LIKE 'urutan'");
if ($cekColUrutan && mysqli_num_rows($cekColUrutan) === 0) {
    mysqli_query($conn, "ALTER TABLE categories ADD COLUMN urutan INT NOT NULL DEFAULT 0");
    mysqli_query($conn, "UPDATE categories SET urutan = id");
}

// 1. SIMPAN URUTAN KATEGORI (Admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category_order']) && $canFullManage) {
    $orderedIds = $_POST['cat_order'] ?? [];
    $pos = 1;
    foreach ($orderedIds as $cid) {
        $cid = (int)$cid;
        if ($cid > 0) {
            mysqli_query($conn, "UPDATE categories SET urutan = $pos WHERE id = $cid");
            $pos++;
        }
    }
    header("Location: index.php?msg=cat_reordered");
    exit;
}

// 2. CREATE & FULL UPDATE + UPLOAD FOTO (Admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_menu']) && $canFullManage) {
    $id     = $_POST['id'] ?? '';
    $cat    = (int)$_POST['category_id'];
    $nama   = trim($_POST['nama_menu']);
    $harga  = (int)$_POST['harga'];
    $stok   = (int)$_POST['stok_porsi'];
    $status = ($stok > 0 && ($_POST['status'] ?? 'Tersedia') === 'Tersedia') ? 'Tersedia' : 'Habis';

    $namaFileGambar = null;
    if (!empty($_FILES['gambar']['name'])) {
        $uploadDir = __DIR__ . '/../../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $namaFileGambar = 'menu_' . time() . '_' . rand(100, 999) . '.' . $ext;
            move_uploaded_file($_FILES['gambar']['tmp_name'], $uploadDir . $namaFileGambar);
        }
    }

    if ($id === '') {
        $stmt = mysqli_prepare($conn, "INSERT INTO menus (category_id, nama_menu, harga, stok_porsi, status, gambar) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "isiiss", $cat, $nama, $harga, $stok, $status, $namaFileGambar);
    } else {
        if ($namaFileGambar) {
            $stmt = mysqli_prepare($conn, "UPDATE menus SET category_id=?, nama_menu=?, harga=?, stok_porsi=?, status=?, gambar=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "isiissi", $cat, $nama, $harga, $stok, $status, $namaFileGambar, $id);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE menus SET category_id=?, nama_menu=?, harga=?, stok_porsi=?, status=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "isiisi", $cat, $nama, $harga, $stok, $status, $id);
        }
    }
    mysqli_stmt_execute($stmt);
    header("Location: index.php?msg=saved");
    exit;
}

// 3. TOGGLE CEPAT STATUS TERSEDIA / HABIS (Kasir & Admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status']) && ($canFullManage || $canUpdateStock)) {
    $id     = (int)$_POST['menu_id'];
    $status = ($_POST['new_status'] === 'Tersedia') ? 'Tersedia' : 'Habis';
    $cek    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT stok_porsi FROM menus WHERE id = $id"));
    $stok   = (int)($cek['stok_porsi'] ?? 0);

    if ($status === 'Tersedia' && $stok <= 0) {
        $stok = 10;
    }

    $stmt = mysqli_prepare($conn, "UPDATE menus SET stok_porsi=?, status=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "isi", $stok, $status, $id);
    mysqli_stmt_execute($stmt);
    header("Location: index.php?msg=stock_updated");
    exit;
}

// 4. UPDATE STOK PORSI CEPAT (Kasir & Admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock']) && ($canFullManage || $canUpdateStock)) {
    $id     = (int)$_POST['menu_id'];
    $stok   = (int)$_POST['stok_porsi'];
    $status = $stok > 0 ? 'Tersedia' : 'Habis';
    $stmt   = mysqli_prepare($conn, "UPDATE menus SET stok_porsi=?, status=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "isi", $stok, $status, $id);
    mysqli_stmt_execute($stmt);
    header("Location: index.php?msg=stock_updated");
    exit;
}

// 5. DELETE MENU (Admin)
if (isset($_GET['delete']) && $canFullManage) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM menus WHERE id = $id");
    header("Location: index.php?msg=deleted");
    exit;
}

// Ambil seluruh kategori berdasarkan urutan custom dan kelompokkan menu per kategori
$categories = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM categories ORDER BY urutan ASC, id ASC"), MYSQLI_ASSOC);
$menusQuery = mysqli_query($conn, "SELECT m.*, c.nama_kategori 
                                   FROM menus m 
                                   JOIN categories c ON m.category_id = c.id 
                                   ORDER BY c.urutan ASC, c.id ASC, (m.status = 'Tersedia' AND m.stok_porsi > 0) DESC, m.nama_menu ASC");

$groupedMenus = [];
while ($m = mysqli_fetch_assoc($menusQuery)) {
    $groupedMenus[$m['category_id']][] = $m;
}

require_once '../../layout/header.php';
?>

<style>
    .cat-accordion-header {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px 16px;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .cat-accordion-header:hover {
        background: #f8fafc;
    }
    .cat-toggle-icon {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #eff6ff;
        color: #1d4ed8;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease;
    }
    .cat-accordion-header[aria-expanded="false"] .cat-toggle-icon {
        transform: rotate(180deg);
    }

    .merchant-menu-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 12px;
        transition: transform 0.12s ease, box-shadow 0.12s ease;
    }
    .merchant-menu-card:hover {
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
    }
    .merchant-menu-thumb {
        width: 68px;
        height: 68px;
        border-radius: 12px;
        object-fit: cover;
        flex-shrink: 0;
    }

    .merchant-switch.form-check-input {
        width: 3.1em;
        height: 1.65em;
        cursor: pointer;
    }
    .merchant-switch.form-check-input:checked {
        background-color: #16a34a;
        border-color: #16a34a;
    }

    /* Tombol Melayang + ▾ (Dropdown Aksi Cepat Pojok Kanan Bawah) */
    .fab-merchant-wrapper {
        position: fixed;
        bottom: 24px;
        right: 22px;
        z-index: 1045;
    }
    .fab-merchant-btn {
        height: 56px;
        padding: 0 22px;
        border-radius: 50rem;
        box-shadow: 0 10px 25px rgba(29, 78, 216, 0.45);
    }
    .fab-merchant-menu {
        border-radius: 16px;
        min-width: 225px;
        padding: 8px;
        margin-bottom: 10px !important;
    }
    .fab-merchant-menu .dropdown-item {
        border-radius: 10px;
        padding: 10px 14px;
        font-weight: 600;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-1">Data Menu & Stok Etalase</h4>
        <p class="text-muted small mb-0">Kelola kategori hidangan, ketersediaan etalase, dan harga menu</p>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
    <div class="alert alert-success rounded-3 border-0 shadow-sm small">
        <i class="bi bi-check-circle-fill me-1"></i> Data menu berhasil disimpan!
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'stock_updated'): ?>
    <div class="alert alert-primary rounded-3 border-0 shadow-sm small">
        <i class="bi bi-check-circle-fill me-1"></i> Status & stok etalase berhasil diperbarui!
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'cat_reordered'): ?>
    <div class="alert alert-success rounded-3 border-0 shadow-sm small">
        <i class="bi bi-arrow-down-up me-1"></i> Urutan kategori menu berhasil diperbarui!
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
    <div class="alert alert-warning rounded-3 border-0 shadow-sm small">
        <i class="bi bi-trash-fill me-1"></i> Menu berhasil dihapus.
    </div>
<?php endif; ?>

<!-- Bar Pencarian & Filter Dropdown Kategori -->
<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body p-2 p-md-3">
        <div class="row g-2 align-items-center">
            <div class="col-7 col-md-8">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="searchMenuAdmin" class="form-control border-start-0" placeholder="Cari nama masakan..." onkeyup="filterMenuAdmin()">
                </div>
            </div>
            <div class="col-5 col-md-4">
                <select id="filterCatSelect" class="form-select form-select-sm rounded-pill fw-semibold text-primary border-primary" onchange="filterMenuAdmin()">
                    <option value="all">Semua Kategori</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Menu Dikelompokkan Per Kategori (Accordion) -->
<div class="d-flex flex-column gap-3 pb-5">
    <?php foreach ($categories as $c):
        $cid   = (int)$c['id'];
        $items = $groupedMenus[$cid] ?? [];
        $collapseId = "catCollapse_" . $cid;
    ?>
    <div class="category-section" data-cat-section="<?= $cid ?>">
        <!-- Header Kategori (Klik untuk Buka/Tutup) -->
        <div class="cat-accordion-header d-flex justify-content-between align-items-center shadow-sm"
             data-bs-toggle="collapse"
             data-bs-target="#<?= $collapseId ?>"
             aria-expanded="true">
            <div class="d-flex align-items-center gap-2">
                <h6 class="fw-extrabold text-uppercase mb-0 text-dark" style="letter-spacing: 0.3px;">
                    <?= htmlspecialchars($c['nama_kategori']) ?>
                </h6>
                <span class="badge bg-primary-subtle text-primary rounded-pill"><?= count($items) ?> Menu</span>
            </div>
            <span class="cat-toggle-icon">
                <i class="bi bi-chevron-up fw-bold"></i>
            </span>
        </div>

        <!-- Isi Daftar Kartu Menu di Kategori Ini -->
        <div class="collapse show mt-2" id="<?= $collapseId ?>">
            <?php if (count($items) === 0): ?>
                <div class="bg-white border rounded-4 p-3 text-center text-muted small">
                    Belum ada menu di kategori <strong><?= htmlspecialchars($c['nama_kategori']) ?></strong>.
                    <?php if ($canFullManage): ?>
                        <button type="button" class="btn btn-link btn-sm p-0 ms-1 fw-bold" onclick="bukaModalTambah(<?= $cid ?>)">+ Tambah Menu</button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="row g-2">
                    <?php foreach ($items as $m):
                        $tersedia = ($m['status'] === 'Tersedia' && $m['stok_porsi'] > 0);
                        $imgUrl = (!empty($m['gambar']) && file_exists(__DIR__ . '/../../uploads/' . $m['gambar']))
                            ? BASE_URL . '/uploads/' . htmlspecialchars($m['gambar'])
                            : 'https://placehold.co/150x150/1e3a8a/ffffff?text=Menu';
                    ?>
                    <div class="col-12 col-md-6 admin-menu-item"
                         data-cat="<?= $cid ?>"
                         data-name="<?= htmlspecialchars(strtolower($m['nama_menu'])) ?>">
                        <div class="merchant-menu-card d-flex align-items-center justify-content-between gap-3 <?= !$tersedia ? 'bg-light opacity-75' : '' ?>">
                            <!-- Bagian Kiri (Klik untuk Edit / Atur Stok Porsi) -->
                            <div class="d-flex align-items-center gap-3 flex-grow-1 overflow-hidden"
                                 style="cursor: pointer;"
                                 onclick='bukaModalItem(<?= json_encode($m) ?>, <?= $canFullManage ? "true" : "false" ?>)'>
                                <img src="<?= $imgUrl ?>" alt="<?= htmlspecialchars($m['nama_menu']) ?>" class="merchant-menu-thumb border" style="<?= !$tersedia ? 'filter: grayscale(60%);' : '' ?>">
                                <div class="overflow-hidden">
                                    <div class="fw-bold text-dark text-truncate" style="font-size: 0.95rem;">
                                        <?= htmlspecialchars($m['nama_menu']) ?>
                                    </div>
                                    <div class="fw-semibold text-secondary small mb-1">
                                        <?= formatRupiah($m['harga']) ?>
                                    </div>
                                    <div>
                                        <?php if ($tersedia): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" style="font-size: 0.7rem;">
                                                Stok: <?= $m['stok_porsi'] ?> porsi
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill" style="font-size: 0.7rem;">
                                                Habis (0 porsi)
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Bagian Kanan: Switch Toggle Tersedia / Habis -->
                            <?php if ($canUpdateStock || $canFullManage): ?>
                            <form method="POST" class="m-0 flex-shrink-0">
                                <input type="hidden" name="toggle_status" value="1">
                                <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
                                <input type="hidden" name="new_status" value="<?= $tersedia ? 'Habis' : 'Tersedia' ?>">
                                <div class="form-check form-switch m-0">
                                    <input class="form-check-input merchant-switch"
                                           type="checkbox"
                                           role="switch"
                                           <?= $tersedia ? 'checked' : '' ?>
                                           onchange="this.form.submit()"
                                           title="<?= $tersedia ? 'Klik untuk tandai Habis' : 'Klik untuk aktifkan Tersedia' ?>">
                                </div>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Tombol Melayang + ▾ (Tambah Menu & Susun Ulang Kategori) Khusus Admin -->
<?php if ($canFullManage): ?>
<div class="dropup fab-merchant-wrapper">
    <button type="button"
            class="btn btn-primary fab-merchant-btn d-flex align-items-center gap-2 fw-bold"
            data-bs-toggle="dropdown"
            aria-expanded="false">
        <i class="bi bi-plus-lg fs-4"></i>
        <i class="bi bi-chevron-down small"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 fab-merchant-menu">
        <li>
            <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-dark" onclick="bukaModalTambah()">
                <span class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                    <i class="bi bi-plus-lg"></i>
                </span>
                <span>Tambah Menu</span>
            </button>
        </li>
        <li><hr class="dropdown-divider my-1"></li>
        <li>
            <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-dark" onclick="bukaModalSusunKategori()">
                <span class="bg-info-subtle text-info-emphasis rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                    <i class="bi bi-arrow-down-up"></i>
                </span>
                <span>Susun Ulang Kategori</span>
            </button>
        </li>
    </ul>
</div>

<!-- Modal 1: Form Tambah / Edit Menu (Admin) -->
<div class="modal fade" id="modalFormMenu" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" enctype="multipart/form-data" class="modal-content border-0 rounded-4 overflow-hidden shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold" id="modalMenuTitle"><i class="bi bi-plus-circle me-2"></i>Tambah Menu Baru</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" name="save_menu" value="1">
                <input type="hidden" name="id" id="menuId">

                <div class="mb-2">
                    <label class="form-label small fw-bold">Foto Makanan (JPG/PNG/WEBP)</label>
                    <input type="file" name="gambar" class="form-control form-control-sm" accept="image/*">
                    <small class="text-muted" id="fotoHint">Kosongkan jika tidak ingin mengganti foto.</small>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">Kategori Menu <span class="text-danger">*</span></label>
                    <select name="category_id" id="menuCat" class="form-select" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">Nama Masakan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_menu" id="menuNama" class="form-control" placeholder="Contoh: Rendang Daging Sapi" required>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Harga (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="harga" id="menuHarga" class="form-control" placeholder="22000" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Stok Porsi <span class="text-danger">*</span></label>
                        <input type="number" name="stok_porsi" id="menuStok" class="form-control" value="20" required>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">Status Etalase</label>
                    <select name="status" id="menuStatus" class="form-select">
                        <option value="Tersedia">Tersedia</option>
                        <option value="Habis">Habis</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer justify-content-between bg-light">
                <a href="#" id="btnDeleteMenu" class="btn btn-outline-danger btn-sm d-none" onclick="return confirm('Yakin ingin menghapus menu ini permanen?')">
                    <i class="bi bi-trash me-1"></i> Hapus
                </a>
                <div class="d-flex gap-2 ms-auto">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">Simpan Menu</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Susun Ulang Kategori (Admin) -->
<div class="modal fade" id="modalSusunKategori" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 overflow-hidden shadow">
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title fw-bold"><i class="bi bi-arrow-down-up me-2"></i>Susun Ulang Urutan Kategori</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" name="save_category_order" value="1">
                <p class="text-muted small mb-2">Gunakan tombol panah atas/bawah untuk mengatur urutan tampilan kategori menu:</p>

                <div class="list-group" id="sortableCategoryList">
                    <?php foreach ($categories as $c):
                        $cid = (int)$c['id'];
                        $jml = count($groupedMenus[$cid] ?? []);
                    ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3 rounded-3 mb-2 border">
                        <input type="hidden" name="cat_order[]" value="<?= $cid ?>">
                        <div>
                            <span class="fw-bold text-dark small"><?= htmlspecialchars($c['nama_kategori']) ?></span>
                            <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.68rem;"><?= $jml ?> menu</span>
                        </div>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary" onclick="geserKategori(this, -1)" title="Geser ke Atas">
                                <i class="bi bi-arrow-up"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="geserKategori(this, 1)" title="Geser ke Bawah">
                                <i class="bi bi-arrow-down"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">Simpan Urutan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Update Stok Cepat (Saat Kasir Ketuk Kartu Menu) -->
<div class="modal fade" id="modalStokKasir" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" class="modal-content border-0 rounded-4 overflow-hidden shadow">
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title fw-bold mb-0">Atur Stok Porsi</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" name="update_stock" value="1">
                <input type="hidden" name="menu_id" id="kasirMenuId">
                <div class="fw-bold text-primary mb-2" id="kasirMenuNama"></div>
                <label class="form-label small fw-bold">Jumlah Porsi Tersedia</label>
                <input type="number" name="stok_porsi" id="kasirMenuStok" class="form-control" min="0" required>
                <small class="text-muted">Isi 0 jika porsi sudah habis.</small>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm fw-bold">Simpan Stok</button>
            </div>
        </form>
    </div>
</div>

<script>
function filterMenuAdmin() {
    const keyword = document.getElementById('searchMenuAdmin').value.toLowerCase().trim();
    const catFilter = document.getElementById('filterCatSelect').value;

    document.querySelectorAll('.category-section').forEach(section => {
        const secCat = section.getAttribute('data-cat-section');
        if (catFilter !== 'all' && secCat !== catFilter) {
            section.style.display = 'none';
            return;
        }
        section.style.display = '';

        let visibleInCat = 0;
        section.querySelectorAll('.admin-menu-item').forEach(item => {
            const itemName = item.getAttribute('data-name');
            if (itemName.includes(keyword)) {
                item.style.display = '';
                visibleInCat++;
            } else {
                item.style.display = 'none';
            }
        });

        if (keyword !== '' && visibleInCat === 0) {
            section.style.display = 'none';
        }
    });
}

function bukaModalTambah(defaultCatId = null) {
    document.getElementById('modalMenuTitle').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Tambah Menu Baru';
    document.getElementById('menuId').value = '';
    document.getElementById('menuNama').value = '';
    document.getElementById('menuHarga').value = '';
    document.getElementById('menuStok').value = 20;
    document.getElementById('menuStatus').value = 'Tersedia';
    document.getElementById('fotoHint').classList.add('d-none');
    document.getElementById('btnDeleteMenu').classList.add('d-none');

    if (defaultCatId) {
        document.getElementById('menuCat').value = defaultCatId;
    }

    new bootstrap.Modal(document.getElementById('modalFormMenu')).show();
}

function bukaModalSusunKategori() {
    new bootstrap.Modal(document.getElementById('modalSusunKategori')).show();
}

function geserKategori(btn, arah) {
    const item = btn.closest('.list-group-item');
    const parent = item.parentNode;
    if (arah === -1 && item.previousElementSibling) {
        parent.insertBefore(item, item.previousElementSibling);
    } else if (arah === 1 && item.nextElementSibling) {
        parent.insertBefore(item.nextElementSibling, item);
    }
}

function bukaModalItem(m, canFullManage) {
    if (canFullManage) {
        document.getElementById('modalMenuTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Edit Menu';
        document.getElementById('menuId').value = m.id;
        document.getElementById('menuCat').value = m.category_id;
        document.getElementById('menuNama').value = m.nama_menu;
        document.getElementById('menuHarga').value = m.harga;
        document.getElementById('menuStok').value = m.stok_porsi;
        document.getElementById('menuStatus').value = m.status;
        document.getElementById('fotoHint').classList.remove('d-none');

        const btnDel = document.getElementById('btnDeleteMenu');
        btnDel.href = '?delete=' + m.id;
        btnDel.classList.remove('d-none');

        new bootstrap.Modal(document.getElementById('modalFormMenu')).show();
    } else {
        document.getElementById('kasirMenuId').value = m.id;
        document.getElementById('kasirMenuNama').innerText = m.nama_menu;
        document.getElementById('kasirMenuStok').value = m.stok_porsi;
        new bootstrap.Modal(document.getElementById('modalStokKasir')).show();
    }
}
</script>

<?php require_once '../../layout/footer.php'; ?>