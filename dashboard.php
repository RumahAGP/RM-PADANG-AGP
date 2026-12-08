<?php
require_once 'config/rbac.php';
requireLogin();

$roleName = $_SESSION['role_name'] ?? 'Pelanggan';
$isStaff  = hasPermission('manage_all_orders');
$uid      = (int)$_SESSION['user_id'];

// Statistik Ringkas (Menggunakan stok_porsi sesuai struktur tabel menus)
$totalMenu    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM menus"))['jml'] ?? 0;
$menuTersedia = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM menus WHERE stok_porsi > 0"))['jml'] ?? 0;
$menuHabis    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM menus WHERE stok_porsi <= 0"))['jml'] ?? 0;

if ($isStaff) {
    $totalTransaksi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM orders"))['jml'] ?? 0;
    $menungguBayar  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM orders WHERE status_bayar != 'Lunas' AND status_pesanan != 'Dibatalkan'"))['jml'] ?? 0;
    $omzetLunas     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_harga), 0) AS total FROM orders WHERE status_bayar = 'Lunas' AND status_pesanan != 'Dibatalkan'"))['total'] ?? 0;
    $recentQuery    = mysqli_query($conn, "SELECT * FROM orders ORDER BY id DESC LIMIT 6");
} else {
    $totalTransaksi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM orders WHERE user_id = $uid"))['jml'] ?? 0;
    $menungguBayar  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM orders WHERE user_id = $uid AND status_bayar != 'Lunas' AND status_pesanan != 'Dibatalkan'"))['jml'] ?? 0;
    $omzetLunas     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_harga), 0) AS total FROM orders WHERE user_id = $uid AND status_bayar = 'Lunas' AND status_pesanan != 'Dibatalkan'"))['total'] ?? 0;
    $recentQuery    = mysqli_query($conn, "SELECT * FROM orders WHERE user_id = $uid ORDER BY id DESC LIMIT 6");
}

$recentList = [];
while ($r = mysqli_fetch_assoc($recentQuery)) {
    $recentList[] = $r;
}

$katalogMenus = mysqli_query($conn, "SELECT m.*, c.nama_kategori FROM menus m LEFT JOIN categories c ON m.category_id = c.id ORDER BY c.id ASC, m.nama_menu ASC LIMIT 8");

require_once 'layout/header.php';
?>

<style>
    .dash-order-card {
        transition: transform 0.15s ease;
        cursor: pointer;
    }
    .dash-order-card:active {
        transform: scale(0.985);
    }
</style>

<!-- Banner Sambutan -->
<div class="card border-0 rounded-4 shadow-sm mb-4 text-white" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 65%, #2563eb 100%);">
    <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h4 class="fw-bold mb-1">Selamat Datang, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>!</h4>
            <p class="mb-0 opacity-75 small">
                <?= $isStaff
                    ? 'Pantau stok etalase harian, proses pesanan masuk, dan verifikasi pembayaran QRIS pelanggan.'
                    : 'Pilih hidangan Padang favorit Anda secara mandiri tanpa perlu antre di kasir.' ?>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/modules/transaksi/pos.php" class="btn btn-light text-primary fw-bold rounded-pill px-4 shadow-sm">
                <i class="bi bi-bag-plus-fill me-1"></i> <?= $isStaff ? 'Buka Kasir POS' : 'Pesan Menu Sekarang' ?>
            </a>
            <a href="<?= BASE_URL ?>/modules/transaksi/index.php" class="btn btn-outline-light rounded-pill px-3">
                <i class="bi bi-receipt me-1"></i> <?= $isStaff ? 'Semua Transaksi' : 'Pesanan Saya' ?>
            </a>
        </div>
    </div>
</div>

