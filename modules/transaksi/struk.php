<?php
require_once '../../config/rbac.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE id = $id"));
if (!$order) {
    die("Transaksi tidak ditemukan.");
}

// Proteksi: Pelanggan hanya boleh melihat struk miliknya sendiri
if (!hasPermission('manage_all_orders') && $order['user_id'] != $_SESSION['user_id']) {
    requirePermission('manage_all_orders');
}

$details = mysqli_query($conn, "SELECT d.*, m.nama_menu FROM order_details d JOIN menus m ON d.menu_id = m.id WHERE d.order_id = $id");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk - <?= htmlspecialchars($order['kode_transaksi']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }
        .receipt-card { max-width: 420px; border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); }
        .dashed-line { border-top: 2px dashed #cbd5e1; }
    </style>
</head>
<body class="p-3 p-md-4">

<div class="card receipt-card mx-auto">
    <div class="card-body p-4">
        <?php if (isset($_GET['paid'])): ?>
            <div class="alert alert-success text-center small fw-bold py-2 rounded-3 mb-3 d-print-none">
                <i class="bi bi-check-circle-fill me-1"></i> Pembayaran QRIS Berhasil Dikonfirmasi!
            </div>
        <?php endif; ?>

        <div class="text-center pb-3 mb-3 dashed-line border-top-0">
            <div class="bg-primary text-white rounded-3 d-inline-flex align-items-center justify-content-center mb-2" style="width:42px;height:42px;">
                <i class="bi bi-shop fs-5"></i>
            </div>
            <h5 class="fw-bold mb-0 text-primary">RM PADANG AGP</h5>
            <small class="text-muted">Struk Bukti Pemesanan & Pembayaran</small>
        </div>

        <div class="small mb-3">
            <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Kode Transaksi</span>
                <strong class="text-dark"><?= htmlspecialchars($order['kode_transaksi']) ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Nama Pemesan</span>
                <strong><?= htmlspecialchars($order['nama_pemesan']) ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-1">
                <span class="text-muted">Tipe Pesanan</span>
                <strong><?= htmlspecialchars($order['tipe_pesanan']) ?> <?= $order['nomor_meja'] ? "(Meja " . htmlspecialchars($order['nomor_meja']) . ")" : '' ?></strong>
            </div>
            <div class="d-flex justify-content-between">
                <span class="text-muted">Waktu</span>
                <span><?= htmlspecialchars($order['created_at']) ?></span>
            </div>
        </div>

        <div class="dashed-line my-3"></div>

        <table class="table table-borderless table-sm small mb-2">
            <tbody>
                <?php while ($d = mysqli_fetch_assoc($details)): ?>
                <tr>
                    <td class="ps-0">
                        <div class="fw-semibold"><?= htmlspecialchars($d['nama_menu']) ?></div>
                        <small class="text-muted"><?= $d['qty'] ?> x <?= formatRupiah($d['harga_satuan']) ?></small>
                    </td>
                    <td class="text-end pe-0 fw-semibold align-middle"><?= formatRupiah($d['subtotal']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <?php if (!empty($order['catatan'])): ?>
            <div class="bg-light border rounded-3 p-2 small mb-2">
                <strong class="text-primary"><i class="bi bi-pencil-square me-1"></i>Catatan:</strong>
                <span><?= htmlspecialchars($order['catatan']) ?></span>
            </div>
        <?php endif; ?>

        <div class="dashed-line my-3"></div>

        <table class="table table-borderless table-sm small mb-3">
            <tr class="fw-bold fs-6">
                <td class="ps-0">Total Tagihan</td>
                <td class="text-end pe-0 text-primary"><?= formatRupiah($order['total_harga']) ?></td>
            </tr>
            <tr>
                <td class="ps-0 text-muted">Metode Pembayaran</td>
                <td class="text-end pe-0 fw-semibold"><?= htmlspecialchars($order['metode_bayar']) ?></td>
            </tr>
            <tr>
                <td class="ps-0 text-muted">Nominal Dibayar</td>
                <td class="text-end pe-0"><?= formatRupiah($order['uang_bayar']) ?></td>
            </tr>
            <?php if ($order['status_bayar'] === 'Kurang Bayar'): ?>
            <tr class="text-danger fw-bold">
                <td class="ps-0">Sisa Kekurangan</td>
                <td class="text-end pe-0"><?= formatRupiah($order['total_harga'] - $order['uang_bayar']) ?></td>
            </tr>
            <?php else: ?>
            <tr>
                <td class="ps-0 text-muted">Kembalian</td>
                <td class="text-end pe-0"><?= formatRupiah($order['kembalian']) ?></td>
            </tr>
            <?php endif; ?>
        </table>

        <div class="text-center my-3">
            <?php if ($order['status_bayar'] === 'Lunas'): ?>
                <span class="badge bg-success-subtle text-success border border-success rounded-pill px-4 py-2 fs-6 fw-bold">
                    <i class="bi bi-patch-check-fill me-1"></i> LUNAS
                </span>
            <?php elseif ($order['status_bayar'] === 'Menunggu Verifikasi'): ?>
                <span class="badge bg-info-subtle text-info-emphasis border border-info rounded-pill px-4 py-2 fs-6 fw-bold">
                    <i class="bi bi-hourglass-split me-1"></i> MENUNGGU VERIFIKASI
                </span>
            <?php elseif ($order['status_bayar'] === 'Kurang Bayar'): ?>
                <span class="badge bg-danger-subtle text-danger border border-danger rounded-pill px-4 py-2 fs-6 fw-bold">
                    <i class="bi bi-exclamation-circle-fill me-1"></i> KURANG BAYAR
                </span>
            <?php else: ?>
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning rounded-pill px-4 py-2 fs-6 fw-bold">
                    <i class="bi bi-clock-history me-1"></i> BELUM BAYAR
                </span>
            <?php endif; ?>
        </div>

        <div class="text-center text-muted small mt-3">
            Terima kasih telah berkunjung ke<br><strong>RM Padang AGP</strong>
        </div>

        <div class="d-grid gap-2 mt-4 d-print-none">
            <button onclick="window.print()" class="btn btn-primary fw-bold">
                <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF Struk
            </button>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">Kembali ke Daftar Transaksi</a>
        </div>
    </div>
</div>

</body>
</html>