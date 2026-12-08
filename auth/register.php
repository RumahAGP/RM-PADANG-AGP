<?php
require_once '../config/rbac.php';

if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard.php");
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username     = trim($_POST['username'] ?? '');
    $password     = $_POST['password'] ?? '';
    $konfirmasi   = $_POST['konfirmasi_password'] ?? '';

    if ($nama_lengkap === '' || $username === '' || $password === '') {
        $error = "Semua kolom wajib diisi!";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok!";
    } elseif (strlen($password) < 4) {
        $error = "Password minimal 4 karakter!";
    } else {
        // Cek apakah username sudah dipakai
        $cek = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = "Username <strong>" . htmlspecialchars($username) . "</strong> sudah digunakan, silakan pilih yang lain.";
        } else {
            // Ambil role_id untuk 'Pelanggan' secara otomatis (kolom asli: role_name)
            $roleQ   = mysqli_query($conn, "SELECT id FROM roles WHERE role_name LIKE '%Pelanggan%' LIMIT 1");
            $roleRow = mysqli_fetch_assoc($roleQ);
            $role_id = $roleRow ? (int)$roleRow['id'] : 3;

            $hash = password_hash($password, PASSWORD_BCRYPT);

            $stmt = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, username, password, role_id) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssi", $nama_lengkap, $username, $hash, $role_id);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: login.php?msg=registered");
                exit;
            } else {
                $error = "Terjadi kesalahan saat menyimpan data pendaftaran.";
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
    <title>Daftar Akun — RM Padang AGP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 60%, #2563eb 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .auth-card {
            width: 100%;
            max-width: 430px;
            border: none;
            border-radius: 22px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.35);
            overflow: hidden;
        }
        .form-control {
            border-radius: 11px;
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
        }
        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .btn-primary {
            border-radius: 11px;
            padding: 11px;
            font-weight: 700;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
        }
    </style>
</head>
<body>

<div class="card auth-card bg-white">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="bg-primary text-white rounded-4 d-inline-flex align-items-center justify-content-center shadow-sm mb-3" style="width: 54px; height: 54px; font-size: 1.5rem;">
                <i class="bi bi-shop"></i>
            </div>
            <h4 class="fw-extrabold text-dark mb-1">Daftar Pelanggan</h4>
            <p class="text-muted small mb-0">Buat akun baru untuk memesan menu di <strong>RM Padang AGP</strong></p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger small rounded-3 py-2 border-0">
                <i class="bi bi-exclamation-circle-fill me-1"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Nama Lengkap</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 11px 0 0 11px;">
                        <i class="bi bi-person-vcard"></i>
                    </span>
                    <input type="text" name="nama_lengkap" class="form-control border-start-0" placeholder="Masukkan nama lengkap" value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 11px 0 0 11px;">
                        <i class="bi bi-at"></i>
                    </span>
                    <input type="text" name="username" class="form-control border-start-0" placeholder="Buat username login" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 11px 0 0 11px;">
                        <i class="bi bi-lock"></i>
                    </span>
                    <input type="password" name="password" id="regPass" class="form-control border-start-0 border-end-0" autocomplete="new-password" placeholder="Buat password" required>
                    <button type="button" class="input-group-text bg-light border-start-0 text-muted" style="border-radius: 0 11px 11px 0;" onclick="togglePass('regPass', this)">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold text-secondary">Konfirmasi Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 11px 0 0 11px;">
                        <i class="bi bi-shield-check"></i>
                    </span>
                    <input type="password" name="konfirmasi_password" id="regPassConf" class="form-control border-start-0 border-end-0" autocomplete="new-password" placeholder="Ulangi password" required>
                    <button type="button" class="input-group-text bg-light border-start-0 text-muted" style="border-radius: 0 11px 11px 0;" onclick="togglePass('regPassConf', this)">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 shadow-sm mb-3">
                <i class="bi bi-person-plus-fill me-1"></i> Daftar Sekarang
            </button>
        </form>

        <div class="text-center small">
            <span class="text-muted">Sudah punya akun?</span>
            <a href="login.php" class="text-primary fw-bold text-decoration-none">Masuk di sini</a>
        </div>

        <hr class="my-3 opacity-25">

        <div class="text-center">
            <a href="../index.php" class="text-muted small text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
            </a>
        </div>
    </div>
</div>

<script>
function togglePass(inputId, btn) {
    const inp = document.getElementById(inputId);
    const icon = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    } else {
        inp.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    }
}
</script>
</body>
</html>