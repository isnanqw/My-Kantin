<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
include 'cek_login.php';

// Hanya penjual yang boleh menghapus menu. Pembeli yang mencoba langsung dikembalikan.
if (($_SESSION['peran'] ?? '') !== 'penjual') {
    header("Location: menu.php");
    exit;
}

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

// ----------------------------------------------------------
// HANYA MENERIMA DATA DARI FORM (METHOD POST)
// Penghapusan hanya jalan lewat tombol Hapus di kelola_menu.php, yang berupa form.
// Kalau halaman ini dibuka langsung lewat alamat, user dikembalikan ke daftar menu.
// ----------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: kelola_menu.php");
    exit;
}

// Mengambil id dari form. (int) memastikan nilainya angka, jadi aman dari SQL Injection.
$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    $_SESSION['pesan'] = "Menu tidak valid.";
    $_SESSION['tipe']  = "danger";
    header("Location: kelola_menu.php");
    exit;
}

try {
    // Ambil nama menu dulu supaya pesan sukses bisa menyebut namanya
    $stmt = mysqli_prepare($koneksi, "SELECT nama_menu FROM menu WHERE id_menu = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$menu) {
        $_SESSION['pesan'] = "Menu tidak ditemukan.";
        $_SESSION['tipe']  = "danger";
    } else {
        // Menghapus menu TIDAK merusak riwayat: tabel detail_pesanan menyimpan salinan
        // nama dan harga, dan kolom id_menu-nya otomatis dikosongkan (ON DELETE SET NULL).
        $stmt = mysqli_prepare($koneksi, "DELETE FROM menu WHERE id_menu = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $_SESSION['pesan'] = "Menu \"" . $menu['nama_menu'] . "\" berhasil dihapus. Riwayat pesanan lama tetap tersimpan.";
            $_SESSION['tipe']  = "success";
        } else {
            $_SESSION['pesan'] = "Menu tidak ditemukan.";
            $_SESSION['tipe']  = "danger";
        }
    }

} catch (Throwable $e) {
    $_SESSION['pesan'] = "Gagal menghapus data. Silakan coba lagi.";
    $_SESSION['tipe']  = "danger";
}

// Kembali ke daftar menu. Pesan di atas akan tampil di sana satu kali.
header("Location: kelola_menu.php");
exit;
