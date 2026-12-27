<?php
$koneksi = mysqli_connect("127.0.0.1", "root", "", "my_kantin");

if (!$koneksi) {
    die("Koneksi gagal : " . mysqli_connect_error());
}

// Supaya emoji (ikon menu) tersimpan dan tampil benar
mysqli_set_charset($koneksi, "utf8mb4");