<!-- Kartu Statistik -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold"><?= $isStaff ? 'Total Pendapatan' : 'Total Belanja Lunas' ?></span>
                    <span class="bg-success-subtle text-success rounded-3 p-2"><i class="bi bi-wallet2"></i></span>
                </div>
                <h5 class="fw-extrabold text-success mb-0"><?= formatRupiah($omzetLunas) ?></h5>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold"><?= $isStaff ? 'Total Transaksi' : 'Riwayat Pesanan' ?></span>
                    <span class="bg-primary-subtle text-primary rounded-3 p-2"><i class="bi bi-receipt-cutoff"></i></span>
                </div>
                <h5 class="fw-extrabold text-dark mb-0"><?= $totalTransaksi ?> <small class="text-muted fw-normal fs-6">Order</small></h5>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold">Belum Lunas / Proses</span>
                    <span class="bg-warning-subtle text-warning-emphasis rounded-3 p-2"><i class="bi bi-hourglass-split"></i></span>
                </div>
                <h5 class="fw-extrabold text-warning-emphasis mb-0"><?= $menungguBayar ?> <small class="text-muted fw-normal fs-6">Order</small></h5>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-semibold">Etalase Menu</span>
                    <span class="bg-info-subtle text-info-emphasis rounded-3 p-2"><i class="bi bi-grid-fill"></i></span>
                </div>
                <h5 class="fw-extrabold text-dark mb-0">
                    <?= $menuTersedia ?> <small class="text-success fw-semibold fs-6">Tersedia</small>
                    <?php if ($menuHabis > 0): ?>
                        <small class="text-danger fw-normal fs-6">/ <?= $menuHabis ?> Habis</small>
                    <?php endif; ?>
                </h5>
            </div>
        </div>
    </div>
</div>

