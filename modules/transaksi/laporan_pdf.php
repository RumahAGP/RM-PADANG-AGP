<?php
require_once '../../config/rbac.php';
requirePermission('manage_all_orders');

$periode      = $_GET['periode'] ?? 'semua';
$filterBulan  = $_GET['bulan'] ?? date('Y-m');
$filterTahun  = (int)($_GET['tahun'] ?? date('Y'));
$filterStatus = $_GET['status'] ?? 'semua';

$whereClauses = [];
$labelPeriode = "Semua Waktu";

if ($periode === 'mingguan') {
    $whereClauses[] = "YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)";
    $senin  = date('d M Y', strtotime('monday this week'));
    $minggu = date('d M Y', strtotime('sunday this week'));
    $labelPeriode = "Mingguan ($senin - $minggu)";
} elseif ($periode === 'bulanan' && preg_match('/^\d{4}-\d{2}$/', $filterBulan)) {
    $whereClauses[] = "DATE_FORMAT(created_at, '%Y-%m') = '$filterBulan'";
    $namaBulan = [
        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
    ];
    [$thn, $bln] = explode('-', $filterBulan);
    $labelPeriode = "Bulanan (" . ($namaBulan[$bln] ?? $bln) . " $thn)";
} elseif ($periode === 'tahunan' && $filterTahun >= 2000) {
    $whereClauses[] = "YEAR(created_at) = $filterTahun";
    $labelPeriode = "Tahunan (Tahun $filterTahun)";
}

// 3 Filter Status Utama: Lunas QRIS, Lunas Cash, Dibatalkan
$labelStatus = "Semua Status";
if ($filterStatus === 'lunas_qris') {
    $whereClauses[] = "status_bayar = 'Lunas' AND metode_bayar = 'QRIS' AND status_pesanan != 'Dibatalkan'";
    $labelStatus = "Lunas QRIS";
} elseif ($filterStatus === 'lunas_cash') {
    $whereClauses[] = "status_bayar = 'Lunas' AND metode_bayar = 'Tunai' AND status_pesanan != 'Dibatalkan'";
    $labelStatus = "Lunas Cash (Tunai)";
} elseif ($filterStatus === 'dibatalkan') {
    $whereClauses[] = "status_pesanan = 'Dibatalkan'";
    $labelStatus = "Dibatalkan";
}

$whereSql = count($whereClauses) > 0 ? "WHERE " . implode(" AND ", $whereClauses) : "";
$query    = mysqli_query($conn, "SELECT * FROM orders $whereSql ORDER BY id ASC");

$rows        = [];
$totalLunas  = 0;
$omzetTunai  = 0;
$omzetQris   = 0;
$jmlSukses   = 0;
$jmlBatal    = 0;

