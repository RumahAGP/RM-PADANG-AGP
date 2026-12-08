<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi Database (Sesuaikan saat upload ke InfinityFree/Hosting)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_rm_padang";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Base URL otomatis (aman untuk localhost subfolder maupun root domain hosting)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$hostName = $_SERVER['HTTP_HOST'];
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
// Hapus subpath /auth, /modules/* agar selalu mengarah ke root aplikasi
$basePath = preg_replace('#/(auth|modules/[^/]+)$#', '', $scriptDir);
$basePath = rtrim($basePath, '/');
define('BASE_URL', $protocol . $hostName . $basePath);

function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
?>