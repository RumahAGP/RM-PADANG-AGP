<?php
require_once '../../config/rbac.php';
requirePermission('manage_users');

$filterRole = strtolower(trim($_GET['role'] ?? 'all'));
$keyword    = trim($_GET['q'] ?? '');

$whereClauses = [];
$labelRole    = "Semua Role";

if ($filterRole !== '' && $filterRole !== 'all') {
    $safeRole = mysqli_real_escape_string($conn, $filterRole);
    $whereClauses[] = "LOWER(r.role_name) = '$safeRole'";
    $labelRole = ucfirst($filterRole);
}

if ($keyword !== '') {
    $safeKw = mysqli_real_escape_string($conn, $keyword);
    $whereClauses[] = "(u.nama_lengkap LIKE '%$safeKw%' OR u.username LIKE '%$safeKw%')";
}

$whereSql = count($whereClauses) > 0 ? "WHERE " . implode(" AND ", $whereClauses) : "";
$query    = mysqli_query($conn, "SELECT u.id, u.nama_lengkap, u.username, r.role_name 
                                 FROM users u 
                                 JOIN roles r ON u.role_id = r.id 
                                 $whereSql 
                                 ORDER BY u.role_id ASC, u.nama_lengkap ASC");

$rows           = [];
$countAdmin     = 0;
$countKasir     = 0;
$countPelanggan = 0;

while ($r = mysqli_fetch_assoc($query)) {
    $rows[] = $r;
    $rl = strtolower($r['role_name']);
    if ($rl === 'admin') {
        $countAdmin++;
    } elseif ($rl === 'kasir') {
        $countKasir++;
    } else {
        $countPelanggan++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Data Pengguna - RM Padang AGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #e2e8f0;
            color: #0f172a;
        }
        .paper-sheet {
            max-width: 900px;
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
            font-size: 13px;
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

<!-- Bar Kontrol Atas (Otomatis hilang saat disimpan ke PDF / Print) -->
<div class="container mt-3 no-print" style="max-width: 900px;">
    <div class="bg-white p-3 rounded-4 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2">
        <a href="index.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Manajemen User
        </a>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted small d-none d-sm-inline">Filter Role: <strong><?= htmlspecialchars($labelRole) ?></strong></span>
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
            <h5 class="fw-bold mb-1">LAPORAN DATA PENGGUNA SISTEM</h5>
            <div class="small">Filter Role: <strong><?= htmlspecialchars($labelRole) ?></strong></div>
            <?php if ($keyword !== ''): ?>
                <div class="small text-muted">Kata Kunci: "<?= htmlspecialchars($keyword) ?>"</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Ringkasan Jumlah Akun per Role -->
    <div class="row g-2 mb-4">
        <div class="col-3">
            <div class="border border-primary rounded-3 p-2 bg-primary-subtle">
                <div class="text-primary-emphasis fw-semibold" style="font-size: 11px;">Total Akun Terdaftar</div>
                <div class="fw-extrabold fs-6 text-primary"><?= count($rows) ?> Pengguna</div>
            </div>
        </div>
        <div class="col-3">
            <div class="border rounded-3 p-2 bg-light">
                <div class="text-muted" style="font-size: 11px;">Role Admin</div>
                <div class="fw-bold fs-6 text-danger"><?= $countAdmin ?> Akun</div>
            </div>
        </div>
        <div class="col-3">
            <div class="border rounded-3 p-2 bg-light">
                <div class="text-muted" style="font-size: 11px;">Role Kasir</div>
                <div class="fw-bold fs-6 text-primary"><?= $countKasir ?> Akun</div>
            </div>
        </div>
        <div class="col-3">
            <div class="border rounded-3 p-2 bg-light">
                <div class="text-muted" style="font-size: 11px;">Role Pelanggan</div>
                <div class="fw-bold fs-6"><?= $countPelanggan ?> Akun</div>
            </div>
        </div>
    </div>

    <!-- Tabel Rincian Pengguna -->
    <table class="table table-bordered table-striped table-laporan mb-4">
        <thead>
            <tr>
                <th class="text-center" style="width: 45px;">No</th>
                <th style="width: 80px;">ID Akun</th>
                <th>Nama Lengkap</th>
                <th>Username Login</th>
                <th style="width: 140px;">Role / Hak Akses</th>
                <th style="width: 150px;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) === 0): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">Tidak ada data pengguna yang sesuai dengan filter.</td>
                </tr>
            <?php else: ?>
                <?php $no = 1; foreach ($rows as $r):
                    $rl = strtolower($r['role_name']);
                    $badgeStyle = match($rl) {
                        'admin' => 'text-danger fw-bold',
                        'kasir' => 'text-primary fw-bold',
                        default => 'text-dark fw-semibold'
                    };
                ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td>#USR-<?= str_pad((string)$r['id'], 3, '0', STR_PAD_LEFT) ?></td>
                    <td class="fw-semibold"><?= htmlspecialchars($r['nama_lengkap']) ?></td>
                    <td><code>@<?= htmlspecialchars($r['username']) ?></code></td>
                    <td class="<?= $badgeStyle ?>"><?= htmlspecialchars($r['role_name']) ?></td>
                    <td class="text-success small fw-semibold">Aktif</td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Footer Pengesahan Tanda Tangan -->
    <div class="d-flex justify-content-between align-items-end mt-5 pt-2">
        <div class="small text-muted">
            Dicetak pada: <?= date('d/m/Y H:i') ?> WIB<br>
            Dokumen internal manajemen hak akses RM Padang AGP.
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