<?php
require_once '../../config/rbac.php';
if (!hasPermission('manage_all_orders') && !hasPermission('view_own_orders')) {
    requirePermission('view_own_orders');
}

$canManageAll = hasPermission('manage_all_orders');

// 1. UPDATE PEMBAYARAN & STATUS PESANAN (Kasir / Admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_bayar']) && $canManageAll) {
    $id         = (int)$_POST['order_id'];
    $uang_bayar = (int)$_POST['uang_bayar'];
    $status_psn = $_POST['status_pesanan'];

    $ord   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT total_harga FROM orders WHERE id = $id"));
    $total = (int)$ord['total_harga'];

    if ($uang_bayar >= $total) {
        $status_bayar = 'Lunas';
        $kembalian    = $uang_bayar - $total;
    } elseif ($uang_bayar > 0 && $uang_bayar < $total) {
        $status_bayar = 'Kurang Bayar';
        $kembalian    = 0;
    } else {
        $status_bayar = 'Belum Bayar';
        $kembalian    = 0;
    }

    $stmt = mysqli_prepare($conn, "UPDATE orders SET uang_bayar=?, kembalian=?, status_bayar=?, status_pesanan=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "iissi", $uang_bayar, $kembalian, $status_bayar, $status_psn, $id);
    mysqli_stmt_execute($stmt);
    header("Location: index.php?msg=updated");
    exit;
}

// 2. BATALKAN TRANSAKSI DENGAN CATATAN ALASAN + KEMBALIKAN STOK
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batalkan_transaksi']) && $canManageAll) {
    $id           = (int)$_POST['order_id'];
    $alasan_pilih = trim($_POST['alasan_pilih'] ?? '');
    $alasan_teks  = trim($_POST['alasan_batal'] ?? '');

    $alasan_final = $alasan_pilih;
    if ($alasan_teks !== '') {
        $alasan_final = ($alasan_pilih !== '' && $alasan_pilih !== 'Lainnya')
            ? $alasan_pilih . ' - ' . $alasan_teks
            : $alasan_teks;
    }
    if ($alasan_final === '') {
        $alasan_final = 'Dibatalkan oleh Kasir/Admin';
    }

    $cekOrd = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status_pesanan FROM orders WHERE id = $id"));
    if ($cekOrd && $cekOrd['status_pesanan'] !== 'Dibatalkan') {
        $detailTable = null;
        foreach (['order_items', 'order_details', 'detail_orders', 'transaksi_detail'] as $tbl) {
            $cekTbl = mysqli_query($conn, "SHOW TABLES LIKE '$tbl'");
            if ($cekTbl && mysqli_num_rows($cekTbl) > 0) {
                $detailTable = $tbl;
                break;
            }
        }

        if ($detailTable) {
            $items = mysqli_query($conn, "SELECT * FROM `$detailTable` WHERE order_id = $id");
            if ($items) {
                while ($it = mysqli_fetch_assoc($items)) {
                    $mid = (int)($it['menu_id'] ?? $it['id_menu'] ?? 0);
                    $qty = (int)($it['qty'] ?? $it['jumlah'] ?? 0);
                    if ($mid > 0 && $qty > 0) {
                        mysqli_query($conn, "UPDATE menus SET stok_porsi = stok_porsi + $qty WHERE id = $mid");
                    }
                }
            }
        }
    }

    $stmt = mysqli_prepare($conn, "UPDATE orders SET status_pesanan = 'Dibatalkan', status_bayar = 'Dibatalkan', alasan_batal = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $alasan_final, $id);
    mysqli_stmt_execute($stmt);

    header("Location: index.php?msg=cancelled");
    exit;
}

// 3. FILTER PERIODE & STATUS LAPORAN (Untuk Admin / Staf)
$periode      = $_GET['periode'] ?? 'semua';
$filterBulan  = $_GET['bulan'] ?? date('Y-m');
$filterTahun  = (int)($_GET['tahun'] ?? date('Y'));
$filterStatus = $_GET['status'] ?? 'semua';

