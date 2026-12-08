<?php
require_once __DIR__ . '/database.php';

// Muat ulang daftar permission dari database berdasarkan role_id
function loadRolePermissions($conn, $role_id) {
    $stmt = mysqli_prepare($conn, "
        SELECT p.permission_key 
        FROM role_permissions rp 
        JOIN permissions p ON rp.permission_id = p.id 
        WHERE rp.role_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $role_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $perms = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $perms[] = $row['permission_key'];
    }
    $_SESSION['permissions'] = $perms;
}

// Cek apakah user memiliki permission tertentu
function hasPermission($key) {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role_id'])) {
        return false;
    }
    // Sinkronisasi real-time dengan database jika admin mengubah matriks RBAC
    global $conn;
    loadRolePermissions($conn, $_SESSION['role_id']);
    return in_array($key, $_SESSION['permissions'] ?? []);
}

// Wajib login
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "/auth/login.php");
        exit;
    }
}

// Proteksi halaman berdasarkan permission RBAC
function requirePermission($key) {
    requireLogin();
    if (!hasPermission($key)) {
        http_response_code(403);
        echo "<!DOCTYPE html><html><head><title>403 Akses Ditolak</title>
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'></head>
        <body class='bg-light d-flex align-items-center justify-content-center vh-100'>
        <div class='card shadow-sm p-4 text-center' style='max-width:450px;'>
            <h1 class='text-danger fw-bold'>403</h1>
            <h5>Akses Ditolak (RBAC Protection)</h5>
            <p class='text-muted'>Role <b>" . htmlspecialchars($_SESSION['role_name']) . "</b> tidak memiliki izin <code>$key</code> untuk mengakses halaman ini.</p>
            <a href='" . BASE_URL . "/dashboard.php' class='btn btn-danger'>Kembali ke Dashboard</a>
        </div></body></html>";
        exit;
    }
}
?>