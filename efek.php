<?php
// =====================================================================
// efek.php - pusat efek My-Kantin. Dipanggil tepat setelah tag body.
//
// Isinya, berurutan:
//   1. PHP   : menyiapkan isi tab bar sesuai peran (penjual / pembeli).
//   2. CSS   : skeleton, tombol, kartu, bento grid, tab bar, dan aturan khusus HP.
//   3. HTML  : kerangka skeleton + tab bar (hanya tampil kalau sudah login).
//   4. JS    : GSAP (animasi dan pin), Lenis (scroll halus), Motion (gerak kecil).
//
// ATURAN KEAMANAN HP (variabel "kasar" di JS = layar sentuh):
//   - Lenis (scroll halus) dimatikan di layar sentuh, scroll bawaan HP sudah halus.
//   - Hero "pinned" hanya di layar lebar. Di HP, bilah alamat yang naik-turun
//     membuat elemen yang dipaku melompat.
//   - Cahaya kartu mengikuti kursor dimatikan di layar sentuh (tidak ada kursor).
//   - Efek blur kaca diganti warna solid di HP supaya hemat baterai dan tidak patah-patah.
//   - Semua animasi mati otomatis bila perangkat memilih "kurangi gerakan".
// =====================================================================
// Efek bersama My-Kantin: skeleton, bottom tab bar, bento, animasi (GSAP, Lenis, Motion).
// Dipanggil dengan include 'efek.php' tepat setelah tag body. Aman dipakai di halaman login juga.
$efek_login = !empty($_SESSION['login']);
$efek_peran = $_SESSION['peran'] ?? 'pembeli';
$efek_hal   = basename($_SERVER['PHP_SELF']);
$efek_alias = ['edit_menu.php' => 'kelola_menu.php', 'tambah_menu.php' => 'kelola_menu.php', 'pesanan_keluar.php' => 'pesanan_masuk.php'];
$efek_aktif = $efek_alias[$efek_hal] ?? $efek_hal;
$efek_tab   = ($efek_peran === 'penjual')
    ? ['menu.php' => ['🏠', 'Beranda'], 'dashboard.php' => ['📊', 'Dashboard'], 'pesanan_masuk.php' => ['🔥', 'Pesanan'], 'kelola_menu.php' => ['🍜', 'Menu'], 'notifikasi.php' => ['🔔', 'Notif']]
    : ['menu.php' => ['🏠', 'Beranda'], 'pesan.php' => ['🍽️', 'Pesan'], 'riwayat.php' => ['🧾', 'Pesanan'], 'notifikasi.php' => ['🔔', 'Notif']];