$whereClauses = [];
if (!$canManageAll) {
    $uid = (int)$_SESSION['user_id'];
    $whereClauses[] = "o.user_id = $uid";
} else {
    if ($periode === 'mingguan') {
        $whereClauses[] = "YEARWEEK(o.created_at, 1) = YEARWEEK(CURDATE(), 1)";
    } elseif ($periode === 'bulanan' && preg_match('/^\d{4}-\d{2}$/', $filterBulan)) {
        $whereClauses[] = "DATE_FORMAT(o.created_at, '%Y-%m') = '$filterBulan'";
    } elseif ($periode === 'tahunan' && $filterTahun >= 2000) {
        $whereClauses[] = "YEAR(o.created_at) = $filterTahun";
    }

    // 3 Filter Status Utama: Lunas QRIS, Lunas Cash, Dibatalkan
    if ($filterStatus === 'lunas_qris') {
        $whereClauses[] = "o.status_bayar = 'Lunas' AND o.metode_bayar = 'QRIS' AND o.status_pesanan != 'Dibatalkan'";
    } elseif ($filterStatus === 'lunas_cash') {
        $whereClauses[] = "o.status_bayar = 'Lunas' AND o.metode_bayar = 'Tunai' AND o.status_pesanan != 'Dibatalkan'";
    } elseif ($filterStatus === 'dibatalkan') {
        $whereClauses[] = "o.status_pesanan = 'Dibatalkan'";
    }
}

$whereSql = count($whereClauses) > 0 ? "WHERE " . implode(" AND ", $whereClauses) : "";

// Cek ketersediaan tabel testimonials agar aman saat LEFT JOIN
$hasTestiTable = false;
$cekTestiTbl   = mysqli_query($conn, "SHOW TABLES LIKE 'testimonials'");
if ($cekTestiTbl && mysqli_num_rows($cekTestiTbl) > 0) {
    $hasTestiTable = true;
}

