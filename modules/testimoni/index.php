<?php
require_once '../../config/rbac.php';
requireLogin();

$isAdmin = hasPermission('manage_all_orders');
$userId  = (int)$_SESSION['user_id'];

// Pastikan folder upload tersedia
$uploadDir = '../../uploads/testimoni/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// 1. PELANGGAN KIRIM TESTIMONI BARU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_testimoni'])) {
    $order_id = (int)$_POST['order_id'];
    $rating   = max(1, min(5, (int)$_POST['rating']));
    $pesan    = trim($_POST['pesan'] ?? '');

    $cekOrder = mysqli_query($conn, "SELECT o.id, o.nama_pemesan 
                                     FROM orders o 
                                     LEFT JOIN testimonials t ON o.id = t.order_id
                                     WHERE o.id = $order_id 
                                       AND o.user_id = $userId 
                                       AND o.status_pesanan = 'Selesai' 
                                       AND o.status_bayar = 'Lunas'
                                       AND t.id IS NULL
                                     LIMIT 1");
    $validOrd = mysqli_fetch_assoc($cekOrder);

    if (!$validOrd) {
        header("Location: index.php?msg=invalid");
        exit;
    }

    $namaFileFoto = null;
    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $ext     = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed) && $_FILES['foto']['size'] <= 3 * 1024 * 1024) {
            $namaFileFoto = 'testi_' . $order_id . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . $namaFileFoto);
        }
    }

    $namaPelanggan = $_SESSION['nama_lengkap'] ?? $validOrd['nama_pemesan'];
    $stmt = mysqli_prepare($conn, "INSERT INTO testimonials (order_id, user_id, nama_pelanggan, rating, pesan, foto) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iisiss", $order_id, $userId, $namaPelanggan, $rating, $pesan, $namaFileFoto);
    mysqli_stmt_execute($stmt);

    header("Location: index.php?msg=sent");
    exit;
}

// 2. ADMIN MEMBALAS ULASAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['balas_testimoni']) && $isAdmin) {
    $testiId = (int)$_POST['testi_id'];
    $balasan = trim($_POST['balasan_admin'] ?? '');

    if ($balasan !== '') {
        $stmt = mysqli_prepare($conn, "UPDATE testimonials SET balasan_admin = ?, replied_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $balasan, $testiId);
        mysqli_stmt_execute($stmt);
    }
    header("Location: index.php?msg=replied");
    exit;
}

// 3A. ADMIN SOFT DELETE ULASAN (Sembunyikan dari pelanggan, tetap terbaca di admin)
if (isset($_GET['delete']) && $isAdmin) {
    $delId = (int)$_GET['delete'];
    mysqli_query($conn, "UPDATE testimonials SET deleted_at = NOW() WHERE id = $delId");
    header("Location: index.php?msg=deleted");
    exit;
}

// 3B. ADMIN PULIHKAN ULASAN (Tampilkan kembali ke pelanggan)
if (isset($_GET['restore']) && $isAdmin) {
    $resId = (int)$_GET['restore'];
    mysqli_query($conn, "UPDATE testimonials SET deleted_at = NULL WHERE id = $resId");
    header("Location: index.php?msg=restored");
    exit;
}

