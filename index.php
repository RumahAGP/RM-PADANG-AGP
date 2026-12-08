<?php
require_once 'config/database.php';

$isLoggedIn = isset($_SESSION['user_id']);
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY id ASC");
$menus      = mysqli_query($conn, "SELECT m.*, c.nama_kategori FROM menus m JOIN categories c ON m.category_id = c.id ORDER BY c.id ASC, m.nama_menu ASC");

// Ambil 3 testimoni terbaik & terbaru yang MEMILIKI FOTO untuk showcase halaman depan
$homeTestis = [];
$cekTabel   = mysqli_query($conn, "SHOW TABLES LIKE 'testimonials'");
if ($cekTabel && mysqli_num_rows($cekTabel) > 0) {
   $qHomeTesti = mysqli_query($conn, "SELECT * FROM testimonials 
                                       WHERE deleted_at IS NULL 
                                         AND TRIM(COALESCE(foto, '')) != '' 
                                       ORDER BY rating DESC, id DESC LIMIT 3");
    if ($qHomeTesti) {
        while ($ht = mysqli_fetch_assoc($qHomeTesti)) {
            if (file_exists(__DIR__ . '/uploads/testimoni/' . $ht['foto'])) {
                $homeTestis[] = $ht;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RM Padang AGP — Masakan Padang Autentik & Modern POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
        }
        .navbar-agp {
            background: rgba(15, 23, 42, 0.96);
            backdrop-filter: blur(10px);
        }
        .hero-section {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 65%, #2563eb 100%);
            color: #fff;
            border-bottom-left-radius: 28px;
            border-bottom-right-radius: 28px;
        }

        /* Grid Menu 3 Kolom di HP & 4 Kolom di Desktop */
        .landing-menu-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }
        @media (min-width: 768px) {
            .landing-menu-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 18px;
            }
        }
        .menu-img {
            width: 100%;
            height: 90px;
            object-fit: cover;
        }
        @media (min-width: 768px) {
            .menu-img { height: 165px; }
        }
        .menu-title {
            font-size: 0.78rem;
            line-height: 1.25;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2em;
        }
        @media (min-width: 768px) {
            .menu-title { font-size: 0.98rem; }
        }

        /* Showcase Testimoni (3 Kolom Kartu Vertikal Khusus Foto) */
        .testi-showcase-card {
            background: #ffffff;
            border: 1px solid #f1f5f9;
            border-radius: 20px;
            padding: 22px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .testi-showcase-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 36px rgba(15, 23, 42, 0.1);
        }
        .testi-img-wrapper {
            width: 100%;
            aspect-ratio: 1 / 1;
            border-radius: 14px;
            overflow: hidden;
            background: #f8fafc;
            margin-bottom: 16px;
            border: 1px solid #e2e8f0;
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
            font-size: 0.92rem;
            line-height: 1.65;
            margin-bottom: 16px;
        }
        .testi-author {
            font-weight: 800;
            color: #0f172a;
            font-size: 1rem;
            padding-top: 12px;
            border-top: 1px solid #f1f5f9;
            text-align: center;
        }
        .btn-kirim-testi {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            border: none;
            border-radius: 50rem;
            padding: 12px 30px;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.35);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .btn-kirim-testi:hover {
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(37, 99, 235, 0.45);
        }

        /* Tombol Gelembung WhatsApp Melayang di Pojok Kanan Bawah */
        .wa-float-btn {
            position: fixed;
            bottom: 24px;
            right: 22px;
            width: 60px;
            height: 60px;
            background-color: #25d366;
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.85rem;
            box-shadow: 0 8px 24px rgba(37, 211, 102, 0.45);
            z-index: 1050;
            text-decoration: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .wa-float-btn:hover {
            color: #ffffff;
            transform: scale(1.08);
            box-shadow: 0 10px 28px rgba(37, 211, 102, 0.6);
        }
        .wa-tooltip {
            position: fixed;
            bottom: 36px;
            right: 92px;
            background: #0f172a;
            color: #fff;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 999px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
            z-index: 1049;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-agp sticky-top py-2 py-md-3 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <span class="bg-primary text-white rounded-3 d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;">
                <i class="bi bi-shop"></i>
            </span>
            <span>RM PADANG AGP</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navLanding">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navLanding">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3 mt-2 mt-lg-0">
                <li class="nav-item"><a class="nav-link" href="#katalog-menu">Daftar Menu</a></li>
                <li class="nav-item"><a class="nav-link" href="#cara-pesan">Cara Pesan</a></li>
                <li class="nav-item"><a class="nav-link" href="#testimoni-pelanggan">Testimoni</a></li>
                <li class="nav-item"><a class="nav-link" href="#info-lokasi">Lokasi & Jam Buka</a></li>
                <li class="nav-item mt-2 mt-lg-0">
                    <?php if ($isLoggedIn): ?>
                        <a href="dashboard.php" class="btn btn-primary rounded-pill px-4 fw-bold">
                            <i class="bi bi-grid-1x2-fill me-1"></i> Dashboard
                        </a>
                    <?php else: ?>
                        <a href="auth/login.php" class="btn btn-primary rounded-pill px-4 fw-bold">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Login / Pesan
                        </a>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Notifikasi Setelah Logout -->
<?php if (isset($_GET['msg']) && $_GET['msg'] === 'logout'): ?>
<div class="container mt-3">
    <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm border-0 mb-0" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>Anda telah berhasil keluar dari sistem <strong>RM Padang AGP</strong>. Sampai jumpa kembali!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
</div>
<?php endif; ?>

<!-- Hero Section -->
<section class="hero-section py-5 mb-5">
    <div class="container py-2 py-md-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-info text-dark rounded-pill px-3 py-2 fw-bold mb-3">
                    <i class="bi bi-clock-fill me-1"></i> Buka Setiap Hari • 09.00 – 21.00 WIB
                </span>
                <h1 class="display-5 fw-extrabold mb-3" style="line-height: 1.2;">
                    Cita Rasa Minang Autentik di <span class="text-info">RM Padang AGP</span>
                </h1>
                <p class="lead opacity-75 mb-4" style="font-size: 1.05rem;">
                    Nikmati rendang empuk kaya rempah, ayam pop gurih, dan sambal lado hijau segar. Pesan langsung dari meja atau bungkus tanpa perlu antre lama di kasir.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= $isLoggedIn ? 'modules/transaksi/pos.php' : 'auth/login.php' ?>" class="btn btn-light text-primary btn-lg rounded-pill px-4 fw-bold shadow">
                        <i class="bi bi-bag-check-fill me-2"></i>Pesan Sekarang
                    </a>
                    <a href="#katalog-menu" class="btn btn-outline-light btn-lg rounded-pill px-4">
                        Lihat Etalase Menu
                    </a>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block">
                <div class="bg-white bg-opacity-10 border border-white border-opacity-25 rounded-4 p-4">
                    <h6 class="fw-bold text-info mb-3"><i class="bi bi-stars me-1"></i> Kenapa Pesan di RM Padang AGP?</h6>
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <div class="bg-primary rounded-3 p-2"><i class="bi bi-qr-code-scan fs-5"></i></div>
                        <div>
                            <div class="fw-bold small">Pesan Mandiri & Bayar QRIS</div>
                            <small class="opacity-75">Cukup pilih menu dari HP, isi nomor meja, dan scan QRIS.</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <div class="bg-primary rounded-3 p-2"><i class="bi bi-chat-square-text fs-5"></i></div>
                        <div>
                            <div class="fw-bold small">Bebas Request Racikan</div>
                            <small class="opacity-75">Tambahkan catatan kuah dipisah atau ekstra sambal saat checkout.</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-start gap-3">
                        <div class="bg-primary rounded-3 p-2"><i class="bi bi-check2-circle fs-5"></i></div>
                        <div>
                            <div class="fw-bold small">Stok Etalase Real-Time</div>
                            <small class="opacity-75">Ketersediaan porsi lauk terpantau langsung dari dapur.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Katalog Menu -->
<section id="katalog-menu" class="container mb-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
        <div>
            <span class="text-primary fw-bold small text-uppercase">Etalase Hidangan</span>
            <h2 class="fw-bold mb-0">Menu Favorit Hari Ini</h2>
        </div>
        <!-- Filter Kategori -->
        <div class="d-flex flex-wrap gap-1" id="filterButtons">
            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 active" onclick="filterMenu('all', this)">Semua</button>
            <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" onclick="filterMenu('cat-<?= $cat['id'] ?>', this)">
                    <?= htmlspecialchars($cat['nama_kategori']) ?>
                </button>
            <?php endwhile; ?>
        </div>
    </div>

    <div class="landing-menu-grid">
        <?php while ($m = mysqli_fetch_assoc($menus)):
            $tersedia = ($m['status'] === 'Tersedia' && $m['stok_porsi'] > 0);
            $imgUrl = (!empty($m['gambar']) && file_exists(__DIR__ . '/uploads/' . $m['gambar']))
                ? 'uploads/' . htmlspecialchars($m['gambar'])
                : 'https://placehold.co/400x260/1e3a8a/ffffff?text=RM+Padang+AGP';
        ?>
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100 menu-item cat-<?= $m['category_id'] ?>">
            <div class="position-relative">
                <img src="<?= $imgUrl ?>" alt="<?= htmlspecialchars($m['nama_menu']) ?>" class="menu-img">
                <span class="position-absolute top-0 end-0 m-1 m-md-2 badge rounded-pill <?= $tersedia ? 'bg-success' : 'bg-danger' ?>" style="font-size: 0.65rem;">
                    <?= $tersedia ? 'Stok: ' . $m['stok_porsi'] : 'Habis' ?>
                </span>
            </div>
            <div class="card-body p-2 p-md-3 d-flex flex-column">
                <small class="text-primary fw-semibold text-truncate" style="font-size: 0.68rem;"><?= htmlspecialchars($m['nama_kategori']) ?></small>
                <h6 class="fw-bold mb-1 menu-title"><?= htmlspecialchars($m['nama_menu']) ?></h6>
                <div class="mt-auto pt-2 border-top d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-1">
                    <span class="fw-bold text-primary" style="font-size: 0.85rem;"><?= formatRupiah($m['harga']) ?></span>
                    <a href="<?= $isLoggedIn ? 'modules/transaksi/pos.php' : 'auth/login.php' ?>"
                       class="btn btn-primary btn-sm rounded-pill px-3 <?= !$tersedia ? 'disabled' : '' ?>" style="font-size: 0.72rem;">
                        Pesan
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</section>

<!-- Cara Pemesanan Singkat -->
<section id="cara-pesan" class="container mb-5">
    <div class="bg-white rounded-4 p-4 p-md-5 shadow-sm">
        <div class="text-center mb-4">
            <span class="text-primary fw-bold small text-uppercase">Praktis & Cepat</span>
            <h3 class="fw-bold">3 Langkah Pemesanan Mandiri</h3>
        </div>
        <div class="row g-4 text-center">
            <div class="col-md-4">
                <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center fw-bold fs-4 mb-3" style="width:56px;height:56px;">1</div>
                <h6 class="fw-bold">Login / Daftar Akun</h6>
                <p class="text-muted small mb-0">Masuk sebagai pelanggan untuk mulai memilih hidangan Padang favorit Anda.</p>
            </div>
            <div class="col-md-4">
                <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center fw-bold fs-4 mb-3" style="width:56px;height:56px;">2</div>
                <h6 class="fw-bold">Pilih Lauk & Isi Nomor Meja</h6>
                <p class="text-muted small mb-0">Masukkan lauk ke keranjang, pilih Dine-In atau Bungkus, dan tulis catatan bila perlu.</p>
            </div>
            <div class="col-md-4">
                <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center fw-bold fs-4 mb-3" style="width:56px;height:56px;">3</div>
                <h6 class="fw-bold">Scan QRIS & Upload Bukti</h6>
                <p class="text-muted small mb-0">Lakukan pembayaran lewat e-wallet atau m-Banking, lalu pesanan langsung disiapkan.</p>
            </div>
        </div>
    </div>
</section>

<!-- Section Apa Kata Mereka? (Testimoni Pelanggan Berfoto) -->
<section id="testimoni-pelanggan" class="container mb-5 pt-2">
    <div class="text-center mb-4">
        <h2 class="fw-extrabold text-dark mb-2" style="letter-spacing: -0.5px;">Apa Kata Mereka?</h2>
        <div class="fw-bold text-uppercase mb-2" style="font-size: 0.78rem; letter-spacing: 1.5px; color: #ea580c;">
            RIBUAN PELANGGAN TELAH MEMBUKTIKAN KELEZATANNYA!
        </div>
        <p class="text-muted mb-3">Punya pengalaman seru makan di <strong>RM Padang AGP</strong>?</p>
        <div class="d-flex justify-content-center flex-wrap gap-2">
            <a href="<?= $isLoggedIn ? 'modules/testimoni/index.php' : 'auth/login.php' ?>" class="btn btn-kirim-testi">
                KIRIM TESTIMONI KAMU
            </a>
            <?php if ($isLoggedIn): ?>
                <a href="modules/testimoni/index.php" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-semibold d-inline-flex align-items-center">
                    Lihat Semua Ulasan
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (count($homeTestis) > 0): ?>
    <div class="row g-4 mt-1">
        <?php foreach ($homeTestis as $t):
            $rating   = (int)$t['rating'];
            $adaPesan = (trim($t['pesan'] ?? '') !== '');
        ?>
        <div class="col-12 col-md-4">
            <div class="testi-showcase-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <!-- Foto Persegi di Atas -->
                    <div class="testi-img-wrapper">
                        <img src="uploads/testimoni/<?= htmlspecialchars($t['foto']) ?>"
                             alt="Foto Ulasan <?= htmlspecialchars($t['nama_pelanggan']) ?>"
                             onclick="lihatFotoHome(this.src)">
                    </div>

                    <!-- Bintang Kuning 1-5 -->
                    <div class="mb-2" style="font-size: 1.05rem; letter-spacing: 2px;">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi <?= $i <= $rating ? 'bi-star-fill text-warning' : 'bi-star text-muted opacity-25' ?>"></i>
                        <?php endfor; ?>
                    </div>

                    <!-- Kutipan Ulasan (Jika ada komentar) -->
                    <?php if ($adaPesan): ?>
                        <p class="testi-quote">
                            "<?= nl2br(htmlspecialchars($t['pesan'])) ?>"
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Nama Pelanggan di Bagian Bawah -->
                <div class="testi-author">
                    <?= htmlspecialchars($t['nama_pelanggan']) ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="bg-white rounded-4 p-4 text-center text-muted shadow-sm border">
        <i class="bi bi-camera fs-2 d-block mb-1 text-primary opacity-50"></i>
        Belum ada testimoni berfoto. Yuk unggah foto hidangan RM Padang AGP setelah memesan!
    </div>
    <?php endif; ?>
</section>

<!-- Footer: Informasi Lokasi, Kontak, & Jam Operasional -->
<footer id="info-lokasi" class="bg-dark text-white pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary border-opacity-25">
            <!-- Kolom 1: Tentang RM Padang AGP -->
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="bg-primary text-white rounded-3 d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;">
                        <i class="bi bi-shop fs-5"></i>
                    </span>
                    <h5 class="fw-bold mb-0">RM PADANG AGP</h5>
                </div>
                <p class="text-white-50 small">
                    Menyajikan masakan khas Minangkabau dengan racikan bumbu rempah asli, higienis, dan pelayanan cepat berbasis digital untuk kenyamanan makan di tempat maupun dibawa pulang.
                </p>
            </div>

            <!-- Kolom 2: Jam Operasional -->
            <div class="col-md-6 col-lg-4">
                <h6 class="fw-bold text-info mb-3"><i class="bi bi-clock-history me-2"></i>Jam Operasional</h6>
                <ul class="list-unstyled small text-white-50 mb-0">
                    <li class="d-flex justify-content-between py-1 border-bottom border-secondary border-opacity-25">
                        <span>Senin – Minggu (Setiap Hari)</span>
                        <span class="text-white fw-semibold">09.00 – 21.00 WIB</span>
                    </li>
                    <li class="d-flex justify-content-between py-1">
                        <span>Layanan Pesanan</span>
                        <span class="text-info fw-semibold">Dine-In, Bungkus & Katering</span>
                    </li>
                </ul>
            </div>

            <!-- Kolom 3: Lokasi & Kontak -->
            <div class="col-md-6 col-lg-4">
                <h6 class="fw-bold text-info mb-3"><i class="bi bi-geo-alt-fill me-2"></i>Lokasi & Kontak</h6>
                <ul class="list-unstyled small text-white-50 mb-0">
                    <li class="mb-2 d-flex align-items-start gap-2">
                        <i class="bi bi-pin-map-fill text-primary mt-1"></i>
                        <span>Jl. Raya Pondok Ranji No. 45, Ciputat Timur, Kota Tangerang Selatan, Banten</span>
                    </li>
                    <li class="mb-2 d-flex align-items-center gap-2">
                        <i class="bi bi-whatsapp text-success"></i>
                        <a href="https://wa.me/6287714040944" target="_blank" rel="noopener noreferrer" class="text-white-50 text-decoration-none">
                            +62 877-1404-0944 (Admin & Katering)
                        </a>
                    </li>
                    <li class="d-flex align-items-center gap-2">
                        <i class="bi bi-envelope-fill text-info"></i>
                        <span>kontak@rmpadangagp.id</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center pt-3 small text-white-50">
            <div>&copy; <?= date('Y') ?> <strong>RM Padang AGP</strong>. All rights reserved.</div>
            <div class="mt-2 mt-sm-0">Sistem Informasi Pemesanan & POS Kuliner</div>
        </div>
    </div>
</footer>

<!-- Modal Preview Foto Testimoni -->
<div class="modal fade" id="modalPreviewFotoHome" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-body text-center p-0 position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 bg-dark p-2 rounded-circle" data-bs-dismiss="modal"></button>
                <img src="" id="imgPreviewHome" class="img-fluid rounded-4 shadow-lg" style="max-height: 85vh;">
            </div>
        </div>
    </div>
</div>

<!-- Gelembung WhatsApp Melayang di Pojok Kanan Bawah -->
<div class="wa-tooltip d-none d-md-block">Chat & Info Katering</div>
<a href="https://wa.me/6287714040944?text=Halo%20RM%20Padang%20AGP,%20saya%20ingin%20bertanya%20tentang%20menu%20/%20pesanan."
   target="_blank"
   rel="noopener noreferrer"
   class="wa-float-btn"
   title="Hubungi RM Padang AGP via WhatsApp">
    <i class="bi bi-whatsapp"></i>
</a>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function filterMenu(categoryClass, btn) {
    document.querySelectorAll('#filterButtons .btn').forEach(b => {
        b.classList.remove('btn-primary', 'active');
        b.classList.add('btn-outline-primary');
    });
    btn.classList.remove('btn-outline-primary');
    btn.classList.add('btn-primary', 'active');

    document.querySelectorAll('.menu-item').forEach(card => {
        if (categoryClass === 'all' || card.classList.contains(categoryClass)) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

function lihatFotoHome(src) {
    document.getElementById('imgPreviewHome').src = src;
    new bootstrap.Modal(document.getElementById('modalPreviewFotoHome')).show();
}
</script>
</body>
</html>