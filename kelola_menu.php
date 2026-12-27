<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
// Harus di baris paling atas, sebelum ada tampilan HTML apa pun.
include 'cek_login.php';

// Halaman ini khusus penjual. Pembeli yang mengetik alamatnya langsung
// dikembalikan ke menu.php.
if (($_SESSION['peran'] ?? '') !== 'penjual') {
    header("Location: menu.php");
    exit;
}

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

// Pesan sukses / gagal dari tambah_menu.php, edit_menu.php, atau hapus_menu.php
// disimpan di session. Setelah dibaca, langsung dihapus (unset) sehingga hanya tampil satu kali.
$pesan = $_SESSION['pesan'] ?? "";
$tipe  = $_SESSION['tipe'] ?? "";
unset($_SESSION['pesan'], $_SESSION['tipe']);

// Jenis kotak pesan hanya boleh "success" (hijau) atau "danger" (merah).
// Nilai lain otomatis dianggap "danger" demi keamanan.
if (!in_array($tipe, ['success', 'danger'], true)) {
    $tipe = 'danger';
}

// Mengambil semua menu beserta nama kategorinya (JOIN = menggabungkan dua tabel).
// Diurutkan per kategori (Makanan, Minuman, Camilan), lalu menurut nama.
$query = mysqli_query($koneksi, "
    SELECT m.id_menu, m.nama_menu, m.harga, m.ikon, m.tersedia, k.nama_kategori
    FROM menu m
    JOIN kategori k ON k.id_kategori = m.id_kategori
    ORDER BY k.id_kategori ASC, m.nama_menu ASC");

// Kalau query gagal (misalnya tabel tidak ada), hentikan halaman dan tampilkan pesan.
if (!$query) {
    die("Terjadi kesalahan saat mengambil data menu.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="kampus-pagi.jpg">
    <title>Kelola Menu - My-Kantin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font, ukuran tabel, ukuran tombol kecil, dan variabel warna
           diatur di navbar.php. Di bawah ini hanya gaya khusus halaman ini. */

        .judul-halaman {
            color: var(--warna-gelap);
            font-weight: 800;
            margin: 0;
        }

        /* Kotak pembungkus tabel: putih dengan garis oranye tebal di atas */
        .kotak-tabel {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-top: 5px solid var(--warna-utama);
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 4px 14px rgba(16, 38, 31, 0.08);
        }

        /* Header tabel: hijau gelap dengan teks putih */
        .kotak-tabel thead th {
            background-color: var(--warna-gelap);
            color: white;
            border-color: var(--warna-gelap);
        }

        /* Baris yang sedang disorot kursor diberi latar krem muda */
        .kotak-tabel tbody tr:hover > * {
            background-color: #fdebd9;
        }

        /* Ikon (emoji) menu di sebelah nama */
        .ikon-menu {
            display: inline-block;
            width: 2.2rem;
            font-size: 1.4rem;
            text-align: center;
        }

        /* Tombol "+ Tambah Menu": oranye, bulat */
        .btn-wms {
            background-color: var(--warna-utama);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 10px 28px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-wms:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(194, 65, 12, 0.4);
        }
    </style>
</head>
<body>

    <!-- Memanggil navbar bersama dari navbar.php -->
    <?php include 'navbar.php'; ?>

    <div class="container mt-4 mb-5">

        <!-- Baris judul dan tombol -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <h1 class="judul-halaman">Makanan &amp; Minuman</h1>

            <a href="tambah_menu.php" class="btn btn-wms">+ Tambah Menu</a>
        </div>

        <!-- Kotak pesan hasil tambah / edit / hapus menu. Tampil hanya kalau ada pesan. -->
        <?php if ($pesan): ?>
            <div class="alert alert-<?= $tipe ?>"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <div class="kotak-tabel">

            <!-- table-responsive = tabel bisa digeser ke samping di layar kecil -->
            <div class="table-responsive">

                <table class="table table-bordered align-middle mb-0">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Menu</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <!-- Status: Tersedia = tampil di daftar pesan, Tidak tersedia = disembunyikan -->
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php $no = 1; ?>

                    <!-- Perulangan: satu baris tabel untuk setiap menu di database -->
                    <?php while ($row = mysqli_fetch_assoc($query)): ?>

                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                                <span class="ikon-menu" aria-hidden="true"><?= htmlspecialchars($row['ikon'] ?? ''); ?></span>
                                <span class="fw-bold"><?= htmlspecialchars($row['nama_menu']); ?></span>
                            </td>
                            <td><?= htmlspecialchars($row['nama_kategori']); ?></td>

                            <!-- number_format: 15000 jadi 15.000 (pemisah ribuan titik) -->
                            <td class="fw-bold">Rp <?= number_format($row['harga'], 0, ',', '.'); ?></td>

                            <!-- Status memakai tulisan DAN warna, supaya jelas
                                 juga untuk orang yang sulit membedakan warna -->
                            <td>
                                <?php if ($row['tersedia']): ?>
                                    <span class="badge text-bg-success">Tersedia</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Tidak tersedia</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <a href="edit_menu.php?id=<?= urlencode($row['id_menu']); ?>"
                                   class="btn btn-warning btn-sm">
                                    Edit
                                </a>

                                <!-- Nama menu ditaruh di data-nama, lalu dibaca JavaScript untuk
                                     pertanyaan konfirmasi (lebih aman daripada menempel nama langsung di script) -->
                                <form method="POST" action="hapus_menu.php" class="d-inline"
                                      data-nama="<?= htmlspecialchars($row['nama_menu']); ?>"
                                      onsubmit="return confirm('Hapus ' + this.dataset.nama + '? Riwayat pesanan lama tetap tersimpan.')">
                                    <input type="hidden" name="id" value="<?= (int) $row['id_menu']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                    <!-- Kalau tabel menu masih kosong, tampilkan pesan satu baris penuh.
                         colspan="6" = sel ini selebar 6 kolom. -->
                    <?php if (mysqli_num_rows($query) === 0): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4" style="color: #4b5563;">
                                Belum ada menu. Klik "+ Tambah Menu" untuk menambahkan.
                            </td>
                        </tr>
                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>