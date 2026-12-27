<?php
// Cek apakah user sudah login. Kalau belum, otomatis dilempar ke login.php.
include 'cek_login.php';

// Halaman ini khusus penjual.
if (($_SESSION['peran'] ?? '') !== 'penjual') {
    header("Location: menu.php");
    exit;
}

// Menyambungkan ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

date_default_timezone_set('Asia/Jakarta');

// Fungsi kecil untuk menjalankan query aman (prepared statement). Hasilnya berupa array.
function ambil_baris($koneksi, $sql, $tipe = '', ...$param) {
    $stmt = mysqli_prepare($koneksi, $sql);
    if ($tipe !== '') {
        mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    }
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}

$hari_ini = date('Y-m-d');

// Kartu 1 dan 2: jumlah pesanan hari ini, dan uang yang benar-benar masuk (status bayar lunas)
$hari = ambil_baris($koneksi, "
    SELECT COUNT(*) AS jumlah,
           COALESCE(SUM(CASE WHEN status_bayar = 'lunas' THEN total END), 0) AS pendapatan
    FROM pesanan
    WHERE DATE(created_at) = ?", "s", $hari_ini)[0];

// Kartu 3: semua pesanan yang belum selesai (berapa pun tanggalnya)
$perlu_proses = (int) ambil_baris($koneksi, "SELECT COUNT(*) AS n FROM pesanan WHERE status <> 'selesai'")[0]['n'];

// Kartu 4: jumlah porsi menu yang dipesan hari ini
$terjual = (int) ambil_baris($koneksi, "
    SELECT COALESCE(SUM(d.jumlah), 0) AS n
    FROM detail_pesanan d
    JOIN pesanan p ON p.id_pesanan = d.id_pesanan
    WHERE DATE(p.created_at) = ?", "s", $hari_ini)[0]['n'];

// Menu terlaris sepanjang waktu (nama diambil dari salinan di detail_pesanan, jadi aman walau menu dihapus)
$terlaris = ambil_baris($koneksi, "
    SELECT nama_menu, SUM(jumlah) AS terjual
    FROM detail_pesanan
    GROUP BY nama_menu
    ORDER BY terjual DESC, nama_menu
    LIMIT 5");

$hari_id  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][date('w')];
$bulan_id = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][(int) date('n')];
$tanggal  = $hari_id . ', ' . date('j') . ' ' . $bulan_id . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="kampus-pagi.jpg">
    <title>Dashboard - My-Kantin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* Font dan variabel warna diatur di navbar.php. */
        .judul-halaman { color: var(--warna-gelap); font-weight: 800; }

        .kartu-angka {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-top: 5px solid var(--warna-utama);
            border-radius: 14px;
            padding: 22px;
            height: 100%;
            box-shadow: 0 4px 14px rgba(16, 38, 31, 0.08);
        }
        .kartu-angka.penting { border-top-color: var(--warna-aksen); }
        .kartu-angka .judul-kartu { font-size: 1.05rem; font-weight: 700; color: #374151; margin-bottom: 6px; }
        .kartu-angka .angka { font-size: 2.4rem; font-weight: 800; line-height: 1.1; color: var(--warna-gelap); }
        .kartu-angka .keterangan { color: #4b5563; margin: 6px 0 0; }
        .kartu-angka a { color: var(--warna-utama); font-weight: 700; text-underline-offset: 3px; }

        .btn-wms {
            background-color: var(--warna-utama);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 10px 28px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-wms:hover { color: white; transform: translateY(-2px); box-shadow: 0 8px 18px rgba(194, 65, 12, 0.4); }

        .btn-wms-garis {
            background-color: white;
            border: 2px solid var(--warna-utama);
            color: var(--warna-utama);
            border-radius: 50px;
            padding: 10px 28px;
            font-weight: 600;
            transition: background-color 0.2s, color 0.2s;
        }
        .btn-wms-garis:hover { background-color: var(--warna-utama); color: white; }

        .kotak-daftar {
            background-color: white;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 24px;
            box-shadow: 0 4px 14px rgba(16, 38, 31, 0.08);
        }
        .kotak-daftar thead th { background-color: var(--warna-gelap); color: white; border: none; }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <div class="container mt-4 mb-5">

        <h1 class="judul-halaman mb-1">Dashboard</h1>
        <p class="mb-4" style="color: #4b5563;">Ringkasan kantin hari ini &middot; <?= $tanggal ?></p>

        <div class="row g-4">

            <div class="col-sm-6 col-lg-3">
                <div class="kartu-angka">
                    <div class="judul-kartu">🧾 Pesanan hari ini</div>
                    <div class="angka"><?= (int) $hari['jumlah'] ?></div>
                    <p class="keterangan">Semua pesanan yang masuk</p>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="kartu-angka">
                    <div class="judul-kartu">💰 Uang masuk</div>
                    <div class="angka" style="font-size: 1.9rem;">Rp <?= number_format($hari['pendapatan'], 0, ',', '.') ?></div>
                    <p class="keterangan">Hari ini, yang sudah lunas</p>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="kartu-angka penting">
                    <div class="judul-kartu">⏳ Perlu diproses</div>
                    <div class="angka"><?= $perlu_proses ?></div>
                    <p class="keterangan">
                        <?php if ($perlu_proses > 0): ?>
                            <a href="pesanan_masuk.php">Buka pesanan masuk</a>
                        <?php else: ?>
                            Semua pesanan sudah selesai
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="kartu-angka">
                    <div class="judul-kartu">🍽️ Porsi dipesan</div>
                    <div class="angka"><?= $terjual ?></div>
                    <p class="keterangan">Total porsi hari ini</p>
                </div>
            </div>

        </div>

        <div class="d-flex gap-2 flex-wrap mt-4">
            <a href="pesanan_masuk.php" class="btn btn-wms">Pesanan masuk</a>
            <a href="kelola_menu.php" class="btn btn-wms-garis">Kelola menu</a>
            <a href="riwayat.php" class="btn btn-wms-garis">Riwayat transaksi</a>
        </div>

        <div class="kotak-daftar mt-4">
            <h2 class="h4 fw-bold mb-1" style="color: var(--warna-gelap);">Menu terlaris</h2>
            <p class="mb-3" style="color: #4b5563;">5 menu yang paling sering dipesan sepanjang waktu</p>

            <?php if ($terlaris): ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr><th>No</th><th>Menu</th><th>Terjual</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($terlaris as $i => $m): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($m['nama_menu']) ?></td>
                                    <td><?= (int) $m['terjual'] ?> porsi</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="mb-0" style="color: #4b5563;">Belum ada pesanan.</p>
            <?php endif; ?>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
