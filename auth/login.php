<?php
require_once '../config/rbac.php';

if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi!";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
            $roleName = 'Pelanggan';
            if (!empty($user['role_id'])) {
                $rRes = mysqli_query($conn, "SELECT * FROM roles WHERE id = " . (int)$user['role_id'] . " LIMIT 1");
                if ($rRow = mysqli_fetch_assoc($rRes)) {
                    $roleName = $rRow['nama_role'] ?? $rRow['role_name'] ?? $rRow['name'] ?? 'Pelanggan';
                }
            }

            $_SESSION['user_id']      = $user['id'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['username']     = $user['username'];
            $_SESSION['role_id']      = $user['role_id'];
            $_SESSION['role_name']    = $roleName;

            header("Location: ../dashboard.php");
            exit;
        } else {
            $error = "Username atau password salah!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — RM Padang AGP</title>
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
            max-width: 420px;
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
            <h4 class="fw-extrabold text-dark mb-1">RM Padang AGP</h4>
            <p class="text-muted small mb-0">Silakan masuk untuk memesan atau mengelola transaksi</p>
        </div>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'registered'): ?>
            <div class="alert alert-success small rounded-3 py-2 border-0">
                <i class="bi bi-check-circle-fill me-1"></i> Pendaftaran berhasil! Silakan masuk menggunakan akun baru Anda.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger small rounded-3 py-2 border-0">
                <i class="bi bi-exclamation-circle-fill me-1"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 11px 0 0 11px;">
                        <i class="bi bi-person"></i>
                    </span>
                    <input type="text" name="username" class="form-control border-start-0" placeholder="Masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold text-secondary">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted" style="border-radius: 11px 0 0 11px;">
                        <i class="bi bi-lock"></i>
                    </span>
                    <input type="password" name="password" id="loginPass" class="form-control border-start-0 border-end-0" placeholder="Masukkan password" required>
                    <button type="button" class="input-group-text bg-light border-start-0 text-muted" style="border-radius: 0 11px 11px 0;" onclick="togglePass('loginPass', this)">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 shadow-sm mb-3">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
            </button>
        </form>

        <div class="text-center small">
            <span class="text-muted">Belum punya akun pelanggan?</span>
            <a href="register.php" class="text-primary fw-bold text-decoration-none">Daftar di sini</a>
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