if ($hasTestiTable) {
    $ordersQuery = mysqli_query($conn, "SELECT o.*, t.id AS testi_id 
                                        FROM orders o 
                                        LEFT JOIN testimonials t ON o.id = t.order_id 
                                        $whereSql 
                                        ORDER BY o.id DESC");
} else {
    $ordersQuery = mysqli_query($conn, "SELECT o.*, NULL AS testi_id 
                                        FROM orders o 
                                        $whereSql 
                                        ORDER BY o.id DESC");
}

$orderList        = [];
$ringkasanOmzet   = 0;
$ringkasanLunas   = 0;
$ringkasanBatal   = 0;

while ($row = mysqli_fetch_assoc($ordersQuery)) {
    $orderList[] = $row;
    if ($row['status_pesanan'] === 'Dibatalkan') {
        $ringkasanBatal++;
    } elseif ($row['status_bayar'] === 'Lunas') {
        $ringkasanOmzet += (int)$row['total_harga'];
        $ringkasanLunas++;
    }
}

$queryPdfParams = http_build_query([
    'periode' => $periode,
    'bulan'   => $filterBulan,
    'tahun'   => $filterTahun,
    'status'  => $filterStatus
]);

require_once '../../layout/header.php';
?>

<style>
    .order-mobile-card {
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        cursor: pointer;
    }
    .order-mobile-card:active {
        transform: scale(0.985);
    }
</style>

<!-- Header Halaman Responsif -->
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-1"><?= $canManageAll ? 'Data Transaksi & Laporan' : 'Riwayat Pesanan Saya' ?></h4>
        <p class="text-muted small mb-0">
            <span class="d-md-none">Ketuk kartu pesanan untuk melihat detail, bukti bayar, struk, & ulasan.</span>
            <span class="d-none d-md-inline">Pantau status pesanan, verifikasi bukti bayar, dan cetak laporan transaksi PDF</span>
        </p>
    </div>
    <div class="d-flex gap-2">
        <?php if ($canManageAll): ?>
            <a id="btnCetakPdf" href="laporan_pdf.php?<?= htmlspecialchars($queryPdfParams) ?>" target="_blank" class="btn btn-danger btn-sm rounded-pill px-3 text-nowrap shadow-sm fw-semibold">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak / PDF Laporan
            </a>
        <?php endif; ?>
        <a href="pos.php" class="btn btn-primary btn-sm rounded-pill px-3 text-nowrap shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> Pesanan Baru
        </a>
    </div>
</div>

<!-- Bar Filter Laporan Mingguan / Bulanan / Tahunan (Khusus Admin & Kasir) -->
<?php if ($canManageAll): ?>
<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body p-3">
        <form method="GET" id="formFilterLaporan" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1">Periode Laporan</label>
                <select name="periode" id="selectPeriode" class="form-select form-select-sm" onchange="toggleInputPeriode(); syncPdfUrl();">
                    <option value="semua" <?= $periode === 'semua' ? 'selected' : '' ?>>Semua Waktu</option>
                    <option value="mingguan" <?= $periode === 'mingguan' ? 'selected' : '' ?>>Mingguan (Minggu Ini)</option>
                    <option value="bulanan" <?= $periode === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
                    <option value="tahunan" <?= $periode === 'tahunan' ? 'selected' : '' ?>>Tahunan</option>
                </select>
            </div>

            <div class="col-6 col-md-3 <?= $periode === 'bulanan' ? '' : 'd-none' ?>" id="boxFilterBulan">
                <label class="form-label small fw-bold text-muted mb-1">Pilih Bulan</label>
                <input type="month" name="bulan" id="inputFilterBulan" value="<?= htmlspecialchars($filterBulan) ?>" class="form-control form-control-sm" onchange="syncPdfUrl()">
            </div>

            <div class="col-6 col-md-2 <?= $periode === 'tahunan' ? '' : 'd-none' ?>" id="boxFilterTahun">
                <label class="form-label small fw-bold text-muted mb-1">Pilih Tahun</label>
                <select name="tahun" id="inputFilterTahun" class="form-select form-select-sm" onchange="syncPdfUrl()">
                    <?php for ($y = (int)date('Y'); $y >= 2023; $y--): ?>
                        <option value="<?= $y ?>" <?= $filterTahun === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1">Status Transaksi</label>
                <select name="status" id="selectStatusLaporan" class="form-select form-select-sm" onchange="syncPdfUrl()">
                    <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                    <option value="lunas_qris" <?= $filterStatus === 'lunas_qris' ? 'selected' : '' ?>>Lunas QRIS</option>
                    <option value="lunas_cash" <?= $filterStatus === 'lunas_cash' ? 'selected' : '' ?>>Lunas Cash</option>
                    <option value="dibatalkan" <?= $filterStatus === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                </select>
            </div>

            <div class="col-6 col-md-auto d-flex gap-1">
                <button type="submit" class="btn btn-dark btn-sm px-3 fw-semibold">
                    <i class="bi bi-funnel-fill me-1"></i> Filter
                </button>
                <?php if ($periode !== 'semua' || $filterStatus !== 'semua'): ?>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Ringkasan Hasil Filter -->
        <div class="d-flex flex-wrap gap-3 mt-3 pt-2 border-top small">
            <div>Total Data: <strong><?= count($orderList) ?> Transaksi</strong></div>
            <div class="text-success">Lunas: <strong><?= $ringkasanLunas ?> Order (<?= formatRupiah($ringkasanOmzet) ?>)</strong></div>
            <div class="text-danger">Dibatalkan: <strong><?= $ringkasanBatal ?> Order</strong></div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (isset($_GET['kode'])): ?>
    <div class="alert alert-success rounded-3 border-0 shadow-sm small">
        <i class="bi bi-check-circle-fill me-1"></i> Pesanan berhasil dibuat! Kode: <strong><?= htmlspecialchars($_GET['kode']) ?></strong>.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'uploaded'): ?>
    <div class="alert alert-info rounded-3 border-0 shadow-sm small">
        <i class="bi bi-hourglass-split me-1"></i> Bukti pembayaran berhasil diunggah! Mohon tunggu kasir memverifikasi nominal transfer Anda.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
    <div class="alert alert-primary rounded-3 border-0 shadow-sm small">Status transaksi dan pembayaran berhasil diperbarui!</div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'cancelled'): ?>
    <div class="alert alert-warning rounded-3 border-0 shadow-sm small">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> Transaksi berhasil dibatalkan beserta catatan alasannya (stok menu otomatis dikembalikan).
    </div>
<?php endif; ?>

<?php if (count($orderList) === 0): ?>
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body text-center text-muted py-5">
            <i class="bi bi-receipt-cutoff fs-1 d-block mb-2 opacity-50"></i>
            Tidak ada data transaksi pada periode/filter ini.
        </div>
    </div>
