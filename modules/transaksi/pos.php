<?php
require_once '../../config/rbac.php';
if (!hasPermission('create_order_pos') && !hasPermission('create_order_self')) {
    requirePermission('create_order_pos');
}

$isPosMode = hasPermission('create_order_pos');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_pemesan = $isPosMode ? trim($_POST['nama_pemesan']) : $_SESSION['nama_lengkap'];
    if ($nama_pemesan === '') $nama_pemesan = 'Pelanggan Umum';

    $tipe_pesanan = $_POST['tipe_pesanan'];
    $nomor_meja   = ($tipe_pesanan === 'Dine-In') ? trim($_POST['nomor_meja']) : null;
    $catatan      = trim($_POST['catatan'] ?? '');
    $metode_bayar = $isPosMode ? ($_POST['metode_bayar'] ?? 'Tunai') : 'QRIS';
    $qtys         = $_POST['qty'] ?? [];

    // Validasi wajib nomor meja untuk Dine-In
    if ($tipe_pesanan === 'Dine-In' && empty($nomor_meja)) {
        $error = "Nomor meja wajib diisi untuk pesanan Dine-In!";
    }

    $items = [];
    $total = 0;

    foreach ($qtys as $menu_id => $qty) {
        $qty = (int)$qty;
        if ($qty > 0) {
            $m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM menus WHERE id = " . (int)$menu_id));
            if ($m && $m['stok_porsi'] >= $qty) {
                $sub = $m['harga'] * $qty;
                $total += $sub;
                $items[] = [
                    'menu_id' => $m['id'],
                    'qty'     => $qty,
                    'harga'   => $m['harga'],
                    'sub'     => $sub
                ];
            }
        }
    }

    if (empty($error) && count($items) > 0) {
        $kode = "ORD-" . date("Ymd-His");
        $status_bayar = ($isPosMode && isset($_POST['langsung_lunas'])) ? 'Lunas' : 'Belum Bayar';
        $uang_bayar   = ($status_bayar === 'Lunas') ? $total : 0;
        $user_id      = $_SESSION['user_id'];

        $stmt = mysqli_prepare($conn, "INSERT INTO orders (kode_transaksi, nama_pemesan, tipe_pesanan, nomor_meja, catatan, metode_bayar, total_harga, uang_bayar, status_bayar, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssssiisi", $kode, $nama_pemesan, $tipe_pesanan, $nomor_meja, $catatan, $metode_bayar, $total, $uang_bayar, $status_bayar, $user_id);
        mysqli_stmt_execute($stmt);
        $order_id = mysqli_insert_id($conn);

        foreach ($items as $it) {
            mysqli_query($conn, "INSERT INTO order_details (order_id, menu_id, qty, harga_satuan, subtotal) VALUES ($order_id, {$it['menu_id']}, {$it['qty']}, {$it['harga']}, {$it['sub']})");
            mysqli_query($conn, "UPDATE menus SET stok_porsi = stok_porsi - {$it['qty']}, status = IF(stok_porsi - {$it['qty']} <= 0, 'Habis', 'Tersedia') WHERE id = {$it['menu_id']}");
        }

        if ($metode_bayar === 'QRIS' && $status_bayar !== 'Lunas') {
            header("Location: qris.php?kode=" . $kode);
        } else {
            header("Location: index.php?msg=ordered&kode=" . $kode);
        }
        exit;
    } elseif (count($items) === 0) {
        $error = "Keranjang masih kosong! Silakan tambahkan menu terlebih dahulu.";
    }
}