while ($r = mysqli_fetch_assoc($query)) {
    $rows[] = $r;
    if ($r['status_pesanan'] === 'Dibatalkan') {
        $jmlBatal++;
    } elseif ($r['status_bayar'] === 'Lunas') {
        $jmlSukses++;
        $totalLunas += (int)$r['total_harga'];
        if ($r['metode_bayar'] === 'Tunai') {
            $omzetTunai += (int)$r['total_harga'];
        } else {
            $omzetQris += (int)$r['total_harga'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Transaksi - RM Padang AGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #e2e8f0;
            color: #0f172a;
        }
        .paper-sheet {
            max-width: 960px;
            margin: 24px auto;
            background: #ffffff;
            padding: 36px 40px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }
        .kop-surat {
            border-bottom: 3px double #1e293b;
            padding-bottom: 14px;
            margin-bottom: 20px;
        }
        .table-laporan th {
            background-color: #1e3a8a !important;
            color: #ffffff !important;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .table-laporan td {
            font-size: 12.5px;
            vertical-align: middle;
        }
        @media print {
            body {
                background: #ffffff;
                margin: 0;
            }
            .paper-sheet {
                box-shadow: none;
                margin: 0;
                padding: 10px;
                max-width: 100%;
                border-radius: 0;
            }
            .no-print {
                display: none !important;
            }
            @page {
                size: A4 portrait;
                margin: 12mm;
            }
        }
    </style>
</head>
<body>

<!-- Bar Kontrol Atas (Hilang saat dicetak/save PDF) -->
<div class="container mt-3 no-print" style="max-width: 960px;">
    <div class="bg-white p-3 rounded-4 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2">
        <a href="index.php?<?= htmlspecialchars(http_build_query($_GET)) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Transaksi
        </a>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted small d-none d-sm-inline">Filter aktif: <strong><?= htmlspecialchars($labelStatus) ?></strong></span>
            <button type="button" onclick="window.print()" class="btn btn-danger btn-sm rounded-pill px-4 fw-bold shadow-sm">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i> Simpan PDF / Cetak Laporan
            </button>
        </div>
    </div>
</div>

<!-- Lembar Laporan A4 -->
<div class="paper-sheet">
    <!-- Kop Laporan -->
    <div class="kop-surat d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold mb-0 text-primary">RM PADANG AGP</h3>
            <div class="small text-muted">Sistem Informasi Kasir (POS) & Pemesanan Restoran</div>
        </div>
        <div class="text-end">
            <h5 class="fw-bold mb-1">LAPORAN TRANSAKSI PENJUALAN</h5>
            <div class="small">Periode: <strong><?= htmlspecialchars($labelPeriode) ?></strong></div>
            <div class="small">Status: <strong><?= htmlspecialchars($labelStatus) ?></strong></div>
        </div>
    </div>

    <!-- Kotak Ringkasan Keuangan -->
    <div class="row g-2 mb-4">
        <div class="col-3">
            <div class="border rounded-3 p-2 bg-light">
                <div class="text-muted" style="font-size: 11px;">Jumlah Order</div>
                <div class="fw-bold fs-6"><?= count($rows) ?> Transaksi</div>
            </div>
        </div>
        <div class="col-3">
            <div class="border rounded-3 p-2 bg-light">
                <div class="text-muted" style="font-size: 11px;">Lunas Cash (Tunai)</div>
                <div class="fw-bold fs-6"><?= formatRupiah($omzetTunai) ?></div>
            </div>
        </div>
        <div class="col-3">
            <div class="border rounded-3 p-2 bg-light">
                <div class="text-muted" style="font-size: 11px;">Lunas QRIS</div>
                <div class="fw-bold fs-6"><?= formatRupiah($omzetQris) ?></div>
            </div>
        </div>
        <div class="col-3">
            <div class="border border-primary rounded-3 p-2 bg-primary-subtle">
                <div class="text-primary-emphasis fw-semibold" style="font-size: 11px;">Total Pendapatan Lunas</div>
                <div class="fw-extrabold fs-6 text-primary"><?= formatRupiah($totalLunas) ?></div>
            </div>
        </div>
    </div>

    <!-- Tabel Rincian Transaksi -->
    <table class="table table-bordered table-striped table-laporan mb-4">
        <thead>
            <tr>
                <th class="text-center" style="width: 40px;">No</th>
                <th>Tanggal & Waktu</th>
                <th>Kode Transaksi</th>
                <th>Nama Pemesan</th>
                <th>Layanan</th>
                <th>Metode</th>
                <th>Status</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) === 0): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">Tidak ada transaksi pada filter <strong><?= htmlspecialchars($labelStatus) ?></strong>.</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; foreach ($rows as $r):
                    $isBatal = ($r['status_pesanan'] === 'Dibatalkan');
                ?>
                <tr class="<?= $isBatal ? 'text-muted' : '' ?>">
                    <td class="text-center"><?= $no++ ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                    <td class="fw-semibold"><?= htmlspecialchars($r['kode_transaksi']) ?></td>
                    <td><?= htmlspecialchars($r['nama_pemesan']) ?></td>
                    <td>
                        <?= htmlspecialchars($r['tipe_pesanan']) ?>
                        <?= !empty($r['nomor_meja']) ? "(Meja " . htmlspecialchars($r['nomor_meja']) . ")" : '' ?>
                    </td>
                    <td><?= htmlspecialchars($r['metode_bayar']) ?></td>
                    <td>
                        <?php if ($isBatal): ?>
                            <span class="text-danger fw-bold">Dibatalkan</span>
                        <?php else: ?>
                            <?= htmlspecialchars($r['status_bayar']) ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-end fw-bold">
                        <?= $isBatal ? '<del>' . formatRupiah($r['total_harga']) . '</del>' : formatRupiah($r['total_harga']) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="table-light fw-bold">
                <td colspan="7" class="text-end">TOTAL PENDAPATAN BERSIH (LUNAS)</td>
                <td class="text-end text-primary fs-6"><?= formatRupiah($totalLunas) ?></td>
            </tr>
        </tfoot>
    </table>

    <!-- Footer Pengesahan Tanda Tangan -->
    <div class="d-flex justify-content-between align-items-end mt-5 pt-2">
        <div class="small text-muted">
            Dicetak pada: <?= date('d/m/Y H:i') ?> WIB<br>
            <?php if ($jmlBatal > 0): ?>
                Catatan: Terdapat <?= $jmlBatal ?> transaksi dibatalkan (nominal tidak dihitung ke pendapatan).
            <?php endif; ?>
        </div>
        <div class="text-center" style="width: 210px;">
            <div class="small mb-5">Penanggung Jawab / Admin,</div>
            <div class="fw-bold border-top border-dark pt-1 small">
                <?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Administrator') ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>