<?php else: ?>

<!-- 1. TAMPILAN MOBILE (< 768px): LIST CARD RINGKAS -->
<div class="d-md-none d-flex flex-column gap-2 pb-4">
    <?php foreach ($orderList as $o):
        $isBatal        = ($o['status_pesanan'] === 'Dibatalkan');
        $isSelesaiLunas = ($o['status_pesanan'] === 'Selesai' && $o['status_bayar'] === 'Lunas');
        $badgeBayar = match($o['status_bayar']) {
            'Lunas'               => 'bg-success',
            'Menunggu Verifikasi' => 'bg-info text-dark',
            'Kurang Bayar'        => 'bg-danger',
            'Dibatalkan'          => 'bg-secondary',
            default               => 'bg-warning text-dark'
        };
    ?>
    <div class="card border-0 shadow-sm rounded-4 order-mobile-card <?= $isBatal ? 'bg-light opacity-75' : 'bg-white' ?>"
         onclick='openDetailMobile(<?= json_encode($o) ?>, <?= $canManageAll ? "true" : "false" ?>)'>
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                <div>
                    <code class="text-primary fw-bold small d-block"><?= htmlspecialchars($o['kode_transaksi']) ?></code>
                    <small class="text-muted" style="font-size: 0.68rem;"><?= htmlspecialchars($o['created_at'] ?? '') ?></small>
                </div>
                <?php if ($isBatal): ?>
                    <span class="badge bg-danger rounded-pill px-2 py-1" style="font-size: 0.7rem;">
                        <i class="bi bi-x-circle me-1"></i>Dibatalkan
                    </span>
                <?php elseif ($o['status_pesanan'] === 'Selesai'): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.7rem;">
                        <i class="bi bi-check-circle-fill me-1"></i>Selesai
                    </span>
                <?php else: ?>
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-2 py-1" style="font-size: 0.7rem;">
                        <?= htmlspecialchars($o['status_pesanan']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="fw-bold text-dark" style="font-size: 0.92rem;"><?= htmlspecialchars($o['nama_pemesan']) ?></div>
                    <div class="text-muted small">
                        <?= htmlspecialchars($o['tipe_pesanan']) ?>
                        <?= !empty($o['nomor_meja']) ? " • <strong>Meja " . htmlspecialchars($o['nomor_meja']) . "</strong>" : '' ?>
                    </div>
                </div>
                <div class="text-end">
                    <div class="fw-extrabold text-primary" style="font-size: 0.95rem;"><?= formatRupiah($o['total_harga']) ?></div>
                    <small class="text-muted" style="font-size: 0.7rem;"><?= htmlspecialchars($o['metode_bayar']) ?></small>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center pt-1">
                <div class="d-flex align-items-center gap-1 flex-wrap">
                    <span class="badge rounded-pill px-2 py-1 <?= $badgeBayar ?>" style="font-size: 0.7rem;">
                        <?= htmlspecialchars($o['status_bayar']) ?>
                    </span>
                    <?php if (!$canManageAll && $isSelesaiLunas): ?>
                        <?php if (empty($o['testi_id'])): ?>
                            <a href="../testimoni/index.php?order_id=<?= $o['id'] ?>"
                               onclick="event.stopPropagation();"
                               class="badge bg-warning text-dark text-decoration-none rounded-pill px-2 py-1"
                               style="font-size: 0.7rem;">
                                <i class="bi bi-star-fill me-1"></i>Beri Ulasan
                            </a>
                        <?php else: ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.7rem;">
                                <i class="bi bi-check2-all me-1"></i>Sudah Diulas
                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <span class="text-primary fw-semibold small">
                    Detail & Aksi <i class="bi bi-chevron-right"></i>
                </span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- 2. TAMPILAN DESKTOP (>= 768px): TABEL PENUH -->
<div class="card border-0 shadow-sm d-none d-md-block">
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kode & Waktu</th>
                    <th>Pemesan</th>
                    <th>Tipe, Meja & Catatan</th>
                    <th>Total</th>
                    <th>Status Pesanan</th>
                    <th>Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orderList as $o):
                    $isBatal        = ($o['status_pesanan'] === 'Dibatalkan');
                    $isSelesaiLunas = ($o['status_pesanan'] === 'Selesai' && $o['status_bayar'] === 'Lunas');
                    $isTerkunci     = ($isBatal || $isSelesaiLunas);
                ?>
                <tr class="<?= $isBatal ? 'table-secondary opacity-75' : '' ?>">
                    <td>
                        <code class="text-primary fw-bold d-block"><?= htmlspecialchars($o['kode_transaksi']) ?></code>
                        <small class="text-muted"><?= htmlspecialchars($o['created_at'] ?? '') ?></small>
                    </td>
                    <td class="fw-semibold"><?= htmlspecialchars($o['nama_pemesan']) ?></td>
                    <td>
                        <div>
                            <?= htmlspecialchars($o['tipe_pesanan']) ?>
                            <?= $o['nomor_meja'] ? "<span class='badge bg-light text-dark border ms-1'>Meja " . htmlspecialchars($o['nomor_meja']) . "</span>" : '' ?>
                        </div>
                        <?php if (!empty($o['catatan'])): ?>
                            <div class="text-muted small fst-italic mt-1">
                                <i class="bi bi-chat-left-text text-primary me-1"></i>"<?= htmlspecialchars($o['catatan']) ?>"
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="fw-bold text-primary"><?= formatRupiah($o['total_harga']) ?></td>
                    <td>
                        <?php if ($isBatal): ?>
                            <span class="badge bg-danger rounded-pill px-3">
                                <i class="bi bi-x-circle me-1"></i> Dibatalkan
                            </span>
                            <?php if (!empty($o['alasan_batal'])): ?>
                                <div class="text-danger small fw-semibold mt-1" style="max-width: 210px;">
                                    <i class="bi bi-info-circle me-1"></i>Alasan: <?= htmlspecialchars($o['alasan_batal']) ?>
                                </div>
                            <?php endif; ?>
                        <?php elseif ($o['status_pesanan'] === 'Selesai'): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">
                                <i class="bi bi-check-circle-fill me-1"></i> Selesai
                            </span>
                        <?php else: ?>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-3">
                                <?= htmlspecialchars($o['status_pesanan']) ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($isBatal): ?>
                            <span class="badge bg-secondary rounded-pill px-3">
                                Dibatalkan (<?= htmlspecialchars($o['metode_bayar']) ?>)
                            </span>
                        <?php else: ?>
                            <?php
                                $badgeClass = match($o['status_bayar']) {
                                    'Lunas'               => 'bg-success',
                                    'Menunggu Verifikasi' => 'bg-info text-dark',
                                    'Kurang Bayar'        => 'bg-danger',
                                    default               => 'bg-warning text-dark'
                                };
                            ?>
                            <span class="badge rounded-pill px-3 <?= $badgeClass ?>">
                                <?= htmlspecialchars($o['status_bayar']) ?> (<?= htmlspecialchars($o['metode_bayar']) ?>)
                            </span>
                            <?php if ($o['status_bayar'] === 'Kurang Bayar'): ?>
                                <div class="text-danger fw-bold small mt-1">
                                    Kurang: <?= formatRupiah($o['total_harga'] - $o['uang_bayar']) ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap">
                        <div class="d-flex flex-nowrap align-items-center gap-1">
                            <a href="struk.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-dark">
                                <i class="bi bi-receipt"></i> Struk
                            </a>

                            <?php if (!empty($o['bukti_bayar'])): ?>
                                <a href="<?= BASE_URL ?>/uploads/bukti/<?= htmlspecialchars($o['bukti_bayar']) ?>" target="_blank" class="btn btn-sm btn-outline-info text-dark">
                                    <i class="bi bi-image"></i> Bukti
                                </a>
                            <?php endif; ?>

                            <?php if (!$isTerkunci && $o['metode_bayar'] === 'QRIS' && in_array($o['status_bayar'], ['Belum Bayar', 'Kurang Bayar'])): ?>
                                <a href="qris.php?kode=<?= urlencode($o['kode_transaksi']) ?>" class="btn btn-sm btn-primary">
                                    <i class="bi bi-qr-code"></i> <?= $o['status_bayar'] === 'Kurang Bayar' ? 'Upload Ulang' : 'Bayar QRIS' ?>
                                </a>
                            <?php endif; ?>

                            <?php if ($canManageAll && !$isTerkunci): ?>
                                <button type="button" class="btn btn-sm btn-success" onclick='openBayar(<?= json_encode($o) ?>)'>
                                    <i class="bi bi-cash-coin"></i> Proses
                                </button>
                            <?php endif; ?>

                            <?php if (!$canManageAll && $isSelesaiLunas): ?>
                                <?php if (empty($o['testi_id'])): ?>
                                    <a href="../testimoni/index.php?order_id=<?= $o['id'] ?>" class="btn btn-sm btn-warning text-dark fw-semibold">
                                        <i class="bi bi-star-fill"></i> Beri Ulasan
                                    </a>
                                <?php else: ?>
                                    <a href="../testimoni/index.php" class="btn btn-sm btn-outline-success fw-semibold">
                                        <i class="bi bi-check-circle-fill"></i> Sudah Diulas
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Modal Detail Transaksi (Saat Card Mobile Diklik) -->
<div class="modal fade" id="modalDetailMobile" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 overflow-hidden shadow">
            <div class="modal-header bg-dark text-white">
                <div>
                    <small class="text-white-50 d-block">Detail Transaksi</small>
                    <h6 class="modal-title fw-bold mb-0" id="detKode"></h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <div class="bg-light rounded-3 p-3 mb-3 border">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Pemesan</span>
                        <span class="fw-bold small text-dark" id="detPemesan"></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Layanan</span>
                        <span class="fw-semibold small text-dark" id="detTipeMeja"></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Status Pesanan</span>
                        <span class="fw-bold small" id="detStatusPsn"></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Pembayaran</span>
                        <span class="fw-bold small" id="detStatusBayar"></span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold small text-dark">Total Tagihan</span>
                        <span class="fw-extrabold fs-5 text-primary" id="detTotal"></span>
                    </div>
                </div>

                <div id="detCatatanBox" class="alert alert-light border small py-2 mb-2 d-none">
                    <i class="bi bi-chat-left-text text-primary me-1"></i> <strong>Catatan:</strong> <span id="detCatatan"></span>
                </div>

                <div id="detKurangBox" class="alert alert-danger border-0 small py-2 mb-2 d-none">
                    <i class="bi bi-exclamation-circle-fill me-1"></i> Sisa Kurang Bayar: <strong id="detKurang"></strong>
                </div>

                <div id="detAlasanBox" class="alert alert-danger border-0 small py-2 mb-2 d-none">
                    <i class="bi bi-x-circle-fill me-1"></i> <strong>Alasan Dibatalkan:</strong> <span id="detAlasan"></span>
                </div>

                <div class="d-grid gap-2 mt-3" id="detActionButtons"></div>
            </div>
        </div>
    </div>