// Urutkan menu aktif (stok > 0) di atas, yang habis otomatis paling belakang/bawah
$menus = mysqli_query($conn, "SELECT m.*, c.nama_kategori 
                              FROM menus m 
                              JOIN categories c ON m.category_id = c.id 
                              ORDER BY (m.status = 'Tersedia' AND m.stok_porsi > 0) DESC, c.id ASC, m.nama_menu ASC");
$cats  = mysqli_query($conn, "SELECT * FROM categories ORDER BY id ASC");
$categoryList = [];
while ($c = mysqli_fetch_assoc($cats)) {
    $categoryList[] = $c;
}

require_once '../../layout/header.php';
?>

<style>
    .pos-menu-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
    }
    @media (min-width: 768px) {
        .pos-menu-grid { gap: 16px; }
    }

    .menu-card-img { width: 100%; height: 82px; object-fit: cover; }
    .menu-card-body { padding: 8px; }
    .menu-card-cat { font-size: 0.62rem; }
    .menu-card-title {
        font-size: 0.76rem;
        line-height: 1.25;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 2em;
    }
    .menu-card-price { font-size: 0.72rem; }
    .menu-card-btn { padding: 3px 8px; font-size: 0.7rem; width: 100%; }
    .menu-stock-badge { font-size: 0.6rem; padding: 2px 6px; margin: 4px; }

    /* Kontrol Qty - [angka] + di kartu menu */
    .card-qty-control {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 50rem;
        padding: 1px 3px;
        width: 100%;
    }
    .card-qty-control button {
        width: 22px;
        height: 22px;
        padding: 0;
        border-radius: 50%;
        font-size: 0.75rem;
        font-weight: bold;
        line-height: 1;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .card-qty-control span {
        font-size: 0.75rem;
        font-weight: 800;
        color: #1e3a8a;
        padding: 0 4px;
    }

    @media (min-width: 768px) {
        .menu-card-img { height: 140px; }
        .menu-card-body { padding: 14px; }
        .menu-card-cat { font-size: 0.72rem; }
        .menu-card-title { font-size: 0.92rem; }
        .menu-card-price { font-size: 0.85rem; }
        .menu-card-btn { padding: 5px 12px; font-size: 0.8rem; width: auto; }
        .menu-stock-badge { font-size: 0.72rem; padding: 4px 8px; margin: 8px; }
        .card-qty-control { width: auto; padding: 2px 4px; }
        .card-qty-control button { width: 24px; height: 24px; font-size: 0.8rem; }
        .card-qty-control span { font-size: 0.85rem; padding: 0 8px; }
    }

    .fab-cart-btn {
        position: fixed;
        bottom: 22px;
        right: 20px;
        width: 58px;
        height: 58px;
        border-radius: 50%;
        z-index: 1045;
        box-shadow: 0 8px 25px rgba(29, 78, 216, 0.5);
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-1"><?= $isPosMode ? 'Kasir Point of Sale (POS)' : 'Pesan Menu RM Padang AGP' ?></h4>
        <p class="text-muted small mb-0">Pilih hidangan favorit Anda ke dalam keranjang</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger rounded-3"><?= $error ?></div>
<?php endif; ?>

<div class="row g-3 pb-5 pb-lg-0">
    <!-- Kolom Kiri: Filter & Grid 3 Kartu per Baris -->
    <div class="col-lg-8">
        <!-- Bar Pencarian & Dropdown Kategori -->
        <div class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body p-2 p-md-3">
                <div class="row g-2 align-items-center">
                    <div class="col-7 col-md-8">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light border-end-0 text-muted">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" id="searchMenu" class="form-control border-start-0" placeholder="Cari rendang, ayam pop, teh..." onkeyup="filterMenu()">
                        </div>
                    </div>

                    <div class="col-5 col-md-4">
                        <div class="dropdown w-100">
                            <button class="btn btn-primary btn-sm dropdown-toggle w-100 rounded-pill text-truncate fw-semibold px-3" type="button" id="catDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-funnel-fill me-1"></i> <span id="catDropdownLabel">Semua Kategori</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 w-100" aria-labelledby="catDropdownBtn">
                                <li>
                                    <button type="button" class="dropdown-item small fw-semibold active" data-cat="all" onclick="pilihKategori('all', 'Semua Kategori')">
                                        Semua Kategori
                                    </button>
                                </li>
                                <?php foreach ($categoryList as $c): ?>
                                    <li>
                                        <button type="button" class="dropdown-item small" data-cat="<?= (int)$c['id'] ?>" onclick="pilihKategori('<?= (int)$c['id'] ?>', '<?= htmlspecialchars(addslashes($c['nama_kategori'])) ?>')">
                                            <?= htmlspecialchars($c['nama_kategori']) ?>
                                        </button>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pesan jika hasil pencarian kosong -->
        <div id="emptyMenuAlert" class="alert alert-light border text-center text-muted py-4 rounded-4 d-none">
            <i class="bi bi-search fs-3 d-block mb-1"></i>
            Menu yang Anda cari tidak ditemukan.
        </div>

        <div class="pos-menu-grid" id="menuGridContainer">
            <?php while ($m = mysqli_fetch_assoc($menus)): 
                $tersedia = ($m['status'] === 'Tersedia' && $m['stok_porsi'] > 0);
                $imgUrl = (!empty($m['gambar']) && file_exists(__DIR__ . '/../../uploads/' . $m['gambar']))
                    ? BASE_URL . '/uploads/' . htmlspecialchars($m['gambar'])
                    : 'https://placehold.co/400x260/1e3a8a/ffffff?text=RM+Padang+AGP';
            ?>
            <div class="card h-100 overflow-hidden m-0 menu-item <?= !$tersedia ? 'opacity-75' : '' ?>"
                 data-cat="<?= (int)$m['category_id'] ?>"
                 data-name="<?= htmlspecialchars(strtolower($m['nama_menu'])) ?>">
                <div class="position-relative">
                    <img src="<?= $imgUrl ?>" alt="<?= htmlspecialchars($m['nama_menu']) ?>" class="menu-card-img" style="<?= !$tersedia ? 'filter: grayscale(40%);' : '' ?>">
                    <span class="position-absolute top-0 end-0 badge rounded-pill menu-stock-badge <?= $tersedia ? 'bg-success' : 'bg-danger' ?>">
                        <?= $tersedia ? $m['stok_porsi'] : 'Habis' ?>
                    </span>
                </div>
                <div class="card-body d-flex flex-column menu-card-body">
                    <small class="text-primary fw-semibold text-truncate menu-card-cat"><?= htmlspecialchars($m['nama_kategori']) ?></small>
                    <h6 class="fw-bold mb-1 menu-card-title"><?= htmlspecialchars($m['nama_menu']) ?></h6>
                    <div class="mt-auto pt-1 border-top d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-1">
                        <span class="fw-bold text-primary menu-card-price"><?= formatRupiah($m['harga']) ?></span>

                        <?php if ($tersedia): ?>
                            <!-- Tombol Awal (+ / + Keranjang) -->
                            <button type="button"
                                    id="btnAddMenu-<?= $m['id'] ?>"
                                    class="btn btn-primary btn-sm rounded-pill menu-card-btn"
                                    onclick="tambahKeKeranjang(<?= $m['id'] ?>, '<?= htmlspecialchars(addslashes($m['nama_menu'])) ?>', <?= $m['harga'] ?>, <?= $m['stok_porsi'] ?>)">
                                <i class="bi bi-plus-lg"></i><span class="d-none d-md-inline ms-1">Keranjang</span>
                            </button>

                            <!-- Kontrol Qty (- [angka] +) yang muncul otomatis saat item dipilih -->
                            <div id="qtyControlMenu-<?= $m['id'] ?>" class="card-qty-control d-none">
                                <button type="button" class="btn btn-outline-primary" onclick="ubahQtyKeranjang(<?= $m['id'] ?>, -1)">-</button>
                                <span id="cardQtyNum-<?= $m['id'] ?>">0</span>
                                <button type="button" id="cardBtnPlus-<?= $m['id'] ?>" class="btn btn-primary" onclick="ubahQtyKeranjang(<?= $m['id'] ?>, 1)">+</button>
                            </div>
                        <?php else: ?>
                            <!-- Tombol Merah Habis saat Stok 0 -->
                            <button type="button" class="btn btn-danger btn-sm rounded-pill menu-card-btn fw-semibold" disabled>
                                Habis
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Kolom Kanan: Panel Keranjang -->
    <div class="col-lg-4">
        <div class="offcanvas-lg offcanvas-end" tabindex="-1" id="offcanvasKeranjang" aria-labelledby="offcanvasKeranjangLabel" style="max-width: 90vw;">
            <div class="offcanvas-header bg-primary text-white">
                <h6 class="offcanvas-title fw-bold" id="offcanvasKeranjangLabel">
                    <i class="bi bi-bag-fill me-2"></i>Keranjang Pesanan
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#offcanvasKeranjang"></button>
            </div>
            <div class="offcanvas-body p-0">
                <form method="POST" class="card w-100 sticky-top rounded-0 rounded-lg-4" style="top: 20px;">
                    <div class="card-header bg-primary text-white py-3 d-none d-lg-flex justify-content-between align-items-center">
                        <h6 class="fw-bold mb-0"><i class="bi bi-bag-fill me-2"></i>Keranjang Pesanan</h6>
                        <span class="badge bg-white text-primary rounded-pill" id="cartCountDesktop">0 Item</span>
                    </div>
                    <div class="card-body">
                        <!-- Daftar Item di Keranjang -->
                        <div id="cartItemsContainer" class="mb-3" style="max-height: 220px; overflow-y: auto;">
                            <div class="text-center text-muted py-4 small">
                                <i class="bi bi-cart-x fs-3 d-block mb-1"></i>
                                Keranjang masih kosong.<br>Klik tombol <b>+</b> pada menu.
                            </div>
                        </div>

                        <div id="hiddenInputs"></div>
                        <hr>

                        <?php if ($isPosMode): ?>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Nama Pelanggan</label>
                            <input type="text" name="nama_pemesan" class="form-control form-control-sm" placeholder="Pelanggan Umum">
                        </div>
                        <?php endif; ?>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-bold">Tipe Pesanan</label>
                                <select name="tipe_pesanan" id="tipePesanan" class="form-select form-select-sm" onchange="toggleMeja()">
                                    <option value="Dine-In">Dine-In</option>
                                    <option value="Bungkus">Bungkus</option>
                                </select>
                            </div>
                            <div class="col-6" id="boxMeja">
                                <label class="form-label small fw-bold">Nomor Meja <span class="text-danger">*</span></label>
                                <input type="text" name="nomor_meja" id="inputMeja" class="form-control form-control-sm" placeholder="Contoh: 05" required>
                            </div>
                        </div>

                        <!-- Kolom Catatan dari Pembeli -->
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Catatan Pesanan <span class="text-muted fw-normal">(Opsional)</span></label>
                            <textarea name="catatan" class="form-control form-control-sm" rows="2" placeholder="Contoh: Kuah rendang dipisah, sambal ijo banyakin..."></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Metode Pembayaran</label>
                            <?php if ($isPosMode): ?>
                                <select name="metode_bayar" class="form-select form-select-sm">
                                    <option value="Tunai">Tunai (Cash)</option>
                                    <option value="QRIS">QRIS</option>
                                </select>
                            <?php else: ?>
                                <input type="hidden" name="metode_bayar" value="QRIS">
                                <div class="form-control form-control-sm bg-light fw-bold text-primary d-flex align-items-center justify-content-between">
                                    <span><i class="bi bi-qr-code-scan me-1"></i> QRIS</span>
                                    <span class="badge bg-primary-subtle text-primary">Wajib QRIS</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($isPosMode): ?>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="langsung_lunas" id="lunasCheck">
                            <label class="form-check-label fw-semibold text-success small" for="lunasCheck">Tandai Langsung Lunas</label>
                        </div>
                        <?php endif; ?>

                        <div class="bg-primary-subtle p-3 rounded-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary-emphasis small fw-bold">Total Pembayaran</span>
                                <h4 class="fw-extrabold text-primary mb-0" id="liveTotal">Rp 0</h4>
                            </div>
                        </div>

                        <button type="submit" id="btnCheckout" class="btn btn-primary w-100 py-2 fw-bold shadow-sm" disabled>
                            <i class="bi bi-check2-circle me-1"></i> Checkout Pesanan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Tombol Ikon Keranjang Melayang Pojok Kanan Bawah (Hanya Layar HP < 992px) -->
<button type="button" class="btn btn-primary fab-cart-btn d-flex d-lg-none align-items-center justify-content-center" data-bs-toggle="offcanvas" data-bs-target="#offcanvasKeranjang" aria-controls="offcanvasKeranjang">
    <i class="bi bi-bag-fill fs-4"></i>
    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-2 border-white" id="fabCartBadge">
        0
    </span>
</button>

<script>
let cart = {};
let selectedCategory = 'all';

function pilihKategori(catId, catName) {
    selectedCategory = catId;

    const labelEl = document.getElementById('catDropdownLabel');
    if (labelEl) labelEl.innerText = catName;

    document.querySelectorAll('#catDropdownBtn + .dropdown-menu .dropdown-item').forEach(item => {
        if (item.getAttribute('data-cat') === catId) {
            item.classList.add('active', 'fw-semibold');
        } else {
            item.classList.remove('active', 'fw-semibold');
        }
    });

    filterMenu();
}

function filterMenu() {
    const keyword = document.getElementById('searchMenu').value.toLowerCase().trim();
    let visibleCount = 0;

    document.querySelectorAll('.menu-item').forEach(item => {
        const itemCat  = item.getAttribute('data-cat');
        const itemName = item.getAttribute('data-name');

        const matchCat  = (selectedCategory === 'all' || itemCat === selectedCategory);
        const matchName = itemName.includes(keyword);

        if (matchCat && matchName) {
            item.style.display = '';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });

    const emptyAlert = document.getElementById('emptyMenuAlert');
    if (visibleCount === 0) {
        emptyAlert.classList.remove('d-none');
    } else {
        emptyAlert.classList.add('d-none');
    }
}

function toggleMeja() {
    const isDineIn = document.getElementById('tipePesanan').value === 'Dine-In';
    const boxMeja  = document.getElementById('boxMeja');
    const inpMeja  = document.getElementById('inputMeja');

    boxMeja.style.display = isDineIn ? 'block' : 'none';
    inpMeja.required      = isDineIn;
    if (!isDineIn) inpMeja.value = '';
}

function tambahKeKeranjang(id, nama, harga, maxStok) {
    if (!cart[id]) {
        cart[id] = { id, nama, harga, qty: 1, maxStok };
    } else if (cart[id].qty < maxStok) {
        cart[id].qty += 1;
    } else {
        alert('Stok porsi di etalase sudah maksimal!');
    }
    renderCart();
}

function ubahQtyKeranjang(id, delta) {
    if (!cart[id]) return;
    cart[id].qty += delta;
    if (cart[id].qty <= 0) {
        delete cart[id];
    } else if (cart[id].qty > cart[id].maxStok) {
        cart[id].qty = cart[id].maxStok;
        alert('Stok porsi di etalase sudah maksimal!');
    }
    renderCart();
}

function syncCardButtons() {
    document.querySelectorAll('[id^="btnAddMenu-"]').forEach(btn => btn.classList.remove('d-none'));
    document.querySelectorAll('[id^="qtyControlMenu-"]').forEach(ctrl => ctrl.classList.add('d-none'));

    Object.keys(cart).forEach(id => {
        const btnAdd  = document.getElementById('btnAddMenu-' + id);
        const qtyCtrl = document.getElementById('qtyControlMenu-' + id);
        const qtyNum  = document.getElementById('cardQtyNum-' + id);
        const btnPlus = document.getElementById('cardBtnPlus-' + id);

        if (btnAdd && qtyCtrl && qtyNum) {
            btnAdd.classList.add('d-none');
            qtyCtrl.classList.remove('d-none');
            qtyNum.innerText = cart[id].qty;
            if (btnPlus) {
                btnPlus.disabled = (cart[id].qty >= cart[id].maxStok);
            }
        }
    });
}

function renderCart() {
    syncCardButtons();

    const container = document.getElementById('cartItemsContainer');
    const hiddenContainer = document.getElementById('hiddenInputs');
    const keys = Object.keys(cart);

    if (keys.length === 0) {
        container.innerHTML = `<div class="text-center text-muted py-4 small">
            <i class="bi bi-cart-x fs-3 d-block mb-1"></i>
            Keranjang masih kosong.<br>Klik tombol <b>+</b> pada menu.
        </div>`;
        hiddenContainer.innerHTML = '';
        document.getElementById('cartCountDesktop').innerText = '0 Item';
        document.getElementById('fabCartBadge').innerText = '0';
        document.getElementById('liveTotal').innerText = 'Rp 0';
        document.getElementById('btnCheckout').disabled = true;
        return;
    }

    let html = '';
    let hiddenHtml = '';
    let totalHarga = 0;
    let totalItem = 0;

    keys.forEach(id => {
        const item = cart[id];
        const sub = item.harga * item.qty;
        totalHarga += sub;
        totalItem += item.qty;

        html += `
        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
            <div style="max-width: 55%;">
                <div class="fw-bold small text-truncate">${item.nama}</div>
                <small class="text-muted">Rp ${item.harga.toLocaleString('id-ID')}</small>
            </div>
            <div class="d-flex align-items-center gap-1">
                <button type="button" class="btn btn-outline-secondary btn-sm px-2 py-0" onclick="ubahQtyKeranjang(${id}, -1)">-</button>
                <span class="fw-bold small px-1">${item.qty}</span>
                <button type="button" class="btn btn-outline-primary btn-sm px-2 py-0" ${item.qty >= item.maxStok ? 'disabled' : ''} onclick="ubahQtyKeranjang(${id}, 1)">+</button>
            </div>
        </div>`;

        hiddenHtml += `<input type="hidden" name="qty[${id}]" value="${item.qty}">`;
    });

    container.innerHTML = html;
    hiddenContainer.innerHTML = hiddenHtml;
    document.getElementById('cartCountDesktop').innerText = totalItem + ' Porsi';
    document.getElementById('fabCartBadge').innerText = totalItem;
    document.getElementById('liveTotal').innerText = 'Rp ' + totalHarga.toLocaleString('id-ID');
    document.getElementById('btnCheckout').disabled = false;
}
</script>
<?php require_once '../../layout/footer.php'; ?>