// 3C. ADMIN HAPUS PERMANEN (Opsional jika ingin hapus total dari database + file foto)
if (isset($_GET['force_delete']) && $isAdmin) {
    $fDelId  = (int)$_GET['force_delete'];
    $cekFoto = mysqli_fetch_assoc(mysqli_query($conn, "SELECT foto FROM testimonials WHERE id = $fDelId"));
    if ($cekFoto && !empty($cekFoto['foto'])) {
        $filePath = $uploadDir . $cekFoto['foto'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
    mysqli_query($conn, "DELETE FROM testimonials WHERE id = $fDelId");
    header("Location: index.php?msg=force_deleted");
    exit;
}

// Ambil pesanan user yang SUDAH SELESAI & LUNAS tapi BELUM DIULAS
$eligibleOrders = [];
if (!$isAdmin) {
    $qEligible = mysqli_query($conn, "SELECT o.id, o.kode_transaksi, o.created_at, o.total_harga 
                                       FROM orders o 
                                       LEFT JOIN testimonials t ON o.id = t.order_id 
                                       WHERE o.user_id = $userId 
                                         AND o.status_pesanan = 'Selesai' 
                                         AND o.status_bayar = 'Lunas' 
                                         AND t.id IS NULL 
                                       ORDER BY o.id DESC");
    while ($eo = mysqli_fetch_assoc($qEligible)) {
        $eligibleOrders[] = $eo;
    }
}

// FILTER: Semua | Star (Dropdown 1-5) | Dengan Komentar | Foto | Dihapus (Khusus Admin)
$filterStar = (int)($_GET['star'] ?? 0);
$filterTipe = $_GET['tipe'] ?? 'semua';
$allowedTipe = $isAdmin ? ['semua', 'komentar', 'foto', 'dihapus'] : ['semua', 'komentar', 'foto'];
if (!in_array($filterTipe, $allowedTipe, true)) {
    $filterTipe = 'semua';
}

$whereParts = [];
// Jika bukan admin, sembunyikan ulasan yang sudah di-soft-delete
if (!$isAdmin) {
    $whereParts[] = "t.deleted_at IS NULL";
} elseif ($filterTipe === 'dihapus') {
    $whereParts[] = "t.deleted_at IS NOT NULL";
}

if ($filterStar >= 1 && $filterStar <= 5) {
    $whereParts[] = "t.rating = $filterStar";
}
if ($filterTipe === 'komentar') {
    $whereParts[] = "TRIM(COALESCE(t.pesan, '')) != ''";
} elseif ($filterTipe === 'foto') {
    $whereParts[] = "TRIM(COALESCE(t.foto, '')) != ''";
}
$whereSql = count($whereParts) > 0 ? "WHERE " . implode(" AND ", $whereParts) : "";

// Ambil daftar testimoni
$qTesti = mysqli_query($conn, "SELECT t.*, o.kode_transaksi, o.tipe_pesanan 
                               FROM testimonials t 
                               LEFT JOIN orders o ON t.order_id = o.id 
                               $whereSql 
                               ORDER BY t.id DESC");
$testiList = [];
while ($row = mysqli_fetch_assoc($qTesti)) {
    $testiList[] = $row;
}

// Hitung statistik (Statistik publik hanya menghitung yang belum dihapus; admin melihat juga jumlah terhapus)
$statWhere = $isAdmin ? "" : "WHERE deleted_at IS NULL";
$statQ = mysqli_fetch_assoc(mysqli_query($conn, "SELECT 
    COUNT(*) AS total,
    AVG(CASE WHEN deleted_at IS NULL THEN rating END) AS rata,
    SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) AS jml_aktif,
    SUM(CASE WHEN deleted_at IS NOT NULL THEN 1 ELSE 0 END) AS jml_dihapus,
    SUM(CASE WHEN " . ($isAdmin ? "1=1" : "deleted_at IS NULL") . " AND TRIM(COALESCE(pesan, '')) != '' THEN 1 ELSE 0 END) AS jml_komentar,
    SUM(CASE WHEN " . ($isAdmin ? "1=1" : "deleted_at IS NULL") . " AND TRIM(COALESCE(foto, '')) != '' THEN 1 ELSE 0 END) AS jml_foto
    FROM testimonials $statWhere"));

$totalUlasan   = (int)($statQ['total'] ?? 0);
$totalAktif    = (int)($statQ['jml_aktif'] ?? 0);
$totalDihapus  = (int)($statQ['jml_dihapus'] ?? 0);
$rataRating    = $totalAktif > 0 ? number_format((float)$statQ['rata'], 1) : '0.0';
$totalKomentar = (int)($statQ['jml_komentar'] ?? 0);
$totalFoto     = (int)($statQ['jml_foto'] ?? 0);

function buildFilterUrl($star, $tipe) {
    $params = [];
    if ($star >= 1 && $star <= 5) {
        $params['star'] = $star;
    }
    if ($tipe !== 'semua') {
        $params['tipe'] = $tipe;
    }
    return 'index.php' . (count($params) > 0 ? '?' . http_build_query($params) : '');
}

require_once '../../layout/header.php';
?>

<style>
    .showcase-banner {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 20px 16px;
        text-align: center;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
        margin-bottom: 16px;
    }
    .showcase-title {
        font-weight: 800;
        color: #0f172a;
        font-size: 1.55rem;
        letter-spacing: -0.4px;
    }
    @media (min-width: 768px) {
        .showcase-banner { padding: 28px 24px; }
        .showcase-title { font-size: 1.9rem; }
    }
    .showcase-tagline {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        color: #ea580c;
    }
    .btn-kirim-testi {
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #ffffff;
        font-weight: 700;
        font-size: 0.82rem;
        letter-spacing: 0.4px;
        border: none;
        border-radius: 50rem;
        padding: 11px 24px;
        box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .btn-kirim-testi:hover {
        color: #ffffff;
        transform: translateY(-2px);
        box-shadow: 0 10px 22px rgba(37, 99, 235, 0.45);
    }

    /* Bar Filter */
    .filter-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-bottom: 18px;
    }
    .filter-pill-btn {
        border-radius: 50rem;
        padding: 7px 15px;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        transition: all 0.15s ease;
    }
    .filter-pill-btn:hover {
        border-color: #94a3b8;
        color: #0f172a;
    }
    .filter-pill-btn.active {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
    }
    .filter-pill-btn.active-star {
        background: #f59e0b;
        border-color: #f59e0b;
        color: #ffffff;
    }
    .filter-pill-btn.active-danger {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

    /* Kartu Testimoni */
    .testi-showcase-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 18px;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .testi-showcase-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.09);
    }
    /* Gaya visual khusus di admin jika ulasan sudah dihapus dari tampilan pelanggan */
    .testi-showcase-card.is-deleted {
        background: #fef2f2;
        border: 1.5px dashed #fca5a5;
    }
    .testi-img-wrapper {
        width: 100%;
        aspect-ratio: 4 / 3;
        border-radius: 12px;
        overflow: hidden;
        background: #f8fafc;
        margin-bottom: 14px;
        border: 1px solid #e2e8f0;
    }
    @media (min-width: 768px) {
        .testi-img-wrapper { aspect-ratio: 1 / 1; }
    }
    .testi-img-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        cursor: pointer;
        transition: transform 0.25s ease;
    }
    .testi-img-wrapper img:hover {
        transform: scale(1.04);
    }
    .testi-quote {
        font-style: italic;
        color: #334155;
        font-size: 0.9rem;
        line-height: 1.6;
        margin-bottom: 14px;
    }
    .testi-author {
        font-weight: 800;
        color: #0f172a;
        font-size: 0.95rem;
        padding-top: 10px;
        border-top: 1px solid #f1f5f9;
    }
    .admin-reply-box {
        background: #f8fafc;
        border-left: 3px solid #2563eb;
        border-radius: 0 10px 10px 0;
        padding: 9px 12px;
        margin-bottom: 12px;
    }
    .star-picker i {
        font-size: 1.9rem;
        cursor: pointer;
        color: #cbd5e1;
        transition: transform 0.1s ease, color 0.1s ease;
    }
    .star-picker i.active {
        color: #facc15;
    }
    .star-picker i:hover {
        transform: scale(1.15);
    }
</style>

<!-- Notifikasi -->
<?php if (isset($_GET['msg']) && $_GET['msg'] === 'sent'): ?>
    <div class="alert alert-success rounded-3 border-0 shadow-sm small text-center mb-3">
        <i class="bi bi-check-circle-fill me-1"></i> Terima kasih! Penilaian Anda berhasil dipublikasikan.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'replied'): ?>
    <div class="alert alert-primary rounded-3 border-0 shadow-sm small text-center mb-3">
        <i class="bi bi-reply-fill me-1"></i> Balasan admin berhasil disimpan!
    </div>
<?php endif; ?>


<?php if (isset($_GET['msg']) && $_GET['msg'] === 'restored'): ?>
    <div class="alert alert-success rounded-3 border-0 shadow-sm small text-center mb-3">
        <i class="bi bi-arrow-counterclockwise me-1"></i> Ulasan berhasil dipulihkan dan tampil kembali di halaman pelanggan.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'force_deleted'): ?>
    <div class="alert alert-danger rounded-3 border-0 shadow-sm small text-center mb-3">
        <i class="bi bi-trash-fill me-1"></i> Ulasan telah dihapus permanen dari database.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'invalid'): ?>
    <div class="alert alert-danger rounded-3 border-0 shadow-sm small text-center mb-3">
        <i class="bi bi-exclamation-circle-fill me-1"></i> Ulasan hanya dapat dikirim untuk pesanan Anda yang sudah berstatus <b>Selesai & Lunas</b>.
    </div>
