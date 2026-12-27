<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
// Harus di baris paling atas, sebelum ada tampilan HTML apa pun.
include 'cek_login.php';

// Halaman ini khusus penjual.
if (($_SESSION['peran'] ?? '') !== 'penjual') {
    header("Location: menu.php");
    exit;
}

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

// ----------------------------------------------------------
// MENGAMBIL ID MENU DARI ALAMAT
// Alamat halaman ini berbentuk edit_menu.php?id=3.
// (int) memastikan nilainya angka. Kalau id tidak ada atau bukan angka, hasilnya 0.
// ----------------------------------------------------------
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$error = "";     // pesan error, kosong = tidak ada error
$menu  = null;   // data menu yang sedang diedit, null = belum ditemukan

// Daftar kategori untuk pilihan dropdown
$kategori = mysqli_fetch_all(
    mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY id_kategori ASC"),
    MYSQLI_ASSOC
);

// ----------------------------------------------------------
// MENGAMBIL DATA MENU DARI DATABASE
// ----------------------------------------------------------
if ($id > 0) {
    $stmt = mysqli_prepare($koneksi, "SELECT id_kategori, nama_menu, harga, ikon, tersedia FROM menu WHERE id_menu = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));   // null kalau menu tidak ditemukan
}

// ----------------------------------------------------------
// PROSES UPDATE
// Jalan hanya kalau menunya ada DAN tombol Simpan ditekan (name="update").
// ----------------------------------------------------------
if ($menu && isset($_POST['update'])) {

    $nama        = preg_replace('/\s+/', ' ', trim($_POST['nama_menu'] ?? ''));
    $id_kategori = (int) ($_POST['id_kategori'] ?? 0);
    $harga       = (int) ($_POST['harga'] ?? 0);
    $ikon        = mb_substr(trim($_POST['ikon'] ?? ''), 0, 8, 'UTF-8');
    $tersedia    = isset($_POST['tersedia']) ? 1 : 0;

    // Isi form disimpan kembali ke $menu, supaya kalau terjadi error,
    // yang sudah diketik tetap tampil (tidak kembali ke data lama).
    $menu = [
        'id_kategori' => $id_kategori,
        'nama_menu'   => $nama,
        'harga'       => $harga,
        'ikon'        => $ikon,
        'tersedia'    => $tersedia,
    ];

    // Kategori yang dikirim harus benar-benar ada
    $kategori_valid = false;
    foreach ($kategori as $k) {
        if ((int) $k['id_kategori'] === $id_kategori) {
            $kategori_valid = true;
        }
    }

    // CEK NAMA GANDA: apakah nama ini sudah dipakai menu LAIN?
    // "id_menu <> ?" = abaikan menu yang sedang diedit ini sendiri.
    $cek = mysqli_prepare($koneksi, "SELECT id_menu FROM menu WHERE LOWER(TRIM(nama_menu)) = LOWER(?) AND id_menu <> ? LIMIT 1");
    mysqli_stmt_bind_param($cek, "si", $nama, $id);
    mysqli_stmt_execute($cek);
    $sudah_ada = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

    if ($nama === '' || mb_strlen($nama, 'UTF-8') > 100) {
        $error = "Nama menu wajib diisi dan maksimal 100 huruf.";
    } elseif (!$kategori_valid) {
        $error = "Pilih kategori terlebih dahulu.";
    } elseif ($harga <= 0 || $harga > 1000000) {
        $error = "Harga harus antara Rp 1 dan Rp 1.000.000.";
    } elseif ($sudah_ada) {
        $error = "Nama \"" . $nama . "\" sudah dipakai menu lain.";
    } else {
        try {
            $ikon_simpan = ($ikon === '') ? '🍽️' : $ikon;

            // Kode "sisisii" = s (nama), i (kategori), i (harga), s (ikon), i (tersedia), i (id)
            $stmt = mysqli_prepare($koneksi, "UPDATE menu SET nama_menu = ?, id_kategori = ?, harga = ?, ikon = ?, tersedia = ? WHERE id_menu = ?");
            mysqli_stmt_bind_param($stmt, "siisii", $nama, $id_kategori, $harga, $ikon_simpan, $tersedia, $id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['pesan'] = "Menu \"$nama\" berhasil diperbarui.";
                $_SESSION['tipe']  = "success";
                header("Location: kelola_menu.php");
                exit;
            }
            $error = "Data gagal diperbarui. Silakan coba lagi.";

        } catch (Throwable $e) {
            $error = "Data gagal diperbarui. Silakan coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="kampus-pagi.jpg">
    <title>Edit Menu - My-Kantin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font, ukuran kolom input, dan variabel warna diatur di navbar.php. */
        .judul-halaman { color: var(--warna-gelap); font-weight: 800; }

        .kotak-form {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-top: 5px solid var(--warna-utama);
            border-radius: 14px;
            padding: 28px;
            box-shadow: 0 4px 14px rgba(16, 38, 31, 0.08);
        }
        .kotak-form .form-control:focus,
        .kotak-form .form-select:focus {
            border-color: var(--warna-utama);
            box-shadow: 0 0 0 3px rgba(194, 65, 12, 0.2);
        }

        .btn-wms {
            background-color: var(--warna-utama);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 10px 32px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-wms:hover { color: white; transform: translateY(-2px); box-shadow: 0 8px 18px rgba(194, 65, 12, 0.4); }

        .btn-wms-garis {
            background-color: white;
            border: 2px solid var(--warna-utama);
            color: var(--warna-utama);
            border-radius: 50px;
            padding: 10px 32px;
            font-weight: 600;
            transition: background-color 0.2s, color 0.2s;
        }
        .btn-wms-garis:hover { background-color: var(--warna-utama); color: white; }

        /* Teks petunjuk kecil di bawah kolom */
        .petunjuk { color: #4b5563; font-size: 0.95rem; margin-top: 6px; }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <div class="container mt-4 mb-5">
        <div class="row">
            <div class="col-lg-8">

                <h1 class="judul-halaman mb-4">Edit Menu</h1>

                <?php if (!$menu): ?>

                    <!-- Tampil kalau id tidak ada di alamat, atau menu dengan id itu tidak ditemukan
                         (misalnya sudah dihapus). Ini mencegah halaman error. -->
                    <div class="alert alert-warning">Menu tidak ditemukan.</div>
                    <a href="kelola_menu.php" class="btn btn-wms-garis">Kembali ke Kelola Menu</a>

                <?php else: ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <div class="kotak-form">

                        <!-- Tidak ada action, jadi alamat berikut ?id=... ikut terbawa -->
                        <form method="POST">

                            <div class="mb-3">
                                <label class="form-label" for="nama_menu">Nama Menu</label>
                                <input type="text" id="nama_menu" name="nama_menu" class="form-control"
                                       maxlength="100" value="<?= htmlspecialchars($menu['nama_menu']); ?>" required autofocus>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="id_kategori">Kategori</label>
                                <select id="id_kategori" name="id_kategori" class="form-select" required>
                                    <?php foreach ($kategori as $k): ?>
                                        <option value="<?= (int) $k['id_kategori'] ?>"<?= (int) $k['id_kategori'] === (int) $menu['id_kategori'] ? ' selected' : '' ?>>
                                            <?= htmlspecialchars($k['nama_kategori']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="harga">Harga (Rp)</label>
                                <input type="number" id="harga" name="harga" class="form-control"
                                       min="100" step="100" inputmode="numeric" value="<?= (int) $menu['harga']; ?>" required>

                                <!-- Pengingat: harga di pesanan lama tidak ikut berubah -->
                                <div class="petunjuk">
                                    Harga baru hanya berlaku untuk pesanan berikutnya. Pesanan lama di Riwayat tetap memakai harga saat dipesan.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="ikon">Ikon (emoji)</label>
                                <input type="text" id="ikon" name="ikon" class="form-control" maxlength="8"
                                       value="<?= htmlspecialchars($menu['ikon'] ?? ''); ?>">
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="tersedia" name="tersedia" value="1"<?= $menu['tersedia'] ? ' checked' : '' ?>>
                                <label class="form-check-label" for="tersedia">Tampilkan di daftar pesan (tersedia)</label>
                                <div class="petunjuk">Hilangkan centang kalau menu sedang habis, tanpa perlu menghapusnya.</div>
                            </div>

                            <div class="d-flex gap-2 flex-wrap">
                                <button type="submit" name="update" class="btn btn-wms">Simpan Perubahan</button>
                                <a href="kelola_menu.php" class="btn btn-wms-garis">Batal</a>
                            </div>

                        </form>
                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
