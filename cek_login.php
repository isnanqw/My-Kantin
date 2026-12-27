<?php
// Taruh include file ini di BARIS PERTAMA setiap halaman yang harus login.
// Contoh: <?php include 'cek_login.php'; include 'koneksi.php';
//
// Untuk halaman khusus peran tertentu, set variabel SEBELUM include:
//   $role_diizinkan = ['penjual'];            // hanya penjual
//   $role_diizinkan = ['penjual', 'pembeli']; // keduanya
//   include 'cek_login.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Batas waktu tidak aktif (detik). 30 menit.
$batas_idle = 1800;

// 1. Belum login -> ke halaman login
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: login.php");
    exit;
}

// 2. Sesi kedaluwarsa karena lama tidak aktif
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $batas_idle) {
    session_unset();
    session_destroy();
    header("Location: login.php?pesan=expired");
    exit;
}
$_SESSION['last_activity'] = time();

// 3. Cek role (opsional)
if (isset($role_diizinkan) && is_array($role_diizinkan)) {
    $role_user = $_SESSION['peran'] ?? '';
    if (!in_array($role_user, $role_diizinkan, true)) {
        http_response_code(403);
        echo "Akses ditolak. Kamu tidak punya izin untuk membuka halaman ini.";
        exit;
    }
}