<?php endif; ?>

<!-- Header Banner -->
<div class="showcase-banner">
    <h2 class="showcase-title mb-1">Apa Kata Mereka?</h2>
    <div class="showcase-tagline mb-2">
        RATING <?= $rataRating ?> / 5.0 • DARI <?= $totalAktif ?> ULASAN AKTIF
    </div>
    <p class="text-muted small mb-3">Punya pengalaman seru makan di <strong>RM Padang AGP</strong>?</p>

    <?php if (!$isAdmin): ?>
        <?php if (count($eligibleOrders) > 0): ?>
            <button type="button" class="btn btn-kirim-testi" data-bs-toggle="modal" data-bs-target="#modalTulisUlasan">
                <i class="bi bi-pencil-square me-1"></i> KIRIM TESTIMONI KAMU (<?= count($eligibleOrders) ?> PESANAN)
            </button>
        <?php else: ?>
            <span class="badge bg-light text-secondary border rounded-pill px-3 py-2 fw-normal">
                <i class="bi bi-info-circle me-1"></i> Selesaikan pesanan untuk mengirim ulasan baru
            </span>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Toolbar Filter: Semua | Star (Dropdown) | Dengan Komentar | Foto | (Dihapus - khusus Admin) -->
<div class="filter-toolbar">
    <a href="index.php" class="filter-pill-btn <?= ($filterStar === 0 && $filterTipe === 'semua') ? 'active' : '' ?>">
        Semua (<?= $totalUlasan ?>)
    </a>

    <div class="dropdown">
        <button class="filter-pill-btn dropdown-toggle <?= $filterStar > 0 ? 'active-star' : '' ?>"
                type="button"
                data-bs-toggle="dropdown"
                aria-expanded="false">
            <i class="bi bi-star-fill <?= $filterStar > 0 ? 'text-white' : 'text-warning' ?>"></i>
            <span><?= $filterStar > 0 ? $filterStar . ' Bintang' : 'Star' ?></span>
        </button>
        <ul class="dropdown-menu shadow border-0 rounded-4 p-1" style="min-width: 170px;">
            <li>
                <a class="dropdown-item rounded-3 small <?= $filterStar === 0 ? 'active fw-bold' : '' ?>"
                   href="<?= buildFilterUrl(0, $filterTipe) ?>">
                    Semua Bintang
                </a>
            </li>
            <li><hr class="dropdown-divider my-1"></li>
            <?php for ($s = 5; $s >= 1; $s--): ?>
                <li>
                    <a class="dropdown-item rounded-3 small d-flex align-items-center justify-content-between <?= $filterStar === $s ? 'active fw-bold' : '' ?>"
                       href="<?= buildFilterUrl($s, $filterTipe) ?>">
                        <span>
                            <?php for ($b = 1; $b <= $s; $b++): ?>
                                <i class="bi bi-star-fill <?= $filterStar === $s ? 'text-white' : 'text-warning' ?>"></i>
                            <?php endfor; ?>
                        </span>
                        <span class="ms-2">(<?= $s ?>)</span>
                    </a>
                </li>
            <?php endfor; ?>
        </ul>
    </div>

    <a href="<?= buildFilterUrl($filterStar, $filterTipe === 'komentar' ? 'semua' : 'komentar') ?>"
       class="filter-pill-btn <?= $filterTipe === 'komentar' ? 'active' : '' ?>">
        <i class="bi bi-chat-left-text-fill"></i>
        <span>Dengan Komentar (<?= $totalKomentar ?>)</span>
    </a>

    <a href="<?= buildFilterUrl($filterStar, $filterTipe === 'foto' ? 'semua' : 'foto') ?>"
       class="filter-pill-btn <?= $filterTipe === 'foto' ? 'active' : '' ?>">
        <i class="bi bi-camera-fill"></i>
        <span>Foto (<?= $totalFoto ?>)</span>
    </a>

    <?php if ($isAdmin && $totalDihapus > 0): ?>
        <a href="<?= buildFilterUrl($filterStar, $filterTipe === 'dihapus' ? 'semua' : 'dihapus') ?>"
           class="filter-pill-btn <?= $filterTipe === 'dihapus' ? 'active-danger' : 'text-danger border-danger-subtle' ?>">
            <i class="bi bi-eye-slash-fill"></i>
            <span>Sudah Dihapus (<?= $totalDihapus ?>)</span>
        </a>
    <?php endif; ?>
