<?php
// Memulai session supaya bisa menyimpan data login (username, status login, dll.)
session_start();

// Memanggil file koneksi ke database (menyediakan variabel $koneksi)
include 'koneksi.php';

// Kalau sudah login, tidak perlu lihat halaman login lagi, langsung ke menu
if (isset($_SESSION['login'])) {
    header("Location: menu.php");
    exit;
}

// Variabel pesan error. Kosong = tidak ada error, kotak merah tidak tampil
$error = "";

// Kode ini jalan hanya saat form dikirim (method POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // trim() membuang spasi di awal/akhir username
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Cari user berdasarkan username (tanda ? diisi aman oleh bind_param,
    // ini mencegah SQL Injection).
    // "id_user AS id" = di database namanya id_user (sesuai my_kantin.sql),
    // tapi di PHP tetap bisa dipanggil $user['id'] seperti kode lamamu.
    $stmt = mysqli_prepare($koneksi, "SELECT id_user AS id, username, password, nama, peran FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $user  = mysqli_fetch_assoc($hasil);

    // password_verify membandingkan password yang diketik dengan hash di database
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);       // ganti ID sesi demi keamanan
        $_SESSION['login']    = true;      // tanda bahwa user sudah login
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama']     = $user['nama'];    // nama lengkap, untuk sapaan
        $_SESSION['peran']    = $user['peran'];   // 'pembeli' atau 'penjual'

        // Halaman tujuan setelah login berhasil: menu.php (pusat menu)
        header("Location: menu.php");
        exit;
    } else {
        $error = "Username atau password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Agar huruf dan simbol tampil benar -->
    <meta charset="UTF-8">

    <!-- Agar tampilan menyesuaikan layar HP / laptop -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Judul di tab browser -->
    <title>Login My-Kantin</title>

    <!-- Ikon kecil di tab browser -->
    <link rel="icon" href="kampus-pagi.jpg">

    <!-- Bootstrap CSS dari internet (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        /* ===== WARNA ===== */
        :root {
            --warna-utama: #c2410c;   /* oranye */
            --warna-gelap: #10261f;   /* hijau sangat gelap */
            --warna-aksen: #f4b942;   /* kuning */

            /* MODE MALAM (bawaan): kotak gelap, tulisan putih */
            --lapisan:      rgba(8, 20, 15, 0.35);      /* warna tipis di atas gambar */
            --kartu:        rgba(16, 38, 31, 0.85);
            --garis-kartu:  rgba(255, 255, 255, 0.3);
            --teks:         #ffffff;
            --teks-redup:   rgba(255, 255, 255, 0.9);
            --logo:         #f4b942;
            --input-latar:  rgba(255, 255, 255, 0.12);
            --input-fokus:  rgba(255, 255, 255, 0.18);
            --input-garis:  rgba(255, 255, 255, 0.25);
            --input-teks:   #ffffff;
        }

        /* MODE PAGI: kotak terang, tulisan gelap */
        :root[data-tema="pagi"] {
            --lapisan:      rgba(255, 255, 255, 0.25);
            --kartu:        rgba(255, 255, 255, 0.9);
            --garis-kartu:  rgba(194, 65, 12, 0.25);
            --teks:         #10261f;
            --teks-redup:   #475569;
            --logo:         #c2410c;
            --input-latar:  #ffffff;
            --input-fokus:  #ffffff;
            --input-garis:  #fdba74;
            --input-teks:   #10261f;
        }

        /* Latar seluruh halaman. flex + center = kotak login tepat di tengah layar */
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 16px;
            line-height: 1.5;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--warna-gelap);
            padding: 16px;
        }

        /* ===== GAMBAR LATAR =====
           Ada dua lapisan gambar yang ditumpuk. Saat ganti mode,
           yang satu memudar hilang dan yang lain muncul (efek fade). */
        .latar {
            position: fixed;
            inset: 0;                      /* menutupi seluruh layar */
            z-index: -2;                   /* di belakang kotak login */
            background-size: cover;        /* gambar memenuhi layar */
            background-position: 52% center;
            transition: opacity 0.9s ease;
        }
        #latar-malam { background-image: url("kampus-malam.jpg"); opacity: 1; }
        #latar-pagi  { background-image: url("kampus-pagi.jpg");  opacity: 0; }
        :root[data-tema="pagi"] #latar-malam { opacity: 0; }
        :root[data-tema="pagi"] #latar-pagi  { opacity: 1; }

        /* Lapisan warna tipis di atas gambar supaya kotak login tetap jelas */
        .lapisan {
            position: fixed;
            inset: 0;
            z-index: -1;
            background: var(--lapisan);
            transition: background 0.9s ease;
        }

        /* Kotak login: lebar penuh tapi maksimal 400px */
        .kartu-login {
            width: 100%;
            max-width: 400px;
            background-color: var(--kartu);
            border: 1px solid var(--garis-kartu);
            border-radius: 20px;
            padding: 36px 32px;
            color: var(--teks);
            backdrop-filter: blur(8px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
        }

        /* Tulisan "MY-KANTIN": tebal, huruf berjarak */
        .logo-wms {
            color: var(--logo);
            font-weight: 800;
            letter-spacing: 4px;
            font-size: 2.2rem;
        }

        /* Kolom input (username & password) */
        .kartu-login .form-control {
            background-color: var(--input-latar);
            border: 1px solid var(--input-garis);
            color: var(--input-teks);
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 1rem;
            min-height: 48px;
        }

        /* Saat kolom diklik: garis kuning supaya jelas kolom mana yang aktif */
        .kartu-login .form-control:focus {
            background-color: var(--input-fokus);
            border-color: var(--warna-aksen);
            color: var(--input-teks);
            box-shadow: 0 0 0 3px rgba(244, 185, 66, 0.35);
        }

        /* Label di atas kolom */
        .kartu-login .form-label {
            color: var(--teks);
            font-size: 1rem;
            font-weight: 600;
        }

        /* Tombol Login: kuning, bulat, naik sedikit saat disentuh kursor */
        .btn-login {
            background-color: var(--warna-aksen);
            border: none;
            color: var(--warna-gelap);
            font-weight: 700;
            border-radius: 50px;
            padding: 12px;
            min-height: 48px;
            font-size: 1.1rem;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-login:hover {
            background-color: var(--warna-aksen);
            color: var(--warna-gelap);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(244, 185, 66, 0.4);
        }

        /* ===== TOMBOL GANTI MODE (pojok kanan atas) ===== */
        .tombol-tema {
            position: fixed;
            top: 16px;
            right: 16px;
            min-height: 44px;
            padding: 8px 16px;
            border: 1px solid var(--garis-kartu);
            border-radius: 999px;
            background: var(--kartu);
            color: var(--teks);
            font-size: 0.95rem;
            cursor: pointer;
        }

        /* Pengguna yang mematikan animasi di HP-nya: tanpa efek fade */
        @media (prefers-reduced-motion: reduce) {
            .latar, .lapisan { transition: none; }
        }
    </style>

    <script>
        /* ===== PENGATURAN JAM =====
           Mode pagi aktif dari jam MULAI sampai sebelum jam SELESAI.
           Di luar jam itu otomatis mode malam. */
        var JAM_PAGI_MULAI   = 6;
        var JAM_PAGI_SELESAI = 18;

        var root = document.documentElement;

        // Tentukan mode dari jam di perangkat
        function temaDariJam() {
            var jam = new Date().getHours();
            return (jam >= JAM_PAGI_MULAI && jam < JAM_PAGI_SELESAI) ? 'pagi' : 'malam';
        }

        // Baca pilihan terakhir pengunjung (kalau pernah menekan tombol)
        function bacaPilihan() {
            try { return localStorage.getItem('tema'); } catch (e) { return null; }
        }

        // Pasang mode ke halaman + ubah tulisan tombol
        function terapkanTema(tema) {
            root.setAttribute('data-tema', tema);
            var tombol = document.getElementById('tombolTema');
            if (tombol) tombol.textContent = (tema === 'pagi') ? '🌙 Mode malam' : '☀️ Mode pagi';
        }

        // Dijalankan langsung (di <head>) sebelum halaman tampil, supaya tidak berkedip.
        // Urutan: pilihan manual terakhir, kalau belum ada ikuti jam.
        terapkanTema(bacaPilihan() || temaDariJam());

        // Setelah halaman siap, hidupkan tombolnya
        document.addEventListener('DOMContentLoaded', function () {
            terapkanTema(root.getAttribute('data-tema'));   // perbarui tulisan tombol

            document.getElementById('tombolTema').addEventListener('click', function () {
                var baru = (root.getAttribute('data-tema') === 'pagi') ? 'malam' : 'pagi';
                terapkanTema(baru);
                try { localStorage.setItem('tema', baru); } catch (e) {}
            });
        });
    </script>
</head>
<body>
<?php include 'efek.php'; ?>

    <!-- Dua lapisan gambar latar + lapisan warna tipis -->
    <div class="latar" id="latar-malam"></div>
    <div class="latar" id="latar-pagi"></div>
    <div class="lapisan"></div>

    <!-- Tombol ganti mode pagi / malam -->
    <button type="button" class="tombol-tema" id="tombolTema">☀️ Mode pagi</button>

    <!-- Kotak login -->
    <div class="kartu-login">

        <!-- Judul. text-center = rata tengah, mb-4 = jarak bawah -->
        <div class="text-center mb-4">
            <div class="logo-wms">MY-KANTIN</div>
            <p class="mb-0" style="color: var(--teks-redup); font-size: 1.1rem;">Silakan login</p>
        </div>

        <!-- Pesan error, hanya tampil kalau $error ada isinya.
             htmlspecialchars() mengamankan teks dari kode HTML berbahaya -->
        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Form login. method POST = data dikirim tersembunyi ke halaman ini sendiri -->
        <form method="POST">

            <!-- Kolom username. name="username" dibaca PHP lewat $_POST['username'].
                 required = tidak boleh kosong, autofocus = kursor langsung aktif di sini -->
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required autofocus>
            </div>

            <!-- Kolom password. type="password" = huruf tampil sebagai titik -->
            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <!-- Tombol kirim. w-100 = lebar penuh -->
            <button type="submit" class="btn btn-login w-100">Login</button>
        </form>
    </div>

</body>
</html>
