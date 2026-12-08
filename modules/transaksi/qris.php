<?php
require_once '../../config/rbac.php';
requireLogin();

$kode = trim($_GET['kode'] ?? '');
$stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE kode_transaksi = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $kode);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$order) {
    die("Data pesanan tidak ditemukan.");
}

// Proteksi: hanya pembuat pesanan atau admin/kasir yang boleh akses
if (!hasPermission('manage_all_orders') && $order['user_id'] != $_SESSION['user_id']) {
    requirePermission('manage_all_orders');
}

$error = '';
// Proses Upload Bukti Pembayaran QRIS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_bukti'])) {
    if (!empty($_FILES['bukti_bayar']['name'])) {
        $uploadDir = __DIR__ . '/../../uploads/bukti/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $ext = strtolower(pathinfo($_FILES['bukti_bayar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            $namaFile = 'bukti_' . $order['kode_transaksi'] . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['bukti_bayar']['tmp_name'], $uploadDir . $namaFile)) {
                $id = (int)$order['id'];

                // Status menjadi Menunggu Verifikasi sampai Kasir mencocokkan nominal masuk
                $upd = mysqli_prepare($conn, "UPDATE orders SET status_bayar = 'Menunggu Verifikasi', bukti_bayar = ? WHERE id = ?");
                mysqli_stmt_bind_param($upd, "si", $namaFile, $id);
                mysqli_stmt_execute($upd);

                header("Location: index.php?msg=uploaded");
                exit;
            } else {
                $error = "Gagal mengunggah file bukti pembayaran.";
            }
        } else {
            $error = "Format file harus JPG, PNG, atau WEBP.";
        }
    } else {
        $error = "Silakan pilih foto/screenshot bukti pembayaran terlebih dahulu.";
    }
}

// Ambil gambar QRIS asli toko (mendukung .jpeg, .jpg, maupun .png)
$qrisUrl = 'https://placehold.co/260x260/1e3a8a/ffffff?text=QRIS+SALERO+BUNDO';
foreach (['qris_toko.jpeg', 'qris_toko.jpg', 'qris_toko.png'] as $fileQris) {
    if (file_exists(__DIR__ . '/../../uploads/' . $fileQris)) {
        $qrisUrl = BASE_URL . '/uploads/' . $fileQris;
        break;
    }
}

require_once '../../layout/header.php';
?>

<div class="row justify-content-center py-3">
    <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm text-center overflow-hidden">
            <div class="card-header bg-primary text-white py-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-qr-code-scan me-2"></i>Pembayaran QRIS</h5>
                <small class="opacity-75">Scan QRIS di bawah lalu unggah bukti transfer</small>
            </div>
            <div class="card-body p-4">
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-bold mb-2">
                    Kode: <?= htmlspecialchars($order['kode_transaksi']) ?>
                </span>

                <div class="text-muted small">Total Tagihan</div>
                <h2 class="fw-extrabold text-primary mb-3"><?= formatRupiah($order['total_harga']) ?></h2>

                <?php if ($error): ?>
                    <div class="alert alert-danger small rounded-3"><?= $error ?></div>
                <?php endif; ?>

                <!-- Gambar QRIS Asli Toko -->
                <div class="bg-light border rounded-4 p-3 d-inline-block mb-3 shadow-sm">
                    <img src="<?= $qrisUrl ?>" alt="QRIS Toko" class="img-fluid rounded-3" style="max-width: 240px;">
                    <div class="text-muted mt-2" style="font-size: 0.72rem;">Mendukung GoPay, OVO, DANA, ShopeePay & Mobile Banking</div>
                </div>

                <?php if ($order['status_bayar'] === 'Lunas'): ?>
                    <div class="alert alert-success rounded-3 fw-bold mb-3">
                        <i class="bi bi-check-circle-fill me-1"></i> Pembayaran QRIS Sudah Lunas!
                    </div>
                    <a href="struk.php?id=<?= $order['id'] ?>" class="btn btn-primary w-100 py-2">Lihat Struk Pembayaran</a>
                <?php else: ?>
                    <?php if ($order['status_bayar'] === 'Kurang Bayar'): ?>
                        <div class="alert alert-danger small rounded-3 text-start mb-3">
                            <strong><i class="bi bi-exclamation-triangle-fill me-1"></i> Pembayaran Sebelumnya Kurang!</strong><br>
                            Sudah masuk: <?= formatRupiah($order['uang_bayar']) ?> • Kekurangan: <strong><?= formatRupiah($order['total_harga'] - $order['uang_bayar']) ?></strong>. Silakan transfer kekurangannya dan unggah bukti baru.
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" class="text-start bg-light p-3 rounded-3 border">
                        <input type="hidden" name="kirim_bukti" value="1">
                        <label class="form-label small fw-bold mb-1">Upload Bukti Pembayaran / Screenshot</label>
                        <input type="file" name="bukti_bayar" class="form-control form-control-sm mb-3" accept="image/*" required>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                            <i class="bi bi-upload me-1"></i> Kirim Bukti Pembayaran
                        </button>
                    </form>
                    <a href="index.php" class="btn btn-link btn-sm text-muted text-decoration-none mt-2">Kembali ke Riwayat Pesanan</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../layout/footer.php'; ?>