$efek_notif = (int) ($notif_nav ?? $notifBaru ?? 0);
?>
<style>
    /* ===== SKELETON: kerangka berkilau selama halaman dimuat / berpindah ===== */
    #skel { position: fixed; inset: 70px 0 0 0; z-index: 1020; padding: 28px 16px; background: var(--latar, #0e1a15); transition: opacity .35s; overflow: hidden; }
    #skel.selesai { opacity: 0; pointer-events: none; }
    #skel .s-isi { max-width: 1140px; margin: 0 auto; }
    #skel .s { border-radius: 14px; background: linear-gradient(90deg, rgba(194, 65, 12,.14) 25%, rgba(194, 65, 12,.28) 50%, rgba(194, 65, 12,.14) 75%); background-size: 200% 100%; animation: kilau 1.3s linear infinite; }
    #skel .s-judul { height: 38px; width: min(320px, 70%); margin-bottom: 22px; }
    #skel .s-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 16px; }
    #skel .s-kartu { height: 130px; }
    #skel .s-blok { height: 220px; }
    @keyframes kilau { to { background-position: -200% 0; } }
    @keyframes putar { to { transform: rotate(360deg); } }

    /* ===== TOMBOL: riak sentuhan, tekan, kilau, loading ===== */
    button, .btn, .btn-logout { position: relative; overflow: hidden; -webkit-tap-highlight-color: transparent; }
    .riak { position: absolute; border-radius: 50%; background: rgba(255,255,255,.45); transform: scale(0); animation: riak .65s ease-out forwards; pointer-events: none; }
    @keyframes riak { to { transform: scale(1); opacity: 0; } }
    button:active, .btn:active, .btn-logout:active { transform: translateY(0) scale(.96) !important; }
    .btn-wms::before, .btn-pesan::before, .btn-masuk::before, .btn-login::before, .btn-proses::before {
        content: ""; position: absolute; top: 0; left: -80%; width: 50%; height: 100%;
        background: linear-gradient(100deg, transparent, rgba(255,255,255,.4), transparent);
        transform: skewX(-20deg); transition: left .6s; pointer-events: none;
    }
    .btn-wms:hover::before, .btn-pesan:hover::before, .btn-masuk:hover::before, .btn-login:hover::before, .btn-proses:hover::before { left: 130%; }
    .memuat { pointer-events: none; opacity: .85; }
    .memuat::after { content: ""; display: inline-block; width: 1em; height: 1em; margin-left: .6em; vertical-align: -.15em; border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: putar .7s linear infinite; }

    /* ===== KARTU: cahaya mengikuti kursor ===== */
    .kartu-angka, .kartu-pesanan, .baris-menu, .kartu-notif, .kotak-tabel, .kotak-form, .kotak-daftar, .kotak-bayar {
        background-image: radial-gradient(260px circle at var(--mx, -999px) var(--my, -999px), rgba(194, 65, 12,.16), transparent 65%);
    }
    .alert { border-radius: 14px; }

    /* ===== BENTO GRID: dashboard penjual ===== */
    body[data-halaman="dashboard.php"] .row.g-4 { display: grid; grid-template-columns: repeat(4, 1fr); grid-auto-rows: minmax(140px, auto); gap: 16px; margin: 0; }
    body[data-halaman="dashboard.php"] .row.g-4 > * { width: auto; max-width: none; padding: 0; margin: 0; }
    body[data-halaman="dashboard.php"] .row.g-4 > :nth-child(2) { grid-column: 1 / 3; grid-row: 1 / 3; }
    body[data-halaman="dashboard.php"] .row.g-4 > :nth-child(1) { grid-column: 3; grid-row: 1; }
    body[data-halaman="dashboard.php"] .row.g-4 > :nth-child(3) { grid-column: 4; grid-row: 1; }
    body[data-halaman="dashboard.php"] .row.g-4 > :nth-child(4) { grid-column: 3 / 5; grid-row: 2; }
    body[data-halaman="dashboard.php"] .row.g-4 > :nth-child(2) .angka { font-size: clamp(2.2rem, 6vw, 3.6rem) !important; }
    body[data-halaman="dashboard.php"] .row.g-4 > :nth-child(2) .kartu-angka { display: flex; flex-direction: column; justify-content: center; background-color: var(--warna-gelap); }
    body[data-halaman="dashboard.php"] .row.g-4 > :nth-child(2) .kartu-angka * { color: #fff !important; }
    @media (max-width: 767.98px) {
        body[data-halaman="dashboard.php"] .row.g-4 { grid-template-columns: repeat(2, 1fr); }
        body[data-halaman="dashboard.php"] .row.g-4 > :nth-child(n) { grid-column: auto; grid-row: auto; }
        body[data-halaman="dashboard.php"] .row.g-4 > :nth-child(2) { grid-column: 1 / 3; }
        body[data-halaman="dashboard.php"] .row.g-4 > :nth-child(4) { grid-column: 1 / 3; }
    }

    /* ===== BOTTOM TAB BAR (HP) ===== */
    .tabbar { display: none; }
    @media (max-width: 991.98px) {
        body.ada-tab { padding-bottom: calc(78px + env(safe-area-inset-bottom)); }
        body.ada-tab .hero .container { padding-bottom: calc(5.5rem + env(safe-area-inset-bottom)); }
        body.ada-tab .ringkasan { bottom: calc(66px + env(safe-area-inset-bottom)); }
        .tabbar {
            display: flex; position: fixed; left: 10px; right: 10px; bottom: calc(10px + env(safe-area-inset-bottom)); z-index: 1040;
            padding: 6px; border-radius: 22px; background: rgba(16, 38, 31,.92); border: 1px solid rgba(255,255,255,.14);
            backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); box-shadow: 0 10px 30px rgba(0,0,0,.4);
        }
        .tabbar a { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 1px; padding: 7px 2px; min-height: 52px; border-radius: 16px; color: rgba(255,255,255,.7); text-decoration: none; font-size: .72rem; font-weight: 600; position: relative; transition: background-color .2s, color .2s; }
        .tabbar a .ikon { font-size: 1.3rem; line-height: 1.2; display: inline-block; }
        .tabbar a.aktif { background: linear-gradient(135deg, #c2410c, #d9531a); color: #fff; }
        .tabbar .lencana { position: absolute; top: 2px; right: 22%; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px; background: #f4b942; color: #10261f; font-size: .7rem; font-weight: 800; display: flex; align-items: center; justify-content: center; }
    }
    /* ===== AMAN DI HP ===== */
    html { -webkit-text-size-adjust: 100%; }
    body { overflow-x: clip; }                                   /* cegah halaman bisa digeser ke samping */
    button, .btn, a, input, select, label { touch-action: manipulation; }   /* hilangkan jeda ketuk dan zoom ketuk-dua-kali */
    input, select, textarea, .form-control, .form-select, .stepper input { font-size: 16px; }   /* iPhone tidak zoom sendiri saat kolom disentuh */
    @media (hover: none) {
        .kartu-angka:hover, .kartu-pesanan:hover, .baris-menu:hover, .kartu-notif:hover { transform: none !important; }
        .btn-wms::before, .btn-pesan::before, .btn-masuk::before, .btn-login::before, .btn-proses::before { display: none; }
    }
    @media (max-width: 991.98px) {
        .navbar-kantin, .tabbar { -webkit-backdrop-filter: none; backdrop-filter: none; background: #10261f; }
        #skel .s { animation-duration: 1.8s; }
    }
    @media (prefers-reduced-motion: reduce) { .riak, #skel .s, .memuat::after { animation: none; } }
</style>
<noscript><style>#skel { display: none; }</style></noscript>

<?php if ($efek_login): ?>
    <div id="skel" aria-hidden="true">
        <div class="s-isi">
            <div class="s s-judul"></div>
            <div class="s-grid"><div class="s s-kartu"></div><div class="s s-kartu"></div><div class="s s-kartu"></div></div>
            <div class="s s-blok"></div>
        </div>
    </div>

    <nav class="tabbar" aria-label="Menu utama">
        <?php foreach ($efek_tab as $file => $t): ?>
            <a href="<?= $file ?>" class="<?= $efek_aktif === $file ? 'aktif' : '' ?>"<?= $efek_aktif === $file ? ' aria-current="page"' : '' ?>>
                <span class="ikon" aria-hidden="true"><?= $t[0] ?></span>
                <span><?= $t[1] ?></span>
                <?php if ($file === 'notifikasi.php' && $efek_notif > 0): ?><span class="lencana"><?= $efek_notif ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>

<script defer src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/motion@11.11.13/dist/motion.js"></script>
<script>
/* Warna bilah alamat browser HP mengikuti warna aplikasi */
(function () { var m = document.createElement('meta'); m.name = 'theme-color'; m.content = '#10261f'; document.head.appendChild(m); })();
document.body.setAttribute('data-halaman', <?= json_encode($efek_hal) ?>);
<?php if ($efek_login): ?>document.body.classList.add('ada-tab');<?php endif; ?>

window.addEventListener('DOMContentLoaded', function () {
    var g = window.gsap, M = window.Motion, ST = window.ScrollTrigger;
    var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    var tanpaScroll = <?= json_encode($efek_hal === 'menu.php') ?>;   // beranda (menu.php): tanpa animasi scroll
    var kasar  = matchMedia('(hover: none), (pointer: coarse)').matches;   // true = layar sentuh (HP / tablet)
    if (g && ST) { g.registerPlugin(ST); ST.config({ ignoreMobileResize: true }); }   // abaikan perubahan tinggi saat bilah alamat naik-turun
    var $ = function (s) { return Array.prototype.slice.call(document.querySelectorAll(s)); };

    /* --- Skeleton: tutup setelah dimuat, munculkan lagi saat pindah halaman --- */
    var skel = document.getElementById('skel');
    function tutupSkel() { if (!skel) return; skel.classList.add('selesai'); setTimeout(function () { skel.style.display = 'none'; }, 380); }
    setTimeout(tutupSkel, reduce ? 0 : 300);
    window.addEventListener('pageshow', function (e) { if (e.persisted) { tutupSkel(); $('.memuat').forEach(function (b) { b.classList.remove('memuat'); }); } });
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[href]');
        if (!a || !skel || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank' || a.hasAttribute('data-bs-toggle')) return;
        var u = new URL(a.href, location.href);
        if (u.origin !== location.origin || a.getAttribute('href').charAt(0) === '#' || (u.pathname === location.pathname && u.search === location.search)) return;
        skel.style.display = 'block';
        requestAnimationFrame(function () { skel.classList.remove('selesai'); });
        if (M) { var ik = a.querySelector('.ikon'); if (ik) M.animate(ik, { scale: [1, 1.35, 1] }, { duration: .3 }); }
    });

    /* --- Lenis: scroll halus, disambung ke ScrollTrigger --- */
    if (!reduce && !kasar && !tanpaScroll && window.Lenis) {   // scroll halus hanya untuk mouse / laptop
        $('.table-responsive').forEach(function (t) { t.setAttribute('data-lenis-prevent', ''); });
        var lenis = new Lenis({ lerp: 0.1 });
        if (g && ST) {
            g.registerPlugin(ST);
            lenis.on('scroll', ST.update);
            g.ticker.add(function (t) { lenis.raf(t * 1000); });
            g.ticker.lagSmoothing(0);
        } else { (function r(t) { lenis.raf(t); requestAnimationFrame(r); })(0); }
    }

    /* --- Ripple + getar halus + loading saat form dikirim --- */
    document.addEventListener('pointerdown', function (e) {
        var b = e.target.closest('button, .btn, .btn-logout');
        if (!b || b.disabled) return;
        var r = b.getBoundingClientRect(), s = Math.max(r.width, r.height) * 2, d = document.createElement('span');
        d.className = 'riak';
        d.style.cssText = 'width:' + s + 'px;height:' + s + 'px;left:' + (e.clientX - r.left - s / 2) + 'px;top:' + (e.clientY - r.top - s / 2) + 'px';
        b.appendChild(d);
        setTimeout(function () { d.remove(); }, 650);
        if (navigator.vibrate) navigator.vibrate(8);
    });
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (e.defaultPrevented || f.hasAttribute('data-no-loading')) return;
        var b = f.querySelector('[type=submit]');
        if (b) setTimeout(function () { b.classList.add('memuat'); }, 0);   // tidak di-disable, supaya nilai tombol tetap terkirim
    });

    /* --- Cahaya kartu mengikuti kursor --- */
    document.addEventListener('pointermove', function (e) {
        if (kasar) return;   // tidak ada kursor di layar sentuh
        var c = e.target.closest('.kartu-angka, .kartu-pesanan, .baris-menu, .kartu-notif, .kotak-tabel, .kotak-form, .kotak-daftar, .kotak-bayar');
        if (!c) return;
        var r = c.getBoundingClientRect();
        c.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        c.style.setProperty('--my', (e.clientY - r.top) + 'px');
    });

    if (!g || reduce) return;

    /* --- Pesan (alert): masuk dengan pegas, sukses hilang sendiri, gagal bergetar --- */
    $('.alert').forEach(function (a) { g.from(a, { y: -14, opacity: 0, duration: .5, ease: 'back.out(2)', clearProps: 'transform,opacity' }); });
    $('.alert-danger').forEach(function (a) { g.fromTo(a, { x: -10 }, { x: 0, duration: .7, ease: 'elastic.out(1,.3)', delay: .2 }); });
    $('.alert-success').forEach(function (a) {
        setTimeout(function () { g.to(a, { opacity: 0, height: 0, paddingTop: 0, paddingBottom: 0, marginBottom: 0, duration: .4, onComplete: function () { a.remove(); } }); }, 5500);
    });

    /* --- Halaman login --- */
    var kl = document.querySelector('.kartu-login');
    if (kl) {
        g.from(kl, { y: 40, opacity: 0, scale: .96, duration: .8, ease: 'power3.out', clearProps: 'transform,opacity' });
        g.from('.logo-wms', { letterSpacing: '16px', opacity: 0, duration: 1.1, ease: 'power3.out' });
        g.from('.kartu-login .mb-3, .kartu-login .mb-4, .btn-login', { y: 16, opacity: 0, stagger: .08, delay: .25, duration: .5, clearProps: 'transform,opacity' });
    }

    /* --- Kartu muncul bergantian saat masuk layar --- */
    if (ST && !tanpaScroll) {
        var sel = '.kartu-angka, .kartu-pesanan, .baris-menu, .kartu-notif, .kotak-tabel, .kotak-form, .kotak-daftar, .kotak-filter, .kotak-bayar, .papan li';
        var els = $(sel);
        try {
            g.set(els, { opacity: 0, y: 28 });
            ST.batch(sel, { start: 'top 94%', once: true, onEnter: function (b) { g.to(b, { opacity: 1, y: 0, duration: .6, stagger: .08, ease: 'power3.out', overwrite: true, clearProps: 'transform,opacity' }); } });
            setTimeout(function () { els.forEach(function (el) { if (el.style.opacity === '0' && el.getBoundingClientRect().top < innerHeight) g.to(el, { opacity: 1, y: 0, duration: .5, clearProps: 'transform,opacity' }); }); }, 1800);
        } catch (err) { g.set(els, { clearProps: 'all' }); }

        /* --- Beranda: bagian hero dipaku (pinned) sambil menyusut saat di-scroll --- */
        var hero = document.querySelector('.hero');
        if (hero && !kasar && innerWidth > 991) {   // pin hanya di layar lebar dan non-sentuh
            g.timeline({ scrollTrigger: { trigger: hero, start: 'top top', end: '+=70%', pin: true, scrub: .6 } })
                .to('.hero-judul', { scale: .9, y: -40, opacity: .3, transformOrigin: 'left center' }, 0)
                .to('.hero .latar-hero', { scale: 1.12 }, 0)
                .to('.hero-isi, .hero .btn, .hero .tautan-putih', { opacity: 0 }, 0);
        }
    }

    /* --- Angka dashboard menghitung naik --- */
    $('.kartu-angka .angka').forEach(function (el) {
        var m = el.textContent.match(/^(\D*)([\d.]+)(\D*)$/);
        if (!m) return;
        var akhir = parseInt(m[2].replace(/\./g, ''), 10), o = { v: 0 };
        g.to(o, { v: akhir, duration: 1.2, delay: .35, ease: 'power2.out', onUpdate: function () { el.textContent = m[1] + Math.round(o.v).toLocaleString('id-ID') + m[3]; } });
    });

    /* --- Halaman Pesan: total berdenyut, jumlah memantul --- */
    var tot = document.getElementById('total');
    if (tot && window.MutationObserver) {
        new MutationObserver(function () { g.fromTo(tot, { scale: 1.14 }, { scale: 1, duration: .4, ease: 'back.out(3)' }); }).observe(tot, { childList: true, characterData: true, subtree: true });
    }
    $('.stepper button').forEach(function (b) {
        b.addEventListener('click', function () { var i = b.parentNode.querySelector('input'); if (M && i) M.animate(i, { scale: [1.3, 1] }, { duration: .3 }); });
    });

    /* --- Tab bar: ikon aktif memantul --- */
    if (M) { var ia = document.querySelector('.tabbar a.aktif .ikon'); if (ia) M.animate(ia, { y: [10, 0], scale: [.7, 1] }, { duration: .5 }); }
});
</script>