<!-- Transaksi Terbaru (Card di Mobile, Tabel di Desktop) -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
        <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i><?= $isStaff ? 'Transaksi Masuk Terbaru' : 'Pesanan Terakhir Saya' ?></h6>
        <a href="<?= BASE_URL ?>/modules/transaksi/index.php" class="btn btn-sm btn-outline-primary rounded-pill px-3 text-nowrap">Lihat Semua</a>
    </div>

    <?php if (count($recentList) === 0): ?>
        <div class="card-body text-center text-muted py-4 small">Belum ada data transaksi.</div>
    <?php else: ?>

    <!-- 1. TAMPILAN MOBILE (< 768px): LIST CARD RINGKAS -->
    <div class="card-body p-3 d-md-none d-flex flex-column gap-2 bg-light">
        <?php foreach ($recentList as $o):
            $isBatal = ($o['status_pesanan'] === 'Dibatalkan');
            $badge = match($o['status_bayar']) {
                'Lunas'               => 'bg-success',
                'Menunggu Verifikasi' => 'bg-info text-dark',
                'Kurang Bayar'        => 'bg-danger',
                'Dibatalkan'          => 'bg-secondary',
                default               => 'bg-warning text-dark'
            };
        ?>
        <div class="card border-0 shadow-sm rounded-3 dash-order-card <?= $isBatal ? 'opacity-75' : '' ?>"
             onclick='openDashDetail(<?= json_encode($o) ?>)'>
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                    <code class="fw-bold text-primary small"><?= htmlspecialchars($o['kode_transaksi']) ?></code>
                    <span class="badge rounded-pill <?= $badge ?>" style="font-size: 0.68rem;">
                        <?= $isBatal ? 'Dibatalkan' : htmlspecialchars($o['status_bayar']) ?>
                    </span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold text-dark small"><?= htmlspecialchars($o['nama_pemesan']) ?></div>
                        <div class="text-muted" style="font-size: 0.75rem;">
                            <?= htmlspecialchars($o['tipe_pesanan']) ?>
                            <?= !empty($o['nomor_meja']) ? " • <strong>Meja " . htmlspecialchars($o['nomor_meja']) . "</strong>" : '' ?>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="fw-extrabold text-primary small"><?= formatRupiah($o['total_harga']) ?></div>
                        <span class="text-primary fw-semibold" style="font-size: 0.72rem;">Detail <i class="bi bi-chevron-right"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- 2. TAMPILAN DESKTOP (>= 768px): TABEL -->
    <div class="card-body table-responsive p-0 d-none d-md-block">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-3">Kode</th>
                    <th>Pemesan</th>
                    <th>Tipe & Meja</th>
                    <th>Total</th>
                    <th>Status Bayar</th>
                    <th class="pe-3 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentList as $o):
                    $isBatal = ($o['status_pesanan'] === 'Dibatalkan');
                ?>
                <tr class="<?= $isBatal ? 'table-secondary opacity-75' : '' ?>">
                    <td class="ps-3"><code class="fw-bold text-primary"><?= htmlspecialchars($o['kode_transaksi']) ?></code></td>
                    <td class="fw-semibold"><?= htmlspecialchars($o['nama_pemesan']) ?></td>
                    <td>
                        <?= htmlspecialchars($o['tipe_pesanan']) ?>
                        <?= !empty($o['nomor_meja']) ? "<span class='badge bg-light text-dark border ms-1'>Meja " . htmlspecialchars($o['nomor_meja']) . "</span>" : '' ?>
                    </td>
                    <td class="fw-bold"><?= formatRupiah($o['total_harga']) ?></td>
                    <td>
                        <?php if ($isBatal): ?>
                            <span class="badge rounded-pill bg-secondary">Dibatalkan</span>
                        <?php else: ?>
                            <?php
                                $badge = match($o['status_bayar']) {
                                    'Lunas'               => 'bg-success',
                                    'Menunggu Verifikasi' => 'bg-info text-dark',
                                    'Kurang Bayar'        => 'bg-danger',
                                    default               => 'bg-warning text-dark'
                                };
                            ?>
                            <span class="badge rounded-pill <?= $badge ?>"><?= htmlspecialchars($o['status_bayar']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="pe-3 text-end">
                        <a href="<?= BASE_URL ?>/modules/transaksi/struk.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                            <i class="bi bi-receipt"></i> Struk
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Preview Etalase Menu -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
        <h6 class="fw-bold mb-0"><i class="bi bi-shop text-primary me-2"></i>Ketersediaan Lauk & Minuman</h6>
        <a href="<?= BASE_URL ?>/modules/transaksi/pos.php" class="btn btn-sm btn-primary rounded-pill px-3 text-nowrap">Pesan Sekarang</a>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <?php while ($m = mysqli_fetch_assoc($katalogMenus)):
                $tersedia = ($m['stok_porsi'] > 0);
                $imgUrl = (!empty($m['gambar']) && file_exists(__DIR__ . '/uploads/' . $m['gambar']))
                    ? BASE_URL . '/uploads/' . htmlspecialchars($m['gambar'])
                    : 'https://placehold.co/400x260/1e3a8a/ffffff?text=RM+Padang+AGP';
            ?>
            <div class="col-6 col-md-3">
                <div class="card h-100 border rounded-3 overflow-hidden">
                    <div class="position-relative">
                        <img src="<?= $imgUrl ?>" alt="<?= htmlspecialchars($m['nama_menu']) ?>" style="width:100%; height:115px; object-fit:cover;">
                        <span class="position-absolute top-0 end-0 m-2 badge rounded-pill <?= $tersedia ? 'bg-success' : 'bg-danger' ?>">
                            <?= $tersedia ? 'Stok: ' . $m['stok_porsi'] : 'Habis' ?>
                        </span>
                    </div>
                    <div class="card-body p-2 d-flex flex-column">
                        <small class="text-primary fw-semibold" style="font-size:0.7rem;"><?= htmlspecialchars($m['nama_kategori'] ?? '') ?></small>
                        <div class="fw-bold small text-truncate mb-1"><?= htmlspecialchars($m['nama_menu']) ?></div>
                        <div class="mt-auto fw-bold text-primary small"><?= formatRupiah($m['harga']) ?></div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<!-- Modal Detail Transaksi (Saat Card di Dashboard Mobile Diklik) -->
<div class="modal fade" id="modalDashDetail" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
            <div class="modal-header bg-dark text-white">
                <div>
                    <small class="text-white-50 d-block">Ringkasan Pesanan</small>
                    <h6 class="modal-title fw-bold mb-0" id="dashDetKode"></h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div class="bg-light rounded-3 p-3 mb-3 border">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Pemesan</span>
                        <span class="fw-bold small text-dark" id="dashDetPemesan"></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Layanan</span>
                        <span class="fw-semibold small text-dark" id="dashDetTipe"></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Status Pesanan</span>
                        <span class="fw-bold small" id="dashDetStatusPsn"></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Pembayaran</span>
                        <span class="fw-bold small" id="dashDetStatusBayar"></span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold small text-dark">Total</span>
                        <span class="fw-extrabold fs-5 text-primary" id="dashDetTotal"></span>
                    </div>
                </div>

                <div id="dashDetAlasanBox" class="alert alert-danger border-0 small py-2 mb-2 d-none">
                    <i class="bi bi-x-circle-fill me-1"></i> <strong>Alasan Dibatalkan:</strong> <span id="dashDetAlasan"></span>
                </div>

                <div class="d-grid gap-2 mt-3" id="dashDetActions"></div>
            </div>
        </div>
    </div>
</div>

<script>
const BASE_URL_DASH = '<?= BASE_URL ?>';

function openDashDetail(o) {
    const isBatal = (o.status_pesanan === 'Dibatalkan');

    document.getElementById('dashDetKode').innerText        = o.kode_transaksi;
    document.getElementById('dashDetPemesan').innerText     = o.nama_pemesan;
    document.getElementById('dashDetTipe').innerText        = o.tipe_pesanan + (o.nomor_meja ? ' (Meja ' + o.nomor_meja + ')' : '');
    document.getElementById('dashDetStatusPsn').innerText   = o.status_pesanan;
    document.getElementById('dashDetStatusBayar').innerText = o.status_bayar + ' (' + o.metode_bayar + ')';
    document.getElementById('dashDetTotal').innerText       = 'Rp ' + Number(o.total_harga).toLocaleString('id-ID');

    const alasanBox = document.getElementById('dashDetAlasanBox');
    if (isBatal && o.alasan_batal) {
        document.getElementById('dashDetAlasan').innerText = o.alasan_batal;
        alasanBox.classList.remove('d-none');
    } else {
        alasanBox.classList.add('d-none');
    }

    let html = `
        <a href="${BASE_URL_DASH}/modules/transaksi/struk.php?id=${o.id}" class="btn btn-outline-dark fw-semibold">
            <i class="bi bi-receipt me-1"></i> Lihat & Cetak Struk
        </a>
    `;

    if (!isBatal && o.metode_bayar === 'QRIS' && (o.status_bayar === 'Belum Bayar' || o.status_bayar === 'Kurang Bayar')) {
        html += `
            <a href="${BASE_URL_DASH}/modules/transaksi/qris.php?kode=${encodeURIComponent(o.kode_transaksi)}" class="btn btn-primary fw-bold">
                <i class="bi bi-qr-code me-1"></i> Bayar QRIS Sekarang
            </a>
        `;
    }

    html += `
        <a href="${BASE_URL_DASH}/modules/transaksi/index.php" class="btn btn-light border small text-primary fw-semibold">
            Kelola di Halaman Transaksi <i class="bi bi-arrow-right ms-1"></i>
        </a>
    `;

    document.getElementById('dashDetActions').innerHTML = html;
    new bootstrap.Modal(document.getElementById('modalDashDetail')).show();
}
</script>

<?php require_once 'layout/footer.php'; ?>