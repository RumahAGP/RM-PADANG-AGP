<?php
require_once 'config/rbac.php';

$passHash = password_hash('123', PASSWORD_DEFAULT);

$akun = [
    ['Uda Admin Owner',  'admin',     $passHash, 1],
    ['Uni Siti Kasir',   'kasir',     $passHash, 2],
    ['Andika Pelanggan', 'pelanggan', $passHash, 3],
];

$stmt = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, username, password, role_id) VALUES (?, ?, ?, ?)");

foreach ($akun as $u) {
    mysqli_stmt_bind_param($stmt, "sssi", $u[0], $u[1], $u[2], $u[3]);
    mysqli_stmt_execute($stmt);
}

echo "Berhasil membuat 3 akun dengan password ter-hash Bcrypt ('123')! Silakan hapus file ini dan <a href='auth/login.php'>Login sekarang</a>.";