</div>

<!-- Daftar Kartu Testimoni -->
<?php if (count($testiList) === 0): ?>
    <div class="card border-0 shadow-sm rounded-4 mx-auto" style="max-width: 480px;">
        <div class="card-body text-center text-muted py-4 px-3">
            <i class="bi bi-chat-square-heart fs-2 d-block mb-2 opacity-50"></i>
            <div class="small mb-3">
                Belum ada ulasan yang cocok dengan filter ini.
            </div>
            <?php if ($filterStar > 0 || $filterTipe !== 'semua'): ?>
                <a href="index.php" class="btn btn-outline-primary btn-sm rounded-pill px-4 fw-semibold">
                    Reset Filter (<?= $totalUlasan ?> Ulasan)
                </a>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3 g-md-4 pb-5">
        <?php foreach ($testiList as $t):
            $rating     = (int)$t['rating'];
            $adaFoto    = (!empty($t['foto']) && file_exists($uploadDir . $t['foto']));
            $adaPesan   = (trim($t['pesan'] ?? '') !== '');
            $adaBalasan = (trim($t['balasan_admin'] ?? '') !== '');
            $isDeleted  = !empty($t['deleted_at']);
        ?>
        <div class="col-12 col-md-6 col-lg-4">
            <div class="testi-showcase-card <?= $isDeleted ? 'is-deleted' : '' ?> h-100 d-flex flex-column justify-content-between">
                <div>
                    <!-- Keterangan Status Dihapus (Hanya Muncul di Admin) -->
                    <?php if ($isAdmin && $isDeleted): ?>
                        <div class="alert alert-danger py-2 px-3 rounded-3 mb-3 d-flex align-items-center justify-content-between" style="font-size: 0.74rem;">
                            <span class="fw-bold">
                                <i class="bi bi-eye-slash-fill me-1"></i>Sudah Dihapus
                            </span>
                            <span class="text-danger-emphasis">
                                <?= date('d/m/Y H:i', strtotime($t['deleted_at'])) ?>
                            </span>
                        </div>
                    <?php endif; ?>

                    <!-- Foto (Hanya tampil jika ada foto) -->
                    <?php if ($adaFoto): ?>
                        <div class="testi-img-wrapper">
                            <img src="<?= BASE_URL ?>/uploads/testimoni/<?= htmlspecialchars($t['foto']) ?>"
                                 alt="Foto Ulasan <?= htmlspecialchars($t['nama_pelanggan']) ?>"
                                 onclick="lihatFotoBesar(this.src)">
                        </div>
                    <?php endif; ?>

                    <!-- Bintang -->
                    <div class="mb-2 d-flex align-items-center justify-content-between">
                        <div style="font-size: 1.05rem; letter-spacing: 2px;">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi <?= $i <= $rating ? 'bi-star-fill text-warning' : 'bi-star text-muted opacity-25' ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <small class="text-muted" style="font-size: 0.7rem;">
                            <?= date('d M Y', strtotime($t['created_at'])) ?>
                        </small>
                    </div>

                    <!-- Komentar (Hanya tampil jika ada pesan) -->
                    <?php if ($adaPesan): ?>
                        <p class="testi-quote">
                            "<?= nl2br(htmlspecialchars($t['pesan'])) ?>"
                        </p>
                    <?php endif; ?>

                    <!-- Balasan Admin -->
                    <?php if ($adaBalasan): ?>
                        <div class="admin-reply-box">
                            <div class="fw-bold text-primary mb-1" style="font-size: 0.75rem;">
                                <i class="bi bi-patch-check-fill me-1"></i>Balasan RM Padang AGP
                            </div>
                            <div class="small text-secondary">
                                <?= nl2br(htmlspecialchars($t['balasan_admin'])) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div>
                    <!-- Nama Pelanggan -->
                    <div class="testi-author d-flex justify-content-between align-items-center">
                        <span><?= htmlspecialchars($t['nama_pelanggan']) ?></span>
                        <span class="badge bg-light text-muted border fw-normal" style="font-size: 0.68rem;">
                            <?= htmlspecialchars($t['kode_transaksi'] ?? 'Verified') ?>
                        </span>
                    </div>

                    <!-- Kontrol Moderasi Khusus Admin -->
                    <?php if ($isAdmin): ?>
                        <?php if (!$isDeleted): ?>
                            <div class="d-flex justify-content-between gap-2 mt-3 pt-2 border-top">
                                <button type="button"
                                        class="btn btn-outline-primary btn-sm rounded-pill flex-grow-1 fw-semibold"
                                        onclick='bukaModalBalas(<?= json_encode($t) ?>)'>
                                    <i class="bi bi-reply-fill me-1"></i><?= $adaBalasan ? 'Edit Balasan' : 'Balas' ?>
                                </button>
                                <a href="?delete=<?= $t['id'] ?>"
                                   class="btn btn-outline-danger btn-sm rounded-pill px-3"
                                   title="Hapus dari tampilan pelanggan (tetap terbaca di admin)"
                                   onclick="return confirm('Hapus ulasan ini dari tampilan pelanggan? (Ulasan tetap bisa dibaca di halaman Admin)')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="d-flex justify-content-between gap-2 mt-3 pt-2 border-top border-danger-subtle">
                                <a href="?restore=<?= $t['id'] ?>"
                                   class="btn btn-success btn-sm rounded-pill flex-grow-1 fw-semibold"
                                   onclick="return confirm('Tampilkan kembali ulasan ini ke halaman pelanggan?')">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan
                                </a>
                                <a href="?force_delete=<?= $t['id'] ?>"
                                   class="btn btn-outline-danger btn-sm rounded-pill px-3"
                                   title="Hapus permanen dari database"
                                   onclick="return confirm('PERINGATAN: Hapus permanen ulasan ini dari database? Data tidak dapat dikembalikan.')">
                                    <i class="bi bi-x-lg"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal Pelanggan: Tulis Testimoni Baru -->