</div>

<?php if ($canManageAll): ?>
<!-- Modal 1: Proses Pembayaran & Verifikasi (Kasir / Admin) -->
<div class="modal fade" id="modalBayar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-cash-stack me-2"></i>Proses & Verifikasi Pembayaran</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="proses_bayar" value="1">
                <input type="hidden" name="order_id" id="bayarOrderId">
                <div class="bg-light p-3 rounded-3 mb-3 border">
                    <div class="small text-muted">Kode Transaksi: <strong id="bayarKode" class="text-dark"></strong></div>
                    <div class="fs-5 fw-bold text-primary mt-1">Tagihan: <span id="bayarTotal"></span></div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Status Pesanan Etalase</label>
                    <select name="status_pesanan" id="bayarStatusPsn" class="form-select">
                        <option value="Menunggu Disiapkan">Menunggu Disiapkan</option>
                        <option value="Siap Saji">Siap Saji</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Nominal Uang Masuk / Dibayar (Rp)</label>
                    <input type="number" name="uang_bayar" id="bayarNominal" class="form-control" required>
                    <small class="text-muted">Jika nominal kurang dari tagihan, status otomatis menjadi <b>Kurang Bayar</b>.</small>
                </div>
            </div>
            <div class="modal-footer justify-content-between bg-light">
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="bukaModalBatal()">
                    <i class="bi bi-x-circle me-1"></i> Batalkan Transaksi
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold">Simpan & Konfirmasi</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Input Catatan Alasan Pembatalan Transaksi -->
<div class="modal fade" id="modalBatal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 overflow-hidden">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-octagon-fill me-2"></i>Batalkan Transaksi</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="batalkan_transaksi" value="1">
                <input type="hidden" name="order_id" id="batalOrderId">

                <div class="alert alert-warning small border-0 mb-3">
                    Transaksi <strong id="batalKode"></strong> akan ditandai sebagai <b>Dibatalkan</b> dan stok porsi lauk akan otomatis dikembalikan.
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Pilih Alasan Utama <span class="text-danger">*</span></label>
                    <select name="alasan_pilih" id="alasanPilih" class="form-select" required>
                        <option value="Belum Bayar / Melewati Batas Waktu">Belum Bayar / Melewati Batas Waktu</option>
                        <option value="Stok Lauk Habis">Stok Lauk Habis</option>
                        <option value="Bukti Pembayaran Tidak Valid / Palsu">Bukti Pembayaran Tidak Valid / Palsu</option>
                        <option value="Permintaan Pembatalan dari Pelanggan">Permintaan Pembatalan dari Pelanggan</option>
                        <option value="Lainnya">Lainnya (Tulis di bawah)</option>
                    </select>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">Catatan Detail Pembatalan <span class="text-danger">*</span></label>
                    <textarea name="alasan_batal" id="alasanTeks" class="form-control" rows="2" placeholder="Contoh: Rendang sudah habis / pelanggan belum transfer lebih dari 15 menit..." required></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Kembali</button>
                <button type="submit" class="btn btn-danger btn-sm px-3 fw-bold">
                    <i class="bi bi-x-circle me-1"></i> Konfirmasi Batalkan
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
const BASE_URL_JS = '<?= BASE_URL ?>';
let currentOrder = null;
let modalDetailObj = null;
let modalBayarObj = null;
let modalBatalObj = null;

function toggleInputPeriode() {
    const p = document.getElementById('selectPeriode').value;
    document.getElementById('boxFilterBulan').classList.toggle('d-none', p !== 'bulanan');
    document.getElementById('boxFilterTahun').classList.toggle('d-none', p !== 'tahunan');
}

// Pastikan tombol Cetak PDF selalu sinkron dengan dropdown filter bahkan sebelum tombol Filter ditekan
function syncPdfUrl() {
    const btnPdf = document.getElementById('btnCetakPdf');
    if (!btnPdf) return;
    const params = new URLSearchParams({
        periode: document.getElementById('selectPeriode').value,
        bulan:   document.getElementById('inputFilterBulan').value,
        tahun:   document.getElementById('inputFilterTahun').value,
        status:  document.getElementById('selectStatusLaporan').value
    });
    btnPdf.href = 'laporan_pdf.php?' + params.toString();
}

function openDetailMobile(o, canManageAll) {
    currentOrder = o;
    const isBatal        = (o.status_pesanan === 'Dibatalkan');
    const isSelesaiLunas = (o.status_pesanan === 'Selesai' && o.status_bayar === 'Lunas');
    const isTerkunci     = (isBatal || isSelesaiLunas);

    document.getElementById('detKode').innerText       = o.kode_transaksi;
    document.getElementById('detPemesan').innerText    = o.nama_pemesan;
    document.getElementById('detTipeMeja').innerText   = o.tipe_pesanan + (o.nomor_meja ? ' (Meja ' + o.nomor_meja + ')' : '');
    document.getElementById('detStatusPsn').innerText  = o.status_pesanan;
    document.getElementById('detStatusBayar').innerText= o.status_bayar + ' (' + o.metode_bayar + ')';
    document.getElementById('detTotal').innerText      = 'Rp ' + Number(o.total_harga).toLocaleString('id-ID');

    const catBox = document.getElementById('detCatatanBox');
    if (o.catatan && o.catatan.trim() !== '') {
        document.getElementById('detCatatan').innerText = o.catatan;
        catBox.classList.remove('d-none');
    } else {
        catBox.classList.add('d-none');
    }

    const kurangBox = document.getElementById('detKurangBox');
    if (!isBatal && o.status_bayar === 'Kurang Bayar') {
        const sisa = Number(o.total_harga) - Number(o.uang_bayar);
        document.getElementById('detKurang').innerText = 'Rp ' + sisa.toLocaleString('id-ID');
        kurangBox.classList.remove('d-none');
    } else {
        kurangBox.classList.add('d-none');
    }

    const alasanBox = document.getElementById('detAlasanBox');
    if (isBatal && o.alasan_batal) {
        document.getElementById('detAlasan').innerText = o.alasan_batal;
        alasanBox.classList.remove('d-none');
    } else {
        alasanBox.classList.add('d-none');
    }

    let btnsHtml = `
        <a href="struk.php?id=${o.id}" class="btn btn-outline-dark fw-semibold">
            <i class="bi bi-receipt me-1"></i> Lihat & Cetak Struk
        </a>
    `;

    if (o.bukti_bayar) {
        btnsHtml += `
            <a href="${BASE_URL_JS}/uploads/bukti/${encodeURIComponent(o.bukti_bayar)}" target="_blank" class="btn btn-outline-info text-dark fw-semibold">
                <i class="bi bi-image me-1"></i> Lihat Bukti Transfer QRIS
            </a>
        `;
    }

    if (!isTerkunci && o.metode_bayar === 'QRIS' && (o.status_bayar === 'Belum Bayar' || o.status_bayar === 'Kurang Bayar')) {
        const labelQris = (o.status_bayar === 'Kurang Bayar') ? 'Upload Ulang Bukti QRIS' : 'Bayar Sekarang (QRIS)';
        btnsHtml += `
            <a href="qris.php?kode=${encodeURIComponent(o.kode_transaksi)}" class="btn btn-primary fw-bold">
                <i class="bi bi-qr-code me-1"></i> ${labelQris}
            </a>
        `;
    }

    if (canManageAll && !isTerkunci) {
        btnsHtml += `
            <button type="button" class="btn btn-success fw-bold" onclick="prosesDariDetailMobile()">
                <i class="bi bi-cash-coin me-1"></i> Proses & Verifikasi Pembayaran
            </button>
        `;
    }

    if (!canManageAll && isSelesaiLunas) {
        if (!o.testi_id) {
            btnsHtml += `
                <a href="../testimoni/index.php?order_id=${o.id}" class="btn btn-warning text-dark fw-bold">
                    <i class="bi bi-star-fill me-1"></i> Beri Ulasan & Bintang
                </a>
            `;
        } else {
            btnsHtml += `
                <a href="../testimoni/index.php" class="btn btn-outline-success fw-semibold">
                    <i class="bi bi-check-circle-fill me-1"></i> Lihat Ulasan Terkirim
                </a>
            `;
        }
    }

    document.getElementById('detActionButtons').innerHTML = btnsHtml;

    modalDetailObj = new bootstrap.Modal(document.getElementById('modalDetailMobile'));
    modalDetailObj.show();
}