<?php if (!$isAdmin && count($eligibleOrders) > 0): ?>
<div class="modal fade" id="modalTulisUlasan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" enctype="multipart/form-data" class="modal-content border-0 rounded-4 overflow-hidden shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-star-fill text-warning me-2"></i>Kirim Penilaian Kamu
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" name="kirim_testimoni" value="1">
                <input type="hidden" name="rating" id="inputRatingValue" value="5">

                <div class="mb-3">
                    <label class="form-label small fw-bold">Pilih Pesanan Selesai <span class="text-danger">*</span></label>
                    <select name="order_id" class="form-select" required>
                        <?php foreach ($eligibleOrders as $eo): ?>
                            <option value="<?= $eo['id'] ?>" <?= (isset($_GET['order_id']) && (int)$_GET['order_id'] === (int)$eo['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($eo['kode_transaksi']) ?> — <?= formatRupiah($eo['total_harga']) ?> (<?= date('d/m/Y', strtotime($eo['created_at'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3 text-center bg-light p-3 rounded-3 border">
                    <label class="form-label small fw-bold d-block mb-1">Rating Bintang <span class="text-danger">*</span></label>
                    <div class="star-picker d-inline-flex gap-2" id="starPickerContainer">
                        <i class="bi bi-star-fill active" data-val="1" onclick="pilihBintang(1)"></i>
                        <i class="bi bi-star-fill active" data-val="2" onclick="pilihBintang(2)"></i>
                        <i class="bi bi-star-fill active" data-val="3" onclick="pilihBintang(3)"></i>
                        <i class="bi bi-star-fill active" data-val="4" onclick="pilihBintang(4)"></i>
                        <i class="bi bi-star-fill active" data-val="5" onclick="pilihBintang(5)"></i>
                    </div>
                    <div class="small fw-bold text-warning-emphasis mt-1" id="labelRatingText">5 - Sangat Puas!</div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">
                        Komentar Ulasan <small class="text-muted fw-normal">(Opsional — boleh dikosongkan jika hanya beri bintang)</small>
                    </label>
                    <textarea name="pesan" class="form-control" rows="3" placeholder="Tulis pengalaman seru makan di RM Padang AGP (opsional)..."></textarea>
                </div>

                <div class="mb-1">
                    <label class="form-label small fw-bold">
                        Upload Foto Hidangan <small class="text-muted fw-normal">(Opsional, Maks. 3MB)</small>
                    </label>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">
                    <i class="bi bi-send-fill me-1"></i> Kirim Penilaian
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Admin: Balas Testimoni -->
<?php if ($isAdmin): ?>
<div class="modal fade" id="modalBalasTestimoni" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 rounded-4 overflow-hidden shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-reply-fill me-2"></i>Balas Ulasan Pelanggan
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" name="balas_testimoni" value="1">
                <input type="hidden" name="testi_id" id="balasTestiId">

                <div class="bg-light p-3 rounded-3 border mb-3 small">
                    <div class="fw-bold text-dark mb-1" id="balasNamaPelanggan"></div>
                    <div class="text-muted fst-italic" id="balasPesanPelanggan"></div>
                </div>

                <div class="mb-1">
                    <label class="form-label small fw-bold">Balasan Admin <span class="text-danger">*</span></label>
                    <textarea name="balasan_admin" id="inputBalasanAdmin" class="form-control" rows="3" placeholder="Terima kasih banyak atas ulasannya..." required></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">Simpan Balasan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Preview Foto Besar -->
<div class="modal fade" id="modalPreviewFoto" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-body text-center p-0 position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 bg-dark p-2 rounded-circle" data-bs-dismiss="modal"></button>
                <img src="" id="imgPreviewBesar" class="img-fluid rounded-4 shadow-lg" style="max-height: 85vh;">
            </div>
        </div>
    </div>
</div>

<script>
const ratingLabels = {
    1: '1 - Sangat Kurang',
    2: '2 - Kurang Puas',
    3: '3 - Cukup Baik',
    4: '4 - Puas',
    5: '5 - Sangat Puas!'
};

function pilihBintang(val) {
    document.getElementById('inputRatingValue').value = val;
    document.getElementById('labelRatingText').innerText = ratingLabels[val];
    document.querySelectorAll('#starPickerContainer i').forEach(star => {
        const sVal = parseInt(star.getAttribute('data-val'));
        star.classList.toggle('active', sVal <= val);
    });
}

function bukaModalBalas(t) {
    document.getElementById('balasTestiId').value = t.id;
    document.getElementById('balasNamaPelanggan').innerText = t.nama_pelanggan + ' (' + t.rating + ' Bintang)';
    document.getElementById('balasPesanPelanggan').innerText = (t.pesan && t.pesan.trim() !== '') ? '"' + t.pesan + '"' : '(Pelanggan hanya memberikan rating bintang tanpa komentar)';
    document.getElementById('inputBalasanAdmin').value = t.balasan_admin || '';

    new bootstrap.Modal(document.getElementById('modalBalasTestimoni')).show();
}

function lihatFotoBesar(src) {
    document.getElementById('imgPreviewBesar').src = src;
    new bootstrap.Modal(document.getElementById('modalPreviewFoto')).show();
}

<?php if (!$isAdmin && isset($_GET['order_id']) && count($eligibleOrders) > 0): ?>
document.addEventListener('DOMContentLoaded', function() {
    new bootstrap.Modal(document.getElementById('modalTulisUlasan')).show();
});
<?php endif; ?>
</script>

<?php require_once '../../layout/footer.php'; ?>