function prosesDariDetailMobile() {
    if (modalDetailObj) modalDetailObj.hide();
    if (currentOrder) {
        setTimeout(() => openBayar(currentOrder), 200);
    }
}

function openBayar(o) {
    currentOrder = o;
    document.getElementById('bayarOrderId').value = o.id;
    document.getElementById('bayarKode').innerText = o.kode_transaksi;
    document.getElementById('bayarTotal').innerText = 'Rp ' + Number(o.total_harga).toLocaleString('id-ID');
    document.getElementById('bayarStatusPsn').value = o.status_pesanan;
    document.getElementById('bayarNominal').value = o.uang_bayar > 0 ? o.uang_bayar : o.total_harga;

    modalBayarObj = new bootstrap.Modal(document.getElementById('modalBayar'));
    modalBayarObj.show();
}

function bukaModalBatal() {
    if (!currentOrder) return;
    if (modalBayarObj) modalBayarObj.hide();

    document.getElementById('batalOrderId').value = currentOrder.id;
    document.getElementById('batalKode').innerText = currentOrder.kode_transaksi;
    document.getElementById('alasanTeks').value = '';

    modalBatalObj = new bootstrap.Modal(document.getElementById('modalBatal'));
    modalBatalObj.show();
}
</script>

<?php require_once '../../layout/footer.php'; ?>